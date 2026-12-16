<?php
session_start();
require_once 'koneksi.php';
function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Deteksi kolom aktual di tabel penukaran agar sesuai dengan struktur database di phpMyAdmin
$cols = [];
$res_cols = $koneksi->query('SHOW COLUMNS FROM penukaran');
if ($res_cols) {
    while ($c = $res_cols->fetch_assoc()) {
        $cols[] = $c['Field'];
    }
}
$col_id = in_array('id_penukaran', $cols, true) ? 'id_penukaran' : ($cols[0] ?? 'id_penukaran');
$col_nasabah = in_array('id_nasabah', $cols, true) ? 'id_nasabah' : null;
$col_petugas = in_array('id_petugas', $cols, true) ? 'id_petugas' : (in_array('kode_petugas', $cols, true) ? 'kode_petugas' : null);
$col_hadiah = in_array('id_hadiah', $cols, true) ? 'id_hadiah' : (in_array('kode_hadiah', $cols, true) ? 'kode_hadiah' : null);
$col_tgl = in_array('tgl_penukaran', $cols, true) ? 'tgl_penukaran' : (in_array('tanggal_penukaran', $cols, true) ? 'tanggal_penukaran' : (in_array('tanggal', $cols, true) ? 'tanggal' : null));

$message = '';
$edit_penukaran = null;
$form = ['id_penukaran' => '', 'id_nasabah' => '', 'id_petugas' => '', 'id_hadiah' => '', 'tgl_penukaran' => ''];

