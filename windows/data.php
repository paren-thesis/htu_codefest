<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Data Window (Students)
 * Student data management and CSV import functionality
 * 
 * Features:
 * - Import data from CSV with auto/manual correction
 * - Add new students
 * - Edit existing student data
 * - Search functionality
 * - Display student data
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and has permission
if (!isLoggedIn() || !in_array($_SESSION['user_role'], ['administrator', 'supervisor', 'lecturer', 'student'])) {
    redirect('login.php');
}

$error_message = '';
$success_message = '';
$students = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Debug: Log the action and user role
    error_log("Form submission - Action: $action, User Role: " . ($_SESSION['user_role'] ?? 'none'));
    
    // Only allow non-student roles to perform data management actions
    if (!in_array($_SESSION['user_role'], ['student'])) {
        switch ($action) {
            case 'import_csv':
                handleCSVImport();
                break;
            case 'add_student':
                handleAddStudent();
                break;
            case 'edit_student':
                handleEditStudent();
                break;
            case 'delete_student':
                handleDeleteStudent();
                break;
            default:
                $error_message = 'Invalid action specified.';
                break;
        }
    } else {
        $error_message = 'You do not have permission to perform this action.';
    }
}

function handleCSVImport() {
    global $error_message, $success_message;
    
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error_message = 'Please select a valid CSV file.';
        return;
    }
    
    $file = $_FILES['csv_file'];
    $filename = $file['name'];
    $tmp_name = $file['tmp_name'];
    
    // Validate file type
    $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if ($file_extension !== 'csv') {
        $error_message = 'Please upload a CSV file.';
        return;
    }
    
    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $error_message = 'File size exceeds the maximum limit.';
        return;
    }
    
    try {
        $pdo = getDBConnection();
        
        // Read CSV file
        $handle = fopen($tmp_name, 'r');
        if (!$handle) {
            $error_message = 'Unable to read the CSV file.';
            return;
        }
        
        // Skip header row
        $header = fgetcsv($handle);
        $imported_count = 0;
        $errors = [];
        
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) < 11) {
                $errors[] = "Row has insufficient data (expected 11 columns)";
                continue;
            }
            
            // Map CSV data based on header: 
            // Name,Index No,Email,Phone,Academic Year,Dues Paid,Receipt No,Programme of Study,payment date,password,position
            $name = sanitizeInput($data[0] ?? '');
            $index_no = sanitizeInput($data[1] ?? '');
            $email = sanitizeInput($data[2] ?? '');
            $phone = sanitizeInput($data[3] ?? '');
            $academic_year = sanitizeInput($data[4] ?? '');
            $dues_paid = sanitizeInput($data[5] ?? '0');
            $receipt_no = sanitizeInput($data[6] ?? '');
            $programme = sanitizeInput($data[7] ?? '');
            $payment_date = sanitizeInput($data[8] ?? '');
            $csv_password = $data[9] ?? '';
            $position = strtolower(sanitizeInput($data[10] ?? 'student'));
            
            // Validate required fields
            if (empty($index_no) || empty($email)) {
                $errors[] = "Row missing required data: Index No or Email for $name";
                continue;
            }
            
            // 1. Handle User Account Creation
            $user_id = null;
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$index_no, $email]);
            $existing_user = $stmt->fetch();
            
            if (!$existing_user) {
                // Get role_id based on position
                $role_stmt = $pdo->prepare("SELECT role_id FROM roles WHERE role_name = ?");
                $role_stmt->execute([$position]);
                $role_data = $role_stmt->fetch();
                $role_id = $role_data ? $role_data['role_id'] : 4; // Default to student role
                
                // Create user (username is Index No)
                $hashed_password = password_hash($csv_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, email, role_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$index_no, $hashed_password, $email, $role_id]);
                $user_id = $pdo->lastInsertId();
            } else {
                $user_id = $existing_user['user_id'];
            }
            
            // 2. Handle Student Data (ONLY if position is 'student')
            if ($position === 'student') {
                // Check if student already exists
                $stmt = $pdo->prepare("SELECT student_id FROM students WHERE index_no = ?");
                $stmt->execute([$index_no]);
                if ($stmt->fetch()) {
                    $errors[] = "Student with Index No $index_no already exists";
                } else {
                    // Get or create programme
                    $stmt = $pdo->prepare("SELECT programme_id FROM programmes WHERE programme_name = ?");
                    $stmt->execute([$programme]);
                    $programme_data = $stmt->fetch();
                    
                    if (!$programme_data) {
                        $stmt = $pdo->prepare("INSERT INTO programmes (programme_name) VALUES (?)");
                        $stmt->execute([$programme]);
                        $programme_id = $pdo->lastInsertId();
                    } else {
                        $programme_id = $programme_data['programme_id'];
                    }
                    
                    // Split name into first_name and surname (assuming "Surname , Firstname" or similar)
                    $name_parts = explode(',', $name);
                    $ln = trim($name_parts[0] ?? '');
                    $fn = trim($name_parts[1] ?? '');
                    
                    // Insert student
                    $stmt = $pdo->prepare("INSERT INTO students (index_no, first_name, surname, email, phone, academic_year, programme_id, position, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$index_no, $fn, $ln, $email, $phone, $academic_year, $programme_id, $position, $user_id]);
                    
                    // 3. Handle Initial Payment (if provided in CSV)
                    if (!empty($dues_paid) && (float)$dues_paid > 0 && !empty($receipt_no)) {
                        $student_id = $pdo->lastInsertId();
                        // Check if receipt already exists
                        $stmt = $pdo->prepare("SELECT payment_id FROM payments WHERE receipt_no = ?");
                        $stmt->execute([$receipt_no]);
                        if (!$stmt->fetch()) {
                            // Format date if needed (CSV is DD.MM.YYYY, SQL needs YYYY-MM-DD or similar)
                            $date_obj = date_create_from_format('d.m.Y', $payment_date);
                            $sql_date = $date_obj ? $date_obj->format('Y-m-d') : date('Y-m-d');
                            
                            $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, receipt_no, payment_date, academic_year, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$student_id, (float)$dues_paid, $receipt_no, $sql_date, $academic_year, $_SESSION['user_id']]);
                        }
                    }
                    
                    $imported_count++;
                }
            }
        }
        
        fclose($handle);
        
        if ($imported_count > 0) {
            $success_message = "Successfully imported $imported_count students.";
            if (!empty($errors)) {
                $success_message .= " Errors: " . implode(', ', array_slice($errors, 0, 5));
            }
        } else {
            $error_message = "No students were imported. Please check your CSV format.";
        }
        
    } catch (PDOException $e) {
        $error_message = 'Import failed: ' . $e->getMessage();
    }
}

