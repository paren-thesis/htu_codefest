<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Login Window
 * First window shown on startup
 * 
 * Features:
 * - User login with username/password
 * - Navigation to registration and password change
 * - Encrypted password storage
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    handleLogin();
}

function handleLogin() {
    global $error_message;
    
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error_message = 'Please enter both username and password.';
        return;
    }
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT u.user_id, u.username, u.password_hash, u.email, r.role_name 
                               FROM users u 
                               JOIN roles r ON u.role_id = r.role_id 
                               WHERE u.username = ? AND u.is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password_hash'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role_name'];
            $_SESSION['email'] = $user['email'];
            
            // Update last login
            $stmt = $pdo->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            
            // Redirect to control window
            redirect('control.php');
        } else {
            $error_message = 'Invalid username or password.';
        }
    } catch (PDOException $e) {
        $error_message = 'Login failed. Please try again.';
    }
}
?>

<?php
$page_title = 'Login';
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="glass-card p-5 mt-5">
            <div class="text-center mb-4">
                <div class="brand-icon-wrapper mb-3 mx-auto">
                    <i class="fas fa-lock text-blue" style="font-size: 2.5rem;"></i>
                </div>
                <h2 class="fw-bold text-blue">System Access</h2>
                <p class="text-muted">Please sign in to continue</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="login">
                <div class="mb-4">
                    <label for="username" class="form-label fw-semibold">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-soft"><i class="fas fa-user text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 border-soft py-2" id="username" name="username" required placeholder="Enter username">
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-soft"><i class="fas fa-key text-muted"></i></span>
                        <input type="password" class="form-control border-start-0 border-soft py-2" id="password" name="password" required placeholder="Enter password">
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">Login <i class="fas fa-sign-in-alt ms-2"></i></button>
                    <div class="text-center mt-3">
                        <p class="mb-0">Don't have an account? <a href="register.php" class="text-blue fw-bold">Register</a></p>
                        <a href="change_password.php" class="text-muted small">Change Password</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
 