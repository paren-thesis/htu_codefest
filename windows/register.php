<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Registration Window
 * Account creation for new users
 * 
 * Features:
 * - New user registration
 * - Role selection
 * - Encrypted password storage
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

$error_message = '';
$success_message = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    handleRegistration();
}

function handleRegistration() {
    global $error_message, $success_message;
    
    $username = sanitizeInput($_POST['new_username'] ?? '');
    $email = sanitizeInput($_POST['new_email'] ?? '');
    $password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = sanitizeInput($_POST['role'] ?? 'student');
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error_message = 'Please fill in all fields.';
        return;
    }
    
    if ($password !== $confirm_password) {
        $error_message = 'Passwords do not match.';
        return;
    }
    
    if (!isValidEmail($email)) {
        $error_message = 'Please enter a valid email address.';
        return;
    }
    
    if (strlen($password) < 6) {
        $error_message = 'Password must be at least 6 characters long.';
        return;
    }
    
    try {
        $pdo = getDBConnection();
        
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error_message = 'Username already exists.';
            return;
        }
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error_message = 'Email already exists.';
            return;
        }
        
        // Get role ID
        $stmt = $pdo->prepare("SELECT role_id FROM roles WHERE role_name = ?");
        $stmt->execute([$role]);
        $roleData = $stmt->fetch();
        
        if (!$roleData) {
            $error_message = 'Invalid role selected.';
            return;
        }
        
        // Create new user
        $password_hash = hashPassword($password);
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, email, role_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $password_hash, $email, $roleData['role_id']]);
        
        $success_message = 'Account created successfully! You can now login.';
        
    } catch (PDOException $e) {
        $error_message = 'Registration failed. Please try again.';
    }
}

// Get available roles for registration
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT role_name, description FROM roles ORDER BY role_name");
    $stmt->execute();
    $roles = $stmt->fetchAll();
} catch (PDOException $e) {
    $roles = [];
}
?>

<?php
$page_title = 'Register Account';
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="glass-card p-5 mt-4">
            <div class="text-center mb-4">
                <i class="fas fa-user-plus text-blue mb-3" style="font-size: 3rem;"></i>
                <h2 class="fw-bold text-blue">Join HTU Codefest</h2>
                <p class="text-muted">Create your administrator or student account</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="register">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label for="new_username" class="form-label fw-semibold">Choose Username</label>
                        <input type="text" class="form-control py-2" id="new_username" name="new_username" required placeholder="e.g. jdoe2024">
                    </div>
                    <div class="col-md-12">
                        <label for="new_email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control py-2" id="new_email" name="new_email" required placeholder="your@email.com">
                    </div>
                    <div class="col-md-12">
                        <label for="role" class="form-label fw-semibold">Security Role</label>
                        <select class="form-control py-2" id="role" name="role" required>
                            <?php foreach ($roles as $role): ?>
                                <?php if (strtolower($role['role_name']) !== 'lecturer'): ?>
                                    <option value="<?php echo $role['role_name']; ?>">
                                        <?php echo ucfirst($role['role_name']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="new_password" class="form-label fw-semibold">Password</label>
                        <input type="password" class="form-control py-2" id="new_password" name="new_password" required>
                    </div>
                    <div class="col-md-6">
                        <label for="confirm_password" class="form-label fw-semibold">Confirm</label>
                        <input type="password" class="form-control py-2" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">Create Account <i class="fas fa-check-circle ms-2"></i></button>
                    <a href="login.php" class="btn btn-secondary border-soft py-2">Return to Login</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
 