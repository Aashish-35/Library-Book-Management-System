<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid">
        <button class="toggle-sidebar-btn me-2" id="toggleSidebarBtn" title="Toggle Sidebar">
            <i class="bi bi-menu-button-wide"></i>
        </button>

        <a class="navbar-brand">
            <i class="bi bi-book-fill"></i>
            <span class="brand-text">Library MS</span>
            <span class="brand-text-full d-none d-lg-inline">Library Management System</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarUserMenu" aria-controls="navbarUserMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarUserMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item me-lg-3 my-2 my-lg-0">
                    <span class="navbar-text text-white">
                        <i class="bi bi-person-circle me-1"></i>
                        <span class="d-none d-md-inline">Welcome, </span>
                        <strong class="user-name"><?= htmlspecialchars($_SESSION["username"]) ?></strong>
                    </span>
                </li>

                <li class="nav-item me-lg-3 my-2 my-lg-0">
                    <span class="badge role-badge bg-gradient">
                        <i class="bi bi-shield-check"></i>
                        <?= ucfirst($_SESSION["role"] ?? 'user') ?>
                    </span>
                </li>

                <li class="nav-item my-2 my-lg-0">
                    <a href="<?= isset($base_path) ? $base_path : '../' ?>auth/logout.php" class="btn btn-outline-danger btn-sm logout-btn">
                        <i class="bi bi-box-arrow-right"></i>
                        <span class="d-none d-sm-inline">Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
.navbar {
    padding: 0.75rem 1rem;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%) !important;
    border-bottom: 3px solid #0f3460;
}

.toggle-sidebar-btn {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: white;
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1.25rem;
}

.toggle-sidebar-btn:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: scale(1.05);
}

.toggle-sidebar-btn:active {
    transform: scale(0.95);
}

.navbar-brand {
    font-weight: 700;
    font-size: 1.25rem;
    color: #fff !important;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
}

.navbar-brand:hover {
    color: #4fc3f7 !important;
    transform: translateX(3px);
}

.navbar-brand i {
    font-size: 1.5rem;
    color: #4fc3f7;
}

.brand-text-full {
    font-size: 1.1rem;
}

.brand-text {
    font-size: 1.1rem;
}

@media (min-width: 992px) {
    .brand-text {
        display: none !important;
    }
}

.navbar-toggler {
    padding: 0.5rem;
    font-size: 1.25rem;
}

.navbar-toggler:focus {
    box-shadow: 0 0 0 0.2rem rgba(79, 195, 247, 0.5);
}

.navbar-text {
    font-size: 0.95rem;
}

.user-name {
    color: #4fc3f7;
    font-weight: 600;
}

.role-badge {
    padding: 0.5rem 1rem;
    font-size: 0.85rem;
    font-weight: 600;
    border-radius: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.logout-btn {
    border-radius: 8px;
    padding: 0.5rem 1rem;
    font-weight: 600;
    border: 2px solid #dc3545;
    color: #dc3545;
    background: transparent;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.logout-btn:hover {
    background: #dc3545;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
}

.logout-btn:active {
    transform: translateY(0);
}

@media (max-width: 991px) {
    .navbar-collapse {
        margin-top: 1rem;
        padding: 1rem;
        background: rgba(0, 0, 0, 0.2);
        border-radius: 8px;
    }

    .navbar-nav {
        gap: 0.5rem;
    }

    .nav-item {
        width: 100%;
    }

    .logout-btn {
        width: 100%;
        justify-content: center;
    }

    .role-badge {
        display: inline-flex;
        width: fit-content;
    }
}

@media (max-width: 576px) {
    .navbar-brand {
        font-size: 1rem;
    }

    .navbar-brand i {
        font-size: 1.25rem;
    }

    .brand-text {
        font-size: 0.9rem;
    }

    .toggle-sidebar-btn {
        padding: 0.4rem 0.6rem;
        font-size: 1.1rem;
    }

    .navbar-text {
        font-size: 0.9rem;
    }

    .role-badge {
        font-size: 0.8rem;
        padding: 0.4rem 0.8rem;
    }
}

.navbar-collapse {
    transition: all 0.3s ease-in-out;
}

.navbar-nav .nav-item.active {
    background: rgba(79, 195, 247, 0.1);
    border-radius: 8px;
}
</style>