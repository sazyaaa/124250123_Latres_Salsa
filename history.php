<?php
require_once 'auth.php';
require_once 'koneksi.php';

$stmt = $pdo->prepare("
    SELECT p.id, l.nama AS nama_lab, p.tanggal, p.waktu, p.keperluan, p.created_at
    FROM peminjaman p
    JOIN laboratorium l ON p.laboratorium_id = l.id
    WHERE p.user_id = ?
    ORDER BY p.tanggal DESC, p.waktu DESC
");
$stmt->execute([$_SESSION['user_id']]);
$semua_peminjaman = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Booking Lab</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="index.php">🖥️ Booking Lab</a>
    <div class="navbar-nav">
        <a href="index.php"   class="nav-link">Home</a>
        <a href="add.php"     class="nav-link">+ Pinjam</a>
        <a href="history.php" class="nav-link active">Riwayat</a>
        <a href="logout.php"  class="nav-link danger">Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <div>
            <div class="page-title">📜 Riwayat Peminjaman</div>
            <div class="page-subtitle">Semua peminjaman laboratorium yang pernah kamu buat</div>
        </div>
        <a href="add.php" class="btn btn-primary">+ Pinjam Baru</a>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Data peminjaman berhasil dihapus.</div>
    <?php endif; ?>
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Data peminjaman berhasil diperbarui.</div>
    <?php endif; ?>

    <?php if (empty($semua_peminjaman)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <p>Belum ada riwayat peminjaman</p>
            <a href="add.php" class="btn btn-primary mt-2">Mulai Pinjam</a>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Laboratorium</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Keperluan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($semua_peminjaman as $p): ?>
                        <tr>
                            <td><span class="badge badge-blue">#<?= $p['id'] ?></span></td>

                            <td><strong><?= htmlspecialchars($p['nama_lab']) ?></strong></td>

                            <td>📅 <?= date('d M Y', strtotime($p['tanggal'])) ?></strong></td>
                            <td>⏰ <?= $p['waktu'] ?></td>

                            <td><?= htmlspecialchars(mb_strimwidth($p['keperluan'], 0, 50, '...')) ?></td>

                            <td>
                                <div class="d-flex gap-1">
                                    <a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-warning" style="font-size:0.8rem;padding:0.35rem 0.8rem;">
                                        ✏️ Edit
                                    </a>
                                    <a href="delete.php?id=<?= $p['id'] ?>" class="btn btn-danger" style="font-size:0.8rem;padding:0.35rem 0.8rem;"
                                       onclick="return confirm('Yakin ingin menghapus peminjaman ini?')">
                                        🗑️ Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted mt-2">Total: <?= count($semua_peminjaman) ?> peminjaman</p>
        </div>
    <?php endif; ?>

</div>
</body>
</html>
