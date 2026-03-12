<nav class="col-md-2 d-md-block bg-dark sidebar vh-100 position-fixed" id="sidebar">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>dashboard/dashboard.php">
                    <i class="bi bi-speedometer2"></i> <span class="menu-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'books.php' || basename($_SERVER['PHP_SELF']) == 'add_book.php' || basename($_SERVER['PHP_SELF']) == 'edit_book.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>books/books.php">
                    <i class="bi bi-book"></i> <span class="menu-text">Books</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'members.php' || basename($_SERVER['PHP_SELF']) == 'add_member.php' || basename($_SERVER['PHP_SELF']) == 'edit_member.php' || basename($_SERVER['PHP_SELF']) == 'view_member.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>members/members.php">
                    <i class="bi bi-people"></i> <span class="menu-text">Members</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'issues.php' || basename($_SERVER['PHP_SELF']) == 'issue_book.php' || basename($_SERVER['PHP_SELF']) == 'return_book.php' || basename($_SERVER['PHP_SELF']) == 'edit_issue.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>issues/issues.php">
                    <i class="bi bi-journal-arrow-up"></i> <span class="menu-text">Book Issues</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'fines.php' || basename($_SERVER['PHP_SELF']) == 'pay_fine.php' || basename($_SERVER['PHP_SELF']) == 'edit_fine.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>fines/fines.php">
                    <i class="bi bi-cash-coin"></i> <span class="menu-text">Fines</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'categories.php' || basename($_SERVER['PHP_SELF']) == 'edit_category.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>categories/categories.php">
                    <i class="bi bi-tags"></i> <span class="menu-text">Categories</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'publishers.php' || basename($_SERVER['PHP_SELF']) == 'edit_publisher.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>publishers/publishers.php">
                    <i class="bi bi-building"></i> <span class="menu-text">Publishers</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'authors.php' || basename($_SERVER['PHP_SELF']) == 'add_author.php' ? 'active' : '' ?> text-white"
                   href="<?= isset($base_path) ? $base_path : '../' ?>authors/authors.php">
                    <i class="bi bi-person"></i> <span class="menu-text">Authors</span>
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
    background-color: rgba(72, 25, 211, 0.1);
    padding-left: 25px;
}

.sidebar.collapsed .nav-link:hover {
    padding-left: 20px;
}

.sidebar .nav-link.active {
    background-color: rgba(34, 2, 58, 0.92);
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
    background-color: #0e83f8;
    color: white;
    border: none;
    border-radius: 0 5px 5px 0;
    padding: 10px 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 2px 2px 5px rgba(142, 175, 232, 0.9);
}

.toggle-sidebar-btn:hover {
    background-color: #34b722;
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