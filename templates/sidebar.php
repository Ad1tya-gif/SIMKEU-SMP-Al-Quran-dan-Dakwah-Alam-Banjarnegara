<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-landmark"></i>
        </div>
        <h4>SIMKEU</h4>
        <p>SMP Al-Quran & Dakwah Alam<br>Banjarnegara</p>
    </div>
    
    <div class="sidebar-menu">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        $menu_items = [
            'dashboard.php' => ['icon' => 'chart-line', 'label' => 'Dashboard']
        ];
        
        foreach($menu_items as $file => $item):
            $active = ($current_page == $file) ? 'active' : '';
        ?>
        <a href="<?= $file; ?>" class="menu-item <?= $active; ?>">
            <i class="fas fa-<?= $item['icon']; ?>"></i>
            <span><?= $item['label']; ?></span>
        </a>
        <?php endforeach; ?>

        <!-- Menu Master Data dengan Sub Menu -->
        <?php
        $master_pages = ['data_siswa.php', 'data_akun.php', 'spp.php'];
        $is_master_active = in_array($current_page, $master_pages);
        ?>
        <div class="menu-item has-submenu <?= $is_master_active ? 'active' : ''; ?>" onclick="toggleSubmenu(this)">
            <i class="fas fa-database"></i>
            <span>Master Data</span>
            <i class="fas fa-chevron-down ms-auto" style="font-size: 0.8rem;"></i>
        </div>
        <div class="submenu" style="display: <?= $is_master_active ? 'block' : 'none'; ?>; padding-left: 3rem;">
            <a href="data_siswa.php" class="submenu-item <?= ($current_page == 'data_siswa.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-graduate"></i>
                <span>Data Siswa</span>
            </a>
            <a href="data_akun.php" class="submenu-item <?= ($current_page == 'data_akun.php') ? 'active' : ''; ?>">
                <i class="fas fa-book"></i>
                <span>Data Akun</span>
            </a>
        </div>

        <!-- Menu lainnya setelah Master Data -->
        <?php
        $other_menus = [
            'kas.php' => ['icon' => 'book', 'label' => 'Transaksi'],
            'rab.php' => ['icon' => 'file-invoice', 'label' => 'RAB'],
            'laporan.php' => ['icon' => 'print', 'label' => 'Laporan']
        ];
        
        foreach($other_menus as $file => $item):
            $active = ($current_page == $file) ? 'active' : '';
        ?>
        <a href="<?= $file; ?>" class="menu-item <?= $active; ?>">
            <i class="fas fa-<?= $item['icon']; ?>"></i>
            <span><?= $item['label']; ?></span>
        </a>
        <?php endforeach; ?>
    </div>

    <hr class="sidebar-divider">

    <div class="sidebar-menu">
        <a href="auth/logout.php" class="menu-item" style="color: #ff6b6b;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<style>
    .menu-item {
        padding: 0.75rem 1rem;
        margin: 0.25rem 0;
        display: flex;
        align-items: center;
        gap: 12px;
        color: rgba(255, 255, 255, 0.85);
        transition: all 0.3s;
        cursor: pointer;
        text-decoration: none;
        border-radius: 12px;
        position: relative;
    }

    .menu-item i:first-child {
        width: 24px;
        font-size: 1.1rem;
    }

    .menu-item span {
        font-size: 0.9rem;
        font-weight: 500;
        flex: 1;
    }

    .menu-item:hover, .menu-item.active {
        background: rgba(255, 255, 255, 0.15);
        color: white;
    }

    .has-submenu {
        cursor: pointer;
    }

    .has-submenu i.fa-chevron-down {
        transition: transform 0.3s ease;
        margin-left: auto;
    }

    .has-submenu.active i.fa-chevron-down {
        transform: rotate(180deg);
    }

    .submenu {
        margin-left: 0.5rem;
        margin-bottom: 0.5rem;
        animation: slideDown 0.3s ease;
    }

    .submenu-item {
        padding: 0.6rem 1rem;
        margin: 0.2rem 0;
        display: flex;
        align-items: center;
        gap: 12px;
        color: rgba(255, 255, 255, 0.7);
        transition: all 0.3s;
        cursor: pointer;
        text-decoration: none;
        border-radius: 10px;
        font-size: 0.85rem;
    }

    .submenu-item i {
        width: 20px;
        font-size: 0.9rem;
    }

    .submenu-item:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        padding-left: 1.5rem;
    }

    .submenu-item.active {
        background: rgba(255, 255, 255, 0.15);
        color: white;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Scrollbar styling untuk sidebar */
    .sidebar::-webkit-scrollbar {
        width: 5px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 10px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.3);
        border-radius: 10px;
    }

    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.5);
    }

    /* Divider styling */
    .sidebar-divider {
        margin: 1rem 0;
        border-color: rgba(255, 255, 255, 0.1);
    }
</style>

<script>
// Fungsi untuk toggle submenu
function toggleSubmenu(element) {
    element.classList.toggle('active');
    const submenu = element.nextElementSibling;
    if (submenu && submenu.classList.contains('submenu')) {
        if (submenu.style.display === 'none' || submenu.style.display === '') {
            submenu.style.display = 'block';
        } else {
            submenu.style.display = 'none';
        }
    }
}

// Menjaga submenu tetap terbuka jika sedang di halaman master data
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = '<?= $current_page; ?>';
    const masterPages = ['data_siswa.php', 'data_akun.php', 'spp.php'];
    
    if (masterPages.includes(currentPage)) {
        const masterMenuItem = document.querySelector('.has-submenu');
        if (masterMenuItem) {
            masterMenuItem.classList.add('active');
            const submenu = masterMenuItem.nextElementSibling;
            if (submenu) {
                submenu.style.display = 'block';
            }
        }
    }
});
</script>