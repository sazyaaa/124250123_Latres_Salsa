<?php

require_once 'auth.php';
require_once 'koneksi.php';

$error   = "";
$success = "";
$today   = date('Y-m-d');

$stmt = $pdo->query("SELECT id, nama FROM laboratorium ORDER BY nama");
$daftar_lab = $stmt->fetchAll();

$waktu_list = ['08:00', '10:30', '13:00', '15:30'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $lab_id    = $_POST['laboratorium_id'] ?? '';
    $tanggal   = $_POST['tanggal']         ?? '';
    $waktu     = $_POST['waktu']           ?? '';
    $keperluan = trim($_POST['keperluan']  ?? '');

    if (empty($lab_id) || empty($tanggal) || empty($waktu) || empty($keperluan)) {
        $error = "Semua field wajib diisi.";
    } elseif ($tanggal < $today) {
        $error = "Tanggal peminjaman tidak boleh di masa lalu.";
    } else {
        $cek = $pdo->prepare("
            SELECT id FROM peminjaman
            WHERE laboratorium_id = ? AND tanggal = ? AND waktu = ?
        ");
        $cek->execute([$lab_id, $tanggal, $waktu]);

        if ($cek->fetch()) {
            $error = "Waktu yang dipilih sudah tidak tersedia untuk laboratorium ini.";
        } else {
            $ins = $pdo->prepare("
                INSERT INTO peminjaman (user_id, laboratorium_id, tanggal, waktu, keperluan)
                VALUES (?, ?, ?, ?, ?)
            ");
            $ins->execute([$_SESSION['user_id'], $lab_id, $tanggal, $waktu, $keperluan]);

            header("Location: index.php?success=1");
            exit();
        }
    }
}

$preselect_lab = $_GET['lab_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pinjam Laboratorium - Booking Lab</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="index.php">🖥️ Booking Lab</a>
    <div class="navbar-nav">
        <a href="index.php"   class="nav-link">Home</a>
        <a href="add.php"     class="nav-link active">+ Pinjam</a>
        <a href="history.php" class="nav-link">Riwayat</a>
        <a href="logout.php"  class="nav-link danger">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">📝 Form Peminjaman</div>
            <div class="page-subtitle">Isi form berikut untuk meminjam laboratorium</div>
        </div>
        <a href="index.php" class="btn btn-secondary">← Kembali</a>
    </div>

    <div class="card" style="max-width:600px;margin:0 auto;">

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="add.php">

            <div class="form-group">
                <label for="laboratorium_id">Laboratorium</label>
                <select name="laboratorium_id" id="laboratorium_id" required>
                    <option value="">-- Pilih Laboratorium --</option>
                    <?php foreach ($daftar_lab as $lab): ?>
                        <option
                            value="<?= $lab['id'] ?>"
                            <?= ($preselect_lab == $lab['id'] || ($_POST['laboratorium_id'] ?? '') == $lab['id']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($lab['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tanggal">Tanggal Peminjaman</label>
                <input
                    type="date"
                    id="tanggal"
                    name="tanggal"
                    min="<?= $today ?>"
                    value="<?= htmlspecialchars($_POST['tanggal'] ?? $today) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Waktu Peminjaman</label>
                <div class="radio-group">
                    <?php foreach ($waktu_list as $w): ?>
                    <label class="radio-option">
                        <input
                            type="radio"
                            name="waktu"
                            value="<?= $w ?>"
                            <?= (($_POST['waktu'] ?? '') === $w) ? 'checked' : '' ?>
                            required
                        >
                        <?= $w ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="keperluan">Keperluan / Keterangan</label>
                <textarea
                    id="keperluan"
                    name="keperluan"
                    placeholder="Contoh: Praktikum Jaringan Komputer - Kelompok 3"
                    required
                ><?= htmlspecialchars($_POST['keperluan'] ?? '') ?></textarea>
            </div>

            <div class="d-flex gap-1">
                <button type="submit" class="btn btn-primary">Ajukan Peminjaman</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </div>

        </form>
    </div>
</div>
</body>
</html>
