<?php
/* Login and logout */
define('APP', true);
require __DIR__ . '/../includes/auth.php';

$action = $_POST['action'] ?? '';
api_start($action === 'login' ? 'guest' : 'all');

if ($action === 'login') {
    [$user, $message] = check_login(post_text('mobile'), post_text('pin'));
    if (!$user) {
        json_response(false, $message);
    }
    log_in($user, $user['token']);
    set_remember_cookie($user['token']);
    json_response(true, 'Login ho gaya');
}

if ($action === 'logout') {
    db_run('DELETE FROM user_tokens WHERE token_hash = ?', [hash('sha256', (string) ($_COOKIE['momos_remember'] ?? ''))]);
    set_remember_cookie('');
    $_SESSION = [];
    session_regenerate_id(true);
    json_response(true, 'Logout ho gaya');
}

json_response(false, 'Galat action', [], 400);


// Returns [user, ''] when the PIN is right, or [null, message].
function check_login(string $mobile, string $pin): array
{
    global $conn;
    if (!preg_match('/^[0-9]{10}$/', $mobile) || !preg_match('/^[0-9]{4}$/', $pin)) {
        return [null, 'Mobile 10 number aur PIN 4 number ka hona chahiye'];
    }

    // FOR UPDATE: many guesses sent at the same moment are checked one by one, so the lock cannot be skipped
    $conn->begin_transaction();
    $user = db_rows('SELECT id, pin_hash, is_active, failed_attempts, locked_until, locked_until > NOW() AS is_locked
                     FROM users WHERE mobile = ? FOR UPDATE', [$mobile])[0] ?? null;

    if (!$user) {
        $result = [null, 'Mobile ya PIN galat hai'];
    } elseif ($user['is_locked']) {
        $result = [null, lock_message($user['locked_until'])];
    } elseif (!password_verify($pin, $user['pin_hash'])) {
        $result = [null, count_wrong_pin($user)];
    } elseif (!$user['is_active']) {
        $result = [null, 'Account band hai. Owner se baat karo.'];
    } else {
        db_run('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$user['id']]);
        $result = [$user + ['token' => remember_device($user['id'])], ''];
    }
    $conn->commit();
    return $result;
}

// Keeps this device logged in. Only the hash is stored, so the database alone cannot log anyone in.
function remember_device(int $userId): string
{
    $token = bin2hex(random_bytes(32));
    db_run('DELETE FROM user_tokens WHERE expires_at < NOW()');
    db_run('INSERT INTO user_tokens (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? DAY)',
        [$userId, hash('sha256', $token), REMEMBER_DAYS]);
    return $token;
}

// Adds one wrong try. The 5th one locks the login for 15 minutes.
function count_wrong_pin(array $user): string
{
    // An old lock that is over gives fresh tries
    $attempts = ($user['locked_until'] ? 0 : $user['failed_attempts']) + 1;
    if ($attempts >= LOCK_AFTER_ATTEMPTS) {
        $until = date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60);
        db_run('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?', [$attempts, $until, $user['id']]);
        return lock_message($until);
    }
    db_run('UPDATE users SET failed_attempts = ?, locked_until = NULL WHERE id = ?', [$attempts, $user['id']]);
    return 'Galat PIN, ' . (LOCK_AFTER_ATTEMPTS - $attempts) . ' try bache hain';
}

function lock_message(string $until): string
{
    $minutes = max(1, (int) ceil((strtotime($until) - time()) / 60));
    return "$minutes minute ke liye lock hai, " . time_small($until) . ' pe dobara try karo';
}
