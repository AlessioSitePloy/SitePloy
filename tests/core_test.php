<?php
/* Test del backend con database e rete simulati:  php tests/core_test.php */
declare(strict_types=1);

require __DIR__ . '/../server/core.php';

use SitePloy\Db;
use function SitePloy\{handle_contact, handle_submissions};

const TOKEN = 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx';

final class FakeDb implements Db
{
    public array $rows = [];
    public array $hits = [];

    public function saveSubmission(array $e): void { $this->rows[] = $e + ['status' => 'nuova']; }
    public function listSubmissions(?string $status, int $limit): array
    {
        return array_values(array_filter($this->rows, fn ($r) => $status === null || $r['status'] === $status));
    }
    public function updateStatus(string $id, string $status): bool
    {
        foreach ($this->rows as &$r) {
            if ($r['id'] === $id) { $r['status'] = $status; return true; }
        }
        return false;
    }
    public function deleteSubmission(string $id): bool
    {
        foreach ($this->rows as $i => $r) {
            if ($r['id'] === $id) { array_splice($this->rows, $i, 1); return true; }
        }
        return false;
    }
    public function hit(string $ipHash, string $kind, int $minutes): int
    {
        $this->hits[] = ['ip' => $ipHash, 'kind' => $kind];
        return $this->count($ipHash, $kind, $minutes);
    }
    public function count(string $ipHash, string $kind, int $minutes): int
    {
        return count(array_filter($this->hits, fn ($h) => $h['ip'] === $ipHash && $h['kind'] === $kind));
    }
}

/* ---------- mini framework di test ---------- */
$failed = 0;
function test(string $name, callable $fn): void
{
    global $failed;
    try {
        $fn();
        echo "✔ $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "✖ $name\n    {$e->getMessage()} (riga {$e->getLine()})\n";
    }
}
function eq(mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new Exception('atteso ' . var_export($expected, true) . ', ottenuto ' . var_export($actual, true));
    }
}
function ok(bool $cond, string $msg = 'condizione falsa'): void
{
    if (!$cond) throw new Exception($msg);
}

/* ---------- helper ---------- */
const VALID = ['name' => 'Mario Rossi', 'email' => 'Mario@Example.com', 'service' => 'sito', 'message' => 'Vorrei un sito nuovo per la mia azienda', 'consent' => true, 'lang' => 'it', 'cf-turnstile-response' => 'tok'];

function req(mixed $body, array $o = []): array
{
    $o += ['origin' => 'https://siteploy.com', 'ip' => '1.2.3.4', 'type' => 'application/json', 'method' => 'POST'];
    $headers = ['content-type' => $o['type']];
    if ($o['origin'] !== null) $headers['origin'] = $o['origin'];
    return [
        'method'  => $o['method'],
        'headers' => $headers,
        'body'    => is_string($body) ? $body : json_encode($body),
        'ip'      => $o['ip'],
        'query'   => [],
    ];
}

function deps(FakeDb $db, array $config = [], ?callable $http = null): array
{
    $http ??= fn () => ['status' => 200, 'body' => '{"success":true}'];
    return ['db' => $db, 'config' => $config, 'http' => $http];
}

function admin_req(string $method, array $o = []): array
{
    $o += ['token' => TOKEN, 'query' => [], 'body' => null, 'ip' => '1.1.1.1'];
    return [
        'method'  => $method,
        'headers' => ['authorization' => 'Bearer ' . $o['token'], 'content-type' => 'application/json'],
        'body'    => $o['body'] === null ? '' : json_encode($o['body']),
        'ip'      => $o['ip'],
        'query'   => $o['query'],
    ];
}

/* ---------- test ---------- */

test('richiesta valida viene salvata e notificata', function () {
    $db = new FakeDb();
    $calls = [];
    $http = function (string $m, string $url) use (&$calls) { $calls[] = $url; return ['status' => 200, 'body' => '{"success":true}']; };
    $config = ['turnstile_secret' => 's', 'resend_api_key' => 'r', 'notify_email' => 'a@b.it', 'notify_from' => '', 'n8n_webhook_url' => 'https://n8n.example/webhook'];
    $res = handle_contact(req(VALID), deps($db, $config, $http));
    eq($res->status, 201);
    eq(count($db->rows), 1);
    eq($db->rows[0]['email'], 'mario@example.com');
    eq($db->rows[0]['privacyVersion'], '2026-10');
    ok(preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $db->rows[0]['id']) === 1, 'id non è un UUID v4');
    $all = implode(' ', $calls);
    ok(str_contains($all, 'turnstile') && str_contains($all, 'resend') && str_contains($all, 'n8n'), 'chiamate mancanti: ' . $all);
});

test('origin sconosciuta o mancante -> 403', function () {
    $db = new FakeDb();
    eq(handle_contact(req(VALID, ['origin' => 'https://evil.com']), deps($db))->status, 403);
    eq(handle_contact(req(VALID, ['origin' => null]), deps($db))->status, 403);
    eq(count($db->rows), 0);
});

