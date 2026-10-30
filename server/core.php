<?php
/* ============ Nucleo del backend ============
   Tutta la logica delle API: validazione, anti-spam, rate limit,
   captcha (Cloudflare Turnstile), autorizzazione admin e notifiche.
   Non dipende dal database: riceve $deps = ['db' => Db, 'config' => array, 'http' => callable].
   Le richieste arrivano come array (vedi build_request() in bootstrap.php):
     ['method', 'headers' (nomi minuscoli), 'body', 'ip', 'query']
*/
declare(strict_types=1);

namespace SitePloy;

const SERVICES = ['automazione', 'sito', 'webapp', 'altro'];
const STATUSES = ['nuova', 'risposta', 'chiusa', 'spam'];
/** Cambia questo valore quando aggiorni la privacy policy: viene salvato con ogni consenso. */
const PRIVACY_VERSION = '2026-10';

const EMAIL_RE = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/u';
const UUID_RE = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
const MAX_BODY_BYTES = 20000;
const LIMITS = [
    'contact'    => ['max' => 5, 'minutes' => 60],   // max 5 invii del modulo all'ora per IP
    'admin_fail' => ['max' => 10, 'minutes' => 60],  // max 10 token sbagliati all'ora per IP
];

/** Quello che il database deve saper fare (implementazione MySQL in db.php). */
interface Db
{
    public function saveSubmission(array $e): void;
    public function listSubmissions(?string $status, int $limit): array;
    public function updateStatus(string $id, string $status): bool;
    public function deleteSubmission(string $id): bool;
    /** Registra un tentativo e restituisce quanti ce ne sono nella finestra (compreso questo). */
    public function hit(string $ipHash, string $kind, int $minutes): int;
    public function count(string $ipHash, string $kind, int $minutes): int;
}

final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly array $body,
        public readonly array $headers = []
    ) {}
}

function json(array $body, int $status = 200, array $extra = []): Response
{
    return new Response($status, $body, $extra);
}

/* ---------- utilità ---------- */

function str(mixed $v): string
{
    return is_scalar($v) ? (string) $v : '';
}

// Testo su una riga: niente caratteri di controllo né a capo (evita injection negli oggetti email).
function clean_line(mixed $v, int $max): string
{
    $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', str($v)) ?? '';
    return mb_substr(trim($s), 0, $max);
}

// Testo multilinea: tiene \n e \t, toglie gli altri caratteri di controllo.
function clean_text(mixed $v, int $max): string
{
    $s = preg_replace('/\r\n?/', "\n", str($v)) ?? '';
    $s = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr(trim($s), 0, $max);
}

// L'IP non viene mai salvato in chiaro: solo un hash con chiave segreta (GDPR).
function ip_hash(string $ip, array $config): string
{
    $secret = $config['ip_hash_secret'] ?? '';
    if ($secret === '') {
        $secret = 'siteploy-cambia-questa-chiave';
    }
    return substr(hash_hmac('sha256', $ip, $secret), 0, 32);
}

// Confronto a tempo costante (non rivela quanti caratteri del token sono giusti).
function safe_equal(string $a, string $b): bool
{
    return hash_equals(hash('sha256', $a), hash('sha256', $b));
}

function origin_allowed(array $req, array $config): bool
{
    $origin = $req['headers']['origin'] ?? '';
    if ($origin === '') {
        return false;
    }
    if (!empty($config['dev']) && preg_match('#^http://(localhost|127\.0\.0\.1)(:\d+)?$#', $origin)) {
        return true;
    }
    $allowed = $config['allowed_origins'] ?? ['https://siteploy.com', 'https://www.siteploy.com'];
    return in_array($origin, $allowed, true);
}

/** @return array{0: ?array, 1: ?Response}  [dati, errore] */
function read_json(array $req): array
{
    $type = strtolower($req['headers']['content-type'] ?? '');
    if (!str_contains($type, 'application/json')) {
        return [null, json(['error' => 'unsupported_media_type'], 415)];
    }
    $declared = (int) ($req['headers']['content-length'] ?? 0);
    if ($declared > MAX_BODY_BYTES || strlen($req['body']) > MAX_BODY_BYTES) {
        return [null, json(['error' => 'payload_too_large'], 413)];
    }
    try {
        $data = json_decode($req['body'], false, 32, JSON_THROW_ON_ERROR);
    } catch (\JsonException) {
        return [null, json(['error' => 'invalid_json'], 400)];
    }
    if (!is_object($data)) {
        return [null, json(['error' => 'invalid_json'], 400)];
    }
    return [get_object_vars($data), null];
}

