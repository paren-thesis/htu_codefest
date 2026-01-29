<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Control Window
 * Main navigation hub for the application
 * 
 * Features:
 * - Links to other windows (Data, Payment, Report)
 * - Role-based menu access
 * - Option to close the application
 * - Logout functionality
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    redirect('login.php');
}

// Get user information
$user_role = $_SESSION['user_role'] ?? '';
$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';

// Define role-based permissions
$role_permissions = [
    'administrator' => ['data', 'payment', 'report', 'users'],
    'supervisor' => ['data', 'payment', 'report'],
    'lecturer' => ['data', 'payment', 'report'],
    'student' => ['data']
];

$user_permissions = $role_permissions[$user_role] ?? [];

// Fetch statistics
$total_students = 0;
$total_payments = 0;
$total_revenue = 0;
$academic_year = getCurrentAcademicYear();

try {
    $pdo = getDBConnection();
    
    // Total students
    $stmt = $pdo->query("SELECT COUNT(*) FROM students");
    $total_students = $stmt->fetchColumn();
    
    // Total payments
    $stmt = $pdo->query("SELECT COUNT(*) FROM payments");
    $total_payments = $stmt->fetchColumn();
    
    // Total revenue
    $stmt = $pdo->query("SELECT SUM(amount) FROM payments");
    $total_revenue = $stmt->fetchColumn() ?: 0;
    
} catch (PDOException $e) {
    // Fail silently, stats will remain 0
    error_log("Failed to fetch statistics: " . $e->getMessage());
}
?>

<?php
$current_page = 'control';
$page_title = 'Command Center';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="glass-card mb-4 p-4 text-center">
            <h2 class="fw-bold text-blue mb-0">System Control Panel</h2>
            <p class="text-muted mb-0">Welcome back, <span class="text-blue fw-bold"><?php echo sanitizeInput($username); ?></span></p>
        </div>
        
        <!-- User Info Card -->
        <div class="glass-card mb-4 p-4">
            <div class="row align-items-center">
                <div class="col-md-1 text-center">
                    <div class="stat-icon bg-blue text-white"><i class="fas fa-user-shield"></i></div>
                </div>
                <div class="col-md-5">
                    <h5 class="fw-bold mb-1">Session Identity</h5>
                    <p class="text-muted small mb-0"><?php echo sanitizeInput($email); ?></p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small text-uppercase fw-bold mb-1">Access Level</h6>
                    <span class="badge bg-light text-blue border fw-normal"><?php echo ucfirst($user_role); ?></span>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small text-uppercase fw-bold mb-1">Session Start</h6>
                    <p class="small mb-0"><?php echo date('H:i:s'); ?></p>
                </div>
            </div>
        </div>
                    
        <!-- Navigation Cards -->
        <div class="row g-4">
            <?php if (in_array('data', $user_permissions)): ?>
            <div class="col-md-6 col-lg-3">
                <div class="glass-card h-100 p-4 text-center hover-lift">
                    <div class="stat-icon bg-blue text-white mx-auto mb-3"><i class="fas fa-users"></i></div>
                    <h5 class="fw-bold mb-2"><?php echo ($_SESSION['user_role'] === 'student') ? 'Student Records' : 'Student Data'; ?></h5>
                    <p class="text-muted small mb-4"><?php echo ($_SESSION['user_role'] === 'student') ? 'View student information' : 'Manage student database'; ?></p>
                    <a href="data.php" class="btn btn-primary w-100">Access Directory</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (in_array('payment', $user_permissions)): ?>
            <div class="col-md-6 col-lg-3">
                <div class="glass-card h-100 p-4 text-center hover-lift">
                    <div class="stat-icon bg-orange text-white mx-auto mb-3"><i class="fas fa-credit-card"></i></div>
                    <h5 class="fw-bold mb-2">Payments</h5>
                    <p class="text-muted small mb-4">Process dues and generate receipts</p>
                    <a href="payment.php" class="btn btn-primary w-100">Open Portal</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (in_array('report', $user_permissions)): ?>
            <div class="col-md-6 col-lg-3">
                <div class="glass-card h-100 p-4 text-center hover-lift">
                    <div class="stat-icon bg-blue text-white mx-auto mb-3"><i class="fas fa-chart-pie"></i></div>
                    <h5 class="fw-bold mb-2">Reports</h5>
                    <p class="text-muted small mb-4">Analytics and financial summaries</p>
                    <a href="report.php" class="btn btn-primary w-100">View Analytics</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (in_array('users', $user_permissions)): ?>
            <div class="col-md-6 col-lg-3">
                <div class="glass-card h-100 p-4 text-center hover-lift">
                    <div class="stat-icon bg-blue text-white mx-auto mb-3"><i class="fas fa-user-cog"></i></div>
                    <h5 class="fw-bold mb-2">Users</h5>
                    <p class="text-muted small mb-4">Account and role management</p>
                    <a href="users.php" class="btn btn-primary w-100">Access Admin</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Stats -->
        <h5 class="mt-5 mb-4 fw-bold"><i class="fas fa-tachometer-alt me-2 text-blue"></i>Real-time Overview</h5>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="glass-card p-4 text-center">
                    <h6 class="text-muted small text-uppercase fw-bold mb-2">Total Students</h6>
                    <h3 class="fw-bold mb-0 text-blue"><?php echo number_format($total_students); ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="glass-card p-4 text-center">
                    <h6 class="text-muted small text-uppercase fw-bold mb-2">Receipts Issued</h6>
                    <h3 class="fw-bold mb-0 text-blue"><?php echo number_format($total_payments); ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="glass-card p-4 text-center">
                    <h6 class="text-muted small text-uppercase fw-bold mb-2">Total Revenue</h6>
                    <h3 class="fw-bold mb-0 text-blue"><?php echo formatCurrency($total_revenue); ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="glass-card p-4 text-center">
                    <h6 class="text-muted small text-uppercase fw-bold mb-2">Academic Year</h6>
                    <h3 class="fw-bold mb-0 text-blue"><?php echo sanitizeInput($academic_year); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="row mt-5">
            <div class="col-md-6">
                <a href="?action=logout" class="btn btn-secondary w-100 py-3 border-soft" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt me-2"></i>Sign Out
                </a>
            </div>
            <div class="col-md-6">
                <button class="btn btn-danger w-100 py-3 border-soft" onclick="closeApplication()">
                    <i class="fas fa-power-off me-2"></i>Exit Application
                </button>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>

    <script>
        function closeApplication() {
            if (confirm('Are you sure you want to close the application?')) {
                window.close();
                // Fallback for browsers that don't allow window.close()
                window.location.href = 'login.php';
            }
        }
    </script>