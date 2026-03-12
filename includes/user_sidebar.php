<nav class="col-md-2 d-md-block bg-dark sidebar vh-100 position-fixed" id="sidebar">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?> text-white"
                   href="index.php">
                    <i class="bi bi-speedometer2"></i> <span class="menu-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'my_books.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>user/my_books.php">
                    <i class="bi bi-book"></i> <span class="menu-text">My Books</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'my_history.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>user/my_history.php">
                    <i class="bi bi-clock-history"></i> <span class="menu-text">Borrowing History</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'my_fines.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>user/my_fines.php">
                    <i class="bi bi-cash-coin"></i> <span class="menu-text">My Fines</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'my_profile.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>user/my_profile.php">
                    <i class="bi bi-person-circle"></i> <span class="menu-text">My Profile</span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<style>
.sidebar {
    width: 250px;
    transition: all 0.3s ease;
    z-index: 1000;
    color: white;
}

.sidebar.collapsed {
    width: 70px;
}

.sidebar.collapsed .menu-text {
    display: none;
}

.sidebar .nav-link {
    padding: 12px 20px;
    transition: all 0.3s;
    white-space: nowrap;
    overflow: hidden;
}

.sidebar .nav-link:hover {
    background-color: rgba(18, 4, 58, 0.9);
    padding-left: 25px;
}

.sidebar.collapsed .nav-link:hover {
    padding-left: 20px;
}

.sidebar .nav-link.active {
    background-color: rgba(11, 233, 192, 0.2);
    border-left: 4px solid #0d6efd;
    font-weight: bold;
}

.sidebar .nav-link i {
    margin-right: 8px;
    width: 20px;
    text-align: center;
}

.sidebar.collapsed .nav-link i {
    margin-right: 0;
}

.main-content {
    margin-left: 250px;
    transition: margin-left 0.3s ease;
}

.main-content.expanded {
    margin-left: 70px;
}

.toggle-sidebar-btn {
    position: fixed;
    top: 70px;
    left: 250px;
    z-index: 1001;
    background-color: #157de5;
    color: white;
    border: none;
    border-radius: 0 5px 5px 0;
    padding: 10px 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 2px 2px 5px rgba(0,0,0,0.2);
}

.toggle-sidebar-btn:hover {
    background-color: #495057;
}

.toggle-sidebar-btn.collapsed {
    left: 70px;
}

.toggle-sidebar-btn i {
    font-size: 1.2rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    const toggleBtn = document.getElementById('toggleSidebarBtn');
    
    const sidebarState = localStorage.getItem('sidebarState');
    if (sidebarState === 'collapsed') {
        sidebar.classList.add('collapsed');
        mainContent.classList.add('expanded');
        toggleBtn.classList.add('collapsed');
    }
    
    toggleBtn.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('expanded');
        toggleBtn.classList.toggle('collapsed');
        
        if (sidebar.classList.contains('collapsed')) {
            localStorage.setItem('sidebarState', 'collapsed');
        } else {
            localStorage.setItem('sidebarState', 'expanded');
        }
    });
});
</script>