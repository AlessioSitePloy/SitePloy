# SitePloy — sito web

Sito in HTML, CSS e JavaScript (italiano/inglese) pubblicato su **Hostinger**, con un modulo di contatto in **PHP** che salva le richieste in un database **MySQL**.

## Struttura

```
siteploy/
├── public/                    ← il sito: va dentro public_html
│   ├── index.html · chi-sono.html · servizi.html · contatti.html · lancio.html
│   ├── .htaccess              HTTPS, URL senza .html, pagina "in arrivo", header di sicurezza (CSP, HSTS, …)
│   ├── api/
│   │   ├── contact.php        POST   /api/contact
│   │   └── submissions.php    GET/PATCH/DELETE /api/submissions (solo admin)
│   └── assets/
│       ├── css/style.css
│       ├── js/i18n.js         TUTTI i testi IT/EN
│       ├── js/main.js         menu, animazioni, invio modulo
│       └── js/analytics.js    Google Analytics (file esterno per la CSP)
│
├── server/                    ← la logica PHP: va FUORI da public_html
│   ├── core.php               validazione, anti-spam, rate limit, captcha, admin, notifiche
│   ├── db.php                 query MySQL
│   ├── bootstrap.php          collega gli endpoint alla logica
│   ├── config.example.php     modello della configurazione (config.php contiene le chiavi)
│   └── schema.sql             tabelle del database
│
└── tests/core_test.php        test del backend (php tests/core_test.php)
```

> ⚠️ Dentro `public/api/` metti solo gli endpoint: ogni file `.php` lì dentro è raggiungibile dal browser. La logica va in `server/`.

## Sicurezza in breve

| Protezione | Dove |
|---|---|
| Captcha invisibile Cloudflare Turnstile | `contatti.html` + verifica in `server/core.php` |
| Rate limit: 5 invii/ora per IP sul modulo, 10 token errati/ora sull'admin | tabella `tentativi` |
| IP mai salvati in chiaro (solo hash HMAC, cancellati dopo 1 giorno) | `server/core.php`, `server/db.php` |
| Solo richieste da siteploy.com (controllo `Origin`), solo JSON, max 20 KB | `server/core.php` |
| Token admin di almeno 32 caratteri, confronto a tempo costante | `server/core.php` |
| Campo trappola anti-bot + pulizia caratteri di controllo | `server/core.php` |
| Query preparate (niente SQL injection) + vincoli `CHECK` nel database | `server/db.php`, `server/schema.sql` |
| Chiavi segrete e codice fuori dalla cartella pubblica | `server/` |
| CSP, HSTS, X-Frame-Options, Permissions-Policy, … | `public/.htaccess` |
| Prova del consenso GDPR (`consent_at`, `privacy_version`) | `server/schema.sql` |

---

## Messa online su Hostinger (una volta sola)

Serve un piano Hostinger con **PHP 8.1 o più recente** (hPanel → *Avanzate → Configurazione PHP*).

### 1. Database MySQL
1. hPanel → *Database → Gestione database MySQL* → crea un database e un utente (annota nome, utente e password).
2. Apri **phpMyAdmin** sul nuovo database → scheda *Importa* → carica `server/schema.sql`.

### 2. Configurazione
1. Copia `server/config.example.php` come `server/config.php`.
2. Compila i valori:

| Chiave | Obbligatoria | Valore |
|---|---|---|
| `db` | sì | nome, utente e password del database (host `localhost`) |
| `admin_token` | sì | casuale, **almeno 32 caratteri** |
| `ip_hash_secret` | sì | casuale |
| `turnstile_secret` | sì | Secret Key di Turnstile (vuota = captcha disattivato) |
| `resend_api_key` | per le email | API key di resend.com |
| `notify_email` | per le email | `alessio@siteploy.com` |
| `notify_from` | per le email | es. `SitePloy <notifiche@siteploy.com>` (dominio verificato su Resend) |
| `n8n_webhook_url` | facoltativa | webhook n8n che riceve ogni nuova richiesta |
| `n8n_webhook_secret` | facoltativa | inviato nell'header `X-Webhook-Secret` |
| `allowed_origins` | già pronta | `https://siteploy.com`, `https://www.siteploy.com` |

