<?php
require 'config.php';
require 'auth.php';
$no = $_GET['no'] ?? '';
if ($no === '') die("Nomor kwitansi tidak ditemukan.");
$klinik = getIdentitasKlinik($conn);

// Ambil Header Kwitansi (JOIN pasien & dokter)
$stmt = $conn->prepare("
    SELECT k.*, p.nama_pasien, p.alamat, p.telp, d.nama_dokter, d.spesialis, d.tarif
    FROM kwitansi k
    JOIN pasien p ON k.no_pasien = p.no_pasien
    JOIN dokter d ON k.kode_dokter = d.kode_dokter
    WHERE k.no_kwitansi = ?
");
$stmt->bind_param("s", $no);
$stmt->execute();
$kw = $stmt->get_result()->fetch_assoc();
if (!$kw) die("Data kwitansi tidak ditemukan.");

// Ambil Rincian Obat (JOIN obat)
$stmtDet = $conn->prepare("
    SELECT dk.*, o.nama_obat, o.harga
    FROM detail_kwitansi dk
    JOIN obat o ON dk.kode_obat = o.kode_obat
    WHERE dk.no_kwitansi = ?
");
$stmtDet->bind_param("s", $no);
$stmtDet->execute();
$details = $stmtDet->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi <?= htmlspecialchars($kw['no_kwitansi']) ?> - <?= htmlspecialchars($klinik['nama_klinik']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: Arial, sans-serif; color: #000; }
        .kwitansi-box {
            max-width: 780px;
            margin: 30px auto;
            background: #fff;
            border: 2px solid #000;
            padding: 25px 30px;
        }
        .kop { font-style: italic; font-weight: bold; line-height: 1.3; }
        .judul { text-align: center; font-weight: bold; font-size: 1.25rem; margin: 15px 0 25px; letter-spacing: 1px; }
        .info-table td { padding: 2px 6px; vertical-align: top; }
        .rincian-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .rincian-table th, .rincian-table td { border: 1.5px solid #000; padding: 5px 8px; }
        .rincian-table th { background: #fff; font-weight: bold; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .kwitansi-box { margin: 0; border: 2px solid #000; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-primary">Cetak Kwitansi</button>
        <a href="index.php" class="btn btn-secondary">Kembali ke Riwayat</a>
    </div>
    <div class="kwitansi-box">
        <div class="kop">
            <div><?= htmlspecialchars($klinik['nama_klinik']) ?></div>
            <div><?= htmlspecialchars($klinik['alamat']) ?></div>
            <div><?= htmlspecialchars($klinik['kota']) ?></div>
            <?php if (!empty($klinik['telp']) && $klinik['telp'] !== '-'): ?>
                <div style="font-weight: normal; font-size: 0.9rem;">Telp: <?= htmlspecialchars($klinik['telp']) ?></div>
            <?php endif; ?>
        </div>
        <div class="judul">KWITANSI PEMBAYARAN</div>
        <div class="row mb-4">
            <div class="col-6">
                <table class="info-table">
                    <tr><td>No Kwitansi</td><td>: <?= htmlspecialchars($kw['no_kwitansi']) ?></td></tr>
                    <tr><td>No Pasien</td><td>: <?= htmlspecialchars($kw['no_pasien']) ?></td></tr>
                    <tr><td>Nama Pasien</td><td>: <?= htmlspecialchars($kw['nama_pasien']) ?></td></tr>
                    <tr><td>Alamat</td><td>: <?= htmlspecialchars($kw['alamat']) ?></td></tr>
                    <tr><td>Telp</td><td>: <?= htmlspecialchars($kw['telp']) ?></td></tr>
                </table>
            </div>
            <div class="col-6">
                <table class="info-table ms-auto">
                    <tr><td>Tgl Kwitansi</td><td>: <?= date('j/n/y', strtotime($kw['tgl_kwitansi'])) ?></td></tr>
                    <tr><td>Kode Dokter</td><td>: <?= htmlspecialchars($kw['kode_dokter']) ?></td></tr>
                    <tr><td>Nama Dokter</td><td>: <?= htmlspecialchars($kw['nama_dokter']) ?></td></tr>
                    <tr><td>Spesialis</td><td>: <?= htmlspecialchars($kw['spesialis']) ?></td></tr>
                    <tr><td>Tarif</td><td>: Rp <?= formatAngka($kw['tarif']) ?></td></tr>
                </table>
            </div>
        </div>
        <div class="fw-semibold">Rincian Obat :</div>
        <table class="rincian-table">
            <thead>
                <tr>
                    <th>Kode Obat</th>
                    <th>Nama Obat</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($details->num_rows > 0): ?>
                    <?php while ($d = $details->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($d['kode_obat']) ?></td>
                            <td><?= htmlspecialchars($d['nama_obat']) ?></td>
                            <td><?= formatAngka($d['harga']) ?></td>
                            <td><?= $d['qty'] ?></td>
                            <td><?= formatAngka($d['jumlah']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center">- Tidak ada obat -</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="d-flex justify-content-between mt-2 fw-semibold">
            <span>Total Obat</span>
            <span style="min-width: 140px; text-align: left;"><?= rupiah($kw['total_obat']) ?></span>
        </div>
        <div class="d-flex justify-content-between mt-5 mb-3 fw-bold">
            <span>Total Bayar</span>
            <span style="min-width: 140px; text-align: left;"><?= rupiah($kw['total_bayar']) ?></span>
        </div>
    </div>
</body>
</html>
```[cite: 1]