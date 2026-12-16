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
$edit_petugas = null;
$form = ['id_petugas'=>'', 'nama'=>'', 'no_hp'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_petugas' => trim((string)($_POST['id_petugas'] ?? '')),
        'nama' => trim((string)($_POST['nama'] ?? '')),
        'no_hp' => trim((string)($_POST['no_hp'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_petugas'] === '') {
            $message = 'ID petugas tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM petugas WHERE id_petugas = ?');
            $stmt->bind_param('s', $form['id_petugas']);
            if ($stmt->execute()) {
                header('Location: petugas.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data. Periksa apakah data digunakan tabel lain.';
            $stmt->close();
        }
        $form = ['id_petugas'=>'', 'nama'=>'', 'no_hp'=>''];
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        if (in_array('', $form, true)) {
            $message = 'Semua data petugas wajib diisi!';
        } elseif (strlen($form['id_petugas']) > 5 || strlen($form['nama']) > 100 ||
                strlen($form['no_hp']) > 20) {
            $message = 'Panjang salah satu data melebihi batas kolom database.';
        } elseif (!preg_match('/^[0-9]{10,15}$/', $form['no_hp'])) {
            $message = 'Nomor HP harus terdiri dari 10 sampai 15 digit angka.';
        } else {
            $id = $form['id_petugas'];
            $nama = $form['nama'];
            $hp = $form['no_hp'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_petugas FROM petugas WHERE id_petugas = ?');
                $cek->bind_param('s', $id);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID petugas sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO petugas (id_petugas, nama, no_hp) VALUES (?, ?, ?)');
                    $stmt->bind_param('sss', $id, $nama, $hp);
                    if ($stmt->execute()) {
                        header('Location: petugas.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE petugas SET nama = ?, no_hp = ? WHERE id_petugas = ?');
                $stmt->bind_param('sss', $nama, $hp, $id);
                if ($stmt->execute()) {
                    header('Location: petugas.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_petugas = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM petugas WHERE id_petugas = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_petugas = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($edit_petugas) {
        $form = $edit_petugas;
    } else {
        $message = 'Data petugas tidak ditemukan!';
    }
}
$result = $koneksi->query('SELECT * FROM petugas ORDER BY id_petugas ASC');
if (!$result) {
    $message = 'Gagal menampilkan data petugas: ' . $koneksi->error;
}
$pesan_sukses = [
    'tambah' => 'Data petugas berhasil ditambahkan.',
    'ubah' => 'Data petugas berhasil diperbarui.',
    'hapus' => 'Data petugas berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Petugas - Bank Sampah</title>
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
        <a href="petugas.php" class="active">Data Petugas</a>
        <a href="hadiah.php">Data Hadiah</a>
        <a href="jenis_sampah.php">Data Jenis Sampah</a>
        <a href="setoran.php">Data Setoran</a>
        <a href="penukaran.php">Data Penukaran</a>
        <a href="detail_setoran.php">Detail Setoran</a>
    </div>
    <div class="container">
        <h2>Data Petugas</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="petugas.php">
            <h3><?= $edit_petugas ? 'Edit Petugas' : 'Tambah Petugas' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_petugas ? 'ubah' : 'tambah' ?>">
            <label for="id_petugas">ID Petugas:</label>
            <input type="text" id="id_petugas" name="id_petugas" maxlength="5"
                   value="<?= aman($form['id_petugas']) ?>"
                   placeholder="Contoh: P001" <?= $edit_petugas ? 'readonly' : '' ?> required>
            <label for="nama">Nama Petugas:</label>
            <input type="text" id="nama" name="nama" maxlength="100"
                   value="<?= aman($form['nama']) ?>" placeholder="Nama petugas" required>
            <label for="no_hp">Nomor HP:</label>
            <input type="tel" id="no_hp" name="no_hp" maxlength="15" minlength="10"
                   pattern="[0-9]{10,15}" value="<?= aman($form['no_hp']) ?>"
                   placeholder="Contoh: 081300000001" required>
            <button type="submit"><?= $edit_petugas ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_petugas): ?>
                <a href="petugas.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Petugas</th>
                        <th>Nama Petugas</th>
                        <th>No. HP</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_petugas']) ?></td>
                        <td><?= aman($row['nama']) ?></td>
                        <td><?= aman($row['no_hp']) ?></td>
                        <td>
                            <a href="petugas.php?edit=<?= urlencode($row['id_petugas']) ?>" class="btn-edit">Edit</a>
                            <form method="POST" action="petugas.php" style="display:inline; padding:0; margin:0; border:0;
                            box-shadow:none; background:transparent;"
                                onsubmit="return confirm('Yakin ingin menghapus data petugas ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_petugas" value="<?= aman($row['id_petugas']) ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center;">Belum ada data petugas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); ?>