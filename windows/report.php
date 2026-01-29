<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Report Window
 * Reporting and analytics for dues and students
 * 
 * Features:
 * - Generate payment summaries
 * - Student statistics
 * - Filter and export data
 * - Visualize analytics
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and has permission
if (!isLoggedIn() || !in_array($_SESSION['user_role'], ['administrator', 'supervisor', 'lecturer'])) {
    redirect('login.php');
}

$error_message = '';
$success_message = '';
$summary = [];

// Handle export (CSV)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    exportCSV();
}

function exportCSV() {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="student_payment_summary.csv"');
    $output = fopen('php://output', 'w');
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT s.index_no, CONCAT(s.first_name, ' ', s.surname) AS name, s.email, s.academic_year, p.programme_name, s.position, COALESCE(SUM(pay.amount), 0) as total_paid, COUNT(pay.payment_id) as payment_count, GROUP_CONCAT(pay.receipt_no SEPARATOR ', ') as receipt_nos, s.created_at FROM students s LEFT JOIN programmes p ON s.programme_id = p.programme_id LEFT JOIN payments pay ON s.student_id = pay.student_id GROUP BY s.student_id, s.index_no, s.first_name, s.surname, s.email, s.academic_year, p.programme_name, s.position, s.created_at");
    $stmt->execute();
    while ($row = $stmt->fetch()) {
        fputcsv($output, [$row['index_no'], $row['name'], $row['email'], $row['academic_year'], $row['programme_name'], $row['position'], $row['total_paid'], $row['payment_count'], $row['receipt_nos'], $row['created_at']]);
    }
    fclose($output);
    exit();
}

// Fetch payment summary
try {
    $pdo = getDBConnection();
    $sql = "SELECT s.index_no, s.first_name, s.surname, s.email, s.academic_year, p.programme_name, s.position, COALESCE(SUM(pay.amount), 0) as total_paid, COUNT(pay.payment_id) as payment_count, GROUP_CONCAT(pay.receipt_no SEPARATOR ', ') as receipt_nos, s.created_at FROM students s LEFT JOIN programmes p ON s.programme_id = p.programme_id LEFT JOIN payments pay ON s.student_id = pay.student_id GROUP BY s.student_id, s.index_no, s.first_name, s.surname, s.email, s.academic_year, p.programme_name, s.position, s.created_at ORDER BY s.first_name, s.surname";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $summary = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Failed to fetch report: ' . $e->getMessage();
}
?>

<?php
$current_page = 'report';
$page_title = 'Financial Reports';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="glass-card mb-4 p-4 d-flex justify-content-between align-items-center">
            <h2 class="fw-bold text-blue mb-0">Reports & Analytics</h2>
            <a href="?export=csv" class="btn btn-primary">
                <i class="fas fa-file-export me-2"></i>Export CSV
            </a>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
                    
                    <!-- Export Button -->
                    <div class="mb-4 text-end">
                        <a href="?export=csv" class="btn btn-primary">
                            <i class="fas fa-file-csv me-2"></i>Export CSV
                        </a>
                    </div>
                    
        <!-- Payment Summary Table -->
        <div class="glass-card overflow-hidden">
            <div class="card-header border-0 bg-transparent py-4 ps-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-table me-2 text-blue"></i>Student Payment Summary</h5>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
<th class="text-label-bold small text-uppercase">Index No</th>
                            <th class="text-label-bold small text-uppercase">Name</th>
                            <th class="text-label-bold small text-uppercase">Academic Year</th>
                            <th class="text-label-bold small text-uppercase">Programme</th>
                            <th class="text-label-bold small text-uppercase">Position</th>
                            <th class="text-label-bold small text-uppercase">Total Paid (₵)</th>
                            <th class="text-label-bold small text-uppercase">Payments</th>
                            <th class="text-label-bold small text-uppercase">Receipt Nos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($summary)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">No report data available.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($summary as $row): ?>
                                <tr>
                                    <td class="fw-bold text-blue"><?php echo sanitizeInput($row['index_no']); ?></td>
                                    <td><?php echo sanitizeInput($row['first_name'] . ' ' . $row['surname']); ?></td>
                                    <td><span class="badge bg-light text-muted fw-normal"><?php echo sanitizeInput($row['academic_year']); ?></span></td>
                                    <td><?php echo sanitizeInput($row['programme_name']); ?></td>
                                    <td><?php echo sanitizeInput($row['position']); ?></td>
                                    <td class="fw-bold"><?php echo number_format($row['total_paid'], 2); ?></td>
                                    <td><?php echo $row['payment_count']; ?></td>
                                    <td><small class="text-muted"><?php echo sanitizeInput($row['receipt_nos']); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>