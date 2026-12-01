<?php
// [Dev D] Notifikasi - branch: feature/notification
require_once __DIR__ . '/../config/db.php';

function kirimNotifikasi(int $userId, string $pesan): int
{
    $st = db()->prepare('INSERT INTO notifications (user_id, pesan) VALUES (?, ?)');
    $st->execute([$userId, $pesan]);
    return (int) db()->lastInsertId();
}

function ambilNotifikasi(int $userId, bool $hanyaBelumDibaca = false, int $limit = 50): array
{
    $sql = 'SELECT * FROM notifications WHERE user_id = ?';
    if ($hanyaBelumDibaca) {
        $sql .= ' AND dibaca = 0';
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . max(1, $limit);

    $st = db()->prepare($sql);
    $st->execute([$userId]);
    return $st->fetchAll();
}

function jumlahBelumDibaca(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND dibaca = 0');
    $st->execute([$userId]);
    return (int) $st->fetchColumn();
}

/** Tandai satu notifikasi (atau semua jika $id null) sebagai dibaca. */
function tandaiDibaca(int $userId, ?int $id = null): void
{
    if ($id === null) {
        $st = db()->prepare('UPDATE notifications SET dibaca = 1 WHERE user_id = ?');
        $st->execute([$userId]);
    } else {
        $st = db()->prepare('UPDATE notifications SET dibaca = 1 WHERE user_id = ? AND id = ?');
        $st->execute([$userId, $id]);
    }
}
