<?php

require_once 'auth.php';
require_once 'koneksi.php';

$id = $_GET['id'] ?? '';

if (empty($id)) {
    header("Location: history.php");
    exit();
}
$stmt = $pdo->prepare("
    SELECT p.*, l.nama AS nama_lab
    FROM peminjaman p
    JOIN laboratorium l ON p.laboratorium_id = l.id
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$id, $_SESSION['user_id']]);
$peminjaman = $stmt->fetch();

if (!$peminjaman) {
    header("Location: history.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi'])) {
    $del = $pdo->prepare("DELETE FROM peminjaman WHERE id = ? AND user_id = ?");
    $del->execute([$id, $_SESSION['user_id']]);

    header("Location: history.php?deleted=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Peminjaman - Booking Lab</title>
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
    <div style="max-width:500px;margin:3rem auto;">
        <div class="card" style="text-align:center;">

            <div style="font-size:3rem;margin-bottom:1rem;">🗑️</div>
            <h2 style="margin-bottom:0.5rem;color:var(--danger);">Hapus Peminjaman?</h2>
            <p class="text-muted mb-2">Tindakan ini tidak dapat dibatalkan.</p>

            <div style="background:#fee2e2;border-radius:10px;padding:1rem;margin:1rem 0;text-align:left;">
                <p><strong>Lab:</strong> <?= htmlspecialchars($peminjaman['nama_lab']) ?></p>
                <p><strong>Tanggal:</strong> <?= date('d M Y', strtotime($peminjaman['tanggal'])) ?></p>
                <p><strong>Waktu:</strong> <?= $peminjaman['waktu'] ?></p>
                <p><strong>Keperluan:</strong> <?= htmlspecialchars($peminjaman['keperluan']) ?></p>
            </div>

            <form method="POST" action="delete.php?id=<?= $id ?>">
                <div class="d-flex gap-1" style="justify-content:center;">
                    <button type="submit" name="konfirmasi" value="1" class="btn btn-danger">
                        Ya, Hapus!
                    </button>
                    <a href="history.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>

        </div>
    </div>
</div>
</body>
</html>
