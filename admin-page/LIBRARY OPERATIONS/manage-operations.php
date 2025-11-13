<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "library_operations";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // Handle Delete Request
    if (isset($_POST['delete_operation'])) {
        $operation_id_to_delete = filter_input(INPUT_POST, 'operation_id', FILTER_SANITIZE_NUMBER_INT);
        if ($operation_id_to_delete) {
            $delete_query = "DELETE FROM iL_Operations WHERE operation_id = ?";
            $stmt = $mysqli->prepare($delete_query);
            $stmt->bind_param('i', $operation_id_to_delete);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Operation record deleted successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to delete operation record.";
            }
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Invalid operation ID provided.";
        }
        // Redirect to prevent form resubmission
        header("Location: manage-operations.php");
        exit();
    }

    // Pagination and Search
    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;
    $search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
    $filter_category = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_NUMBER_INT);
    $filter_status = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING);
    $sort_date_input = filter_input(INPUT_GET, 'sort_date', FILTER_SANITIZE_STRING);
    $sort_date = ($sort_date_input === 'asc') ? 'asc' : 'desc'; // Whitelist values, default to 'desc'

    $where_clause = "WHERE 1"; // Start with a clause that is always true
    $sql_params = [];
    $sql_param_types = "";

    if ($search_term) {
        $search_like = "%" . $search_term . "%";
        $where_clause .= " AND (b.book_title LIKE ? OR op.borrower_name LIKE ? OR op.borrower_account_number LIKE ?)";
        array_push($sql_params, $search_like, $search_like, $search_like);
        $sql_param_types .= "sss";
    }

    if ($filter_category) {
        $where_clause .= " AND c.category_id = ?";
        array_push($sql_params, $filter_category);
        $sql_param_types .= "i";
    }

    if ($filter_status) {
        if ($filter_status === 'Borrowed') {
            // Books currently borrowed and not yet overdue
            $where_clause .= " AND op.operation_status = 'Borrowed' AND op.due_date >= CURDATE()";
        } elseif ($filter_status === 'Overdue') {
            // Books currently borrowed and past their due date
            $where_clause .= " AND op.operation_status = 'Borrowed' AND op.due_date < CURDATE()";
        } elseif ($filter_status === 'Returned') {
            // Books returned on or before the due date
            $where_clause .= " AND op.operation_status = 'Returned' AND DATE(op.return_date) <= op.due_date";
        } elseif ($filter_status === 'Late Returns') {
            // Books returned after the due date
            $where_clause .= " AND op.operation_status = 'Returned' AND DATE(op.return_date) > op.due_date";
        } else {
            // For 'Lost', 'Damaged'
            $where_clause .= " AND op.operation_status = ?";
            array_push($sql_params, $filter_status);
            $sql_param_types .= "s";
        }
    }

    // Fetch categories for the filter dropdown
    $categories_query = "SELECT category_id, category_name FROM iL_Book_Category ORDER BY category_name ASC";
    $categories_result = $mysqli->query($categories_query);
    $categories = $categories_result->fetch_all(MYSQLI_ASSOC);

    // Define statuses for the filter dropdown
    $statuses = ['Borrowed', 'Overdue', 'Returned', 'Late Returns', 'Lost', 'Damaged'];

    // Get total count
    $total_q = "SELECT COUNT(*) FROM iL_Operations op 
                LEFT JOIN iL_Books b ON op.book_id = b.book_id
                LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id {$where_clause}";
    $total_stmt = $mysqli->prepare($total_q);
    if (!empty($sql_params)) $total_stmt->bind_param($sql_param_types, ...$sql_params);
    $total_stmt->execute();
    $total_entries = $total_stmt->get_result()->fetch_row()[0];
    $total_pages = ceil($total_entries / $entries_per_page);
    $total_stmt->close();

    $order_by_direction = ($sort_date === 'asc') ? 'ASC' : 'DESC';

    // Fetch operation records
    $query = "SELECT op.operation_id, op.operation_status, op.borrow_date, op.return_date, op.due_date, b.book_title, c.category_name, op.borrower_name, op.borrower_account_number
              FROM iL_Operations op
              LEFT JOIN iL_Books b ON op.book_id = b.book_id
              LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id
              {$where_clause}
              ORDER BY GREATEST(op.borrow_date, IFNULL(op.return_date, op.borrow_date)) {$order_by_direction} 
              LIMIT ?, ?";
    
    $stmt = $mysqli->prepare($query);
    $final_params = array_merge($sql_params, [$offset, $entries_per_page]);
    $final_types = $sql_param_types . "ii";
    $stmt->bind_param($final_types, ...$final_params);
    $stmt->execute();
    $result = $stmt->get_result();
    $operations = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Operations - Library Operations</title>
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
            // Define the breadcrumbs for this specific page
            $breadcrumbs = [
                ['label' => 'Library Operations', 'url' => '#'],
                ['label' => 'Manage Operations']
            ];
            // Include the reusable top bar
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>

        <main class="manage-operations">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Library Operations Records</h5>
                </div>
                
                <div class="card-body">
                    <form action="" method="GET" id="filter-form">
                        <div class="table-controls">
                            <div class="search-section">
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Book, student..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                                <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </form>

                    <div class="show-entries" style="margin-bottom: 15px;">
                        <span>Show</span>
                        <select onchange="window.location.href='?entries=' + this.value + '&search=<?php echo urlencode($search_term ?? ''); ?>&category=<?php echo urlencode($filter_category ?? ''); ?>&status=<?php echo urlencode($filter_status ?? ''); ?>&sort_date=<?php echo urlencode($sort_date); ?>&page=1'">
                            <option value="10" <?php echo ($entries_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($entries_per_page == 25) ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo ($entries_per_page == 50) ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo ($entries_per_page == 100) ? 'selected' : ''; ?>>100</option>
                        </select>
                        <span>entries</span>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>
                                    <div class="header-with-filter">
                                        <span>Status</span>
                                        <select id="status-filter" name="status" class="filter-select column-filter">
                                            <option value="">All</option>
                                            <?php foreach ($statuses as $status): ?>
                                                <option value="<?php echo $status; ?>" <?php echo ($filter_status == $status) ? 'selected' : ''; ?>><?php echo $status; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </th>
                                <th>Book Title</th>
                                <th>
                                    <div class="header-with-filter">
                                        <span>Category</span>
                                        <select id="category-filter" name="category" class="filter-select column-filter">
                                            <option value="">All</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['category_id']; ?>" <?php echo ($filter_category == $category['category_id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </th>
                                <th>Borrower Name</th>
                                <th>Account No.</th>
                                <th>
                                    <div class="header-with-filter">
                                        <span>Date</span>
                                        <select id="sort-date-filter" name="sort_date" class="filter-select column-filter">
                                            <option value="desc" <?php echo ($sort_date == 'desc') ? 'selected' : ''; ?>>Newest First</option>
                                            <option value="asc" <?php echo ($sort_date == 'asc') ? 'selected' : ''; ?>>Oldest First</option>
                                        </select>
                                    </div>
                                </th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($operations)): ?>
                                <tr><td colspan="7" style="text-align:center;">No operation records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($operations as $op): ?>
                                <tr>
                                    <?php
                                        $status = $op['operation_status'];
                                        $status_class = strtolower($status);
                                        $display_status = $status;

                                        if ($status == 'Borrowed') {
                                            $due_date = strtotime($op['due_date']);
                                            $today = strtotime(date('Y-m-d'));
                                            if ($today > $due_date) {
                                                $display_status = 'Overdue';
                                                $status_class = 'overdue';
                                            }
                                        } elseif ($status == 'Returned' && !empty($op['return_date']) && !empty($op['due_date'])) {
                                            if (strtotime($op['return_date']) > strtotime($op['due_date'] . ' 23:59:59')) {
                                                $display_status = 'Late Returns';
                                                $status_class = 'late-returns';
                                            } else {
                                                $display_status = 'Returned';
                                                $status_class = 'returned';
                                            }
                                        }
                                    ?>
                                    <td><span class="operation-tag <?php echo $status_class; ?>"><?php echo htmlspecialchars($display_status); ?></span></td>
                                    <td><?php echo htmlspecialchars($op['book_title']); ?></td>
                                    <td><?php echo htmlspecialchars($op['category_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($op['borrower_name']); ?></td>
                                    <td><?php echo htmlspecialchars($op['borrower_account_number']); ?></td>
                                    <td><?php echo htmlspecialchars(date('d-M-Y H:i', strtotime($op['return_date'] ?? $op['borrow_date']))); ?></td>
                                    <td class="action-buttons">
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this operation record? This action cannot be undone.');">
                                            <input type="hidden" name="operation_id" value="<?php echo $op['operation_id']; ?>">
                                            <button type="submit" name="delete_operation" class="btn btn-action delete">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <?php
                            
                            $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '') . "&category=" . urlencode($filter_category ?? '') . "&status=" . urlencode($filter_status ?? '') . "&sort_date=" . urlencode($sort_date);
                            include_once __DIR__ . '/../pagination_controls.php';
                        ?>
                </div>
            </div>
        </main>

        <?php include_once __DIR__ . '/../footer.php'; ?>
        <?php $mysqli->close(); ?>
    </div>
    <script>
        document.getElementById('status-filter').addEventListener('change', function() {
            document.getElementById('filter-form').submit();
        });
        document.getElementById('category-filter').addEventListener('change', function() {
            document.getElementById('filter-form').submit();
        });
        document.getElementById('sort-date-filter').addEventListener('change', function() {
            document.getElementById('filter-form').submit();
        });
    </script>
</body>
</html>