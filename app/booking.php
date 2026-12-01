<?php
// [Dev B] Form peminjaman - branch: feature/booking
// Memakai modul C (validasi jadwal) dan D (notifikasi) saat integrasi.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/schedule_validation.php';
require_once __DIR__ . '/notification.php';

const DAFTAR_RUANG = ['Lab Komputer 1', 'Lab Komputer 2', 'Ruang Rapat', 'Aula'];

/**
 * Simpan peminjaman.
 * @return array{ok: bool, errors: string[], id: ?int}
 */
function simpanBooking(int $userId, array $data, ?string $hariIni = null): array
{
    $ruang     = trim((string) ($data['ruang'] ?? ''));
    $tanggal   = trim((string) ($data['tanggal'] ?? ''));
    $mulai     = trim((string) ($data['jam_mulai'] ?? ''));
    $selesai   = trim((string) ($data['jam_selesai'] ?? ''));
    $keperluan = trim((string) ($data['keperluan'] ?? ''));

    $errors = [];
    if (!in_array($ruang, DAFTAR_RUANG, true)) {
        $errors[] = 'Ruang tidak valid.';
    }
    if ($keperluan === '' || mb_strlen($keperluan) > 200) {
        $errors[] = 'Keperluan wajib diisi (maksimal 200 karakter).';
    }

    // Modul C: validasi waktu
    $errors = array_merge($errors, validasiWaktu($tanggal, $mulai, $selesai, $hariIni));

    // Modul C: cek bentrok (hanya jika input sebelumnya valid)
    if (!$errors) {
        $bentrok = jadwalBentrok($ruang, $tanggal, $mulai, $selesai);
        if ($bentrok) {
            $errors[] = "Jadwal bentrok dengan peminjaman lain ({$bentrok['jam_mulai']}-{$bentrok['jam_selesai']}).";
        }
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors, 'id' => null];
    }

    $st = db()->prepare(
        'INSERT INTO bookings (user_id, ruang, tanggal, jam_mulai, jam_selesai, keperluan)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$userId, $ruang, $tanggal, $mulai, $selesai, $keperluan]);
    $id = (int) db()->lastInsertId();

    // Modul D: beri tahu pengguna
    kirimNotifikasi($userId, "Peminjaman $ruang pada $tanggal $mulai-$selesai berhasil dibuat.");

    return ['ok' => true, 'errors' => [], 'id' => $id];
}

function daftarBooking(int $userId): array
{
    $st = db()->prepare('SELECT * FROM bookings WHERE user_id = ? ORDER BY tanggal DESC, jam_mulai DESC');
    $st->execute([$userId]);
    return $st->fetchAll();
}
