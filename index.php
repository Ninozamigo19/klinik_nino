<?php
require 'config.php';
require 'auth.php';

// Hapus Kwitansi
if (isset($_GET['hapus'])) {
    $no = $_GET['hapus'];
    $stmt = $conn->prepare("DELETE FROM kwitansi WHERE no_kwitansi = ?");
    $stmt->bind_param("s", $no);
    $stmt->execute();
    header("Location: index.php?msg=deleted");
    exit;
}

// Ringkasan Statistik
$jmlPasien = $conn->query("SELECT COUNT(*) AS total FROM pasien")->fetch_assoc()['total'];
$jmlDokter = $conn->query("SELECT COUNT(*) AS total FROM dokter")->fetch_assoc()['total'];
$jmlObat = $conn->query("SELECT COUNT(*) AS total FROM obat")->fetch_assoc()['total'];
$jmlKwitansi = $conn->query("SELECT COUNT(*) AS total FROM kwitansi")->fetch_assoc()['total'];

// Pencarian Riwayat Kwitansi
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$sql = "SELECT k.*, p.nama_pasien, d.nama_dokter, d.tarif
        FROM kwitansi k
        JOIN pasien p ON k.no_pasien = p.no_pasien
        JOIN dokter d ON k.kode_dokter = d.kode_dokter";

if ($cari !== '') {
    $sql .= " WHERE k.no_kwitansi LIKE ? OR p.nama_pasien LIKE ? OR d.nama_dokter LIKE ?";
}
$sql .= " ORDER BY k.tgl_kwitansi DESC, k.no_kwitansi DESC";

$stmt = $conn->prepare($sql);
if ($cari !== '') {
    $like = "%$cari%";
    $stmt->bind_param("sss", $like, $like, $like);
}
$stmt->execute();
$result = $stmt->get_result();

require 'header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-bg-primary">
            <div class="card-body">
                <h6 class="card-title mb-1">Total Pasien</h6>
                <h3 class="fw-bold mb-0"><?= $jmlPasien ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-bg-success">
            <div class="card-body">
                <h6 class="card-title mb-1">Total Dokter</h6>
                <h3 class="fw-bold mb-0"><?= $jmlDokter ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-bg-warning">
            <div class="card-body">
                <h6 class="card-title mb-1">Jenis Obat</h6>
                <h3 class="fw-bold mb-0"><?= $jmlObat ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-bg-info text-white">
            <div class="card-body">
                <h6 class="card-title mb-1">Total Kwitansi</h6>
                <h3 class="fw-bold mb-0"><?= $jmlKwitansi ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center py-3 gap-2">
        <h5 class="mb-0 fw-bold">Riwayat Kwitansi Pembayaran</h5>
        <div class="d-flex gap-2">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari No / Pasien / Dokter..." value="<?= htmlspecialchars($cari) ?>">
                <button class="btn btn-sm btn-outline-primary" type="submit">Cari</button>
            </form>
            <a href="transaksi.php" class="btn btn-sm btn-primary">+ Buat Kwitansi</a>
        </div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>No Kwitansi</th>
                    <th>Tanggal</th>
                    <th>Pasien</th>
                    <th>Dokter</th>
                    <th>Tarif Dokter</th>
                    <th>Total Obat</th>
                    <th>Total Bayar</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['no_kwitansi']) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tgl_kwitansi'])) ?></td>
                            <td><?= htmlspecialchars($row['no_pasien'] . ' - ' . $row['nama_pasien']) ?></td>
                            <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                            <td><?= rupiah($row['tarif']) ?></td>
                            <td><?= rupiah($row['total_obat']) ?></td>
                            <td class="fw-bold text-primary"><?= rupiah($row['total_bayar']) ?></td>
                            <td class="text-center">
                                <a href="cetak_kwitansi.php?no=<?= urlencode($row['no_kwitansi']) ?>" target="_blank" class="btn btn-sm btn-success">Cetak</a>
                                <!-- <a href="index.php?hapus=<?= urlencode($row['no_kwitansi']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus kwitansi ini?')">Hapus</a> -->
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data kwitansi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require 'footer.php'; ?>
```[cite: 2, 3, 4, 5]