<?php
// [Dev A] Login  - branch: feature/login
require_once __DIR__ . '/../config/db.php';

function mulaiSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/** Cek username & password. True jika berhasil dan session dimulai. */
function login(string $username, string $password): bool
{
    mulaiSession();
    $st = db()->prepare('SELECT id, username, password_hash, nama FROM users WHERE username = ?');
    $st->execute([trim($username)]);
    $user = $st->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);   // cegah session fixation
    $_SESSION['user'] = [
        'id'       => (int) $user['id'],
        'username' => $user['username'],
        'nama'     => $user['nama'],
    ];
    return true;
}

function logout(): void
{
    mulaiSession();
    $_SESSION = [];
    session_destroy();
}

function userSaatIni(): ?array
{
    mulaiSession();
    return $_SESSION['user'] ?? null;
}

/** Pakai di awal halaman yang wajib login. */
function wajibLogin(): array
{
    $user = userSaatIni();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

// --- CSRF sederhana untuk semua form ---
function csrfToken(): string
{
    mulaiSession();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfValid(?string $token): bool
{
    mulaiSession();
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}
