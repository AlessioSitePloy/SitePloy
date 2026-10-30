<?php
/* ============ Configurazione del backend ============
   1. Copia questo file come  config.php  nella stessa cartella.
   2. Compila i valori. config.php contiene le chiavi segrete:
      non va su GitHub (è in .gitignore) e non va dentro public_html.
   Per generare valori casuali:  php -r "echo bin2hex(random_bytes(32));"
*/
return [
    // hPanel → Database → Gestione database MySQL
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'u000000000_siteploy',
        'user' => 'u000000000_siteploy',
        'pass' => '',
    ],

    // Token per /api/submissions: casuale, almeno 32 caratteri
    'admin_token' => '',

    // Chiave per l'hash degli IP (rate limit): casuale
    'ip_hash_secret' => '',

    // Secret Key di Cloudflare Turnstile (vuota = captcha disattivato)
    'turnstile_secret' => '',

    // Email di notifica con Resend (vuote = nessuna email)
    'resend_api_key' => '',
    'notify_email'   => 'alessio@siteploy.com',
    'notify_from'    => 'SitePloy <notifiche@siteploy.com>',

    // Webhook n8n che riceve ogni nuova richiesta (facoltativo)
    'n8n_webhook_url'    => '',
    'n8n_webhook_secret' => '',   // inviato nell'header X-Webhook-Secret

    // Siti da cui il modulo può essere inviato (controllo Origin)
    'allowed_origins' => ['https://siteploy.com', 'https://www.siteploy.com'],

    // true solo in locale: accetta anche http://localhost
    'dev' => false,

    // Lascia vuoto su Hostinger. Se metti il sito dietro Cloudflare usa 'HTTP_CF_CONNECTING_IP'.
    'ip_header' => '',
];