test('content-type sbagliato -> 415, body troppo grande -> 413, json rotto -> 400, metodo -> 405', function () {
    $db = new FakeDb();
    eq(handle_contact(req(VALID, ['type' => 'text/plain']), deps($db))->status, 415);
    eq(handle_contact(req(VALID + ['x' => str_repeat('a', 30000)]), deps($db))->status, 413);
    eq(handle_contact(req('{rotto'), deps($db))->status, 400);
    eq(handle_contact(req('[1,2]'), deps($db))->status, 400);
    eq(handle_contact(req(VALID, ['method' => 'GET']), deps($db))->status, 405);
});

test('captcha fallito -> 403 e niente salvataggio', function () {
    $db = new FakeDb();
    $http = fn () => ['status' => 200, 'body' => '{"success":false}'];
    eq(handle_contact(req(VALID), deps($db, ['turnstile_secret' => 's'], $http))->status, 403);
    // anche se Cloudflare non risponde
    $down = fn () => throw new RuntimeException('timeout');
    eq(handle_contact(req(VALID, ['ip' => '2.2.2.2']), deps($db, ['turnstile_secret' => 's'], $down))->status, 403);
    eq(count($db->rows), 0);
});

test("rate limit: il 6° invio in un'ora -> 429", function () {
    $db = new FakeDb();
    for ($i = 0; $i < 5; $i++) eq(handle_contact(req(VALID), deps($db))->status, 201);
    $res = handle_contact(req(VALID), deps($db));
    eq($res->status, 429);
    ok(isset($res->headers['Retry-After']), 'manca Retry-After');
    // un altro IP non è bloccato
    eq(handle_contact(req(VALID, ['ip' => '5.6.7.8']), deps($db))->status, 201);
    // l'IP non è salvato in chiaro
    foreach ($db->hits as $h) ok(!str_contains($h['ip'], '1.2.3.4'), 'IP in chiaro');
});

test('honeypot compilato -> finto ok, niente salvataggio', function () {
    $db = new FakeDb();
    eq(handle_contact(req(VALID + ['website' => 'spam.com']), deps($db))->status, 201);
    eq(count($db->rows), 0);
});

test('validazione e pulizia caratteri di controllo', function () {
    $db = new FakeDb();
    $bad = handle_contact(req(['email' => 'no', 'consent' => false] + VALID), deps($db));
    eq($bad->status, 422);
    eq($bad->body['fields'], ['email', 'consent']);
    // consent deve essere proprio true (non "1" o 1)
    eq(handle_contact(req(['consent' => 1] + VALID, ['ip' => '3.3.3.3']), deps($db))->body['fields'], ['consent']);
    // campi non testuali (array) non fanno crashare
    eq(handle_contact(req(['name' => ['a', 'b']] + VALID, ['ip' => '4.4.4.4']), deps($db))->body['fields'], ['name']);
    handle_contact(req(['name' => "Mario\r\nBcc: x@y.it"] + VALID, ['ip' => '9.9.9.9']), deps($db));
    ok(!preg_match('/[\r\n]/', $db->rows[0]['name']), 'a capo nel nome');
});

test('admin: token corto -> 500, token sbagliato -> 401, blocco dopo 10 tentativi', function () {
    $db = new FakeDb();
    eq(handle_submissions(admin_req('GET'), deps($db, ['admin_token' => 'corto']))->status, 500);
    for ($i = 0; $i < 10; $i++) {
        eq(handle_submissions(admin_req('GET', ['token' => 'sbagliato']), deps($db, ['admin_token' => TOKEN]))->status, 401);
    }
    // anche col token giusto ora è bloccato
    eq(handle_submissions(admin_req('GET'), deps($db, ['admin_token' => TOKEN]))->status, 429);
});

test('admin: elenco, cambio stato, cancellazione', function () {
    $db = new FakeDb();
    $config = ['admin_token' => TOKEN];
    handle_contact(req(VALID), deps($db));
    $id = $db->rows[0]['id'];
    eq(handle_submissions(admin_req('GET'), deps($db, $config))->body['count'], 1);
    eq(handle_submissions(admin_req('GET', ['query' => ['status' => 'boh']]), deps($db, $config))->status, 400);
    eq(handle_submissions(admin_req('PATCH', ['body' => ['id' => $id, 'status' => 'risposta']]), deps($db, $config))->status, 200);
    eq($db->rows[0]['status'], 'risposta');
    eq(handle_submissions(admin_req('PATCH', ['body' => ['id' => $id, 'status' => 'boh']]), deps($db, $config))->status, 400);
    eq(handle_submissions(admin_req('DELETE', ['query' => ['id' => 'non-un-uuid']]), deps($db, $config))->status, 400);
    eq(handle_submissions(admin_req('DELETE', ['query' => ['id' => $id]]), deps($db, $config))->status, 200);
    eq(count($db->rows), 0);
    eq(handle_submissions(admin_req('DELETE', ['query' => ['id' => $id]]), deps($db, $config))->status, 404);
});

echo $failed ? "\n$failed test falliti\n" : "\nTutti i test sono passati\n";
exit($failed ? 1 : 0);
