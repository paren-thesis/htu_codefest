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
    <!-- Main App Header -->
    <header class="glass-nav sticky-top">
        <div class="container d-flex justify-content-between align-items-center py-2">
            <div class="d-flex align-items-center">
                <img src="../assets/logo.png" alt="HTU Logo" class="logo me-3" onerror="this.src='https://via.placeholder.com/50?text=HTU'">
                <h1 class="app-title mb-0">Codefest <span class="fw-light">2025</span></h1>
            </div>
            
            <div class="user-badge d-none d-md-flex align-items-center">
                <div class="text-end me-3">
                    <div class="fw-bold"><?php echo $_SESSION['username'] ?? 'User'; ?></div>
                    <small class="text-uppercase opacity-75"><?php echo $_SESSION['user_role'] ?? 'Guest'; ?></small>
                </div>
                <div class="avatar-circle">
                    <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                </div>
            </div>
        </div>
        
        <!-- Navigation Menu -->
        <nav class="main-nav">
            <div class="container d-flex justify-content-center">
                <ul class="nav">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'control') ? 'active' : ''; ?>" href="control.php">
                            <i class="fas fa-th-large me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'data') ? 'active' : ''; ?>" href="data.php">
                            <i class="fas fa-users me-1"></i> Students
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'payment') ? 'active' : ''; ?>" href="payment.php">
                            <i class="fas fa-credit-card me-1"></i> Payments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'report') ? 'active' : ''; ?>" href="report.php">
                            <i class="fas fa-chart-bar me-1"></i> Reports
                        </a>
                    </li>
                    <?php if (($_SESSION['user_role'] ?? '') === 'administrator'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'users') ? 'active' : ''; ?>" href="users.php">
                            <i class="fas fa-user-shield me-1"></i> Admin
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>
    
    <main class="main-content">
        <div class="container">