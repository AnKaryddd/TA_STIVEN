<?php
declare(strict_types=1);

require_once __DIR__ . '/models.php';
require_once __DIR__ . '/structures.php';
require_once __DIR__ . '/functions.php';

$dataFile = __DIR__ . '/data_harian.json';
$stackFile = __DIR__ . '/undo_stack.json';

$logs = muatJson($dataFile);
$undoStack = new UndoStack(muatJson($stackFile));
$reviewQ = new ReviewQueue($logs);

$daftarMk = getDaftarMataKuliah();
$daftarMood = getDaftarMood();

$filterMk = trim((string)($_GET['mk'] ?? ''));
$filterMood = trim((string)($_GET['mood'] ?? ''));

$filteredLogs = array_values(array_filter($logs, function ($row) use ($filterMk, $filterMood) {
    if ($filterMk !== '' && ($row['mata_kuliah'] ?? '') !== $filterMk) {
        return false;
    }
    if ($filterMood !== '' && ($row['mood'] ?? '') !== $filterMood) {
        return false;
    }
    return true;
}));

$totalHari = count($filteredLogs);
$totalMenit = 0;
$totalTidur = 0.0;
$totalFokus = 0;

foreach ($filteredLogs as $row) {
    $totalMenit += (int)($row['durasi_menit'] ?? 0);
    $totalTidur += (float)($row['jam_tidur'] ?? 0);
    $totalFokus += (int)($row['tingkat_fokus'] ?? 0);
}

$rataTidur = $totalHari > 0 ? round($totalTidur / $totalHari, 1) : 0.0;
$rataFokus = $totalHari > 0 ? round($totalFokus / $totalHari, 1) : 0.0;

$evalTidur = (new EvaluasiTidur($logs))->analisis();
$evalFokus = (new EvaluasiFokus($logs))->analisis();
$matriksData = buatMatriksFokus($logs, $daftarMk);

$msgCode = trim((string)($_GET['msg'] ?? ''));
$pesanMap = [
    'saved'    => ['type' => 'success', 'text' => 'Catatan harian berhasil disimpan.'],
    'deleted'  => ['type' => 'warn',    'text' => 'Catatan dihapus dan masuk ke Undo Stack.'],
    'restored' => ['type' => 'success', 'text' => 'Catatan terakhir berhasil dipulihkan dari Undo Stack.'],
    'reviewed' => ['type' => 'success', 'text' => 'Target review paling depan ditandai selesai.'],
    'invalid'  => ['type' => 'warn',    'text' => 'Data tidak valid atau catatan tidak ditemukan.'],
];

$cssVersion = file_exists(__DIR__ . '/style.css') ? (string)filemtime(__DIR__ . '/style.css') : '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatat &amp; Pemantau Mood, Jam Tidur, Durasi Belajar &amp; Tingkat Fokus</title>
    <link rel="stylesheet" href="style.css?v=<?php echo htmlspecialchars($cssVersion); ?>">
