<?php
/**
 * MySQL connection, table setup and one-time import of the old JSON data.
 *
 * Connection details live in db-config.php (not in git; copy db-config.example.php).
 * The tables are created automatically the first time the site connects, so a
 * new server only needs an empty database and a user with access to it.
 */

const DB_SCHEMA_VERSION = '1';

/** The shared database connection. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $file = __DIR__ . '/../db-config.php';
    if (!is_file($file)) {
        throw new RuntimeException('Database is not set up: copy db-config.example.php to db-config.php and fill in the MySQL details.');
    }
    $c = require $file;

    $dsn = 'mysql:host=' . ($c['host'] ?? 'localhost')
        . ';port=' . ($c['port'] ?? 3306)
        . ';dbname=' . $c['database']
        . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $c['username'], $c['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    db_ensure_schema($pdo);
    return $pdo;
}

/** Run a query with parameters and return the statement. */
function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/* ------------------------------------------------------------ table setup */

function db_ensure_schema(PDO $pdo): void
{
    if (db_schema_version($pdo) === DB_SCHEMA_VERSION) {
        return;
    }
    // Only one request may install at a time (two visitors could arrive together).
    $pdo->query("SELECT GET_LOCK('phs_install', 30)");
    try {
        if (db_schema_version($pdo) !== DB_SCHEMA_VERSION) {
            db_create_tables($pdo);
            db_import_initial_data($pdo);
            $pdo->prepare("REPLACE INTO settings (name, value) VALUES ('_schema_version', ?)")->execute([DB_SCHEMA_VERSION]);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('phs_install')");
    }
}

function db_schema_version(PDO $pdo): ?string
{
    try {
        $v = $pdo->query("SELECT value FROM settings WHERE name = '_schema_version'")->fetchColumn();
        return $v === false ? null : (string) $v;
    } catch (PDOException $e) {
        return null; // tables not created yet
    }
}

function db_create_tables(PDO $pdo): void
{
    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $tables = [
        "CREATE TABLE IF NOT EXISTS settings (
            name  VARCHAR(50) NOT NULL PRIMARY KEY,
            value TEXT NOT NULL
        ) $options",

        "CREATE TABLE IF NOT EXISTS admin_users (
            id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username      VARCHAR(40) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            updated_at    DATETIME NOT NULL
        ) $options",

        "CREATE TABLE IF NOT EXISTS login_attempts (
            ip       VARCHAR(45) NOT NULL PRIMARY KEY,
            failures INT UNSIGNED NOT NULL,
            first_at INT UNSIGNED NOT NULL
        ) $options",

        "CREATE TABLE IF NOT EXISTS services (
            id          VARCHAR(24) NOT NULL PRIMARY KEY,
            sort_order  INT NOT NULL DEFAULT 0,
            icon        VARCHAR(16) NOT NULL DEFAULT '',
            title       VARCHAR(100) NOT NULL,
            description TEXT NOT NULL,
            points      TEXT NOT NULL COMMENT 'one bullet point per line',
            image       VARCHAR(255) NOT NULL DEFAULT '',
            KEY sort_order (sort_order)
        ) $options",

        "CREATE TABLE IF NOT EXISTS gallery (
            id         VARCHAR(24) NOT NULL PRIMARY KEY,
            sort_order INT NOT NULL DEFAULT 0,
            image      VARCHAR(255) NOT NULL,
            caption    VARCHAR(120) NOT NULL DEFAULT '',
            category   VARCHAR(20) NOT NULL,
            KEY sort_order (sort_order)
        ) $options",

        "CREATE TABLE IF NOT EXISTS reviews (
            id          VARCHAR(24) NOT NULL PRIMARY KEY,
            sort_order  INT NOT NULL DEFAULT 0,
            name        VARCHAR(80) NOT NULL,
            location    VARCHAR(80) NOT NULL DEFAULT '',
            rating      TINYINT UNSIGNED NOT NULL DEFAULT 5,
            review_text TEXT NOT NULL,
            photo       VARCHAR(255) NOT NULL DEFAULT '',
            visible     TINYINT(1) NOT NULL DEFAULT 1,
            review_date DATE NULL,
            KEY sort_order (sort_order)
        ) $options",

        "CREATE TABLE IF NOT EXISTS enquiries (
            id         VARCHAR(24) NOT NULL PRIMARY KEY,
            created_at DATETIME NOT NULL,
            name       VARCHAR(80) NOT NULL,
            phone      VARCHAR(20) NOT NULL,
            service    VARCHAR(100) NOT NULL,
            message    TEXT NOT NULL,
            source     VARCHAR(20) NOT NULL DEFAULT '',
            status     VARCHAR(20) NOT NULL DEFAULT 'new',
            note       TEXT NOT NULL,
            KEY created_at (created_at),
            KEY status (status)
        ) $options",
    ];
    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
}

