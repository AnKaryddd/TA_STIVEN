<?php
declare(strict_types=1);

require_once __DIR__ . '/models.php';
require_once __DIR__ . '/structures.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$dataFile = __DIR__ . '/data_harian.json';
$stackFile = __DIR__ . '/undo_stack.json';

$logs = muatJson($dataFile);
$undoStack = new UndoStack(muatJson($stackFile));
$aksi = trim((string)($_POST['aksi'] ?? ''));

if ($aksi === 'tambah') {
    $tanggal = trim((string)($_POST['tanggal'] ?? date('Y-m-d')));
    $mood = trim((string)($_POST['mood'] ?? ''));
    $jamTidur = (float)($_POST['jam_tidur'] ?? 0);
    $tingkatFokus = (int)($_POST['tingkat_fokus'] ?? 1);
    $mataKuliah = trim((string)($_POST['mata_kuliah'] ?? ''));
    $jamBelajar = max(0, (int)($_POST['jam_belajar'] ?? 0));
    $menitBelajar = max(0, min(59, (int)($_POST['menit_belajar'] ?? 0)));
    $materi = trim((string)($_POST['materi'] ?? ''));
    $targetReview = trim((string)($_POST['target_review'] ?? ''));
    $catatan = trim((string)($_POST['catatan'] ?? ''));

    if ($materi === '' || $mataKuliah === '' || $mood === '') {
        header('Location: index.php?msg=invalid');
        exit;
    }

    $id = 'log_' . date('YmdHis') . '_' . random_int(100, 999);
    $logObj = new LogProduktivitas(
        $id,
        $tanggal !== '' ? $tanggal : date('Y-m-d'),
        $catatan,
        $mood,
        $jamTidur,
        ($jamBelajar * 60) + $menitBelajar,
        $tingkatFokus,
        $mataKuliah,
        $materi,
        $targetReview
    );

    $logs[] = $logObj->toArray();
    simpanJson($dataFile, $logs);

    header('Location: index.php?msg=saved');
    exit;
}

if ($aksi === 'hapus') {
    $idHapus = trim((string)($_POST['id'] ?? ''));
    if ($idHapus === '') {
        header('Location: index.php?msg=invalid');
        exit;
    }

    $sisaLogs = [];
    $dihapus = null;

    foreach ($logs as $row) {
        if ($dihapus === null && ($row['id'] ?? '') === $idHapus) {
            $dihapus = $row;
        } else {
            $sisaLogs[] = $row;
        }
    }

    if ($dihapus !== null) {
        $undoStack->push($dihapus);
        simpanJson($stackFile, $undoStack->getAll());
        simpanJson($dataFile, $sisaLogs);
        header('Location: index.php?msg=deleted');
        exit;
    }

    header('Location: index.php?msg=invalid');
    exit;
}

if ($aksi === 'undo') {
    $dipulihkan = $undoStack->pop();
    if ($dipulihkan !== null) {
        $logs[] = $dipulihkan;
        simpanJson($dataFile, $logs);
        simpanJson($stackFile, $undoStack->getAll());
        header('Location: index.php?msg=restored');
        exit;
    }

    header('Location: index.php?msg=invalid');
    exit;
}

if ($aksi === 'dequeue_review') {
    $reviewQ = new ReviewQueue($logs);
    $selesai = $reviewQ->dequeue();

    if ($selesai !== null) {
        $targetId = (string)($selesai['id'] ?? '');
        foreach ($logs as &$item) {
            if (($item['id'] ?? '') === $targetId) {
                $item['target_review'] = '';
                break;
            }
        }
        unset($item);
        simpanJson($dataFile, $logs);
    }

    header('Location: index.php?msg=reviewed');
    exit;
}

header('Location: index.php');
exit;