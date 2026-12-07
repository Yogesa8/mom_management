<?php
/*
 * Who is logged in and what they are allowed to do.
 * index.php and every file in /api load this first, and it loads everything else.
 */
defined('APP') or exit;

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/calculations.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../api/data.php';


/* ---------- Session ---------- */

function start_app_session(): void
{
    ini_set('session.gc_maxlifetime', '43200');   // stay logged in for 12 hours
    session_name('momos_session');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => is_https(),
        'use_strict_mode' => true,
    ]);
    header('Cache-Control: no-store');

    // The session is over but this device is still logged in: start a new session
    $token = $_COOKIE['momos_remember'] ?? '';
    if (empty($_SESSION['user_id']) && is_string($token) && $token !== '' && $user = get_user_by_token($token)) {
        log_in($user, $token);
    }
}

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

// The CSRF token is made from the device's token, so a page that is already open can still save in a new session
function log_in(array $user, string $token): void
{
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $user['id'], 'pin_fingerprint' => hash('sha256', $user['pin_hash']), 'csrf' => hash('sha256', "csrf $token")];
}

// Keeps the token in the phone. An empty token removes it.
function set_remember_cookie(string $token): void
{
    setcookie('momos_remember', $token, [
        'expires'  => $token === '' ? 1 : time() + REMEMBER_DAYS * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ]);
}


/* ---------- Logged-in user ---------- */

// The user is read from the database on every page, so a deactivated user is out at once
function get_logged_in_user(): ?array
{
    static $users = [];
    $id = $_SESSION['user_id'] ?? 0;
    if (!$id) {
        return null;
    }
    if (!array_key_exists($id, $users)) {
        $user = get_active_user($id);
        $fingerprint = $user ? hash('sha256', $user['pin_hash']) : '';
        if (!$user || !hash_equals($fingerprint, $_SESSION['pin_fingerprint'] ?? '')) {
            unset($_SESSION['user_id'], $_SESSION['pin_fingerprint'], $_SESSION['rehdi_id']);
            $user = null;
        }
        if ($user) unset($user['pin_hash']);
        $users[$id] = $user;
    }
    return $users[$id];
}

function is_owner(): bool
{
    return (get_logged_in_user()['role'] ?? '') === 'owner';
}

// Owner sees the rehdi chosen in the header. Worker always sees their own.
function get_current_rehdi(): array
{
    $rehdis = array_column(get_rehdis(), null, 'id');
    $active = array_filter($rehdis, fn($rehdi) => $rehdi['is_active']) ?: $rehdis;
    $id     = is_owner() ? ($_SESSION['rehdi_id'] ?? 0) : get_logged_in_user()['rehdi_id'];
    return $rehdis[$id] ?? reset($active);
}

// Owner can edit any day. Worker can edit today, and the oldest unclosed day, until they are closed.
function can_edit_day(string $date): bool
{
    if (is_owner()) {
        return true;
    }
    if (get_closing($date)) {
        return false;
    }
    return $date === get_today() || $date === (get_unclosed_days()[0]['date'] ?? null);
}


/* ---------- Checks for every /api file ---------- */

// $role: 'guest' (login only), 'all' or 'owner'. Stops with a JSON error when something is wrong.
function api_start(string $role = 'all'): void
{
    set_exception_handler(function (Throwable $error) {
        error_log('API failure: ' . get_class($error) . ', code ' . $error->getCode());
        json_response(false, 'Kuch galat ho gaya. Dobara try karo.', [], 500);
    });

    start_app_session();
    // Login first: when the session is over, the app must open the login page
    $user = $role === 'guest' ? null : get_logged_in_user();
    if ($role !== 'guest' && !$user) {
        json_response(false, 'Pehle login karo', [], 401);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(false, 'Sirf POST chalega', [], 405);
    }
    if (!csrf_is_valid()) {
        json_response(false, 'Page purana ho gaya. Refresh karke dobara try karo.', [], 403);
    }
    if ($role === 'owner' && !is_owner()) {
        json_response(false, 'Yeh sirf owner kar sakta hai', [], 403);
    }
    if (($user['role'] ?? '') === 'worker' && array_key_exists('rehdi_id', $_POST)
        && post_text('rehdi_id') !== (string) $user['rehdi_id']) {
        json_response(false, 'Yeh tumhari rehdi nahi hai', [], 403);
    }
    // An owner's entry goes to the rehdi that the page was showing, even if another tab switched since
    if (is_owner() && post_text('page_rehdi') !== '') {
        $_SESSION['rehdi_id'] = (int) post_text('page_rehdi');
    }
}

// Text from the form. Anything that is not plain text becomes ''.
function post_text(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}
