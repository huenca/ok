<?php
session_start();
$currentSection = "students";

// DB connection
$db_host = 'localhost';
$db_username = 'root';
$db_password = '';
$db_name = 'db.sql'; 
$mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
if ($mysqli->connect_error) {
    die("Database Connection Failed: " . $mysqli->connect_error);
}

// Auto-suspend students (6 years inactive)
$current_year = date('Y');
$auto_suspend_query = "
    UPDATE iL_Students 
    SET student_account_status = 'Inactive' 
    WHERE CAST(SUBSTRING(student_number, 1, 4) AS UNSIGNED) > 0 
    AND ($current_year - CAST(SUBSTRING(student_number, 1, 4) AS UNSIGNED)) >= 6
    AND student_account_status = 'Active'
";
$mysqli->query($auto_suspend_query);

// Search & sorting (insert to line 23)
$search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
$sql_where_clause = "";
$sql_params = [];
$sql_param_types = "";

if (!empty($search_term)) {
    if (is_numeric($search_term)) {
        // index lookup
        $sql_where_clause = " AND student_number = ?";
        $sql_params[] = $search_term;
        $sql_param_types = "s"; // Student number might be text
    } else {
        // table scan
        $search_like = "%" . $search_term . "%";
        $sql_where_clause = " AND (student_name LIKE ? OR student_email LIKE ?)";
        $sql_params[] = $search_like;
        $sql_params[] = $search_like;
        $sql_param_types = "ss";
    }
}

// sorting algo 
$sql_order_by = " ORDER BY student_account_status ASC, student_number ASC";

// Pagination
$entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
$current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
$offset = ($current_page - 1) * $entries_per_page;

// Status filter
$status_filter = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING);
if ($status_filter && $status_filter !== 'All') {
    $sql_where_clause .= " AND student_account_status = ?";
    $sql_params[] = $status_filter;
    $sql_param_types .= "s";
}

// Count total
$total_query = "SELECT COUNT(*) AS total FROM iL_Students WHERE 1" . $sql_where_clause;
$total_stmt = $mysqli->prepare($total_query);
if (!empty($sql_params)) {
    $total_stmt->bind_param($sql_param_types, ...$sql_params);
}
$total_stmt->execute();
$total_students = $total_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_students / $entries_per_page);
$total_stmt->close();

// Fetch students
$query = "SELECT student_id, student_name, student_number, student_phone, student_email, student_address, student_account_status 
          FROM iL_Students WHERE 1" . $sql_where_clause . $sql_order_by . " LIMIT ? OFFSET ?";
$stmt = $mysqli->prepare($query);
$final_params = array_merge($sql_params, [$entries_per_page, $offset]);
$final_param_types = $sql_param_types . "ii";
$stmt->bind_param($final_param_types, ...$final_params);
$stmt->execute();
$result = $stmt->get_result();
$students = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Delete student
if (isset($_POST['delete_student'])) {
    $student_id_to_delete = filter_var($_POST['student_id'], FILTER_SANITIZE_NUMBER_INT);
    if ($student_id_to_delete) {
        $delete_query = "DELETE FROM iL_Students WHERE student_id = ?";
        $stmt = $mysqli->prepare($delete_query);
        if ($stmt) {
            $stmt->bind_param('i', $student_id_to_delete);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Student account deleted successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to delete student account. Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    header("Location: manage-student.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Admin</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/footer.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/card.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/table-and-search.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/operation-tags.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/floater.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/pagination.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/status.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/pagination_controls.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/buttons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Students', 'url' => '#'],
                ['label' => 'Manage Students']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="manage-students">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">ACCLATAN Student Accounts Record</h5>
                </div>
                
                <div class="card-body">
                    <div class="table-controls">
                        <div class="search-section">
                            <form action="" method="GET" class="search-form">
                                <input type="hidden" name="entries" value="<?php echo htmlspecialchars($entries_per_page); ?>">
                                <?php if (!empty($status_filter) && $status_filter !== 'All'): ?>
                                <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                                <?php endif; ?>
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Book, student name/number..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                                <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
                            </form>
                        </div>
                    </div>
                    <div class="show-entries">
                        <span>Show</span>
                        <select onchange="window.location.href='?entries=' + this.value + '&page=1<?php echo $search_term ? '&search=' . urlencode($search_term) : ''; ?><?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?>'">
                            <option value="10" <?php echo ($entries_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($entries_per_page == 25) ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo ($entries_per_page == 50) ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo ($entries_per_page == 100) ? 'selected' : ''; ?>>100</option>
                        </select>
                        <span>entries</span>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Student Number</th>
                                    <th>Phone No.</th>
                                    <th>Email</th>
                                    <th>Address</th>
                                    <th>
                                        Acc Status
                                        <span class="status-header-filter">
                                            <select id="status-filter" onchange="window.location.href='?entries=<?php echo $entries_per_page; ?>&page=1<?php echo $search_term ? '&search=' . urlencode($search_term) : ''; ?>&status=' + this.value">
                                                <option value="All" <?php echo (!$status_filter || $status_filter === 'All') ? 'selected' : ''; ?>>All</option>
                                                <option value="Active" <?php echo ($status_filter === 'Active') ? 'selected' : ''; ?>>Active</option>
                                                <option value="Inactive" <?php echo ($status_filter === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                            </select>
                                        </span>
                                    </th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">No students found.</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['student_number']); ?></td>
                                        <td><?php echo htmlspecialchars($student['student_phone']); ?></td>
                                        <td><?php echo htmlspecialchars($student['student_email']); ?></td>
                                        <td><?php echo htmlspecialchars($student['student_address']); ?></td>
                                        <td><span class="status-<?php echo strtolower(htmlspecialchars($student['student_account_status'])); ?>"><?php echo htmlspecialchars($student['student_account_status']); ?></span></td>
                                        <td class="action-buttons">
                                            <a href="update-student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-action update">Update</a>
                                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($student['student_name']); ?>? This action cannot be undone.');">
                                                <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($student['student_id']); ?>">
                                                <button type="submit" name="delete_student" class="btn btn-action delete">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php 
                        $total_entries = $total_students;
                        $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '') . "&status=" . urlencode($status_filter ?? 'All');
                        include_once __DIR__ . '/../pagination_controls.php'; 
                    ?>
                </div>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
        <?php $mysqli->close(); ?>
    </div>
</body>
</html>