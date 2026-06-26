<?php
// Tentukan halaman aktif
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$allowed_pages = ['dashboard', 'profil', 'galeri', 'komentar', 'konten'];
if (!in_array($page, $allowed_pages)) $page = 'dashboard';

// Label menu
$menu_items = [
    'dashboard' => ['label' => 'Dashboard',       'icon' => '◈'],
    'profil'    => ['label' => 'Profil',           'icon' => '◉'],
    'galeri'    => ['label' => 'Galeri',           'icon' => '◧'],
    'komentar'  => ['label' => 'Komentar',         'icon' => '◫'],
    'konten'    => ['label' => 'File Manager',      'icon' => '◪'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($page); ?> — MySelf</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark">⬡</span>
            <span class="brand-name">MySelf</span>
        </div>

        <nav class="nav">
            <div class="nav-group-label">Menu Utama</div>
            <?php foreach ($menu_items as $key => $item): ?>
            <a href="?page=<?php echo $key; ?>"
               class="nav-link <?php echo ($page === $key) ? 'active' : ''; ?>">
                <span class="nav-icon"><?php echo $item['icon']; ?></span>
                <span class="nav-label"><?php echo $item['label']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-date"><?php echo date('d M Y'); ?></div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">
        <!-- TOP BAR -->
        <header class="topbar">
            <div class="topbar-title">
                <span><?php echo $menu_items[$page]['icon']; ?></span>
                <?php echo $menu_items[$page]['label']; ?>
            </div>
            <div class="topbar-right">
                <span class="badge">Online</span>
            </div>
        </header>

        <!-- PAGE CONTENT -->
        <div class="content">
