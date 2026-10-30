<?php
/* ============ Avvio comune degli endpoint ============
   Carica configurazione, logica e database, trasforma la richiesta HTTP
   in un array per core.php e invia la risposta JSON.
*/
declare(strict_types=1);

namespace SitePloy;

ini_set('display_errors', '0');   // mai mostrare errori PHP al visitatore (finiscono nel log)

require __DIR__ . '/core.php';
require __DIR__ . '/db.php';

function load_config(): array
{
    $file = __DIR__ . '/config.php';
    if (!is_file($file)) {
        throw new \RuntimeException('Manca server/config.php: copia config.example.php e compilalo');
    }
    $config = require $file;
    if (!is_array($config)) {
        throw new \RuntimeException('server/config.php deve restituire un array');
    }
    return $config;
}

/** Chiamata HTTP in uscita (Turnstile, Resend, n8n) con timeout di 5 secondi. */
function http_request(string $method, string $url, array $headers, string $body): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 5,
    ]);
    $out = curl_exec($ch);
    if ($out === false) {
        throw new \RuntimeException('HTTP ' . $url . ': ' . curl_error($ch));
    }
    return ['status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'body' => (string) $out];
}

function build_request(array $config): array
{
    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (str_starts_with($key, 'HTTP_')) {
            $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = (string) $value;
        }
    }
    foreach (['CONTENT_TYPE' => 'content-type', 'CONTENT_LENGTH' => 'content-length'] as $key => $name) {
        if (isset($_SERVER[$key])) {
            $headers[$name] = (string) $_SERVER[$key];
        }
    }
    // Alcuni server passano l'header Authorization solo così (vedi .htaccess)
    if (!isset($headers['authorization']) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $headers['authorization'] = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }

    // Legge al massimo un byte oltre il limite: basta per capire che il body è troppo grande.
    $in = fopen('php://input', 'rb');
    $body = $in ? (string) stream_get_contents($in, MAX_BODY_BYTES + 1) : '';

    // IP del visitatore: REMOTE_ADDR, a meno che config.php indichi un header di un proxy fidato
    // (es. HTTP_CF_CONNECTING_IP se il sito passa da Cloudflare).
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ipHeader = $config['ip_header'] ?? '';
    if ($ipHeader !== '' && !empty($_SERVER[$ipHeader])) {
        $ip = trim(explode(',', (string) $_SERVER[$ipHeader])[0]);
    }

    return [
        'method'  => strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        'headers' => $headers,
        'body'    => $body,
        'ip'      => $ip,
        'query'   => $_GET,
    ];
}

function send(Response $res): void
{
    http_response_code($res->status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    foreach ($res->headers as $name => $value) {
        header("$name: $value");
    }
    echo json_encode($res->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Esegue un handler di core.php con le dipendenze reali. */
function run(callable $handler): void
{
    try {
        $config = load_config();
        $deps = [
            'config' => $config,
            'db'     => new MysqlDb($config['db'] ?? []),
            'http'   => __NAMESPACE__ . '\http_request',
        ];
        send($handler(build_request($config), $deps));
    } catch (\Throwable $err) {
        error_log('Errore API: ' . $err->getMessage());
        send(json(['error' => 'server_error'], 500));
    }
}
