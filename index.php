<?php
 
require_once 'auth.php';    
require_once 'koneksi.php';

$search      = trim($_GET['search'] ?? '');
$filter_waktu = $_GET['waktu'] ?? '';
$today       = date('Y-m-d');

$waktu_list = ['08:00', '10:30', '13:00', '15:30'];

$sql = "
    SELECT l.id, l.nama, l.deskripsi,
           -- Hitung slot yang sudah terpakai hari ini
           (SELECT COUNT(*) FROM peminjaman p
            WHERE p.laboratorium_id = l.id AND p.tanggal = ?) AS slot_terpakai
    FROM laboratorium l
    WHERE 1=1
";
$params = [$today];

if ($search !== '') {
    $sql   .= " AND l.nama LIKE ?";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$semua_lab = $stmt->fetchAll();

$stmt2 = $pdo->prepare("SELECT laboratorium_id, waktu FROM peminjaman WHERE tanggal = ?");
$stmt2->execute([$today]);
$terpakai_raw = $stmt2->fetchAll();

$terpakai = [];
foreach ($terpakai_raw as $row) {
    $terpakai[$row['laboratorium_id']][] = $row['waktu'];
}

$lab_tersedia = [];
foreach ($semua_lab as $lab) {
    $slot_kosong = [];
    foreach ($waktu_list as $w) {
        $sudah_dipakai = isset($terpakai[$lab['id']]) && in_array($w, $terpakai[$lab['id']]);

        if (!$sudah_dipakai) {
            if ($filter_waktu === '' || $filter_waktu === $w) {
                $slot_kosong[] = $w;
            }
        }
    }

    if (!empty($slot_kosong)) {
        $lab['slot_kosong'] = $slot_kosong;
        $lab_tersedia[] = $lab;
    }
}

$stmt3 = $pdo->prepare("
    SELECT p.id, l.nama AS nama_lab, p.tanggal, p.waktu, p.keperluan, p.created_at
    FROM peminjaman p
    JOIN laboratorium l ON p.laboratorium_id = l.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
    LIMIT 5
");
$stmt3->execute([$_SESSION['user_id']]);
$riwayat_terbaru = $stmt3->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Booking Lab</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a class="navbar-brand" href="index.php">🖥️ Booking Lab</a>
    <div class="navbar-nav">
        <a href="index.php"   class="nav-link active">Home</a>
        <a href="add.php"     class="nav-link">+ Pinjam</a>
        <a href="history.php" class="nav-link">Riwayat</a>
        <a href="logout.php"  class="nav-link danger">Logout</a>
    </div>
</nav>

<div class="container">

    <div class="page-header mt-2">
        <div>
            <div class="page-title">Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>! 👋</div>
            <div class="page-subtitle">Hari ini: <?= date('l, d F Y') ?></div>
        </div>
        <a href="add.php" class="btn btn-primary">+ Pinjam Laboratorium</a>
    </div>

    <form method="GET" action="index.php">
        <div class="search-bar">
            <input
                type="text"
                name="search"
                placeholder="🔍 Cari nama laboratorium..."
                value="<?= htmlspecialchars($search) ?>"
            >
            <select name="waktu">
                <option value="">Semua Waktu</option>
                <?php foreach ($waktu_list as $w): ?>
                    <option value="<?= $w ?>" <?= $filter_waktu === $w ? 'selected' : '' ?>>
                        <?= $w ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="index.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <div class="section-header">📋 Laboratorium Tersedia Hari Ini</div>

    <?php if (empty($lab_tersedia)): ?>
        <div class="empty-state">
            <div class="icon">🏫</div>
            <p>Tidak ada laboratorium yang tersedia</p>
            <p class="text-muted">Semua laboratorium sudah penuh atau tidak sesuai filter</p>
        </div>
    <?php else: ?>
        <div class="lab-grid">
            <?php foreach ($lab_tersedia as $lab): ?>
            <div class="lab-card">
                <div class="lab-card-name"><?= htmlspecialchars($lab['nama']) ?></div>
                <div class="lab-card-desc"><?= htmlspecialchars($lab['deskripsi']) ?></div>
                <div>
                    <strong style="font-size:0.82rem;color:var(--muted);">Slot tersedia:</strong><br>
                    <?php foreach ($lab['slot_kosong'] as $slot): ?>
                        <span class="slot-badge">⏰ <?= $slot ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="mt-2">
                    <a href="add.php?lab_id=<?= $lab['id'] ?>" class="btn btn-primary" style="font-size:0.85rem;padding:0.45rem 1rem;">
                        Pinjam
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="section-header">🕐 Peminjaman Terbaru Saya</div>

    <?php if (empty($riwayat_terbaru)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <p>Belum ada peminjaman</p>
            <a href="add.php" class="btn btn-primary mt-2">Mulai Pinjam</a>
        </div>
    <?php else: ?>
        <div class="lab-grid">
            <?php foreach ($riwayat_terbaru as $r): ?>
            <div class="card">
                <div class="card-title">🏫 <?= htmlspecialchars($r['nama_lab']) ?></div>
                <div class="card-meta">
                    📅 <?= date('d M Y', strtotime($r['tanggal'])) ?>
                    &nbsp;|&nbsp;
                    ⏰ <?= $r['waktu'] ?>
                </div>
                <p style="font-size:0.85rem;color:var(--muted);margin-top:0.5rem;">
                    <?= htmlspecialchars($r['keperluan']) ?>
                </p>
                <div class="d-flex gap-1 mt-2">
                    <a href="edit.php?id=<?= $r['id'] ?>" class="btn btn-warning" style="font-size:0.82rem;padding:0.4rem 0.9rem;">Edit</a>
                    <a href="delete.php?id=<?= $r['id'] ?>" class="btn btn-danger"  style="font-size:0.82rem;padding:0.4rem 0.9rem;"
                       onclick="return confirm('Yakin ingin menghapus?')">Hapus</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="text-muted mt-2">
            Menampilkan 5 peminjaman terbaru.
            <a href="history.php" style="color:var(--primary);font-weight:600;">Lihat semua →</a>
        </p>
    <?php endif; ?>

</div>
</body>
</html>
