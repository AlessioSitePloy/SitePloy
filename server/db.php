<?php
/* ============ Database: MySQL / MariaDB su Hostinger ============
   I dati di accesso arrivano da config.php (sezione 'db').
   Le tabelle si creano importando schema.sql da phpMyAdmin (vedi README).
   Tutte le date sono in UTC.
*/
declare(strict_types=1);

namespace SitePloy;

use PDO;

final class MysqlDb implements Db
{
    private ?PDO $pdo = null;

    public function __construct(private readonly array $cfg) {}

    private function pdo(): PDO
    {
        if ($this->pdo === null) {
            if (empty($this->cfg['name']) || empty($this->cfg['user'])) {
                throw new \RuntimeException('Database non configurato in config.php');
            }
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->cfg['host'] ?? 'localhost',
                (int) ($this->cfg['port'] ?? 3306),
                $this->cfg['name']
            );
            $this->pdo = new PDO($dsn, $this->cfg['user'], $this->cfg['pass'] ?? '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $this->pdo->exec("SET time_zone = '+00:00'");
        }
        return $this->pdo;
    }

    // "2026-10-30T12:00:00Z" -> "2026-10-30 12:00:00"
    private static function toMysql(string $iso): string
    {
        return str_replace(['T', 'Z'], [' ', ''], $iso);
    }

    public function saveSubmission(array $e): void
    {
        $this->pdo()->prepare(
            'INSERT INTO richieste
               (id, created_at, name, email, company, service, message, lang, consent, consent_at, privacy_version)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $e['id'], self::toMysql($e['createdAt']), $e['name'], $e['email'],
            $e['company'] !== '' ? $e['company'] : null, $e['service'], $e['message'], $e['lang'],
            $e['consent'] ? 1 : 0, self::toMysql($e['consentAt']), $e['privacyVersion'],
        ]);
    }

    public function listSubmissions(?string $status, int $limit): array
    {
        $iso = "'%Y-%m-%dT%H:%i:%sZ'";
        $st = $this->pdo()->prepare(
            "SELECT id,
                    DATE_FORMAT(created_at, $iso) AS createdAt,
                    DATE_FORMAT(updated_at, $iso) AS updatedAt,
                    status, name, email, company, service, message, lang, consent,
                    DATE_FORMAT(consent_at, $iso) AS consentAt,
                    privacy_version AS privacyVersion
             FROM richieste
             WHERE (:status IS NULL OR status = :status2)
             ORDER BY created_at DESC
             LIMIT :limit"
        );
        $st->bindValue(':status', $status);
        $st->bindValue(':status2', $status);
        $st->bindValue(':limit', $limit, PDO::PARAM_INT);
        $st->execute();
        return array_map(static function (array $r): array {
            $r['consent'] = (bool) $r['consent'];
            return $r;
        }, $st->fetchAll());
    }

    public function updateStatus(string $id, string $status): bool
    {
        $st = $this->pdo()->prepare('UPDATE richieste SET status = ?, updated_at = UTC_TIMESTAMP(3) WHERE id = ?');
        $st->execute([$status, $id]);
        if ($st->rowCount() > 0) {
            return true;
        }
        // rowCount è 0 anche se lo stato era già quello: controlla se la riga esiste
        $check = $this->pdo()->prepare('SELECT 1 FROM richieste WHERE id = ?');
        $check->execute([$id]);
        return (bool) $check->fetchColumn();
    }

    public function deleteSubmission(string $id): bool
    {
        $st = $this->pdo()->prepare('DELETE FROM richieste WHERE id = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }

    public function hit(string $ipHash, string $kind, int $minutes): int
    {
        $this->pdo()->prepare('INSERT INTO tentativi (ip_hash, kind, created_at) VALUES (?, ?, UTC_TIMESTAMP())')
            ->execute([$ipHash, $kind]);
        // Pulizia occasionale dei tentativi vecchi (la tabella resta piccola).
        if (random_int(1, 10) === 1) {
            $this->pdo()->exec('DELETE FROM tentativi WHERE created_at < UTC_TIMESTAMP() - INTERVAL 1 DAY');
        }
        return $this->count($ipHash, $kind, $minutes);
    }

    public function count(string $ipHash, string $kind, int $minutes): int
    {
        $st = $this->pdo()->prepare(
            'SELECT COUNT(*) FROM tentativi
             WHERE ip_hash = ? AND kind = ? AND created_at > UTC_TIMESTAMP() - INTERVAL ? MINUTE'
        );
        $st->execute([$ipHash, $kind, $minutes]);
        return (int) $st->fetchColumn();
    }
}
