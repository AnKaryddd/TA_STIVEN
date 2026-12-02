<?php
declare(strict_types=1);

abstract class EvaluasiBase
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data =$data;
    }

    abstract public function analisis(): array;
}

class EvaluasiTidur extends EvaluasiBase
{
    public function analisis(): array
    {
        $n = count($this->data);
        if ($n === 0) {
            return [
                'status' => 'Belum Ada Data',
                'pesan'  => 'Tambahkan catatan harian untuk mulai mengevaluasi pola jam tidur.',
            ];
        }

        $total = 0.0;
        $i = 0;
        while ($i <$n) {
            $total += (float)($this->data[$i]['jam_tidur'] ?? 0);$i++;
        }

        $rata = round($total / $n, 1);

        if ($rata < 6.0) {
            return [
                'status' => "Kurang ({$rata} jam)",
                'pesan'  => 'Rata-rata tidur di bawah 6 jam dapat memengaruhi daya konsentrasi dan pemulihan energi.',
            ];
        } elseif ($rata <= 8.0) {
            return [
                'status' => "Ideal ({$rata} jam)",
                'pesan'  => 'Rata-rata jam tidur berada pada rentang ideal (6 - 8 jam) untuk menjaga stamina belajar.',
            ];
        } else {
            return [
                'status' => "Tinggi ({$rata} jam)",
                'pesan'  => 'Rata-rata tidur di atas 8 jam. Pastikan jadwal tidur dan belajar tetap seimbang.',
            ];
        }
    }
}

class EvaluasiFokus extends EvaluasiBase
{
    public function analisis(): array
    {
        if (empty($this->data)) {
            return [
                'status' => 'Menunggu Data',
                'pesan'  => 'Data fokus akan dibandingkan berdasarkan kecukupan jam tidur harian.',
            ];
        }

        $fokusTidurCukup = [];$fokusTidurKurang = [];

        foreach ($this->data as$row) {
            $tidur = (float)($row['jam_tidur'] ?? 0);
            $fokus = (int)($row['tingkat_fokus'] ?? 0);

            if ($tidur >= 6.5) {
                $fokusTidurCukup[] =$fokus;
            } else {
                $fokusTidurKurang[] =$fokus;
            }
        }

        $rataCukup = count($fokusTidurCukup) > 0
            ? round(array_sum($fokusTidurCukup) / count($fokusTidurCukup), 1)
            : null;

        $rataKurang = count($fokusTidurKurang) > 0
            ? round(array_sum($fokusTidurKurang) / count($fokusTidurKurang), 1)
            : null;

        if ($rataCukup !== null &&$rataKurang !== null) {
            if ($rataCukup > $rataKurang) {$pesan = "Pada hari dengan tidur >= 6.5 jam rata-rata fokus {$rataCukup}/10, sedangkan saat tidur kurang rata-rata fokus {$rataKurang}/10.";
            } else {
                $pesan = "Rata-rata fokus saat tidur cukup adalah {$rataCukup}/10 dan saat tidur kurang {$rataKurang}/10. Perhatikan kualitas istirahatmu.";
            }
            return [
                'status' => 'Pola Terdeteksi',
                'pesan'  => $pesan,
            ];
        } elseif ($rataCukup !== null) {
            return [
                'status' => "Fokus {$rataCukup}/10",
                'pesan'  => "Seluruh catatan tercatat dengan tidur >= 6.5 jam dan rata-rata tingkat fokus {$rataCukup}/10.",
            ];
        } else {
            return [
                'status' => "Fokus {$rataKurang}/10",
                'pesan'  => "Catatan yang ada memiliki jam tidur < 6.5 jam dengan rata-rata fokus {$rataKurang}/10.",
            ];
        }
    }
}

class CatatanHarian
{
    protected string $id;
    protected string $tanggal;
    protected string $catatan;

    public function __construct(string $id, string $tanggal, string$catatan = '')
    {
        $this->id =$id;
        $this->tanggal =$tanggal;
        $this->catatan =$catatan;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTanggal(): string
    {
        return $this->tanggal;
    }

    public function getCatatan(): string
    {
        return $this->catatan;
    }

    public function setTanggal(string $tanggal): void
    {
        $this->tanggal = trim($tanggal) !== '' ? trim($tanggal) : date('Y-m-d');
    }

    public function setCatatan(string $catatan): void
    {
        $this->catatan = trim($catatan);
    }
}

class LogProduktivitas extends CatatanHarian
{
    private string $mood;
    private float $jamTidur;
    private int $durasiMenit;
    private int $tingkatFokus;
    private string $mataKuliah;
    private string $materi;
    private string $targetReview;

    public function __construct(
        string $id,
        string $tanggal,
        string $catatan,
        string $mood,
        float $jamTidur,
        int $durasiMenit,
        int $tingkatFokus,
        string $mataKuliah,
        string $materi,
        string $targetReview = ''
    ) {
        parent::__construct($id, $tanggal,$catatan);
        $this->setMood($mood);
        $this->setJamTidur($jamTidur);
        $this->setDurasiMenit($durasiMenit);
        $this->setTingkatFokus($tingkatFokus);
        $this->setMataKuliah($mataKuliah);
        $this->setMateri($materi);
        $this->setTargetReview($targetReview);
    }

    public function setMood(string $mood): void
    {
        $this->mood = trim($mood) !== '' ? trim($mood) : 'Biasa Saja';
    }

    public function setJamTidur(float $jamTidur): void
    {
        $this->jamTidur = max(0.0, min(24.0, round($jamTidur, 1)));
    }

    public function setDurasiMenit(int $durasiMenit): void
    {
        $this->durasiMenit = max(0,$durasiMenit);
    }

    public function setTingkatFokus(int $tingkatFokus): void
    {
        $this->tingkatFokus = max(1, min(10,$tingkatFokus));
    }

    public function setMataKuliah(string $mataKuliah): void
    {
        $this->mataKuliah = trim($mataKuliah) !== '' ? trim($mataKuliah) : 'Umum';
    }

    public function setMateri(string $materi): void
    {
        $this->materi = trim($materi);
    }

    public function setTargetReview(string $targetReview): void
    {
        $this->targetReview = trim($targetReview);
    }

    public function getMood(): string { return $this->mood; }
    public function getJamTidur(): float { return $this->jamTidur; }
    public function getDurasiMenit(): int { return $this->durasiMenit; }
    public function getTingkatFokus(): int { return $this->tingkatFokus; }
    public function getMataKuliah(): string { return $this->mataKuliah; }
    public function getMateri(): string { return $this->materi; }
    public function getTargetReview(): string { return $this->targetReview; }

    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'tanggal'       => $this->tanggal,
            'mood'          => $this->mood,
            'jam_tidur'     => $this->jamTidur,
            'durasi_menit'  => $this->durasiMenit,
            'tingkat_fokus' => $this->tingkatFokus,
            'mata_kuliah'   => $this->mataKuliah,
            'materi'        => $this->materi,
            'target_review' => $this->targetReview,
            'catatan'       => $this->catatan,
        ];
    }
}