function handleAddStudent() {
    global $error_message, $success_message;
    
    $index_no = sanitizeInput($_POST['index_no'] ?? '');
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $surname = sanitizeInput($_POST['surname'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $academic_year = sanitizeInput($_POST['academic_year'] ?? '');
    $programme_id = sanitizeInput($_POST['programme_id'] ?? '');
    
    if (empty($index_no) || empty($first_name) || empty($email)) {
        $error_message = 'Please fill in all required fields.';
        return;
    }
    
    try {
        $pdo = getDBConnection();
        
        // Check if student already exists
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE index_no = ? OR email = ?");
        $stmt->execute([$index_no, $email]);
        if ($stmt->fetch()) {
            $error_message = 'Student with this Index No or Email already exists.';
            return;
        }
        
        // Insert new student
        $stmt = $pdo->prepare("INSERT INTO students (index_no, first_name, surname, email, phone, academic_year, programme_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$index_no, $first_name, $surname, $email, $phone, $academic_year, $programme_id]);
        
        $success_message = 'Student added successfully!';
        
    } catch (PDOException $e) {
        $error_message = 'Failed to add student: ' . $e->getMessage();
    }
}

function handleEditStudent() {
    global $error_message, $success_message;
    
    error_log("handleEditStudent called with POST data: " . print_r($_POST, true));
    
    $student_id = sanitizeInput($_POST['student_id'] ?? '');
    $index_no = sanitizeInput($_POST['index_no'] ?? '');
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $surname = sanitizeInput($_POST['surname'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $academic_year = sanitizeInput($_POST['academic_year'] ?? '');
    $programme_id = sanitizeInput($_POST['programme_id'] ?? '');
    
    error_log("Sanitized data - student_id: $student_id, index_no: $index_no, first_name: $first_name, email: $email");
    
    if (empty($student_id) || empty($index_no) || empty($first_name) || empty($email)) {
        $error_message = 'Please fill in all required fields.';
        return;
    }
    
    try {
        $pdo = getDBConnection();
        
        // Check if email/index_no already exists for other students
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE (index_no = ? OR email = ?) AND student_id != ?");
        $stmt->execute([$index_no, $email, $student_id]);
        if ($stmt->fetch()) {
            $error_message = 'Student with this Index No or Email already exists.';
            return;
        }
        
        // Update student
        $stmt = $pdo->prepare("UPDATE students SET index_no = ?, first_name = ?, surname = ?, email = ?, phone = ?, academic_year = ?, programme_id = ? WHERE student_id = ?");
        $stmt->execute([$index_no, $first_name, $surname, $email, $phone, $academic_year, $programme_id, $student_id]);
        
        $success_message = 'Student updated successfully!';
        
    } catch (PDOException $e) {
        $error_message = 'Failed to update student: ' . $e->getMessage();
    }
}

function handleDeleteStudent() {
    global $error_message, $success_message;
    
    error_log("handleDeleteStudent called with POST data: " . print_r($_POST, true));
    
    $student_id = sanitizeInput($_POST['student_id'] ?? '');
    
    error_log("Sanitized student_id: $student_id");
    
    if (empty($student_id)) {
        $error_message = 'Invalid student ID.';
        return;
    }
    
    try {
        $pdo = getDBConnection();
        
        // Check if student has payments
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE student_id = ?");
        $stmt->execute([$student_id]);
        if ($stmt->fetchColumn() > 0) {
            $error_message = 'Cannot delete student with payment records.';
            return;
        }
        
        // Delete student
        $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        
        $success_message = 'Student deleted successfully!';
        
    } catch (PDOException $e) {
        $error_message = 'Failed to delete student: ' . $e->getMessage();
    }
}

// Get search parameters
$search = sanitizeInput($_GET['search'] ?? '');
$programme_filter = sanitizeInput($_GET['programme'] ?? '');
$year_filter = sanitizeInput($_GET['year'] ?? '');

// Fetch students with search and filters
try {
    $pdo = getDBConnection();
    
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(s.index_no LIKE ? OR s.first_name LIKE ? OR s.surname LIKE ? OR s.email LIKE ?)";
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    }
    
    if (!empty($programme_filter)) {
        $where_conditions[] = "s.programme_id = ?";
        $params[] = $programme_filter;
    }
    
    if (!empty($year_filter)) {
        $where_conditions[] = "s.academic_year = ?";
        $params[] = $year_filter;
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $sql = "SELECT s.*, p.programme_name 
            FROM students s 
            LEFT JOIN programmes p ON s.programme_id = p.programme_id 
            $where_clause 
            ORDER BY s.first_name, s.surname";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error_message = 'Failed to fetch students: ' . $e->getMessage();
}

// Get programmes for filter and forms
try {
    $stmt = $pdo->prepare("SELECT programme_id, programme_name FROM programmes ORDER BY programme_name");
    $stmt->execute();
    $programmes = $stmt->fetchAll();
} catch (PDOException $e) {
    $programmes = [];
}

// Get academic years for filter
try {
    $stmt = $pdo->prepare("SELECT DISTINCT academic_year FROM students ORDER BY academic_year DESC");
    $stmt->execute();
    $academic_years = $stmt->fetchAll();
} catch (PDOException $e) {
    $academic_years = [];
}
$current_page = 'data';
$page_title = 'Student Directory';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="glass-card mb-4 p-4 text-center">
            <h2 class="fw-bold text-blue mb-0">Student Data Management</h2>
        </div>
        
        <!-- Display Messages -->
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
                    
        <!-- Import CSV Section - Only for Administrators, Supervisors, and Lecturers -->
        <?php if (!in_array($_SESSION['user_role'], ['student'])): ?>
        <div class="glass-card mb-4">
            <div class="card-header border-0 bg-transparent py-4 ps-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-upload me-2 text-blue"></i>Import CSV Data</h5>
            </div>
            <div class="card-body p-4 pt-0">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="import_csv">
                    <div class="row align-items-end g-3">
                        <div class="col-md-8">
                            <label for="csv_file" class="form-label text-muted small text-uppercase fw-bold">Select CSV File</label>
                            <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
                            <div class="form-text">Max 5MB. Must include: Name, Index No, Email, Phone, Year, Programme</div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-file-import me-2"></i>Import Students
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php else: ?>
        <!-- Student View Only Message -->
        <div class="glass-card mb-4 p-4 text-center">
            <div class="stat-icon bg-blue text-white mx-auto mb-3"><i class="fas fa-eye"></i></div>
            <h5 class="fw-bold">Student View Mode</h5>
            <p class="text-muted mb-0">You can browse the directory but cannot modify records.</p>
        </div>
        <?php endif; ?>
        
        <!-- Search and Filter Section -->
        <div class="glass-card mb-4 p-4">
            <form method="GET" class="row align-items-end g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label text-muted small text-uppercase fw-bold">Search</label>
                    <input type="text" class="form-control" id="search" name="search" value="<?php echo $search; ?>" placeholder="Name, Email, Index...">
                </div>
                <div class="col-md-3">
                    <label for="programme" class="form-label text-muted small text-uppercase fw-bold">Programme</label>
                    <select class="form-control" id="programme" name="programme">
                        <option value="">All Programmes</option>
                        <?php foreach ($programmes as $prog): ?>
                            <option value="<?php echo $prog['programme_id']; ?>" <?php echo $programme_filter == $prog['programme_id'] ? 'selected' : ''; ?>>
                                <?php echo $prog['programme_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="year" class="form-label text-muted small text-uppercase fw-bold">Academic Year</label>
                    <select class="form-control" id="year" name="year">
                        <option value="">All Years</option>
                        <?php foreach ($academic_years as $academic_year_item): ?>
                            <option value="<?php echo $academic_year_item['academic_year']; ?>" <?php echo $year_filter == $academic_year_item['academic_year'] ? 'selected' : ''; ?>>
                                <?php echo $academic_year_item['academic_year']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Add New Student Section - Only for Administrators, Supervisors, and Lecturers -->
        <?php if (!in_array($_SESSION['user_role'], ['student'])): ?>
        <div class="glass-card mb-4">
            <div class="card-header border-0 bg-transparent py-4 ps-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-plus-circle me-2 text-blue"></i>Manual Entry</h5>
            </div>
            <div class="card-body p-4 pt-0">
                <form method="POST">
                    <input type="hidden" name="action" value="add_student">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="index_no" class="form-label text-muted small text-uppercase fw-bold">Index No *</label>
                            <input type="text" class="form-control" id="index_no" name="index_no" required>
                        </div>
                        <div class="col-md-3">
                            <label for="first_name" class="form-label text-muted small text-uppercase fw-bold">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="col-md-3">
                            <label for="surname" class="form-label text-muted small text-uppercase fw-bold">Surname</label>
                            <input type="text" class="form-control" id="surname" name="surname">
                        </div>
                        <div class="col-md-3">
                            <label for="email" class="form-label text-muted small text-uppercase fw-bold">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="col-md-3">
                            <label for="phone" class="form-label text-muted small text-uppercase fw-bold">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone">
                        </div>
                        <div class="col-md-3">
                            <label for="academic_year_form" class="form-label text-muted small text-uppercase fw-bold">Academic Year</label>
                            <input type="text" class="form-control" id="academic_year_form" name="academic_year" value="<?php echo getCurrentAcademicYear(); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="programme_id" class="form-label text-muted small text-uppercase fw-bold">Programme</label>
                            <select class="form-control" id="programme_id" name="programme_id">
                                <option value="">Select Programme</option>
                                <?php foreach ($programmes as $prog): ?>
                                    <option value="<?php echo $prog['programme_id']; ?>"><?php echo $prog['programme_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-secondary w-100">
                                <i class="fas fa-user-plus me-2"></i>Save Student
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Students Table -->
        <div class="glass-card overflow-hidden">
            <div class="card-header border-0 bg-transparent py-4 ps-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2 text-blue"></i>Directory Index (<?php echo count($students); ?>)</h5>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Index No</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Programme</th>
                            <th>Year</th>
                            <?php if (!in_array($_SESSION['user_role'], ['student'])): ?>
                            <th class="text-end">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                                        <?php if (empty($students)): ?>
                                            <tr>
                                                <td colspan="<?php echo in_array($_SESSION['user_role'], ['student']) ? '5' : '6'; ?>" class="text-center text-muted py-5">No students found matching your criteria.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($students as $student): ?>
                                                <tr>
                                                    <td class="fw-bold text-blue"><?php echo sanitizeInput($student['index_no']); ?></td>
                                                    <td><?php echo sanitizeInput($student['first_name'] . ' ' . $student['surname']); ?></td>
                                                    <td><?php echo sanitizeInput($student['email']); ?></td>
                                                    <td><?php echo sanitizeInput($student['programme_name']); ?></td>
                                                    <td><span class="badge bg-light text-muted fw-normal"><?php echo sanitizeInput($student['academic_year']); ?></span></td>
                                                    <?php if (!in_array($_SESSION['user_role'], ['student'])): ?>
                                                    <td class="text-end">
                                                        <div class="btn-group">
                                                            <button class="btn btn-sm btn-outline-primary" onclick="editStudent(
                                                                <?php echo $student['student_id']; ?>,
                                                                '<?php echo addslashes($student['index_no']); ?>',
                                                                '<?php echo addslashes($student['first_name']); ?>',
                                                                '<?php echo addslashes($student['surname']); ?>',
                                                                '<?php echo addslashes($student['email']); ?>',
                                                                '<?php echo addslashes($student['phone']); ?>',
                                                                '<?php echo addslashes($student['academic_year']); ?>',
                                                                '<?php echo addslashes($student['programme_id']); ?>'
                                                            )">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteStudent(<?php echo $student['student_id']; ?>)">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Student Modal -->
                    <div class="modal fade" id="editStudentModal" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Student</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="edit_student">
                                        <input type="hidden" name="student_id" id="edit_student_id">
                                        <div class="mb-3">
                                            <label for="edit_index_no" class="form-label">Index No *</label>
                                            <input type="text" class="form-control" id="edit_index_no" name="index_no" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="edit_first_name" class="form-label">First Name *</label>
                                            <input type="text" class="form-control" id="edit_first_name" name="first_name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="edit_surname" class="form-label">Surname</label>
                                            <input type="text" class="form-control" id="edit_surname" name="surname">
                                        </div>
                                        <div class="mb-3">
                                            <label for="edit_email" class="form-label">Email *</label>
                                            <input type="email" class="form-control" id="edit_email" name="email" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="edit_phone" class="form-label">Phone</label>
                                            <input type="text" class="form-control" id="edit_phone" name="phone">
                                        </div>
                                        <div class="mb-3">
                                            <label for="edit_academic_year" class="form-label">Academic Year</label>
                                            <input type="text" class="form-control" id="edit_academic_year" name="academic_year">
                                        </div>
                                        <div class="mb-3">
                                            <label for="edit_programme_id" class="form-label">Programme</label>
                                            <select class="form-control" id="edit_programme_id" name="programme_id">
                                                <option value="">Select Programme</option>
                                                <?php foreach ($programmes as $prog): ?>
                                                    <option value="<?php echo $prog['programme_id']; ?>">
                                                        <?php echo $prog['programme_name']; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Update Student</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
<?php include '../includes/footer.php'; ?>
    
    <script>
        function editStudent(studentId, indexNo, firstName, surname, email, phone, academicYear, programmeId) {
            console.log('Editing student:', {studentId, indexNo, firstName, surname, email, phone, academicYear, programmeId});
            
            document.getElementById('edit_student_id').value = studentId;
            document.getElementById('edit_index_no').value = indexNo;
            document.getElementById('edit_first_name').value = firstName;
            document.getElementById('edit_surname').value = surname;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_academic_year').value = academicYear;
            document.getElementById('edit_programme_id').value = programmeId;
            
            const modal = new bootstrap.Modal(document.getElementById('editStudentModal'));
            modal.show();
        }
        
        function deleteStudent(studentId) {
            console.log('Deleting student:', studentId);
            
            if (confirm('Are you sure you want to delete this student?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_student">
                    <input type="hidden" name="student_id" value="${studentId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>