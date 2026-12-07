<?php
declare(strict_types=1);

/**
 * Accesso al database (PDO) con migrazione automatica dello schema.
 * Supporta SQLite e MySQL/MariaDB.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';

    public static function connect(array $cfg): PDO
    {
        if (self::$pdo) {
            return self::$pdo;
        }
        self::$driver = $cfg['driver'] === 'mysql' ? 'mysql' : 'sqlite';
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (self::$driver === 'mysql') {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $cfg['host'], (int)$cfg['port'], $cfg['name']);
            $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], $opts);
        } else {
            $path = $cfg['sqlite_path'];
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, $opts);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
        }
        self::$pdo = $pdo;
        self::migrate();
        return $pdo;
    }

    public static function pdo(): PDO
    {
        return self::$pdo;
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    /** Esegue una query e restituisce lo statement. */
    public static function q(string $sql, array $params = []): PDOStatement
    {
        $st = self::$pdo->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $r = self::q($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::q($sql, $params)->fetchAll();
    }

    public static function value(string $sql, array $params = [])
    {
        $r = self::q($sql, $params)->fetchColumn();
        return $r === false ? null : $r;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $table,
            implode(', ', $cols), implode(', ', array_fill(0, count($cols), '?')));
        self::q($sql, array_values($data));
        return (int)self::$pdo->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $params = []): void
    {
        $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
        self::q("UPDATE $table SET $set WHERE $where", array_merge(array_values($data), $params));
    }

    /** Espressione SQL: differenza in giorni tra due colonne datetime. */
    public static function daysBetween(string $from, string $to): string
    {
        return self::$driver === 'mysql'
            ? "TIMESTAMPDIFF(SECOND, $from, $to) / 86400.0"
            : "(julianday($to) - julianday($from))";
    }

    /** Elenco delle colonne di una tabella. */
    public static function columns(string $table): array
    {
        if (self::$driver === 'mysql') {
            return array_column(self::all("SHOW COLUMNS FROM $table"), 'Field');
        }
        return array_column(self::all("PRAGMA table_info($table)"), 'name');
    }

    private static function migrate(): void
    {
        $pk = self::$driver === 'mysql'
            ? 'INT AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $text = self::$driver === 'mysql' ? 'MEDIUMTEXT' : 'TEXT';
        $str = 'VARCHAR(255)';
        $engine = self::$driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

        $tables = [
            'settings' => "k VARCHAR(100) PRIMARY KEY, v $text",
            'users' => "id $pk, email $str NOT NULL UNIQUE, name $str NOT NULL,
                password_hash $str NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'citizen',
                verified_at DATETIME NULL, verify_token VARCHAR(64) NULL,
                reset_token VARCHAR(64) NULL, reset_expires DATETIME NULL,
                blocked INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL",
            'comuni' => "id $pk, name $str NOT NULL, provincia VARCHAR(10) NULL,
                email_segnalazioni $str NULL, pec $str NULL, email_foia $str NULL,
                url_trasparenza $str NULL, active INT NOT NULL DEFAULT 1",
            'categories' => "id $pk, name $str NOT NULL, icon VARCHAR(16) NULL,
                position INT NOT NULL DEFAULT 0, active INT NOT NULL DEFAULT 1",
            'reports' => "id $pk, user_id INT NOT NULL, comune_id INT NOT NULL, category_id INT NOT NULL,
                title $str NOT NULL, description $text NOT NULL,
                lat DOUBLE NULL, lng DOUBLE NULL, address $str NULL, photo $str NULL,
                status VARCHAR(20) NOT NULL, forwarded_at DATETIME NULL, answered_at DATETIME NULL,
                resolved_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL",
            'report_updates' => "id $pk, report_id INT NOT NULL, user_id INT NULL,
                status VARCHAR(20) NULL, note $text NULL, is_official INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL",
            'supports' => "entity VARCHAR(20) NOT NULL, entity_id INT NOT NULL, user_id INT NOT NULL,
                created_at DATETIME NOT NULL, PRIMARY KEY (entity, entity_id, user_id)",
            'proposals' => "id $pk, user_id INT NOT NULL, comune_id INT NOT NULL,
                title $str NOT NULL, summary $text NOT NULL, body $text NOT NULL,
                status VARCHAR(20) NOT NULL, threshold INT NOT NULL,
                delivered_at DATETIME NULL, response $text NULL, response_at DATETIME NULL,
                created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL",
            'comments' => "id $pk, entity VARCHAR(20) NOT NULL, entity_id INT NOT NULL,
                user_id INT NOT NULL, body $text NOT NULL, hidden INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL",
            'foia' => "id $pk, user_id INT NOT NULL, comune_id INT NULL, ente $str NOT NULL,
                subject $str NOT NULL, body $text NOT NULL, contact $str NULL,
                format VARCHAR(30) NULL, status VARCHAR(30) NOT NULL,
                sent_at DATE NULL, response_at DATE NULL, response_summary $text NULL,
                response_file $str NULL, is_public INT NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL",
            'foia_updates' => "id $pk, foia_id INT NOT NULL, status VARCHAR(30) NULL,
                note $text NULL, file $str NULL, created_at DATETIME NOT NULL",
            'flags' => "id $pk, entity VARCHAR(20) NOT NULL, entity_id INT NOT NULL,
                user_id INT NULL, reason $text NOT NULL, handled INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL",
        ];
        // Tabelle aggiunte nella versione 0.2
        $tables += [
            'arguments' => "id $pk, proposal_id INT NOT NULL, user_id INT NOT NULL,
                side VARCHAR(10) NOT NULL, body $text NOT NULL, hidden INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL",
            'argument_votes' => "argument_id INT NOT NULL, user_id INT NOT NULL,
                created_at DATETIME NOT NULL, PRIMARY KEY (argument_id, user_id)",
            'foia_batches' => "id $pk, user_id INT NOT NULL, subject $str NOT NULL, body $text NOT NULL,
                is_public INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL",
            'foia_messages' => "id $pk, foia_id INT NOT NULL, direction VARCHAR(5) NOT NULL,
                from_addr $str NULL, subject $str NULL, body $text NULL, attachments $text NULL,
                message_id $str NULL, hidden INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL",
        ];
        foreach ($tables as $name => $cols) {
            self::$pdo->exec("CREATE TABLE IF NOT EXISTS $name ($cols)$engine");
        }

        // Colonne aggiunte nella versione 0.2 (aggiornamento automatico delle installazioni esistenti)
        $columns = [
            'comuni' => [
                'statuto_rif' => "$str NULL",
                'petizione_firme' => 'INT NULL',
                'petizione_giorni' => 'INT NULL',
            ],
            'proposals' => [
                'kind' => "VARCHAR(20) NOT NULL DEFAULT 'proposta'",
                'deadline_at' => 'DATE NULL',
            ],
            'supports' => [
                'signed_name' => 'INT NOT NULL DEFAULT 0',
                'resident' => 'INT NOT NULL DEFAULT 0',
            ],
            'foia' => [
                'batch_id' => 'INT NULL',
                'via' => 'VARCHAR(20) NULL',
                'mail_token' => 'VARCHAR(32) NULL',
                'reminded' => 'INT NOT NULL DEFAULT 0',
            ],
        ];
        foreach ($columns as $table => $cols) {
            $have = self::columns($table);
            foreach ($cols as $col => $def) {
                if (!in_array($col, $have, true)) {
                    self::$pdo->exec("ALTER TABLE $table ADD COLUMN $col $def");
                }
            }
        }

        $indexes = [
            'idx_reports_status' => 'reports (status)',
            'idx_reports_comune' => 'reports (comune_id)',
            'idx_proposals_status' => 'proposals (status)',
            'idx_foia_status' => 'foia (status)',
            'idx_comments_entity' => 'comments (entity, entity_id)',
            'idx_arguments_proposal' => 'arguments (proposal_id)',
            'idx_foia_batch' => 'foia (batch_id)',
            'idx_foia_messages' => 'foia_messages (foia_id)',
        ];
        foreach ($indexes as $idx => $def) {
            try {
                self::$pdo->exec(self::$driver === 'mysql'
                    ? "CREATE INDEX $idx ON $def"
                    : "CREATE INDEX IF NOT EXISTS $idx ON $def");
            } catch (PDOException $e) {
                // indice già esistente (MySQL)
            }
        }

        if ((int)self::value('SELECT COUNT(*) FROM categories') === 0) {
            $cats = [
                ['Strade e marciapiedi', '🚧'], ['Illuminazione pubblica', '💡'],
                ['Rifiuti e pulizia', '🗑️'], ['Verde pubblico', '🌳'],
                ['Segnaletica e viabilità', '🚦'], ['Barriere architettoniche', '♿'],
                ['Acqua e fognature', '💧'], ['Arredo urbano e giochi', '🛝'],
                ['Animali', '🐾'], ['Altro', '📌'],
            ];
            foreach ($cats as $i => [$n, $ic]) {
                self::insert('categories', ['name' => $n, 'icon' => $ic, 'position' => $i]);
            }
        }
    }
}
