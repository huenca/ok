<?php
session_start();

// Redirect if not logged in as admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: /GitHub/ACCLATAN/Login/admin/admin-login.php");
    exit();
}

$currentSection = "password_resets";

// Database connection
$mysqli = new mysqli('localhost', 'root', '', 'db.sql');
if ($mysqli->connect_error) {
    die("Database Connection Failed: " . $mysqli->connect_error);
}

// Handle Approve/Reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve'])) {
        $reset_id = $_POST['reset_id'];
        $staff_id = $_POST['staff_id'];
        $new_password = $_POST['new_password'];

        // Update staff's password in the iL_staffs table
        $update_staff_sql = "UPDATE iL_staffs SET staff_password = ? WHERE staff_id = ?";
        $stmt = $mysqli->prepare($update_staff_sql);
        $stmt->bind_param('si', $new_password, $staff_id);
        $stmt->execute();
        $stmt->close();

        // Update reset request status to 'Approved'
        $update_reset_sql = "UPDATE iL_Staff_Password_Resets SET status = 'Approved' WHERE reset_id = ?";
        $stmt = $mysqli->prepare($update_reset_sql);
        $stmt->bind_param('i', $reset_id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['success_message'] = "Password for staff ID #$staff_id has been updated.";

    } elseif (isset($_POST['reject'])) {
        $reset_id = $_POST['reset_id'];

        // Update reset request status to 'Rejected'
        $update_reset_sql = "UPDATE iL_Staff_Password_Resets SET status = 'Rejected' WHERE reset_id = ?";
        $stmt = $mysqli->prepare($update_reset_sql);
        $stmt->bind_param('i', $reset_id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['success_message'] = "Password reset request #$reset_id has been rejected.";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Pagination
$entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
$current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
$offset = ($current_page - 1) * $entries_per_page;

// Optional search filter
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = " WHERE pr.status = 'Pending'";
$sql_params = [];
$sql_param_types = "";

if ($search_term !== '') {
    $search_like = "%" . $search_term . "%";
    // Search s.staff_name, s.staff_email, s.staff_number
    $where_clause .= " AND (s.staff_name LIKE ? OR s.staff_email LIKE ? OR s.staff_number LIKE ?)";
    $sql_params = [$search_like, $search_like, $search_like];
    $sql_param_types = "sss";
}

// Get total count for pagination with filter
$total_query = "SELECT COUNT(*) 
                FROM iL_Staff_Password_Resets pr 
                JOIN iL_staffs s ON pr.staff_id = s.staff_id" . $where_clause;
$total_stmt = $mysqli->prepare($total_query);
if ($sql_param_types !== '') { $total_stmt->bind_param($sql_param_types, ...$sql_params); }
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_entries = $total_result->fetch_row()[0];
$total_pages = ceil($total_entries / $entries_per_page);
$total_stmt->close();

// Fetch pending password reset requests for the current page with filter
$query = "SELECT pr.reset_id, pr.staff_id, pr.new_password, pr.request_date, s.staff_name, s.staff_number 
          FROM iL_Staff_Password_Resets pr
          JOIN iL_staffs s ON pr.staff_id = s.staff_id" .
          $where_clause .
          " ORDER BY pr.request_date ASC
            LIMIT ?, ?";
$stmt = $mysqli->prepare($query);
if ($sql_param_types !== '') {
    $bind_types = $sql_param_types . 'ii';
    $params = $sql_params;
    $params[] = $offset;
    $params[] = $entries_per_page;
    $stmt->bind_param($bind_types, ...$params);
} else {
    $stmt->bind_param('ii', $offset, $entries_per_page);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    <link rel="stylesheet" href="password-resets.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Staff Password Resets - Admin</title>
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Password Resets', 'url' => '#'],
                ['label' => 'Manage Librarian Password Resets']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="manage-librarian-resets">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Pending Staff/Librarian Password Resets</h5>
                </div>
                <div class="card-body">
                    <div class="show-entries" style="margin-bottom: 15px;">
                        <span>Show</span>
                        <select onchange="window.location.href='?entries=' + this.value + '&page=1'">
                            <option value="10" <?php echo ($entries_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($entries_per_page == 25) ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo ($entries_per_page == 50) ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo ($entries_per_page == 100) ? 'selected' : ''; ?>>100</option>
                        </select>
                        <span>entries</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Staff Name</th>
                                    <th>Staff Number</th>
                                    <th>Request Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result && $result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['reset_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['staff_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['staff_number']); ?></td>
                                            <td><?php echo date('F j, Y, g:i a', strtotime($row['request_date'])); ?></td>
                                            <td class="actions">
                                                <form method="POST" action="" style="display: inline-block;">
                                                    <input type="hidden" name="reset_id" value="<?php echo $row['reset_id']; ?>">
                                                    <input type="hidden" name="staff_id" value="<?php echo $row['staff_id']; ?>">
                                                    <input type="hidden" name="new_password" value="<?php echo htmlspecialchars($row['new_password']); ?>">
                                                    <button type="submit" name="approve" class="btn btn-approve" title="Approve Request">Approve</button>
                                                </form>
                                                <form method="POST" action="" style="display: inline-block;">
                                                    <input type="hidden" name="reset_id" value="<?php echo $row['reset_id']; ?>">
                                                    <button type="submit" name="reject" class="btn btn-reject" title="Reject Request">Reject</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px;">No pending password reset requests.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <?php 
                            $base_url = "?entries=$entries_per_page";
                            include_once __DIR__ . '/../pagination_controls.php'; 
                        ?>
                    </div>
                </div>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>