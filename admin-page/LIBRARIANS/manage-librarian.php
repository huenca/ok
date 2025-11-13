<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "librarians";

    // Database connection
    $db_host = 'localhost';
    $db_username = 'root';
    $db_password = '';
    $db_name = 'db.sql'; 
    
    $mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
    
    if ($mysqli->connect_error) {
        die("Database Connection Failed: " . $mysqli->connect_error);
    }

    // Fetch librarians from the iL_staffs table
    $librarians = [];

    // Pagination variables
    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;

    // --- Search add in line 28 ---
    $searchable_columns = ['staff_name', 'staff_number', 'staff_email', 'staff_address'];
    $search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
    $sql_where_clause = "";
    $sql_params = [];
    $sql_param_types = "";

    if ($search_term) {
        $search_term_like = "%" . $search_term . "%";
        $where_conditions = [];
        foreach ($searchable_columns as $column) {
            $where_conditions[] = "$column LIKE ?";
            $sql_params[] = $search_term_like;
            $sql_param_types .= "s";
        }
        $sql_where_clause = " AND (" . implode(" OR ", $where_conditions) . ")";
    }

    // Fetch total number of librarians for pagination
    $total_query = "SELECT COUNT(*) AS total FROM iL_staffs WHERE staff_role = 'Librarian'" . $sql_where_clause;
    $total_stmt = $mysqli->prepare($total_query);
    if (!empty($sql_params)) {
        $total_stmt->bind_param($sql_param_types, ...$sql_params);
    }
    $total_stmt->execute();
    $total_librarians = $total_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_librarians / $entries_per_page);
    $total_stmt->close();

    // --- Sorting add in line 56 ---
    // Fetch librarians for the current page (Alphabetical Ascending by Name)
    $query = "SELECT staff_id, staff_name, staff_number, staff_phone, staff_email, staff_address, staff_account_status 
              FROM iL_staffs 
              WHERE staff_role = 'Librarian'" . $sql_where_clause . " 
              ORDER BY staff_name ASC 
              LIMIT ? OFFSET ?";

    $stmt = $mysqli->prepare($query);
    $final_params = array_merge($sql_params, [$entries_per_page, $offset]);
    $final_param_types = $sql_param_types . "ii";
    $stmt->bind_param($final_param_types, ...$final_params);
    $stmt->execute();
    $result = $stmt->get_result();
    $librarians = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Handle Delete Request
    if (isset($_POST['delete_librarian'])) {
        $staff_id_to_delete = filter_var($_POST['staff_id'], FILTER_SANITIZE_NUMBER_INT);

        if ($staff_id_to_delete) {
            $delete_query = "DELETE FROM iL_staffs WHERE staff_id = ?";
            $stmt = $mysqli->prepare($delete_query);
            
            if ($stmt) {
                $stmt->bind_param('i', $staff_id_to_delete);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Librarian account deleted successfully!";
                } else {
                    $_SESSION['error_message'] = "Failed to delete librarian account. Error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $_SESSION['error_message'] = "Failed to prepare delete statement. Error: " . $mysqli->error;
            }
        } else {
            $_SESSION['error_message'] = "Invalid librarian ID for deletion.";
        }
        // Redirect to prevent form resubmission and display message
        header("Location: manage-librarian.php");
        exit();
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Librarians - Admin</title>
    <!-- CSS Links -->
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
                ['label' => 'Librarians', 'url' => '#'],
                ['label' => 'Manage Librarians']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="manage-librarians">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">ACCLATAN Librarian Accounts Record</h5>
                </div>
                
                <div class="card-body">
                    <div class="table-controls">
                        <div class="search-section">
                            <form action="" method="GET" class="search-form">
                                <!-- Preserve entries parameter -->
                                <input type="hidden" name="entries" value="<?php echo htmlspecialchars($entries_per_page); ?>">
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Name, email, or number..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                                <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
                            </form>
                        </div>
                    </div>

                    <!-- Show Entries Dropdown -->
                    <div class="show-entries">
                        <span>Show</span>
                        <select onchange="window.location.href='?entries=' + this.value + '&page=1<?php echo $search_term ? '&search=' . urlencode($search_term) : ''; ?>'">
                            <option value="10" <?php echo ($entries_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($entries_per_page == 25) ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo ($entries_per_page == 50) ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo ($entries_per_page == 100) ? 'selected' : ''; ?>>100</option>
                        </select>
                        <span>entries</span>
                    </div>

                    <!-- Table Responsive Wrapper -->
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>ILib Number</th>
                                    <th>Phone No.</th>
                                    <th>Email</th>
                                    <th>Address</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($librarians)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">No librarians found.</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($librarians as $librarian): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($librarian['staff_name']); ?></td>
                                        <td><?php echo htmlspecialchars($librarian['staff_number']); ?></td>
                                        <td><?php echo htmlspecialchars($librarian['staff_phone']); ?></td>
                                        <td><?php echo htmlspecialchars($librarian['staff_email']); ?></td>
                                        <td><?php echo htmlspecialchars($librarian['staff_address']); ?></td>
                                        <td><span class="status-<?php echo strtolower(htmlspecialchars($librarian['staff_account_status'])); ?>"><?php echo htmlspecialchars($librarian['staff_account_status']); ?></span></td>
                                        <td class="action-buttons">
                                            <a href="update-librarian.php?id=<?php echo $librarian['staff_id']; ?>" class="btn btn-action update">Update</a>
                                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($librarian['staff_name']); ?>? This action cannot be undone.');">
                                                <input type="hidden" name="staff_id" value="<?php echo htmlspecialchars($librarian['staff_id']); ?>">
                                                <button type="submit" name="delete_librarian" class="btn btn-action delete">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php 
                        $total_entries = $total_librarians;
                        $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '');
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