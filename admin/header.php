<?php
require_once '../includes/functions.php';
requireAdmin('../auth/login.php');
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$adminUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Admin' ?> - LebaranFest.id Admin</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: { DEFAULT:'#6419fa', 50:'#f3eeff', 100:'#e9dfff', 200:'#d5bfff', 300:'#b490ff', 500:'#6419fa', 600:'#5a15e0', 700:'#4a10bb', 800:'#3b0d96', 900:'#2e0a78' },
                dark: { DEFAULT:'#0a0a14', card:'#13131f', border:'#1e1e35', hover:'#1a1a2e' }
            },
            fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] }
        }
    }
}
</script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://code.iconify.design/iconify-icon/1.0.8/iconify-icon.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<style>
    * { font-family: 'Plus Jakarta Sans', sans-serif; }
    .gradient-primary { background: linear-gradient(135deg, #6419fa 0%, #7c3aed 100%); }
    .gradient-text { background: linear-gradient(135deg, #6419fa, #a855f7); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
    html.dark body { background-color: #0a0a14; }
    /* Sidebar */
    #sidebar { transition: transform 0.3s cubic-bezier(.4,0,.2,1), width 0.3s; }
    .sidebar-link { transition: all 0.15s; }
    .sidebar-link.active { background: linear-gradient(135deg, rgba(100,25,250,0.15), rgba(124,58,237,0.1)); border-left: 3px solid #6419fa; }
    .sidebar-link:hover:not(.active) { background: rgba(100,25,250,0.07); }
    /* Cards */
    .stat-card { transition: all 0.2s; }
    .stat-card:hover { transform: translateY(-2px); }
    /* DataTable */
    .dataTables_wrapper .dataTables_filter input { border: 1px solid; border-radius: 10px; padding: 6px 12px; outline: none; }
    .dataTables_wrapper .dataTables_length select { border: 1px solid; border-radius: 10px; padding: 6px 8px; }
    table.dataTable tbody tr { transition: background 0.15s; }
    /* Modal */
    .modal-admin { display: none; position: fixed; inset: 0; z-index: 200; }
    .modal-admin.show { display: flex; }
    /* Input */
    .input-admin { transition: all 0.2s; }
    .input-admin:focus { border-color: #6419fa; box-shadow: 0 0 0 3px rgba(100,25,250,0.12); outline: none; }
    /* Toast */
    #toast { position: fixed; top: 20px; right: 20px; z-index: 9999; transform: translateX(120%); transition: transform 0.3s; }
    #toast.show { transform: translateX(0); }
    ::-webkit-scrollbar { width: 5px; height: 5px; } ::-webkit-scrollbar-thumb { background: #6419fa40; border-radius: 3px; }
    ::-webkit-scrollbar-thumb:hover { background: #6419fa; }
    .dark .dataTables_wrapper { color: #e2e8f0; }
    .dark table.dataTable tbody tr { background: transparent; }
    .dark table.dataTable tbody tr:hover { background: #1a1a2e; }
    .dark .dataTables_wrapper .dataTables_filter input { background: #13131f; border-color: #1e1e35; color: #e2e8f0; }
    .dark .dataTables_wrapper .dataTables_length select { background: #13131f; border-color: #1e1e35; color: #e2e8f0; }
    .dark table.dataTable thead th { border-color: #1e1e35; background: #13131f; color: #94a3b8; }
    .dark table.dataTable tbody td { border-color: #1e1e35; }
    .dark .dataTables_wrapper .dataTables_info { color: #64748b; }
    .dark .dataTables_wrapper .dataTables_paginate .paginate_button { color: #94a3b8 !important; }
    .dark .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: #6419fa !important; color: white !important; border-color: #6419fa !important; border-radius: 8px; }
    @keyframes slideIn { from{opacity:0;transform:translateY(-10px)} to{opacity:1;transform:translateY(0)} }
    .animate-in { animation: slideIn 0.3s ease forwards; }
</style>
</head>
<body class="bg-gray-50 dark:bg-dark text-gray-900 dark:text-gray-100 transition-colors duration-300">

<!-- Toast -->
<div id="toast" class="bg-white dark:bg-dark-card border border-gray-200 dark:border-dark-border rounded-2xl shadow-xl px-5 py-4 flex items-center gap-3 min-w-[280px]">
    <iconify-icon id="toastIcon" class="text-xl flex-shrink-0"></iconify-icon>
    <div>
        <p id="toastTitle" class="text-sm font-800 text-gray-900 dark:text-white"></p>
        <p id="toastMsg" class="text-xs text-gray-500 dark:text-gray-400"></p>
    </div>
</div>

<!-- Mobile Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 lg:hidden hidden" onclick="toggleSidebar()"></div>

<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-40 w-72 flex-shrink-0 bg-white dark:bg-dark-card border-r border-gray-100 dark:border-dark-border flex flex-col transform -translate-x-full lg:translate-x-0 overflow-y-auto">
        <!-- Logo -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-dark-border flex items-center gap-3 flex-shrink-0">
            <div class="w-10 h-10 gradient-primary rounded-2xl flex items-center justify-center shadow-lg shadow-primary/30">
                <iconify-icon icon="mdi:star-crescent" class="text-white text-lg"></iconify-icon>
            </div>
            <div>
                <div class="font-black text-base leading-tight"><span class="gradient-text">LebaranFest</span>.id</div>
                <div class="text-xs text-gray-400 dark:text-gray-500 font-500">Admin Panel</div>
            </div>
        </div>

        <!-- Admin Profile -->
        <div class="px-4 py-4 border-b border-gray-100 dark:border-dark-border">
            <div class="flex items-center gap-3 p-3 bg-primary-50 dark:bg-primary-900/20 rounded-2xl">
                <div class="w-10 h-10 gradient-primary rounded-xl flex items-center justify-center flex-shrink-0">
                    <iconify-icon icon="mdi:shield-account" class="text-white text-lg"></iconify-icon>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-800 text-gray-900 dark:text-white truncate"><?= htmlspecialchars($adminUser['nama'] ?? 'Admin') ?></p>
                    <p class="text-xs text-primary font-600">Super Admin</p>
                </div>
            </div>
        </div>

        <!-- Nav -->
        <nav class="flex-1 px-3 py-4 space-y-1">
            <?php
            $navItems = [
                ['href'=>'dashboard.php','icon'=>'mdi:view-dashboard','label'=>'Dashboard','page'=>'dashboard'],
                ['href'=>'users.php','icon'=>'mdi:account-group','label'=>'Manajemen User','page'=>'users'],
                ['href'=>'kategori.php','icon'=>'mdi:shape','label'=>'Kategori Lomba','page'=>'kategori'],
                ['href'=>'lomba.php','icon'=>'mdi:trophy','label'=>'Perlombaan','page'=>'lomba'],
                ['href'=>'pendaftaran.php','icon'=>'mdi:clipboard-list','label'=>'Pendaftaran','page'=>'pendaftaran'],
                ['href'=>'pengumuman.php','icon'=>'mdi:bullhorn','label'=>'Pengumuman','page'=>'pengumuman'],
            ];
            foreach($navItems as $item):
                $isActive = $currentPage === $item['page'];
            ?>
            <a href="<?= $item['href'] ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?> flex items-center gap-3 px-4 py-3 rounded-xl <?= $isActive ? 'text-primary' : 'text-gray-600 dark:text-gray-400' ?> font-600 text-sm">
                <iconify-icon icon="<?= $item['icon'] ?>" class="text-lg flex-shrink-0 <?= $isActive ? 'text-primary' : '' ?>"></iconify-icon>
                <span><?= $item['label'] ?></span>
                <?php if($isActive): ?>
                <div class="ml-auto w-1.5 h-1.5 rounded-full bg-primary"></div>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- Footer -->
        <div class="px-3 py-4 border-t border-gray-100 dark:border-dark-border space-y-1">
            <a href="../index.php" target="_blank" class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-xl text-gray-600 dark:text-gray-400 font-600 text-sm hover:text-primary">
                <iconify-icon icon="mdi:open-in-new" class="text-lg"></iconify-icon>
                <span>Lihat Website</span>
            </a>
            <button onclick="doLogout()" class="w-full sidebar-link flex items-center gap-3 px-4 py-3 rounded-xl text-red-500 font-600 text-sm hover:bg-red-50 dark:hover:bg-red-900/10">
                <iconify-icon icon="mdi:logout" class="text-lg"></iconify-icon>
                <span>Keluar</span>
            </button>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Top Bar -->
        <header class="bg-white dark:bg-dark-card border-b border-gray-100 dark:border-dark-border px-4 lg:px-8 h-16 flex items-center justify-between flex-shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden w-9 h-9 flex items-center justify-center rounded-xl bg-gray-100 dark:bg-dark-border text-gray-600 dark:text-gray-300 hover:bg-primary-50 hover:text-primary transition-all">
                    <iconify-icon icon="mdi:menu" class="text-xl"></iconify-icon>
                </button>
                <div>
                    <h1 class="font-800 text-gray-900 dark:text-white text-lg leading-tight"><?= $pageTitle ?? 'Dashboard' ?></h1>
                    <p class="text-xs text-gray-400 dark:text-gray-500 font-500">LebaranFest.id Admin Panel</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button id="themeToggle" class="w-9 h-9 rounded-xl border border-gray-200 dark:border-dark-border flex items-center justify-center text-gray-600 dark:text-gray-300 hover:border-primary hover:text-primary transition-all">
                    <iconify-icon icon="mdi:weather-sunny" class="dark:hidden"></iconify-icon>
                    <iconify-icon icon="mdi:weather-night" class="hidden dark:block"></iconify-icon>
                </button>
                <div class="h-8 w-px bg-gray-200 dark:bg-dark-border"></div>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 gradient-primary rounded-xl flex items-center justify-center">
                        <iconify-icon icon="mdi:shield-account" class="text-white text-sm"></iconify-icon>
                    </div>
                    <div class="hidden sm:block">
                        <p class="text-xs font-700 text-gray-900 dark:text-white leading-tight"><?= htmlspecialchars($adminUser['nama'] ?? 'Admin') ?></p>
                        <p class="text-xs text-primary font-600">Admin</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto p-4 lg:p-8">