function verify_turnstile(mixed $token, string $ip, array $deps): bool
{
    $secret = $deps['config']['turnstile_secret'] ?? '';
    if ($secret === '') {
        error_log('turnstile_secret non configurato: captcha disattivato');
        return true;
    }
    if (!is_string($token) || $token === '' || strlen($token) > 2048) {
        return false;
    }
    try {
        $res = ($deps['http'])(
            'POST',
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => $ip])
        );
        $out = json_decode($res['body'], true);
        return is_array($out) && ($out['success'] ?? false) === true;
    } catch (\Throwable $err) {
        error_log('Verifica Turnstile fallita: ' . $err->getMessage());
        return false;
    }
}

function uuid4(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

/* ---------- notifiche (un errore non blocca mai la risposta all'utente) ---------- */

function notify(array $entry, array $deps): void
{
    $c = $deps['config'];
    $jobs = [];

    if (!empty($c['resend_api_key']) && !empty($c['notify_email'])) {
        $text = implode("\n", [
            'Nuova richiesta dal sito (' . strtoupper($entry['lang']) . ')',
            '',
            "Nome:     {$entry['name']}",
            "Email:    {$entry['email']}",
            'Azienda:  ' . ($entry['company'] !== '' ? $entry['company'] : '-'),
            "Servizio: {$entry['service']}",
            "Data:     {$entry['createdAt']}",
            "ID:       {$entry['id']}",
            '',
            $entry['message'],
        ]);
        $jobs['Resend'] = [
            'https://api.resend.com/emails',
            ['Authorization: Bearer ' . $c['resend_api_key'], 'Content-Type: application/json'],
            json_encode([
                'from'     => $c['notify_from'] ?: 'SitePloy <onboarding@resend.dev>',
                'to'       => [$c['notify_email']],
                'reply_to' => $entry['email'],
                'subject'  => "Nuova richiesta: {$entry['service']} — {$entry['name']}",
                'text'     => $text,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    if (!empty($c['n8n_webhook_url'])) {
        $headers = ['Content-Type: application/json'];
        if (!empty($c['n8n_webhook_secret'])) {
            $headers[] = 'X-Webhook-Secret: ' . $c['n8n_webhook_secret'];
        }
        $jobs['n8n'] = [$c['n8n_webhook_url'], $headers, json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
    }

    foreach ($jobs as $name => [$url, $headers, $body]) {
        try {
            $res = ($deps['http'])('POST', $url, $headers, $body);
            if ($res['status'] < 200 || $res['status'] >= 300) {
                throw new \RuntimeException("$name HTTP {$res['status']}");
            }
        } catch (\Throwable $err) {
            error_log('Notifica fallita: ' . $err->getMessage());
        }
    }
}

/* ---------- POST /api/contact ---------- */

function handle_contact(array $req, array $deps): Response
{
    $config = $deps['config'];
    if ($req['method'] !== 'POST') {
        return json(['error' => 'method_not_allowed'], 405, ['Allow' => 'POST']);
    }
    if (!origin_allowed($req, $config)) {
        return json(['error' => 'forbidden_origin'], 403);
    }

    [$data, $error] = read_json($req);
    if ($error) {
        return $error;
    }

    $ip = $req['ip'];
    $ipKey = ip_hash($ip, $config);

    try {
        $n = $deps['db']->hit($ipKey, 'contact', LIMITS['contact']['minutes']);
        if ($n > LIMITS['contact']['max']) {
            return json(['error' => 'rate_limited'], 429, ['Retry-After' => (string) (LIMITS['contact']['minutes'] * 60)]);
        }
    } catch (\Throwable $err) {
        error_log('Errore rate limit: ' . $err->getMessage());
        return json(['error' => 'storage'], 500);
    }

    // Anti-spam: il campo nascosto "website" lo compilano solo i bot. Fingiamo che sia andato bene.
    if (!empty($data['website'])) {
        return json(['ok' => true], 201);
    }

    if (!verify_turnstile($data['cf-turnstile-response'] ?? null, $ip, $deps)) {
        return json(['error' => 'captcha'], 403);
    }

    $now = gmdate('Y-m-d\TH:i:s\Z');
    $entry = [
        'id'             => uuid4(),
        'createdAt'      => $now,
        'name'           => clean_line($data['name'] ?? '', 100),
        'email'          => mb_strtolower(clean_line($data['email'] ?? '', 200)),
        'company'        => clean_line($data['company'] ?? '', 150),
        'service'        => clean_line($data['service'] ?? '', 20),
        'message'        => clean_text($data['message'] ?? '', 5000),
        'lang'           => ($data['lang'] ?? '') === 'en' ? 'en' : 'it',
        'consent'        => ($data['consent'] ?? null) === true,
        'consentAt'      => $now,
        'privacyVersion' => PRIVACY_VERSION,
    ];

    $errors = [];
    if (mb_strlen($entry['name']) < 2) $errors[] = 'name';
    if (!preg_match(EMAIL_RE, $entry['email'])) $errors[] = 'email';
    if (!in_array($entry['service'], SERVICES, true)) $errors[] = 'service';
    if (mb_strlen($entry['message']) < 10) $errors[] = 'message';
    if (!$entry['consent']) $errors[] = 'consent';
    if ($errors) {
        return json(['error' => 'validation', 'fields' => $errors], 422);
    }

    try {
        $deps['db']->saveSubmission($entry);
    } catch (\Throwable $err) {
        error_log('Errore salvataggio: ' . $err->getMessage());
        return json(['error' => 'storage'], 500);
    }

    notify($entry, $deps);
    return json(['ok' => true], 201);
}

/* ---------- /api/submissions (solo admin) ----------
   GET    /api/submissions?status=nuova&limit=100   elenco richieste
   PATCH  /api/submissions   body {"id": "...", "status": "risposta"}
   DELETE /api/submissions?id=...                   cancella (diritto all'oblio GDPR)
   Header: Authorization: Bearer <admin_token>
*/
function handle_submissions(array $req, array $deps): Response
{
    $db = $deps['db'];
    $token = (string) ($deps['config']['admin_token'] ?? '');
    if (strlen($token) < 32) {
        error_log('admin_token mancante o troppo corto (minimo 32 caratteri)');
        return json(['error' => 'server_misconfigured'], 500);
    }

    $ipKey = ip_hash($req['ip'], $deps['config']);
    try {
        if ($db->count($ipKey, 'admin_fail', LIMITS['admin_fail']['minutes']) >= LIMITS['admin_fail']['max']) {
            return json(['error' => 'rate_limited'], 429, ['Retry-After' => (string) (LIMITS['admin_fail']['minutes'] * 60)]);
        }
        $auth = $req['headers']['authorization'] ?? '';
        if (!str_starts_with($auth, 'Bearer ') || !safe_equal(substr($auth, 7), $token)) {
            $db->hit($ipKey, 'admin_fail', LIMITS['admin_fail']['minutes']);
            return json(['error' => 'unauthorized'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $q = $req['query'];

        if ($req['method'] === 'GET') {
            $status = isset($q['status']) && $q['status'] !== '' ? str($q['status']) : null;
            if ($status !== null && !in_array($status, STATUSES, true)) {
                return json(['error' => 'invalid_status'], 400);
            }
            $limit = (int) str($q['limit'] ?? '100') ?: 100;
            $limit = min(max($limit, 1), 500);
            $items = $db->listSubmissions($status, $limit);
            return json(['count' => count($items), 'items' => $items]);
        }

        if ($req['method'] === 'PATCH') {
            [$data, $error] = read_json($req);
            if ($error) {
                return $error;
            }
            $id = str($data['id'] ?? '');
            $status = $data['status'] ?? null;
            if (!preg_match(UUID_RE, $id)) {
                return json(['error' => 'invalid_id'], 400);
            }
            if (!in_array($status, STATUSES, true)) {
                return json(['error' => 'invalid_status', 'allowed' => STATUSES], 400);
            }
            return $db->updateStatus($id, $status)
                ? json(['ok' => true])
                : json(['error' => 'not_found'], 404);
        }

        if ($req['method'] === 'DELETE') {
            $id = str($q['id'] ?? '');
            if (!preg_match(UUID_RE, $id)) {
                return json(['error' => 'invalid_id'], 400);
            }
            return $db->deleteSubmission($id) ? json(['ok' => true]) : json(['error' => 'not_found'], 404);
        }

        return json(['error' => 'method_not_allowed'], 405, ['Allow' => 'GET, PATCH, DELETE']);
    } catch (\Throwable $err) {
        error_log('Errore /api/submissions: ' . $err->getMessage());
        return json(['error' => 'storage'], 500);
    }
}
