-- Database MySQL / MariaDB (Hostinger). Si importa da phpMyAdmin (vedi README).
-- Lo script è idempotente: puoi rilanciarlo senza perdere dati. Date in UTC.

-- Richieste dal modulo contatti
CREATE TABLE IF NOT EXISTS richieste (
  id               CHAR(36)     NOT NULL PRIMARY KEY,
  created_at       DATETIME(3)  NOT NULL,
  updated_at       DATETIME(3)  NULL,
  status           VARCHAR(10)  NOT NULL DEFAULT 'nuova',
  name             VARCHAR(100) NOT NULL,
  email            VARCHAR(200) NOT NULL,
  company          VARCHAR(150) NULL,
  service          VARCHAR(20)  NOT NULL,
  message          TEXT         NOT NULL,
  lang             CHAR(2)      NOT NULL DEFAULT 'it',
  consent          TINYINT(1)   NOT NULL,
  consent_at       DATETIME(3)  NOT NULL,    -- prova del consenso (GDPR)
  privacy_version  VARCHAR(20)  NOT NULL,    -- versione della privacy policy accettata
  CONSTRAINT chk_richieste_status  CHECK (status IN ('nuova', 'risposta', 'chiusa', 'spam')),
  CONSTRAINT chk_richieste_service CHECK (service IN ('automazione', 'sito', 'webapp', 'altro')),
  CONSTRAINT chk_richieste_lang    CHECK (lang IN ('it', 'en')),
  CONSTRAINT chk_richieste_consent CHECK (consent = 1),
  CONSTRAINT chk_richieste_message CHECK (CHAR_LENGTH(message) <= 5000),
  INDEX idx_richieste_created (created_at),
  INDEX idx_richieste_status  (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tentativi per il rate limit (IP salvato solo come hash, righe cancellate dopo 1 giorno)
CREATE TABLE IF NOT EXISTS tentativi (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip_hash     CHAR(32)    NOT NULL,
  kind        VARCHAR(20) NOT NULL,
  created_at  DATETIME    NOT NULL,
  INDEX idx_tentativi_lookup (ip_hash, kind, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
