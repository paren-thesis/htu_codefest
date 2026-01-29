<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Global Header
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTU Codefest - <?php echo $page_title ?? 'Portal'; ?></title>
    
    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <?php $is_logged_in = isLoggedIn(); ?>
    
    <div class="app-wrapper">
        <?php if ($is_logged_in): ?>
        <!-- Collapsible Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h1 class="sidebar-title">Dues <span class="fw-light">Manager</span></h1>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            
            <div class="sidebar-nav">
                <div class="px-4 mb-4 d-flex align-items-center sidebar-user-info">
                    <div class="avatar-circle me-3">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                    </div>
                    <div class="sidebar-user-details">
                        <div class="fw-bold small"><?php echo $_SESSION['username'] ?? 'User'; ?></div>
                        <div class="text-uppercase opacity-50" style="font-size: 0.65rem; letter-spacing: 1px;">
                            <?php echo $_SESSION['user_role'] ?? 'Guest'; ?>
                        </div>
                    </div>
                </div>

                <a href="control.php" class="sidebar-link <?php echo ($current_page == 'control') ? 'active' : ''; ?>">
                    <i class="fas fa-th-large icon-dashboard"></i>
                    <span>Dashboard</span>
                </a>
                <a href="data.php" class="sidebar-link <?php echo ($current_page == 'data') ? 'active' : ''; ?>">
                    <i class="fas fa-users icon-students"></i>
                    <span>Students</span>
                </a>
                <a href="payment.php" class="sidebar-link <?php echo ($current_page == 'payment') ? 'active' : ''; ?>">
                    <i class="fas fa-credit-card icon-payments"></i>
                    <span>Payments</span>
                </a>
                <a href="report.php" class="sidebar-link <?php echo ($current_page == 'report') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar icon-reports"></i>
                    <span>Reports</span>
                </a>
                <?php if (($_SESSION['user_role'] ?? '') === 'administrator'): ?>
                <a href="users.php" class="sidebar-link <?php echo ($current_page == 'users') ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield icon-admin"></i>
                    <span>User Accounts</span>
                </a>
                <?php endif; ?>
                
                <div class="mt-auto pt-4">
                    <a href="logout.php" class="sidebar-link">
                        <i class="fas fa-sign-out-alt icon-logout"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </aside>
        <?php endif; ?>

        <!-- Main Content Area -->
        <div class="content-wrapper <?php echo !$is_logged_in ? 'no-sidebar' : ''; ?>" id="content">
            <header class="d-md-none mb-4">
                <button class="btn btn-primary" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
            </header>
            
            <script>
                function toggleSidebar() {
                    const sidebar = document.getElementById('sidebar');
                    const content = document.getElementById('content');
                    
                    if (window.innerWidth > 991) {
                        // Desktop: Toggle collapsed state
                        sidebar.classList.toggle('collapsed');
                        content.classList.toggle('full-width');
                        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
                    } else {
                        // Mobile: Toggle visibility
                        sidebar.classList.toggle('show');
                    }
                }
                
                // Initialize state
                document.addEventListener('DOMContentLoaded', () => {
                    const sidebar = document.getElementById('sidebar');
                    const content = document.getElementById('content');
                    
                    if (window.innerWidth > 991 && localStorage.getItem('sidebarCollapsed') === 'true') {
                        sidebar.classList.add('collapsed');
                        content.classList.add('full-width');
                    }
                });
            </script>
