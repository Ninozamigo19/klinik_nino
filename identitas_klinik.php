<?php
require 'config.php';
require 'auth.php';
$error = '';
$success = '';

// Simpan / Update Identitas Klinik
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_klinik   = (int)($_POST['id_klinik'] ?? 0);
    $nama_klinik = trim($_POST['nama_klinik'] ?? '');
    $alamat      = trim($_POST['alamat'] ?? '');
    $kota        = trim($_POST['kota'] ?? '');
    $telp        = trim($_POST['telp'] ?? '');

    try {
        if ($id_klinik > 0) {
            $stmt = $conn->prepare("UPDATE identitas_klinik SET nama_klinik = ?, alamat = ?, kota = ?, telp = ? WHERE id_klinik = ?");
            $stmt->bind_param("ssssi", $nama_klinik, $alamat, $kota, $telp, $id_klinik);
        } else {
            $stmt = $conn->prepare("INSERT INTO identitas_klinik (nama_klinik, alamat, kota, telp) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nama_klinik, $alamat, $kota, $telp);
        }
        $stmt->execute();
        header("Location: identitas_klinik.php?saved=1");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "Gagal menyimpan identitas klinik: " . $e->getMessage();
    }
}

if (isset($_GET['saved'])) {
    $success = "Identitas klinik berhasil disimpan.";
}

// Ambil data untuk mode Edit (jika klik Edit pada tabel) atau baris pertama
$editData = null;
if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM identitas_klinik WHERE id_klinik = ?");
    $stmt->bind_param("i", $idEdit);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

$klinikList = $conn->query("SELECT * FROM identitas_klinik ORDER BY id_klinik ASC");
$formData = $editData ?? ($klinikList->num_rows > 0 ? $klinikList->fetch_assoc() : null);

// Reset pointer hasil query agar tabel tetap bisa menampilkan semua baris
$klinikList = $conn->query("SELECT * FROM identitas_klinik ORDER BY id_klinik ASC");

require 'header.php';
?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- Form Identitas Klinik -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">
        <?= !empty($formData['id_klinik']) ? 'Edit Identitas Klinik' : 'Tambah Identitas Klinik' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="id_klinik" value="<?= (int)($formData['id_klinik'] ?? 0) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Klinik</label>
                    <input type="text" name="nama_klinik" class="form-control" maxlength="100" required
                        value="<?= htmlspecialchars($formData['nama_klinik'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kota</label>
                    <input type="text" name="kota" class="form-control" maxlength="50" required
                        value="<?= htmlspecialchars($formData['kota'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">No. Telepon</label>
                    <input type="text" name="telp" class="form-control" maxlength="20" required
                        value="<?= htmlspecialchars($formData['telp'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2" required><?= htmlspecialchars($formData['alamat'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <?php if ($editData): ?>
                    <a href="identitas_klinik.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Data Identitas Klinik -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold py-3">Daftar Identitas Klinik</div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width: 90px;">ID</th>
                    <th>Nama Klinik</th>
                    <th>Alamat</th>
                    <th>Kota</th>
                    <th>Telp</th>
                    <th class="text-center" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($klinikList->num_rows > 0): ?>
                    <?php while ($row = $klinikList->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= (int)$row['id_klinik'] ?></td>
                            <td><?= htmlspecialchars($row['nama_klinik']) ?></td>
                            <td><?= htmlspecialchars($row['alamat']) ?></td>
                            <td><?= htmlspecialchars($row['kota']) ?></td>
                            <td><?= htmlspecialchars($row['telp']) ?></td>
                            <td class="text-center">
                                <a href="identitas_klinik.php?edit=<?= (int)$row['id_klinik'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">Belum ada data identitas klinik.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require 'footer.php'; ?>