<?php

require_once 'auth.php';
require_once 'koneksi.php';

$error   = "";
$today   = date('Y-m-d');
$id      = $_GET['id'] ?? $_POST['id'] ?? '';

$stmt = $pdo->prepare("
    SELECT p.*, l.nama AS nama_lab
    FROM peminjaman p
    JOIN laboratorium l ON p.laboratorium_id = l.id
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$id, $_SESSION['user_id']]);
$peminjaman = $stmt->fetch();

if (!$peminjaman) {
    die("<div class='alert alert-danger' style='margin:2rem;'>Data tidak ditemukan atau akses ditolak.</div>");
}

$stmt2 = $pdo->query("SELECT id, nama FROM laboratorium ORDER BY nama");
$daftar_lab = $stmt2->fetchAll();

$waktu_list = ['08:00', '10:30', '13:00', '15:30'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $lab_id    = $_POST['laboratorium_id'] ?? '';
    $tanggal   = $_POST['tanggal']         ?? '';
    $waktu     = $_POST['waktu']           ?? '';
    $keperluan = trim($_POST['keperluan']  ?? '');

    if (empty($lab_id) || empty($tanggal) || empty($waktu) || empty($keperluan)) {
        $error = "Semua field wajib diisi.";
    } else {
        $cek = $pdo->prepare("
            SELECT id FROM peminjaman
            WHERE laboratorium_id = ? AND tanggal = ? AND waktu = ? AND id != ?
        ");
        $cek->execute([$lab_id, $tanggal, $waktu, $id]);

        if ($cek->fetch()) {
            $error = "Waktu yang dipilih sudah tidak tersedia.";
        } else {
            $upd = $pdo->prepare("
                UPDATE peminjaman
                SET laboratorium_id = ?, tanggal = ?, waktu = ?, keperluan = ?
                WHERE id = ? AND user_id = ?
            ");
            $upd->execute([$lab_id, $tanggal, $waktu, $keperluan, $id, $_SESSION['user_id']]);

            header("Location: history.php?updated=1");
            exit();
        }
    }
}

$val_lab    = $_POST['laboratorium_id'] ?? $peminjaman['laboratorium_id'];
$val_tgl    = $_POST['tanggal']         ?? $peminjaman['tanggal'];
$val_waktu  = $_POST['waktu']           ?? $peminjaman['waktu'];
$val_kep    = $_POST['keperluan']       ?? $peminjaman['keperluan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Peminjaman - Booking Lab</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="index.php">🖥️ Booking Lab</a>
    <div class="navbar-nav">
        <a href="index.php"   class="nav-link">Home</a>
        <a href="add.php"     class="nav-link">+ Pinjam</a>
        <a href="history.php" class="nav-link">Riwayat</a>
        <a href="logout.php"  class="nav-link danger">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">✏️ Edit Peminjaman</div>
            <div class="page-subtitle">Ubah data peminjaman #<?= $id ?></div>
        </div>
        <a href="history.php" class="btn btn-secondary">← Kembali</a>
    </div>

    <div class="card" style="max-width:600px;margin:0 auto;">

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="edit.php">
            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="form-group">
                <label for="laboratorium_id">Laboratorium</label>
                <select name="laboratorium_id" id="laboratorium_id" required>
                    <option value="">-- Pilih Laboratorium --</option>
                    <?php foreach ($daftar_lab as $lab): ?>
                        <option value="<?= $lab['id'] ?>" <?= $val_lab == $lab['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($lab['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tanggal">Tanggal Peminjaman</label>
                <input type="date" id="tanggal" name="tanggal"
                       value="<?= htmlspecialchars($val_tgl) ?>" required>
            </div>

            <div class="form-group">
                <label>Waktu Peminjaman</label>
                <div class="radio-group">
                    <?php foreach ($waktu_list as $w): ?>
                    <label class="radio-option">
                        <input type="radio" name="waktu" value="<?= $w ?>"
                               <?= $val_waktu === $w ? 'checked' : '' ?> required>
                        <?= $w ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="keperluan">Keperluan / Keterangan</label>
                <textarea id="keperluan" name="keperluan" required><?= htmlspecialchars($val_kep) ?></textarea>
            </div>

            <div class="d-flex gap-1">
                <button type="submit" class="btn btn-warning">💾 Simpan Perubahan</button>
                <a href="history.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