/* ----------------------------------------------------------- data import */

/**
 * Fill the new tables: from the old data/*.json files if they exist (they are
 * then renamed *.json.imported as a backup), otherwise with the original site
 * content for services and gallery. Tables that already have rows are skipped.
 */
function db_import_initial_data(PDO $pdo): void
{
    $dir = __DIR__ . '/../data';
    $json = function (string $name) use ($dir) {
        $file = "$dir/$name.json";
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    };
    $isEmpty = fn(string $table) => (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() === 0;
    $imported = [];

    $pdo->beginTransaction();
    try {
        // settings
        if (($settings = $json('settings')) !== null && $isEmpty('settings')) {
            $stmt = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?)');
            foreach ($settings as $name => $value) {
                if (is_scalar($value)) {
                    $stmt->execute([$name, (string) $value]);
                }
            }
            $imported[] = 'settings';
        }

        // admin login
        if (($admin = $json('admin')) !== null && isset($admin['username'], $admin['password_hash']) && $isEmpty('admin_users')) {
            $pdo->prepare('INSERT INTO admin_users (username, password_hash, updated_at) VALUES (?, ?, ?)')
                ->execute([$admin['username'], $admin['password_hash'], date('Y-m-d H:i:s')]);
            $imported[] = 'admin';
        }

        // services
        if ($isEmpty('services')) {
            $services = $json('services');
            if ($services !== null) {
                $imported[] = 'services';
            }
            $stmt = $pdo->prepare('INSERT INTO services (id, sort_order, icon, title, description, points, image) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($services ?? default_services() as $i => $s) {
                $stmt->execute([$s['id'], $i, $s['icon'] ?? '', $s['title'], $s['description'] ?? '', implode("\n", $s['points'] ?? []), $s['image'] ?? '']);
            }
        }

        // gallery
        if ($isEmpty('gallery')) {
            $gallery = $json('gallery');
            if ($gallery !== null) {
                $imported[] = 'gallery';
            }
            $stmt = $pdo->prepare('INSERT INTO gallery (id, sort_order, image, caption, category) VALUES (?, ?, ?, ?, ?)');
            foreach ($gallery ?? default_gallery() as $i => $g) {
                $stmt->execute([$g['id'], $i, $g['image'], $g['caption'] ?? '', $g['category']]);
            }
        }

        // reviews
        if (($reviews = $json('reviews')) !== null && $isEmpty('reviews')) {
            $stmt = $pdo->prepare('INSERT INTO reviews (id, sort_order, name, location, rating, review_text, photo, visible, review_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($reviews as $i => $r) {
                $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $r['date'] ?? '') ? $r['date'] : null;
                $stmt->execute([$r['id'], $i, $r['name'], $r['location'] ?? '', (int) ($r['rating'] ?? 5), $r['text'] ?? '', $r['photo'] ?? '', empty($r['visible']) ? 0 : 1, $date]);
            }
            $imported[] = 'reviews';
        }

        // enquiries
        if (($enquiries = $json('enquiries')) !== null && $isEmpty('enquiries')) {
            $stmt = $pdo->prepare('INSERT INTO enquiries (id, created_at, name, phone, service, message, source, status, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($enquiries as $q) {
                $stmt->execute([$q['id'], date('Y-m-d H:i:s', strtotime($q['time'])), $q['name'], $q['phone'], $q['service'], $q['message'] ?? '', $q['source'] ?? '', $q['status'] ?? 'new', $q['note'] ?? '']);
            }
            $imported[] = 'enquiries';
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    // Keep the old files as a backup, but stop using them.
    foreach ($imported as $name) {
        @rename("$dir/$name.json", "$dir/$name.json.imported");
    }
}
