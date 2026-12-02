<?php
declare(strict_types=1);

function getDaftarMataKuliah(): array
{
    return [
        'Kalkulus',
        'Fisika Dasar',
        'Kimia Dasar',
        'Bahasa Inggris',
        'Rangkaian Listrik',
        'Pemrograman Dasar',
    ];
}

function getDaftarMood(): array
{
    return [
        'Sangat Baik',
        'Tenang / Baik',
        'Biasa Saja',
        'Lelah',
        'Stres / Cemas',
    ];
}

function muatJson(string $path): array
{
    $percobaan = 0;
    do {
        if (!file_exists($path)) {
            file_put_contents($path, json_encode([], JSON_PRETTY_PRINT));
        }
        $raw = file_get_contents($path);
        $decoded = json_decode((string)$raw, true);
        $percobaan++;
    } while ($percobaan < 1);

    return is_array($decoded) ? $decoded : [];
}

function simpanJson(string $path, array $data): void
{
    file_put_contents($path, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function formatDurasi(int $totalMenit): string
{
    $totalMenit = max(0, $totalMenit);
    $jam = intdiv($totalMenit, 60);
    $menit = $totalMenit % 60;

    if ($jam > 0 && $menit > 0) {
        return "{$jam} jam {$menit} mnt";
    } elseif ($jam > 0) {
        return "{$jam} jam";
    } else {
        return "{$menit} mnt";
    }
}

function kategoriFokus(int $skor): array
{
    switch (true) {
        case ($skor >= 8):
            return ['label' => 'Fokus Tinggi', 'class' => 'pill-high'];
        case ($skor >= 5):
            return ['label' => 'Fokus Sedang', 'class' => 'pill-mid'];
        default:
            return ['label' => 'Fokus Rendah', 'class' => 'pill-low'];
    }
}

function warnaMood(string $mood): string
{
    switch ($mood) {
        case 'Sangat Baik':
            return 'pill-high';
        case 'Tenang / Baik':
            return 'pill-mid';
        case 'Stres / Cemas':
            return 'pill-low';
        default:
            return 'pill-neutral';
    }
}

function buatMatriksFokus(array $logs, array $daftarMk): array
{
    $matriks = [];
    for ($i = 0; $i < count($daftarMk); $i++) {
        $mk = $daftarMk[$i];
        $matriks[$mk] = [0, 0, 0]; // [Rendah 1-4, Sedang 5-7, Tinggi 8-10]

        for ($j = 0; $j < count($logs); $j++) {
            if (($logs[$j]['mata_kuliah'] ?? '') === $mk) {
                $fokus = (int)($logs[$j]['tingkat_fokus'] ?? 0);
                if ($fokus >= 8) {
                    $matriks[$mk][2]++;
                } elseif ($fokus >= 5) {
                    $matriks[$mk][1]++;
                } else {
                    $matriks[$mk][0]++;
                }
            }
        }
    }
    return $matriks;
}