$daftar_nasabah = [];
if ($col_nasabah) {
    $res_n = $koneksi->query('SELECT id_nasabah, nama FROM nasabah ORDER BY id_nasabah ASC');
    if ($res_n) {
        while ($r = $res_n->fetch_assoc()) {
            $daftar_nasabah[] = $r;
        }
    }
}
$daftar_petugas = [];
if ($col_petugas) {
    $res_p = $koneksi->query('SELECT id_petugas, nama FROM petugas ORDER BY id_petugas ASC');
    if ($res_p) {
        while ($r = $res_p->fetch_assoc()) {
            $daftar_petugas[] = $r;
        }
    }
}
$daftar_hadiah = [];
if ($col_hadiah) {
    $res_h = $koneksi->query('SELECT kode_hadiah, nama_hadiah, poin_tukar FROM hadiah ORDER BY kode_hadiah ASC');
    if ($res_h) {
        while ($r = $res_h->fetch_assoc()) {
            $daftar_hadiah[] = $r;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_penukaran' => trim((string)($_POST['id_penukaran'] ?? '')),
        'id_nasabah' => trim((string)($_POST['id_nasabah'] ?? '')),
        'id_petugas' => trim((string)($_POST['id_petugas'] ?? '')),
        'id_hadiah' => trim((string)($_POST['id_hadiah'] ?? '')),
        'tgl_penukaran' => trim((string)($_POST['tgl_penukaran'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_penukaran'] === '') {
            $message = 'ID penukaran tidak valid.';
        } else {
            $stmt = $koneksi->prepare("DELETE FROM penukaran WHERE `$col_id` = ?");
            $stmt->bind_param('s', $form['id_penukaran']);
            if ($stmt->execute()) {
                header('Location: penukaran.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data. Periksa apakah data digunakan tabel lain.';
            $stmt->close();
        }
        $form = ['id_penukaran' => '', 'id_nasabah' => '', 'id_petugas' => '', 'id_hadiah' => '', 'tgl_penukaran' => ''];
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $valid_tanggal = true;
        if ($col_tgl) {
            $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $form['tgl_penukaran']);
            $valid_tanggal = $tanggal && $tanggal->format('Y-m-d') === $form['tgl_penukaran'];
        }

        $kosong = ($form['id_penukaran'] === '')
            || ($col_nasabah && $form['id_nasabah'] === '')
            || ($col_petugas && $form['id_petugas'] === '')
            || ($col_hadiah && $form['id_hadiah'] === '')
            || ($col_tgl && $form['tgl_penukaran'] === '');

        if ($kosong) {
            $message = 'Semua data penukaran wajib diisi!';
        } elseif (strlen($form['id_penukaran']) > 5 || ($col_nasabah && strlen($form['id_nasabah']) > 5) ||
                ($col_petugas && strlen($form['id_petugas']) > 5) || ($col_hadiah && strlen($form['id_hadiah']) > 5)) {
            $message = 'Panjang ID melebihi batas kolom database (maksimal 5 karakter).';
        } elseif (!$valid_tanggal) {
            $message = 'Tanggal penukaran tidak valid.';
        } else {
            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare("SELECT `$col_id` FROM penukaran WHERE `$col_id` = ?");
                $cek->bind_param('s', $form['id_penukaran']);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID penukaran sudah terdaftar!';
                } else {
                    $ins_cols = ["`$col_id`"];
                    $ins_vals = [$form['id_penukaran']];
                    if ($col_nasabah) { $ins_cols[] = "`$col_nasabah`"; $ins_vals[] = $form['id_nasabah']; }
                    if ($col_petugas) { $ins_cols[] = "`$col_petugas`"; $ins_vals[] = $form['id_petugas']; }
                    if ($col_hadiah)  { $ins_cols[] = "`$col_hadiah`";  $ins_vals[] = $form['id_hadiah']; }
                    if ($col_tgl)     { $ins_cols[] = "`$col_tgl`";     $ins_vals[] = $form['tgl_penukaran']; }

                    $placeholders = implode(', ', array_fill(0, count($ins_cols), '?'));
                    $types = str_repeat('s', count($ins_vals));
                    $sql = 'INSERT INTO penukaran (' . implode(', ', $ins_cols) . ") VALUES ($placeholders)";
                    $stmt = $koneksi->prepare($sql);
                    $stmt->bind_param($types, ...$ins_vals);
                    if ($stmt->execute()) {
                        header('Location: penukaran.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $upd_sets = [];
                $upd_vals = [];
                if ($col_nasabah) { $upd_sets[] = "`$col_nasabah` = ?"; $upd_vals[] = $form['id_nasabah']; }
                if ($col_petugas) { $upd_sets[] = "`$col_petugas` = ?"; $upd_vals[] = $form['id_petugas']; }
                if ($col_hadiah)  { $upd_sets[] = "`$col_hadiah` = ?";  $upd_vals[] = $form['id_hadiah']; }
                if ($col_tgl)     { $upd_sets[] = "`$col_tgl` = ?";     $upd_vals[] = $form['tgl_penukaran']; }
                $upd_vals[] = $form['id_penukaran'];

                $types = str_repeat('s', count($upd_vals));
                $sql = 'UPDATE penukaran SET ' . implode(', ', $upd_sets) . " WHERE `$col_id` = ?";
                $stmt = $koneksi->prepare($sql);
                $stmt->bind_param($types, ...$upd_vals);
                if ($stmt->execute()) {
                    header('Location: penukaran.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_penukaran = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare("SELECT * FROM penukaran WHERE `$col_id` = ?");
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_penukaran = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($edit_penukaran) {
        $form = [
            'id_penukaran' => $edit_penukaran[$col_id] ?? '',
            'id_nasabah' => $col_nasabah ? ($edit_penukaran[$col_nasabah] ?? '') : '',
            'id_petugas' => $col_petugas ? ($edit_penukaran[$col_petugas] ?? '') : '',
            'id_hadiah' => $col_hadiah ? ($edit_penukaran[$col_hadiah] ?? '') : '',
            'tgl_penukaran' => $col_tgl ? ($edit_penukaran[$col_tgl] ?? '') : '',
        ];
    } else {
        $message = 'Data penukaran tidak ditemukan!';
    }
}

$select_parts = ['pk.*'];
$joins = [];
if ($col_nasabah) {
    $select_parts[] = 'n.nama AS nama_nasabah';
    $joins[] = "LEFT JOIN nasabah n ON pk.`$col_nasabah` = n.id_nasabah";
}
if ($col_petugas) {
    $select_parts[] = 'p.nama AS nama_petugas';
    $joins[] = "LEFT JOIN petugas p ON pk.`$col_petugas` = p.id_petugas";
}
if ($col_hadiah) {
    $select_parts[] = 'h.nama_hadiah, h.poin_tukar';
    $joins[] = "LEFT JOIN hadiah h ON pk.`$col_hadiah` = h.kode_hadiah";
}
$sql_list = 'SELECT ' . implode(', ', $select_parts) . ' FROM penukaran pk ' . implode(' ', $joins) . " ORDER BY pk.`$col_id` ASC";
$result = $koneksi->query($sql_list);
if (!$result) {
    $message = 'Gagal menampilkan data penukaran: ' . $koneksi->error;
}
$pesan_sukses = [
    'tambah' => 'Data penukaran berhasil ditambahkan.',
    'ubah' => 'Data penukaran berhasil diperbarui.',
    'hapus' => 'Data penukaran berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penukaran - Bank Sampah</title>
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
        <a href="hadiah.php">Data Hadiah</a>
        <a href="jenis_sampah.php">Data Jenis Sampah</a>
        <a href="setoran.php">Data Setoran</a>
        <a href="penukaran.php" class="active">Data Penukaran</a>
        <a href="detail_setoran.php">Detail Setoran</a>
    </div>
    <div class="container">
        <h2>Data Penukaran Hadiah</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="penukaran.php">
            <h3><?= $edit_penukaran ? 'Edit Penukaran' : 'Tambah Penukaran' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_penukaran ? 'ubah' : 'tambah' ?>">
            <label for="id_penukaran">ID Penukaran:</label>
            <input type="text" id="id_penukaran" name="id_penukaran" maxlength="5"
                   value="<?= aman($form['id_penukaran']) ?>"
                   placeholder="Contoh: T001" <?= $edit_penukaran ? 'readonly' : '' ?> required>
            <?php if ($col_nasabah): ?>
            <label for="id_nasabah">Nasabah:</label>
            <select id="id_nasabah" name="id_nasabah" required>
                <option value="">-- Pilih Nasabah --</option>
                <?php foreach ($daftar_nasabah as $n): ?>
                    <option value="<?= aman($n['id_nasabah']) ?>" <?= $form['id_nasabah'] === $n['id_nasabah'] ? 'selected' : '' ?>>
                        <?= aman($n['id_nasabah'] . ' - ' . $n['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <?php if ($col_petugas): ?>
            <label for="id_petugas">Petugas:</label>
            <select id="id_petugas" name="id_petugas" required>
                <option value="">-- Pilih Petugas --</option>
                <?php foreach ($daftar_petugas as $p): ?>
                    <option value="<?= aman($p['id_petugas']) ?>" <?= $form['id_petugas'] === $p['id_petugas'] ? 'selected' : '' ?>>
                        <?= aman($p['id_petugas'] . ' - ' . $p['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <?php if ($col_hadiah): ?>
            <label for="id_hadiah">Hadiah:</label>
            <select id="id_hadiah" name="id_hadiah" required>
                <option value="">-- Pilih Hadiah --</option>
                <?php foreach ($daftar_hadiah as $h): ?>
                    <option value="<?= aman($h['kode_hadiah']) ?>" <?= $form['id_hadiah'] === $h['kode_hadiah'] ? 'selected' : '' ?>>
                        <?= aman($h['kode_hadiah'] . ' - ' . $h['nama_hadiah'] . ' (' . $h['poin_tukar'] . ' poin)') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <?php if ($col_tgl): ?>
            <label for="tgl_penukaran">Tanggal Penukaran:</label>
            <input type="date" id="tgl_penukaran" name="tgl_penukaran"
                   value="<?= aman($form['tgl_penukaran']) ?>" required>
            <?php endif; ?>
            <button type="submit"><?= $edit_penukaran ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_penukaran): ?>
                <a href="penukaran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Penukaran</th>
                        <?php if ($col_nasabah): ?><th>Nasabah</th><?php endif; ?>
                        <?php if ($col_petugas): ?><th>Petugas</th><?php endif; ?>
                        <?php if ($col_hadiah): ?><th>Hadiah</th><?php endif; ?>
                        <?php if ($col_tgl): ?><th>Tanggal Penukaran</th><?php endif; ?>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row[$col_id]) ?></td>
                        <?php if ($col_nasabah): ?>
                        <td><?= aman($row[$col_nasabah] . (!empty($row['nama_nasabah']) ? ' - ' . $row['nama_nasabah'] : '')) ?></td>
                        <?php endif; ?>
                        <?php if ($col_petugas): ?>
                        <td><?= aman($row[$col_petugas] . (!empty($row['nama_petugas']) ? ' - ' . $row['nama_petugas'] : '')) ?></td>
                        <?php endif; ?>
                        <?php if ($col_hadiah): ?>
                        <td><?= aman($row[$col_hadiah] . (!empty($row['nama_hadiah']) ? ' - ' . $row['nama_hadiah'] : '')) ?></td>
                        <?php endif; ?>
                        <?php if ($col_tgl): ?>
                        <td><?= aman(date('d-m-Y', strtotime($row[$col_tgl]))) ?></td>
                        <?php endif; ?>
                        <td>
                            <a href="penukaran.php?edit=<?= urlencode($row[$col_id]) ?>" class="btn-edit">Edit</a>
                            <form method="POST" action="penukaran.php" style="display:inline; padding:0; margin:0; border:0;
                            box-shadow:none; background:transparent;"
                                onsubmit="return confirm('Yakin ingin menghapus data penukaran ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_penukaran" value="<?= aman($row[$col_id]) ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">Belum ada data penukaran.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); ?>