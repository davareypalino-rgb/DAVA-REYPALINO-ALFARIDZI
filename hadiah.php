<?php
session_start();
require_once 'koneksi.php';
function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
$edit_hadiah = null;
$form = ['kode_hadiah'=>'', 'nama_hadiah'=>'', 'stok'=>'', 'poin_tukar'=>'', 'status'=>'Tersedia'];
$daftar_status = ['Tersedia', 'Habis'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'kode_hadiah' => trim((string)($_POST['kode_hadiah'] ?? '')),
        'nama_hadiah' => trim((string)($_POST['nama_hadiah'] ?? '')),
        'stok' => trim((string)($_POST['stok'] ?? '')),
        'poin_tukar' => trim((string)($_POST['poin_tukar'] ?? '')),
        'status' => trim((string)($_POST['status'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['kode_hadiah'] === '') {
            $message = 'Kode hadiah tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM hadiah WHERE kode_hadiah = ?');
            $stmt->bind_param('s', $form['kode_hadiah']);
            if ($stmt->execute()) {
                header('Location: hadiah.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data. Periksa apakah data digunakan tabel lain.';
            $stmt->close();
        }
        $form = ['kode_hadiah'=>'', 'nama_hadiah'=>'', 'stok'=>'', 'poin_tukar'=>'', 'status'=>'Tersedia'];
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        if (in_array('', $form, true)) {
            $message = 'Semua data hadiah wajib diisi!';
        } elseif (strlen($form['kode_hadiah']) > 5 || strlen($form['nama_hadiah']) > 50) {
            $message = 'Panjang salah satu data melebihi batas kolom database.';
        } elseif (!ctype_digit($form['stok']) || !ctype_digit($form['poin_tukar'])) {
            $message = 'Stok dan poin tukar harus berupa angka bulat tidak negatif.';
        } elseif (!in_array($form['status'], $daftar_status, true)) {
            $message = 'Status hadiah tidak valid.';
        } else {
            $kode = $form['kode_hadiah'];
            $nama = $form['nama_hadiah'];
            $stok = (int)$form['stok'];
            $poin = (int)$form['poin_tukar'];
            $status = $form['status'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT kode_hadiah FROM hadiah WHERE kode_hadiah = ?');
                $cek->bind_param('s', $kode);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'Kode hadiah sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO hadiah (kode_hadiah, nama_hadiah, stok, poin_tukar, status)
                    VALUES (?, ?, ?, ?, ?)');
                    $stmt->bind_param('ssiis', $kode, $nama, $stok, $poin, $status);
                    if ($stmt->execute()) {
                        header('Location: hadiah.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE hadiah SET nama_hadiah = ?, stok = ?, poin_tukar = ?, status = ?
                WHERE kode_hadiah = ?');
                $stmt->bind_param('siiss', $nama, $stok, $poin, $status, $kode);
                if ($stmt->execute()) {
                    header('Location: hadiah.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_hadiah = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $kode_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM hadiah WHERE kode_hadiah = ?');
    $stmt->bind_param('s', $kode_edit);
    $stmt->execute();
    $edit_hadiah = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($edit_hadiah) {
        $form = $edit_hadiah;
    } else {
        $message = 'Data hadiah tidak ditemukan!';
    }
}
$result = $koneksi->query('SELECT * FROM hadiah ORDER BY kode_hadiah ASC');
if (!$result) {
    $message = 'Gagal menampilkan data hadiah: ' . $koneksi->error;
}
$pesan_sukses = [
    'tambah' => 'Data hadiah berhasil ditambahkan.',
    'ubah' => 'Data hadiah berhasil diperbarui.',
    'hapus' => 'Data hadiah berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Hadiah - Bank Sampah</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Im@_Website</h1>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="nasabah.php">Data Nasabah</a></li>
                <li><a href="petugas.php">Data Petugas</a></li>
                <li><a href="hadiah.php">Data Hadiah</a></li>
                <li><a href="jenis_sampah.php">Data Jenis Sampah</a></li>
                <li><a href="setoran.php">Data Setoran</a></li>
                <li><a href="penukaran.php">Data Penukaran</a></li>
                <li><a href="detail_setoran.php">Detail Setoran</a></li>
            </ul>
        </nav>
    </header>
    <div class="sidebar">
        <h2>Bank Sampah</h2>
        <a href="index.php">Dashboard</a>
        <a href="nasabah.php">Data Nasabah</a>
        <a href="petugas.php">Data Petugas</a>
        <a href="hadiah.php" class="active">Data Hadiah</a>
        <a href="jenis_sampah.php">Data Jenis Sampah</a>
        <a href="setoran.php">Data Setoran</a>
        <a href="penukaran.php">Data Penukaran</a>
        <a href="detail_setoran.php">Detail Setoran</a>
    </div>
    <div class="container">
        <h2>Data Hadiah</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="hadiah.php">
            <h3><?= $edit_hadiah ? 'Edit Hadiah' : 'Tambah Hadiah' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_hadiah ? 'ubah' : 'tambah' ?>">
            <label for="kode_hadiah">Kode Hadiah:</label>
            <input type="text" id="kode_hadiah" name="kode_hadiah" maxlength="5"
                   value="<?= aman($form['kode_hadiah']) ?>"
                   placeholder="Contoh: H001" <?= $edit_hadiah ? 'readonly' : '' ?> required>
            <label for="nama_hadiah">Nama Hadiah:</label>
            <input type="text" id="nama_hadiah" name="nama_hadiah" maxlength="50"
                   value="<?= aman($form['nama_hadiah']) ?>" placeholder="Nama hadiah" required>
            <label for="stok">Stok:</label>
            <input type="number" id="stok" name="stok" min="0" step="1"
                   value="<?= aman($form['stok']) ?>" placeholder="Contoh: 10" required>
            <label for="poin_tukar">Poin Tukar:</label>
            <input type="number" id="poin_tukar" name="poin_tukar" min="0" step="1"
                   value="<?= aman($form['poin_tukar']) ?>" placeholder="Contoh: 500" required>
            <label for="status">Status:</label>
            <select id="status" name="status" required>
                <?php foreach ($daftar_status as $s): ?>
                    <option value="<?= aman($s) ?>" <?= $form['status'] === $s ? 'selected' : '' ?>><?= aman($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit"><?= $edit_hadiah ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_hadiah): ?>
                <a href="hadiah.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Kode Hadiah</th>
                        <th>Nama Hadiah</th>
                        <th>Stok</th>
                        <th>Poin Tukar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['kode_hadiah']) ?></td>
                        <td><?= aman($row['nama_hadiah']) ?></td>
                        <td><?= aman($row['stok']) ?></td>
                        <td><?= aman($row['poin_tukar']) ?></td>
                        <td><?= aman($row['status']) ?></td>
                        <td>
                            <a href="hadiah.php?edit=<?= urlencode($row['kode_hadiah']) ?>" class="btn-edit">Edit</a>
                            <form method="POST" action="hadiah.php" style="display:inline; padding:0; margin:0; border:0;
                            box-shadow:none; background:transparent;"
                                onsubmit="return confirm('Yakin ingin menghapus data hadiah ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="kode_hadiah" value="<?= aman($row['kode_hadiah']) ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">Belum ada data hadiah.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); ?>