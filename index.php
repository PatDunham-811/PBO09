<?php
declare(strict_types=1);
session_start();

require_once 'PesertaAkademik.php';
require_once 'RepositoriPeserta.php';

$repositori = new RepositoriPeserta($_SESSION['daftar_peserta'] ?? []);
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function bersihkanHtml(string $teks): string {
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new InvalidArgumentException('Token keamanan sesi tidak valid.');
        }

        $id = (int) ($_POST['id'] ?? 0);

        if (($_POST['tindakan'] ?? '') === 'hapus') {
            $repositori->hapusData($id);
        } else {
            $peserta = buatObjekPeserta($_POST);
            if ($id > 0) {
                $repositori->perbaruiData($id, $peserta);
            } else {
                $repositori->simpanBaru($peserta);
            }
        }

        $_SESSION['daftar_peserta'] = $repositori->ambilSemua();
        header('Location: index.php');
        exit;
    } catch (InvalidArgumentException $e) {
        $pesanError = $e->getMessage();
    }
}

$dataSunting = $repositori->cariBerdasarkanId((int) ($_GET['sunting'] ?? 0)) ?? [];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sistem CRUD Peserta Akademik — OOP PHP</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; max-width: 960px; margin: 36px auto; padding: 16px; color: #1f2937; }
        h1 { color: #1e3a5f; margin-bottom: 4px; }
        .sub { color: #4b5563; margin-top: 0; margin-bottom: 18px; }
        .alert { color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
        .form-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 16px; border-radius: 8px; margin-bottom: 20px; }
        input, select, button { padding: 8px 10px; margin: 4px 2px; border: 1px solid #cbd5e1; border-radius: 5px; }
        button { background: #1e3a5f; color: #fff; cursor: pointer; border: none; font-weight: 600; }
        button.btn-hapus { background: #dc2626; }
        a.btn-batal { text-decoration: none; color: #4b5563; margin-left: 8px; font-size: 14px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 10px 12px; text-align: left; }
        th { background: #e2e8f0; color: #1e3a5f; }
        form.inline { display: inline; }
    </style>
</head>
<body>
    <h1>Sistem CRUD Data Peserta Akademik</h1>
    <p class="sub">Integrasi OOP PHP 8+ dengan Penyimpanan Array &amp; Session (Tanpa Database)</p>

    <?php if ($pesanError !== ''): ?>
        <div class="alert"><?= bersihkanHtml($pesanError) ?></div>
    <?php endif; ?>

    <div class="form-box">
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= bersihkanHtml($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id" value="<?= (int) ($dataSunting['id'] ?? 0) ?>">
            <input name="nim" placeholder="Nomor Induk Mahasiswa" required maxlength="20" value="<?= bersihkanHtml($dataSunting['nim'] ?? '') ?>">
            <input name="nama_lengkap" placeholder="Nama Lengkap" required maxlength="100" value="<?= bersihkanHtml($dataSunting['nama_lengkap'] ?? '') ?>">
            <input name="program_studi" placeholder="Program Studi" required maxlength="100" value="<?= bersihkanHtml($dataSunting['program_studi'] ?? '') ?>">
            <select name="kategori">
                <option value="reguler" <?= ($dataSunting['kategori'] ?? '') === 'reguler' ? 'selected' : '' ?>>Reguler</option>
                <option value="beasiswa" <?= ($dataSunting['kategori'] ?? '') === 'beasiswa' ? 'selected' : '' ?>>Beasiswa Prestasi</option>
            </select>
            <button type="submit"><?= isset($dataSunting['id']) ? 'Perbarui Data' : 'Simpan Data' ?></button>
            <?php if (isset($dataSunting['id'])): ?>
                <a class="btn-batal" href="index.php">Batal</a>
            <?php endif; ?>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Identitas Lengkap (NIM - Nama - Prodi)</th>
                <th>Kategori</th>
                <th>Simulasi Biaya Kuliah</th>
                <th>Tindakan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($repositori->ambilSemua())): ?>
                <tr><td colspan="4" style="text-align:center; color:#6b7280;">Belum ada data peserta akademik tersimpan.</td></tr>
            <?php endif; ?>
            <?php foreach ($repositori->ambilSemua() as $baris): $objekPeserta = buatObjekPeserta($baris); ?>
                <tr>
                    <td><?= bersihkanHtml($objekPeserta->cetakLabel('detail')) ?></td>
                    <td><?= bersihkanHtml(ucfirst($objekPeserta->kategori())) ?></td>
                    <td><?= bersihkanHtml(formatRupiahBiaya($objekPeserta)) ?></td>
                    <td>
                        <a href="?sunting=<?= (int) $baris['id'] ?>">Sunting</a> |
                        <form class="inline" method="post" onsubmit="return confirm('Yakin ingin menghapus data peserta ini?')">
                            <input type="hidden" name="csrf_token" value="<?= bersihkanHtml($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $baris['id'] ?>">
                            <button type="submit" name="tindakan" value="hapus" class="btn-hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
