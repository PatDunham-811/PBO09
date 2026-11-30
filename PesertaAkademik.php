<?php
declare(strict_types=1);

class PesertaAkademik {
    private string $nim;
    private string $namaLengkap;
    private string $programStudi;
    protected int $biayaDasar = 6000000;

    public function __construct(string $nim, string $namaLengkap, string $programStudi) {
        $this->nim = trim($nim);
        $this->programStudi = trim($programStudi);
        $this->setNamaLengkap($namaLengkap);

        if ($this->nim === '' || $this->programStudi === '') {
            throw new InvalidArgumentException('NIM dan Program Studi wajib diisi.');
        }
    }

    public function __destruct() {
        if (defined('DEBUG_PBO') && DEBUG_PBO) {
            error_log("Siklus hidup selesai: objek peserta {$this->nim} dilepas dari memori.");
        }
    }

    public function setNamaLengkap(string $namaLengkap): void {
        $bersih = trim($namaLengkap);
        if ($bersih === '') {
            throw new InvalidArgumentException('Nama lengkap tidak boleh kosong.');
        }
        $this->namaLengkap = $bersih;
    }

    public function getNim(): string { return $this->nim; }
    public function getNamaLengkap(): string { return $this->namaLengkap; }
    public function getProgramStudi(): string { return $this->programStudi; }

    public function hitungBiayaKuliah(): int {
        return $this->biayaDasar;
    }

    public function kategori(): string {
        return 'reguler';
    }

    public function infoSingkat(): string {
        return $this->nim . ' - ' . $this->namaLengkap;
    }

    // Overloading dinamis khas PHP menggunakan magic method __call
    public function __call(string $namaMethod, array $argumen): mixed {
        if ($namaMethod === 'cetakLabel' && count($argumen) === 0) {
            return $this->infoSingkat();
        }
        if ($namaMethod === 'cetakLabel' && $argumen === ['detail']) {
            return $this->infoSingkat() . ' (' . $this->programStudi . ')';
        }
        throw new BadMethodCallException("Pemanggilan method dinamis '{$namaMethod}' tidak valid.");
    }
}

class PesertaReguler extends PesertaAkademik {}

class PesertaBeasiswa extends PesertaAkademik {
    // Overriding: potongan beasiswa prestasi 45% (bayar 55% dari biaya dasar)
    public function hitungBiayaKuliah(): int {
        return (int) (parent::hitungBiayaKuliah() * 0.55);
    }

    public function kategori(): string {
        return 'beasiswa';
    }
}

function buatObjekPeserta(array $input): PesertaAkademik {
    $targetClass = match ($input['kategori'] ?? '') {
        'reguler'  => PesertaReguler::class,
        'beasiswa' => PesertaBeasiswa::class,
        default    => throw new InvalidArgumentException('Kategori kepesertaan tidak dikenali.')
    };
    return new $targetClass($input['nim'] ?? '', $input['nama_lengkap'] ?? '', $input['program_studi'] ?? '');
}

function formatRupiahBiaya(PesertaAkademik $peserta): string {
    return 'Rp ' . number_format($peserta->hitungBiayaKuliah(), 0, ',', '.');
}
