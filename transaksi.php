<?php
require 'config.php';
require 'auth.php';
$error = '';
$nextNo = generateNoKwitansi($conn);

// Proses Simpan Transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tgl_kwitansi = $_POST['tgl_kwitansi'];
    $no_kwitansi = generateNoKwitansi($conn, $tgl_kwitansi);
    $no_pasien = $_POST['no_pasien'];
    $kode_dokter = $_POST['kode_dokter'];
    $kode_obats = $_POST['kode_obat'] ?? [];
    $qtys = $_POST['qty'] ?? [];

    $conn->begin_transaction();
    try {
        // Ambil tarif dokter dari tabel master
        $stmtDok = $conn->prepare("SELECT tarif FROM dokter WHERE kode_dokter = ?");
        $stmtDok->bind_param("s", $kode_dokter);
        $stmtDok->execute();
        $dokter = $stmtDok->get_result()->fetch_assoc();
        if (!$dokter) {
            throw new Exception("Dokter tidak ditemukan.");
        }
        $tarifDokter = (int)$dokter['tarif'];

        $totalObat = 0;
        $items = [];

        // Validasi stok & hitung subtotal obat
        $stmtObat = $conn->prepare("SELECT nama_obat, harga, stok FROM obat WHERE kode_obat = ? FOR UPDATE");
        for ($i = 0; $i < count($kode_obats); $i++) {
            $kode = $kode_obats[$i];
            $qty = (int)$qtys[$i];
            if ($kode === '' || $qty <= 0) continue;

            $stmtObat->bind_param("s", $kode);
            $stmtObat->execute();
            $obat = $stmtObat->get_result()->fetch_assoc();
            if (!$obat) {
                throw new Exception("Obat $kode tidak ditemukan.");
            }
            if ($qty > $obat['stok']) {
                throw new Exception("Stok {$obat['nama_obat']} tidak mencukupi (Tersedia: {$obat['stok']}).");
            }
            $jumlah = $obat['harga'] * $qty;
            $totalObat += $jumlah;
            $items[] = ['kode_obat' => $kode, 'qty' => $qty, 'jumlah' => $jumlah];
        }

        $totalBayar = $tarifDokter + $totalObat;

        // Simpan ke tabel kwitansi
        $stmtKw = $conn->prepare("INSERT INTO kwitansi (no_kwitansi, tgl_kwitansi, no_pasien, kode_dokter, total_obat, total_bayar) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtKw->bind_param("ssssii", $no_kwitansi, $tgl_kwitansi, $no_pasien, $kode_dokter, $totalObat, $totalBayar);
        $stmtKw->execute();

        // Simpan detail & kurangi stok obat
        $stmtDet = $conn->prepare("INSERT INTO detail_kwitansi (no_kwitansi, kode_obat, qty, jumlah) VALUES (?, ?, ?, ?)");
        $stmtStok = $conn->prepare("UPDATE obat SET stok = stok - ? WHERE kode_obat = ?");
        foreach ($items as $item) {
            $stmtDet->bind_param("ssii", $no_kwitansi, $item['kode_obat'], $item['qty'], $item['jumlah']);
            $stmtDet->execute();
            $stmtStok->bind_param("is", $item['qty'], $item['kode_obat']);
            $stmtStok->execute();
        }

        $conn->commit();
        header("Location: cetak_kwitansi.php?no=" . urlencode($no_kwitansi));
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Transaksi gagal: " . $e->getMessage();
    }
}

$pasienResult = $conn->query("SELECT * FROM pasien ORDER BY nama_pasien ASC");
$pasienList = $pasienResult->fetch_all(MYSQLI_ASSOC);
$dokterList = $conn->query("SELECT * FROM dokter ORDER BY nama_dokter ASC");
$obatResult = $conn->query("SELECT * FROM obat WHERE stok > 0 ORDER BY nama_obat ASC");
$obatArray = $obatResult->fetch_all(MYSQLI_ASSOC);
require 'header.php';
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" id="formTransaksi">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Buat Kwitansi Pembayaran Baru</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">No Kwitansi (Otomatis)</label>
                        <input type="text" name="no_kwitansi" id="inputNoKwitansi" class="form-control bg-light fw-bold" value="<?= htmlspecialchars($nextNo) ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="inputPasien">Pasien</label>
                        <input type="text" id="inputPasien" class="form-control" list="daftarPasien"
                            placeholder="Ketik nama atau nomor pasien..." autocomplete="off" required>
                        <input type="hidden" name="no_pasien" id="inputNoPasien">
                        <datalist id="daftarPasien">
                            <?php foreach ($pasienList as $p): ?>
                                <option value="<?= htmlspecialchars($p['no_pasien'] . ' - ' . $p['nama_pasien'] . ' (' . $p['alamat'] . ')') ?>"
                                    data-no-pasien="<?= htmlspecialchars($p['no_pasien']) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Tanggal Kwitansi</label>
                        <input type="date" name="tgl_kwitansi" id="inputTgl" class="form-control" value="<?= date('Y-m-d') ?>" required onchange="updatePreviewNo()">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih Dokter</label>
                        <select name="kode_dokter" id="selectDokter" class="form-select" required onchange="hitungTotal()">
                            <option value="" data-tarif="0">-- Pilih Dokter --</option>
                            <?php while ($d = $dokterList->fetch_assoc()): ?>
                                <option value="<?= $d['kode_dokter'] ?>" data-tarif="<?= $d['tarif'] ?>">
                                    <?= htmlspecialchars($d['kode_dokter'] . ' - ' . $d['nama_dokter'] . ' (' . $d['spesialis'] . ') - ' . rupiah($d['tarif'])) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold">Rincian Obat</span>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="tambahBaris()">+ Tambah Obat</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table align-middle" id="tabelObat">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40%;">Obat</th>
                        <th>Harga</th>
                        <th style="width: 15%;">Qty</th>
                        <th>Jumlah</th>
                        <th style="width: 8%;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="bodyObat"></tbody>
            </table>
            <div class="row justify-content-end mt-3">
                <div class="col-md-5">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <th>Tarif Dokter</th>
                            <td class="text-end" id="txtTarifDokter">Rp. 0</td>
                        </tr>
                        <tr>
                            <th>Total Obat</th>
                            <td class="text-end" id="txtTotalObat">Rp. 0</td>
                        </tr>
                        <tr class="border-top fs-5 fw-bold text-primary">
                            <th>Total Bayar</th>
                            <td class="text-end" id="txtTotalBayar">Rp. 0</td>
                        </tr>
                    </table>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-bold">Simpan & Cetak Kwitansi</button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
