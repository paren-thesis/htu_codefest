<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Password Change Window
 * Password change functionality for existing users
 * 
 * Features:
 * - Current password verification
 * - New password with confirmation
 * - Encrypted password storage
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

$error_message = '';
$success_message = '';

// Handle password change form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    handlePasswordChange();
}

function handlePasswordChange() {
    global $error_message, $success_message;
    
    $username = sanitizeInput($_POST['change_username'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password_change'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';
    
    if (empty($username) || empty($current_password) || empty($new_password)) {
        $error_message = 'Please fill in all fields.';
        return;
    }
    
    if ($new_password !== $confirm_new_password) {
        $error_message = 'New passwords do not match.';
        return;
    }
    
    if (strlen($new_password) < 6) {
        $error_message = 'New password must be at least 6 characters long.';
        return;
    }
    
    try {
        $pdo = getDBConnection();
        
        // Verify current password
        $stmt = $pdo->prepare("SELECT user_id, password_hash FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if (!$user || !verifyPassword($current_password, $user['password_hash'])) {
            $error_message = 'Invalid username or current password.';
            return;
        }
        
        // Update password
        $new_password_hash = hashPassword($new_password);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->execute([$new_password_hash, $user['user_id']]);
        
        $success_message = 'Password changed successfully!';
        
    } catch (PDOException $e) {
        $error_message = 'Password change failed. Please try again.';
    }
}
?>

<?php
$page_title = 'Update Password';
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="glass-card p-5 mt-4">
            <div class="text-center mb-4">
                <i class="fas fa-shield-alt text-blue mb-3" style="font-size: 3rem;"></i>
                <h2 class="fw-bold text-blue">Security Settings</h2>
                <p class="text-muted">Update your account credentials</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="mb-4">
                    <label for="change_username" class="form-label fw-semibold">Verify Username</label>
                    <input type="text" class="form-control py-2" id="change_username" name="change_username" required placeholder="Your current username">
                </div>
                <div class="mb-4">
                    <label for="current_password" class="form-label fw-semibold">Current Password</label>
                    <input type="password" class="form-control py-2" id="current_password" name="current_password" required>
                </div>
                <hr class="my-4 border-soft">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="new_password_change" class="form-label fw-semibold">New Password</label>
                        <input type="password" class="form-control py-2" id="new_password_change" name="new_password_change" required>
                    </div>
                    <div class="col-md-6">
                        <label for="confirm_new_password" class="form-label fw-semibold">Confirm New</label>
                        <input type="password" class="form-control py-2" id="confirm_new_password" name="confirm_new_password" required>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">Update Password <i class="fas fa-key ms-2"></i></button>
                    <a href="login.php" class="btn btn-secondary border-soft py-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
 