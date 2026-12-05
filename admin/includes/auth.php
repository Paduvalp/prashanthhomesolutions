<?php
/**
 * Admin panel bootstrap: session, login check, CSRF protection and flash messages.
 * Every admin page includes this file first.
 */

define('ADMIN_AREA', true); // database errors are shown, not hidden (see db_read)
require_once __DIR__ . '/../../includes/site.php';

const ADMIN_IDLE_TIMEOUT = 2 * 60 * 60; // log out after 2 hours without activity
const LOGIN_MAX_FAILURES = 5;           // failed logins allowed per IP ...
const LOGIN_LOCK_SECONDS = 15 * 60;     // ... within this many seconds

// Show a plain message instead of a PHP error if something cannot be saved.
set_exception_handler(function (Throwable $ex) {
    error_log('admin: ' . $ex->getMessage());
    // Database messages can contain server details, so only show them in the log.
    $message = $ex instanceof PDOException
        ? 'The database could not be reached or returned an error. Please check that MySQL is running and that db-config.php is correct.'
        : $ex->getMessage();
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Something went wrong</title><body style="font-family:sans-serif;padding:24px;max-width:640px">'
        . '<h2>Sorry, that could not be completed.</h2><p>' . htmlspecialchars($message) . '</p>'
        . '<p>Nothing was changed. Please go back and try again; if it keeps happening, contact your website developer.</p>'
        . '<p><a href="index.php">Back to the dashboard</a></p>';
});

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('phs_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

/* ----------------------------------------------------------- credentials */

/**
 * The admin login. A password changed in the admin panel (admin_users table)
 * wins over the initial one in admin-config.php.
 */
function admin_credentials(): ?array
{
    $saved = db()->query('SELECT username, password_hash FROM admin_users ORDER BY id LIMIT 1')->fetch();
    if ($saved) {
        return $saved;
    }
    $file = __DIR__ . '/../../admin-config.php';
    if (is_file($file)) {
        $config = require $file;
        if (is_array($config) && isset($config['username']) && (isset($config['password_hash']) || isset($config['password']))) {
            return $config;
        }
    }
    return null;
}

/** Replace the admin login with a new username and password. */
function save_admin_credentials(string $username, string $password): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM admin_users');
        $pdo->prepare('INSERT INTO admin_users (username, password_hash, updated_at) VALUES (?, ?, ?)')
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function admin_password_matches(array $credentials, string $password): bool
{
    if (isset($credentials['password_hash'])) {
        return password_verify($password, $credentials['password_hash']);
    }
    return hash_equals((string) $credentials['password'], $password);
}

/* ----------------------------------------------------------- login state */

function is_logged_in(): bool
{
    if (empty($_SESSION['admin'])) {
        return false;
    }
    if (time() - ($_SESSION['last_seen'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
        $_SESSION = [];
        return false;
    }
    $_SESSION['last_seen'] = time();
    return true;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function log_in(string $username): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = $username;
    $_SESSION['last_seen'] = time();
}

function log_out(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $params['path'], '', $params['secure'], $params['httponly']);
    session_destroy();
}

/* -------------------------------------------------- failed login limiting */

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/** Seconds until this IP may try again, or 0 if it is not locked out. */
function login_locked_for(): int
{
    $entry = db_query('SELECT failures, first_at FROM login_attempts WHERE ip = ?', [client_ip()])->fetch();
    if (!$entry || $entry['failures'] < LOGIN_MAX_FAILURES) {
        return 0;
    }
    return max(0, $entry['first_at'] + LOGIN_LOCK_SECONDS - time());
}

function record_login_failure(): void
{
    $now = time();
    db_query('DELETE FROM login_attempts WHERE first_at <= ?', [$now - LOGIN_LOCK_SECONDS]); // forget old entries
    db_query('INSERT INTO login_attempts (ip, failures, first_at) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE failures = failures + 1',
        [client_ip(), $now]);
}

function clear_login_failures(): void
{
    db_query('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
}

/* -------------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request unless it is a POST carrying this session's CSRF token. */
function csrf_check(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    // A POST bigger than post_max_size arrives with $_POST and $_FILES empty.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'The upload was too large for the server (limit ' . ini_get('post_max_size') . '). Try fewer or smaller photos.');
        redirect($_SERVER['REQUEST_URI']);
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Your session has expired. Please go back, reload the page and try again.');
    }
}

/* ---------------------------------------------------------------- helpers */

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Read one text field from the POST body. */
function post(string $name): string
{
    $value = $_POST[$name] ?? '';
    // mb_scrub replaces any invalid UTF-8 bytes, which could not be saved as JSON.
    return is_string($value) ? trim(mb_scrub($value, 'UTF-8')) : '';
}

/* ---------------------------------------------------------- image uploads */

const MAX_IMAGE_BYTES = 8 * 1024 * 1024;

/** $_FILES[$field] as a list of files, whether the input was single or multiple. */
function uploaded_files(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !isset($f['name'])) {
        return [];
    }
    if (!is_array($f['name'])) {
        return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
    }
    $files = [];
    foreach (array_keys($f['name']) as $i) {
        if ($f['error'][$i] !== UPLOAD_ERR_NO_FILE) {
            $files[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
    }
    return $files;
}

/**
 * Check an uploaded image and save it in uploads/$folder.
 * Returns its path for the website (e.g. "uploads/gallery/x.jpg").
 * Throws RuntimeException with a message that completes "<file name> ...".
 */
function save_uploaded_image(array $file, string $folder): string
{
    $errors = [
        UPLOAD_ERR_INI_SIZE  => 'is larger than the server allows (' . ini_get('upload_max_filesize') . ')',
        UPLOAD_ERR_FORM_SIZE => 'is too large',
        UPLOAD_ERR_PARTIAL   => 'was only partly uploaded',
    ];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException($errors[$file['error']] ?? 'could not be uploaded');
    }
    if ($file['size'] > MAX_IMAGE_BYTES) {
        throw new RuntimeException('is larger than 8 MB');
    }
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('is not a JPG, PNG or WebP image');
    }

    if (!is_file(UPLOAD_ROOT . '/.htaccess')) {
        if (!is_dir(UPLOAD_ROOT)) {
            mkdir(UPLOAD_ROOT, 0755, true);
        }
        // Only images live here: never run scripts from this folder or below.
        file_put_contents(UPLOAD_ROOT . '/.htaccess', "<FilesMatch \"\.(?i:php\d?|phtml|phar|pl|py|cgi|sh)$\">\nRequire all denied\n</FilesMatch>\nOptions -Indexes -ExecCGI\n");
    }
    $dir = UPLOAD_ROOT . '/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('could not be saved on the server');
    }
    return 'uploads/' . $folder . '/' . $name;
}

/**
 * Delete an image file, but only one uploaded through the admin panel
 * (under uploads/) and no longer used anywhere in $stillUsed.
 */
function delete_uploaded_image(string $path, array $stillUsed = []): void
{
    if ($path === '' || !preg_match('#^uploads/([a-z]+)/([A-Za-z0-9._-]+)$#', $path, $m) || in_array($path, $stillUsed, true)) {
        return;
    }
    $file = UPLOAD_ROOT . '/' . $m[1] . '/' . $m[2];
    if (is_file($file)) {
        unlink($file);
    }
}
