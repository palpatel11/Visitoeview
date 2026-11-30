<?php
/** Authentication helpers: admin (back-office) and user (visitor role). */

/* ================= ADMIN ================= */
function admin_logged_in(): bool { return !empty($_SESSION['admin_id']); }

function require_admin(bool $allowForcedChange = false): void {
    if (!admin_logged_in()) redirect('admin/login.php');
    if (!$allowForcedChange && !empty($_SESSION['must_change'])) redirect('admin/change-password.php');
}

function login_locked(string $scope = 'admin'): bool {
    $st = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND scope = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)");
    $st->execute([client_ip(), $scope]);
    return (int)$st->fetchColumn() >= 5;
}
function log_failed_login(string $username, string $scope): void {
    db()->prepare('INSERT INTO login_attempts (ip_address, username, scope) VALUES (?, ?, ?)')->execute([client_ip(), substr($username, 0, 50), $scope]);
}

function attempt_login(string $username, string $password): bool {
    if (login_locked('admin')) return false;
    $st = db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    $a = $st->fetch();
    if ($a && password_verify($password, $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']   = (int)$a['id'];
        $_SESSION['admin_user'] = $a['username'];
        $_SESSION['must_change'] = (int)$a['must_change_password'] === 1;
        db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$a['id']]);
        db()->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND scope = 'admin'")->execute([client_ip()]);
        return true;
    }
    log_failed_login($username, 'admin');
    return false;
}

function admin_logout(): void {
    unset($_SESSION['admin_id'], $_SESSION['admin_user'], $_SESSION['must_change']);
    session_regenerate_id(true);
}

/* ================= VISITOR (user role) ================= */
function user_logged_in(): bool { return !empty($_SESSION['user_id']); }

function require_user(): void {
    if (!user_logged_in()) { flash('warning', 'Please login to continue.'); redirect('user/login.php'); }
    // make sure account still exists and is active
    $st = db()->prepare('SELECT is_active FROM users WHERE id = ?'); $st->execute([$_SESSION['user_id']]);
    $a = $st->fetchColumn();
    if ($a === false || (int)$a !== 1) { user_logout(); flash('error', 'Your account is not available.'); redirect('user/login.php'); }
}

function current_user(): ?array {
    if (!user_logged_in()) return null;
    $st = db()->prepare('SELECT id, full_name, email, avatar, role FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    return $st->fetch() ?: null;
}

function user_start_session(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id'];
    $_SESSION['user_name'] = $u['full_name'];
}

/** Returns null on success or an error string. */
function attempt_user_login(string $email, string $password): ?string {
    if (login_locked('user')) return 'Too many failed attempts. Try again in 15 minutes.';
    $st = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1'); $st->execute([$email]);
    $u = $st->fetch();
    if ($u && password_verify($password, $u['password_hash'])) {
        if (!(int)$u['is_active']) return 'This account has been disabled. Please contact the site owner.';
        user_start_session($u);
        db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$u['id']]);
        db()->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND scope = 'user'")->execute([client_ip()]);
        return null;
    }
    log_failed_login($email, 'user');
    return 'Invalid email or password.';
}

function user_logout(): void {
    unset($_SESSION['user_id'], $_SESSION['user_name']);
    session_regenerate_id(true);
}

/** Remove a user's uploaded files (call before deleting the user row). */
function delete_user_files(int $uid): void {
    $st = db()->prepare('SELECT image FROM visitor_photos WHERE user_id = ?'); $st->execute([$uid]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $img) delete_upload($img);
    $a = db()->prepare('SELECT avatar FROM users WHERE id = ?'); $a->execute([$uid]);
    delete_upload($a->fetchColumn() ?: null);
}
