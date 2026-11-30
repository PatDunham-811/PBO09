<?php
declare(strict_types=1);

class RepositoriPeserta {
    private array $koleksi;

    public function __construct(array $dataAwal = []) {
        $this->koleksi = $dataAwal;
    }

    public function ambilSemua(): array {
        return $this->koleksi;
    }

    public function cariBerdasarkanId(int $id): ?array {
        return $this->koleksi[$id] ?? null;
    }

    private function konversiKeArray(PesertaAkademik $peserta): array {
        return [
            'nim'           => $peserta->getNim(),
            'nama_lengkap'  => $peserta->getNamaLengkap(),
            'program_studi' => $peserta->getProgramStudi(),
            'kategori'      => $peserta->kategori(),
        ];
    }

    private function validasiDuplikatNim(PesertaAkademik $peserta, int $idKecuali = 0): void {
        foreach ($this->koleksi as $kunci => $baris) {
            if ($kunci !== $idKecuali && $baris['nim'] === $peserta->getNim()) {
                throw new InvalidArgumentException('NIM tersebut sudah terdaftar dalam sistem.');
            }
        }
    }

    public function simpanBaru(PesertaAkademik $peserta): void {
        $this->validasiDuplikatNim($peserta);
        $idBaru = max([0, ...array_keys($this->koleksi)]) + 1;
        $this->koleksi[$idBaru] = ['id' => $idBaru] + $this->konversiKeArray($peserta);
    }

    public function perbaruiData(int $id, PesertaAkademik $peserta): void {
        if (!$this->cariBerdasarkanId($id)) {
            throw new InvalidArgumentException('Data peserta tidak ditemukan.');
        }
        $this->validasiDuplikatNim($peserta, $id);
        $this->koleksi[$id] = ['id' => $id] + $this->konversiKeArray($peserta);
    }

    public function hapusData(int $id): void {
        unset($this->koleksi[$id]);
    }
}
