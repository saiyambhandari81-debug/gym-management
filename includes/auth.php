<?php
declare(strict_types=1);

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id' => (int) $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['user_role'] ?? 'user',
    ];
}

function loginRedirectPath(): string
{
    $sn = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#/(admin|user)/#', $sn)) {
        return '../login.php';
    }
    return 'login.php';
}

function requireLogin(): void
{
    if (!currentUser()) {
        header('Location: ' . loginRedirectPath());
        exit;
    }
}

function requireAdmin(): void
{
    requireLogin();
    if (currentUser()['role'] !== 'admin') {
        http_response_code(403);
        echo '<h1>Forbidden</h1><p>Admins only.</p>';
        exit;
    }
}

function requireMember(): void
{
    requireLogin();
    if (currentUser()['role'] !== 'user') {
        header('Location: ../admin/index.php');
        exit;
    }
}

function loginUser(PDO $pdo, string $email, string $password): bool
{
    $st = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $row = $st->fetch();
    if (!$row || !password_verify($password, $row['password'])) {
        return false;
    }
    $_SESSION['user_id'] = (int) $row['id'];
    $_SESSION['user_name'] = $row['name'];
    $_SESSION['user_email'] = $row['email'];
    $_SESSION['user_role'] = $row['role'];
    return true;
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