</head>
<body>
<div class="container">
    <div class="hero">
        <div>
            <span class="hero-tag">TUGAS AKHIR &bull; PHP WEB GUI</span>
            <h1>Pencatat &amp; Pemantau Mood, Jam Tidur, Durasi Belajar &amp; Tingkat Fokus</h1>
            <p>Aplikasi pencatatan dan pemantauan kebiasaan mahasiswa setiap hari untuk mengevaluasi produktivitas serta pola keseharian.</p>
        </div>
        <div class="hero-right">
            <strong><?php echo date('d M Y'); ?></strong><br>
            <small>http://localhost/tugasakhirsg/index.php</small>
        </div>
    </div>

    <?php if ($msgCode !== '' && isset($pesanMap[$msgCode])): ?>
        <div class="alert alert-<?php echo $pesanMap[$msgCode]['type']; ?>">
            <span><?php echo htmlspecialchars($pesanMap[$msgCode]['text']); ?></span>
            <?php if (!$undoStack->isEmpty()): ?>
                <form method="POST" action="proses.php" style="margin:0;">
                    <input type="hidden" name="aksi" value="undo">
                    <button type="submit" class="btn btn-undo">Undo Hapus (<?php echo $undoStack->size(); ?>)</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Sesi Tercatat</div>
            <div class="stat-val"><?php echo $totalHari; ?></div>
            <div class="stat-sub">Catatan harian terfilter</div>
        </div>
        <div class="stat-card purple">
            <div class="stat-label">Rata-rata Jam Tidur</div>
            <div class="stat-val"><?php echo $rataTidur; ?> jam</div>
            <div class="stat-sub">Acuan tidur harian mahasiswa</div>
        </div>
        <div class="stat-card teal">
            <div class="stat-label">Total Durasi Belajar</div>
            <div class="stat-val"><?php echo htmlspecialchars(formatDurasi($totalMenit)); ?></div>
            <div class="stat-sub"><?php echo $totalMenit; ?> menit total</div>
        </div>
        <div class="stat-card amber">
            <div class="stat-label">Rata-rata Tingkat Fokus</div>
            <div class="stat-val"><?php echo $rataFokus; ?> / 10</div>
            <div class="stat-sub">Skala fokus 1 sampai 10</div>
        </div>
    </div>

    <div class="insight-grid">
        <div class="insight-card sleep">
            <div class="insight-head">
                <strong>Evaluasi Jam Tidur</strong>
                <span class="insight-pill"><?php echo htmlspecialchars($evalTidur['status']); ?></span>
            </div>
            <p><?php echo htmlspecialchars($evalTidur['pesan']); ?></p>
        </div>
        <div class="insight-card">
            <div class="insight-head">
                <strong>Evaluasi Fokus &amp; Kebiasaan</strong>
                <span class="insight-pill"><?php echo htmlspecialchars($evalFokus['status']); ?></span>
            </div>
            <p><?php echo htmlspecialchars($evalFokus['pesan']); ?></p>
        </div>
    </div>

    <div class="main-layout">
        <div class="card">
            <h2>Check-In Harian</h2>
            <form method="POST" action="proses.php" class="form-grid">
                <input type="hidden" name="aksi" value="tambah">

                <div class="form-group">
                    <label for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="mood">Mood Hari Ini</label>
                    <select id="mood" name="mood" required>
                        <?php foreach ($daftarMood as $m): ?>
                            <option value="<?php echo htmlspecialchars($m); ?>"><?php echo htmlspecialchars($m); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jam_tidur">Jam Tidur (Jam)</label>
                    <input type="number" id="jam_tidur" name="jam_tidur" step="0.5" min="0" max="24" value="7" required>
                </div>

                <div class="form-group">
                    <label for="tingkat_fokus">Tingkat Fokus (1 - 10)</label>
                    <select id="tingkat_fokus" name="tingkat_fokus" required>
                        <?php for ($s = 1; $s <= 10; $s++): ?>
                            <option value="<?php echo $s; ?>" <?php echo $s === 7 ? 'selected' : ''; ?>>
                                <?php echo $s; ?> / 10
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="mata_kuliah">Mata Kuliah</label>
                    <select id="mata_kuliah" name="mata_kuliah" required>
                        <?php foreach ($daftarMk as $mk): ?>
                            <option value="<?php echo htmlspecialchars($mk); ?>"><?php echo htmlspecialchars($mk); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Durasi Belajar (Jam &amp; Menit)</label>
                    <div class="two-col">
                        <input type="number" id="jam_belajar" name="jam_belajar" min="0" max="24" value="1" placeholder="Jam" required>
                        <input type="number" id="menit_belajar" name="menit_belajar" min="0" max="59" value="0" placeholder="Menit" required>
                    </div>
                    <div class="preset-row">
                        <button type="button" class="preset-btn" onclick="setDurasi(0,30)">30 mnt</button>
                        <button type="button" class="preset-btn" onclick="setDurasi(1,0)">1 Jam</button>
                        <button type="button" class="preset-btn" onclick="setDurasi(2,0)">2 Jam</button>
                        <button type="button" class="preset-btn" onclick="setDurasi(3,0)">3 Jam</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="materi">Materi yang Dipelajari</label>
                    <input type="text" id="materi" name="materi" placeholder="Contoh: Hukum Newton / Integral" required>
                </div>

                <div class="form-group">
                    <label for="target_review">Hal yang Harus Di-review</label>
                    <input type="text" id="target_review" name="target_review" placeholder="Contoh: Latihan soal bab 2">
                </div>

                <div class="form-group full">
                    <label for="catatan">Catatan Evaluasi Kebiasaan</label>
                    <textarea id="catatan" name="catatan" placeholder="Catat evaluasi produktivitas atau kebiasaan hari ini..."></textarea>
                </div>

                <div class="form-group full">
                    <button type="submit" class="btn btn-primary">+ Simpan Catatan Harian</button>
                </div>
            </form>
        </div>

        <div>
            <div class="card">
                <h2>Antrean Review</h2>
                <?php $antreanList = $reviewQ->getAll(); ?>
                <?php if (empty($antreanList)): ?>
                    <p style="margin:0; font-size:13px; color:#64748b;">Tidak ada materi dalam antrean review.</p>
                <?php else: ?>
                    <?php foreach ($antreanList as $idx => $qItem): ?>
                        <div class="queue-item <?php echo $idx === 0 ? 'queue-front' : ''; ?>">
                            <strong>
                                <?php echo $idx === 0 ? 'Prioritas Utama' : '#' . ($idx + 1); ?>
                                &bull; <?php echo htmlspecialchars($qItem['mata_kuliah']); ?>
                            </strong><br>
                            <span><?php echo htmlspecialchars($qItem['target_review']); ?></span><br>
                            <small style="color:#b45309;">Tanggal: <?php echo htmlspecialchars($qItem['tanggal']); ?></small>
                        </div>
                    <?php endforeach; ?>
                    <form method="POST" action="proses.php" style="margin:0;">
                        <input type="hidden" name="aksi" value="dequeue_review">
                        <button type="submit" class="btn btn-dequeue">Tandai Selesai Review</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Rekap Fokus per Mata Kuliah</h2>
                <table class="matrix-table">
                    <thead>
                        <tr>
                            <th>MATA KULIAH</th>
                            <th>RENDAH (1-4)</th>
                            <th>SEDANG (5-7)</th>
                            <th>TINGGI (8-10)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matriksData as $mk => $counts): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars((string)$mk); ?></strong></td>
                                <td><?php echo (int)$counts[0]; ?></td>
                                <td><?php echo (int)$counts[1]; ?></td>
                                <td><?php echo (int)$counts[2]; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="toolbar">
            <h2 style="margin:0;">Riwayat Harian</h2>
            <div class="toolbar-filters">
                <?php if (!$undoStack->isEmpty()): ?>
                    <form method="POST" action="proses.php" style="margin:0;">
                        <input type="hidden" name="aksi" value="undo">
                        <button type="submit" class="btn btn-undo">Undo Hapus (<?php echo $undoStack->size(); ?>)</button>
                    </form>
                <?php endif; ?>

                <form method="GET" action="index.php" class="toolbar-filters" style="margin:0;">
                    <select name="mk" onchange="this.form.submit()" style="width:auto; min-width:170px;">
                        <option value="">Semua Mata Kuliah</option>
                        <?php foreach ($daftarMk as $mk): ?>
                            <option value="<?php echo htmlspecialchars($mk); ?>" <?php echo $filterMk === $mk ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($mk); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="mood" onchange="this.form.submit()" style="width:auto; min-width:150px;">
                        <option value="">Semua Mood</option>
                        <?php foreach ($daftarMood as $m): ?>
                            <option value="<?php echo htmlspecialchars($m); ?>" <?php echo $filterMood === $m ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($m); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>

        <?php if (empty($filteredLogs)): ?>
            <p style="margin:0; font-size:13.5px; color:#64748b;">Belum ada catatan harian yang sesuai dengan filter.</p>
        <?php else: ?>
            <table class="log-table">
                <thead>
                    <tr>
                        <th>TANGGAL</th>
                        <th>MOOD</th>
                        <th>JAM TIDUR</th>
                        <th>MATA KULIAH &amp; MATERI</th>
                        <th>DURASI BELAJAR</th>
                        <th>TINGKAT FOKUS</th>
                        <th>HAL DI-REVIEW</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($filteredLogs) as $row): ?>
                        <?php
                        $moodVal = (string)($row['mood'] ?? 'Biasa Saja');
                        $fokusVal = (int)($row['tingkat_fokus'] ?? 0);
                        $katFokus = kategoriFokus($fokusVal);
                        $reviewVal = trim((string)($row['target_review'] ?? ''));
                        $catatanVal = trim((string)($row['catatan'] ?? ''));
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)($row['tanggal'] ?? '')); ?></td>
                            <td><span class="pill <?php echo warnaMood($moodVal); ?>"><?php echo htmlspecialchars($moodVal); ?></span></td>
                            <td><strong><?php echo htmlspecialchars((string)($row['jam_tidur'] ?? 0)); ?> jam</strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars((string)($row['mata_kuliah'] ?? '')); ?>:</strong>
                                <?php echo htmlspecialchars((string)($row['materi'] ?? '')); ?>
                                <?php if ($catatanVal !== ''): ?>
                                    <br><small style="color:#64748b;"><?php echo htmlspecialchars($catatanVal); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars(formatDurasi((int)($row['durasi_menit'] ?? 0))); ?></td>
                            <td><span class="pill <?php echo $katFokus['class']; ?>"><?php echo $fokusVal; ?>/10 (<?php echo htmlspecialchars($katFokus['label']); ?>)</span></td>
                            <td><?php echo $reviewVal !== '' ? htmlspecialchars($reviewVal) : '-'; ?></td>
                            <td>
                                <form method="POST" action="proses.php" style="margin:0;" onsubmit="return confirm('Hapus catatan ini?');">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($row['id'] ?? '')); ?>">
                                    <button type="submit" class="btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
function setDurasi(jam, menit) {
    document.getElementById('jam_belajar').value = jam;
    document.getElementById('menit_belajar').value = menit;
}
</script>
</body>
</html>