Per generare valori casuali: `php -r "echo bin2hex(random_bytes(32));"` oppure un generatore di password (64 caratteri).

`config.php` non va su GitHub (è in `.gitignore`).

### 3. Caricare i file
Con il *File Manager* di hPanel (o FTP), nella cartella del dominio:

```
domains/siteploy.com/
├── public_html/      ← il CONTENUTO di public/ (compreso il file nascosto .htaccess)
└── server/           ← la cartella server/ con il tuo config.php
```

`server/` deve stare **accanto** a `public_html`, non dentro: gli endpoint la cercano in `../../server`.

### 4. Captcha Cloudflare Turnstile (gratis)
1. dash.cloudflare.com → *Turnstile → Add widget*, dominio `siteploy.com`, modalità **Managed** (il widget è impostato su `interaction-only`: invisibile per quasi tutti i visitatori, compare solo per quelli sospetti).
2. Copia la **Site Key** in `public/contatti.html` al posto di `1x00000000000000000000AA` (è una chiave di test che passa sempre).
3. Copia la **Secret Key** in `turnstile_secret` dentro `config.php`.

### 5. Email con Resend
Crea l'account, *Domains → Add domain* `siteploy.com` e aggiungi su Hostinger (*Domini → DNS*) i record che ti indica. Non toccano i record MX esistenti, quindi la posta di `alessio@siteploy.com` continua a funzionare.

### 6. HTTPS
hPanel → *Sicurezza → SSL*: attiva il certificato gratuito. Il `.htaccess` porta già tutto su HTTPS.

### 7. Lancio del sito
Finché c'è la pagina "in arrivo", ogni pagina rimanda a `/lancio`. Al lancio cancella in `public/.htaccess` le due righe sotto il commento *Pagina "in arrivo"*.

---

## Test
```bash
php tests/core_test.php      # test del backend, non serve il database
```

## Gestire le richieste (PowerShell)
```powershell
$h = @{ Authorization = "Bearer IL_TUO_ADMIN_TOKEN" }

# elenco (filtri facoltativi: ?status=nuova&limit=50)
Invoke-RestMethod https://siteploy.com/api/submissions -Headers $h

# cambia stato: nuova | risposta | chiusa | spam
Invoke-RestMethod https://siteploy.com/api/submissions -Method Patch -Headers $h `
  -ContentType "application/json" -Body '{"id":"ID-RICHIESTA","status":"risposta"}'

# cancella (richiesta di cancellazione GDPR)
Invoke-RestMethod "https://siteploy.com/api/submissions?id=ID-RICHIESTA" -Method Delete -Headers $h
```
Dopo 10 token sbagliati in un'ora l'IP viene bloccato per un'ora. Le richieste si vedono anche da phpMyAdmin (tabella `richieste`).

## Modificare i testi
Ogni testo ha `data-i18n="chiave"`: la versione che conta è in `assets/js/i18n.js` (sia `it` che `en`).

## Se aggiungi script o servizi esterni
La Content-Security-Policy in `public/.htaccess` blocca tutto ciò che non è esplicitamente permesso (niente `<script>` inline). Se aggiungi un servizio esterno (es. un banner cookie) aggiungi il suo dominio alla CSP, altrimenti non verrà caricato.

## Privacy policy
Quando aggiorni la privacy policy, cambia `PRIVACY_VERSION` in `server/core.php`: viene salvata con ogni consenso.

## Da completare
- Foto in `chi-sono.html` (commento `FOTO`) e certificati (commento `CERTIFICATI`).
- Pagine privacy e cookie policy + consenso per Google Analytics.
