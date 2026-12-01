<?php
// [Dev C] Validasi jadwal - branch: feature/schedule-validation
require_once __DIR__ . '/../config/db.php';

const JAM_BUKA  = '07:00';
const JAM_TUTUP = '21:00';

/**
 * Validasi format & aturan waktu. Mengembalikan daftar pesan error (kosong = valid).
 * $hariIni bisa diisi saat testing.
 */
function validasiWaktu(string $tanggal, string $mulai, string $selesai, ?string $hariIni = null): array
{
    $errors = [];
    $hariIni = $hariIni ?? date('Y-m-d');

    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal) {
        $errors[] = 'Format tanggal tidak valid.';
    } elseif ($tanggal < $hariIni) {
        $errors[] = 'Tanggal tidak boleh di masa lalu.';
    }

    $jamOk = true;
    foreach (['Jam mulai' => $mulai, 'Jam selesai' => $selesai] as $label => $jam) {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam)) {
            $errors[] = "$label tidak valid (format HH:MM).";
            $jamOk = false;
        }
    }

    if ($jamOk) {
        if ($mulai >= $selesai) {
            $errors[] = 'Jam selesai harus setelah jam mulai.';
        }
        if ($mulai < JAM_BUKA || $selesai > JAM_TUTUP) {
            $errors[] = 'Peminjaman hanya boleh pukul ' . JAM_BUKA . '-' . JAM_TUTUP . '.';
        }
    }

    return $errors;
}

/**
 * Cek apakah ruang sudah dipakai pada rentang waktu tersebut.
 * Dua rentang bentrok jika: mulai_baru < selesai_lama DAN selesai_baru > mulai_lama.
 * Jadwal yang berakhir tepat saat jadwal lain mulai TIDAK dianggap bentrok.
 * Mengembalikan data booking yang bentrok, atau null jika aman.
 */
function jadwalBentrok(string $ruang, string $tanggal, string $mulai, string $selesai, ?int $kecualiId = null): ?array
{
    $sql = "SELECT * FROM bookings
            WHERE ruang = :ruang AND tanggal = :tanggal
              AND status != 'ditolak'
              AND :mulai < jam_selesai AND :selesai > jam_mulai";
    $params = [':ruang' => $ruang, ':tanggal' => $tanggal, ':mulai' => $mulai, ':selesai' => $selesai];

    if ($kecualiId !== null) {
        $sql .= ' AND id != :id';
        $params[':id'] = $kecualiId;
    }

    $st = db()->prepare($sql . ' LIMIT 1');
    $st->execute($params);
    return $st->fetch() ?: null;
}