const daftarObat = <?= json_encode($obatArray) ?>;

const inputPasien = document.getElementById('inputPasien');
const inputNoPasien = document.getElementById('inputNoPasien');
const opsiPasien = Array.from(document.querySelectorAll('#daftarPasien option'));

function sinkronkanPasien() {
    const pasienTerpilih = opsiPasien.find(opsi => opsi.value === inputPasien.value);
    inputNoPasien.value = pasienTerpilih ? pasienTerpilih.dataset.noPasien : '';
    inputPasien.setCustomValidity(inputPasien.value && !pasienTerpilih ? 'Pilih pasien dari daftar saran.' : '');
}

inputPasien.addEventListener('input', sinkronkanPasien);

function formatRp(angka) {
    return 'Rp. ' + parseInt(angka || 0).toLocaleString('id-ID');
}

function updatePreviewNo() {
    const tgl = document.getElementById('inputTgl').value;
    if (!tgl) return;
    const [tahun, bulan] = tgl.split('-');
    const noInput = document.getElementById('inputNoKwitansi');
    const parts = noInput.value.split('/');
    if (parts.length === 4) {
        noInput.value = `${parts[0]}/${parts[1]}/${bulan}/${tahun}`;
    }
}

function tambahBaris() {
    let options = '<option value="" data-harga="0" data-stok="0">-- Pilih Obat --</option>';
    daftarObat.forEach(o => {
        options += `<option value="${o.kode_obat}" data-harga="${o.harga}" data-stok="${o.stok}">
            ${o.kode_obat} - ${o.nama_obat} (Stok: ${o.stok})
        </option>`;
    });
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
            <select name="kode_obat[]" class="form-select select-obat" onchange="updateBaris(this)">
                ${options}
            </select>
        </td>
        <td class="harga-obat">Rp. 0</td>
        <td>
            <input type="number" name="qty[]" class="form-control input-qty" value="1" min="1" onchange="hitungTotal()" onkeyup="hitungTotal()">
        </td>
        <td class="jumlah-obat fw-semibold">Rp. 0</td>
        <td>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove(); hitungTotal();">X</button>
        </td>
    `;
    document.getElementById('bodyObat').appendChild(tr);
}

function updateBaris(selectEl) {
    const tr = selectEl.closest('tr');
    const opt = selectEl.options[selectEl.selectedIndex];
    const harga = parseInt(opt.dataset.harga || 0);
    const stok = parseInt(opt.dataset.stok || 0);
    tr.querySelector('.harga-obat').textContent = formatRp(harga);
    const qtyInput = tr.querySelector('.input-qty');
    qtyInput.max = stok;
    if (parseInt(qtyInput.value) > stok && stok > 0) {
        qtyInput.value = stok;
    }
    hitungTotal();
}

function hitungTotal() {
    const dokSel = document.getElementById('selectDokter');
    const tarifDokter = parseInt(dokSel.options[dokSel.selectedIndex]?.dataset.tarif || 0);
    let totalObat = 0;
    document.querySelectorAll('#bodyObat tr').forEach(tr => {
        const sel = tr.querySelector('.select-obat');
        const harga = parseInt(sel.options[sel.selectedIndex]?.dataset.harga || 0);
        const qty = parseInt(tr.querySelector('.input-qty').value || 0);
        const jumlah = harga * qty;
        tr.querySelector('.jumlah-obat').textContent = formatRp(jumlah);
        totalObat += jumlah;
    });
    document.getElementById('txtTarifDokter').textContent = formatRp(tarifDokter);
    document.getElementById('txtTotalObat').textContent = formatRp(totalObat);
    document.getElementById('txtTotalBayar').textContent = formatRp(tarifDokter + totalObat);
}

tambahBaris();
</script>
<?php require 'footer.php'; ?>