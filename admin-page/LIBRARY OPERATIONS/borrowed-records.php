<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "library_operations";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // --- Handle Return/Lost/Damaged Actions ---
    if (isset($_POST['new_status'])) {
        $operation_id = filter_input(INPUT_POST, 'operation_id', FILTER_SANITIZE_NUMBER_INT);
        $book_id = filter_input(INPUT_POST, 'book_id', FILTER_SANITIZE_NUMBER_INT);
        $new_status = $_POST['new_status']; // 'Returned', 'Lost', 'Damaged'

        if ($operation_id && $book_id && in_array($new_status, ['Returned', 'Lost', 'Damaged'])) {
            $mysqli->begin_transaction();
            try {
                // 1. Update the operation record status and set the return date
                $update_op_q = "UPDATE iL_Operations SET operation_status = ?, return_date = CURRENT_TIMESTAMP WHERE operation_id = ?";
                $stmt_op = $mysqli->prepare($update_op_q);
                $stmt_op->bind_param('si', $new_status, $operation_id);
                $stmt_op->execute();
                $stmt_op->close();

                // 2. If the book is returned (not lost or damaged), increment the available copies count
                if ($new_status == 'Returned') {
                    $update_book_q = "UPDATE iL_Books SET book_copies_available = book_copies_available + 1 WHERE book_id = ?";
                    $stmt_book = $mysqli->prepare($update_book_q);
                    $stmt_book->bind_param('i', $book_id);
                    $stmt_book->execute();
                    $stmt_book->close();
                }

                $mysqli->commit();

                // Set a specific success message for overdue returns
                if ($new_status == 'Returned') {
                    $due_date_query = "SELECT due_date FROM iL_Operations WHERE operation_id = ?";
                    $stmt_due = $mysqli->prepare($due_date_query);
                    $stmt_due->bind_param('i', $operation_id);
                    $stmt_due->execute();
                    $due_date = $stmt_due->get_result()->fetch_assoc()['due_date'];
                    $stmt_due->close();

                    if (strtotime($due_date) < strtotime(date('Y-m-d'))) {
                        $_SESSION['success_message'] = "Return Complete";
                    } else {
                        $_SESSION['success_message'] = "Book returned successfully.";
                    }
                } else {
                    $_SESSION['success_message'] = "Book status updated to '{$new_status}' successfully.";
                }

            } catch (Exception $e) {
                $mysqli->rollback();
                $_SESSION['error_message'] = "Failed to update status: " . $e->getMessage();
            }
        }
        header("Location: borrowed-records.php");
        exit();
    }

    // Pagination and Search
    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;
    $search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
    $filter_category = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_NUMBER_INT);
    $filter_status = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING) ?: 'Borrowed'; // Default to 'Borrowed'
    $sort_date_input = filter_input(INPUT_GET, 'sort_date', FILTER_SANITIZE_STRING);
    $sort_date = ($sort_date_input === 'asc') ? 'asc' : 'desc'; // Whitelist values, default to 'desc'

    $where_clause = "";
    $sql_params = [];
    $sql_param_types = "";

    $where_parts = [];
    if ($filter_status === 'Borrowed') {
        // Books currently borrowed and not yet overdue
        $where_parts[] = "(op.operation_status = 'Borrowed' AND op.due_date >= CURDATE())";
    } elseif ($filter_status === 'Overdue') {
        // Books currently borrowed and past their due date
        $where_parts[] = "(op.operation_status = 'Borrowed' AND op.due_date < CURDATE())";
    }

    if ($search_term) {
        $search_like = "%" . $search_term . "%";
        $where_parts[] = "(b.book_title LIKE ? OR op.borrower_name LIKE ? OR op.borrower_account_number LIKE ?)";
        array_push($sql_params, $search_like, $search_like, $search_like);
        $sql_param_types .= "sss";
    }

    if ($filter_category) {
        $where_parts[] = "c.category_id = ?";
        array_push($sql_params, $filter_category);
        $sql_param_types .= "i";
    }

    if (!empty($where_parts)) {
        $where_clause = "WHERE " . implode(" AND ", $where_parts);
    }

    // Fetch categories for the filter dropdown
    $categories_query = "SELECT category_id, category_name FROM iL_Book_Category ORDER BY category_name ASC";
    $categories_result = $mysqli->query($categories_query);
    $categories = $categories_result->fetch_all(MYSQLI_ASSOC);

    // Define statuses for the filter dropdown
    $statuses = ['Borrowed', 'Overdue'];

    // Get total count
    $total_q = "SELECT COUNT(*) FROM iL_Operations op 
                LEFT JOIN iL_Books b ON op.book_id = b.book_id
                LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id " . $where_clause;
    $total_stmt = $mysqli->prepare($total_q);
    if (!empty($sql_params)) {
        $total_stmt->bind_param($sql_param_types, ...$sql_params);
    }
    $total_stmt->execute();
    $total_entries = $total_stmt->get_result()->fetch_row()[0];
    $total_pages = ceil($total_entries / $entries_per_page);
    $total_stmt->close();

    $order_by_direction = ($sort_date === 'asc') ? 'ASC' : 'DESC';

    // Fetch borrowed books
    $query = "SELECT op.operation_id, op.book_id, b.book_title, c.category_name, op.borrower_name, op.borrower_account_number, op.borrow_date, op.due_date
              FROM iL_Operations op
              JOIN iL_Books b ON op.book_id = b.book_id
              LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id
              {$where_clause}
              ORDER BY op.borrow_date {$order_by_direction} LIMIT ?, ?";
    
    $stmt = $mysqli->prepare($query);
    $final_params = array_merge($sql_params, [$offset, $entries_per_page]);
    $final_param_types = $sql_param_types . "ii";
    $stmt->bind_param($final_param_types, ...$final_params);
    $stmt->execute();
    $result = $stmt->get_result();
    $borrowed_books = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowed Books - Library Operations</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/footer.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/card.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/table-and-search.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/operation-tags.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/floater.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/buttons.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/pagination_controls.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/status.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

    <div class="content">
        <?php
            // Define the breadcrumbs for this specific page
            $breadcrumbs = [
                ['label' => 'Library Operations', 'url' => '#'],
                ['label' => 'Return Book']
            ];
            // Include the reusable top bar
            include __DIR__ . '/../top-navbar.php';
            // Include floater for messages
            include __DIR__ . '/../floater.php';
        ?>

        <main class="return-book-operation">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Borrowed Books Records</h5>
                </div>
                
                <div class="card-body">
                <form action="" method="GET" id="filter-form">
                        <div class="table-controls">
                            <div class="search-section">
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Book, student name/number..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                                <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
                            </div>
                        </div>

                    <div class="show-entries" style="margin-bottom: 15px;">
                        <span>Show </span>
                        <select name="entries" onchange="document.getElementById('filter-form').submit();">
                            <option value="10" <?php echo ($entries_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($entries_per_page == 25) ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo ($entries_per_page == 50) ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo ($entries_per_page == 100) ? 'selected' : ''; ?>>100</option>
                        </select>
                        <span> entries</span>
                    </div>
                    </form>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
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
                                <th>Borrowed By</th>
                                <th>Account No.</th>
                                <th>
                                    <div class="header-with-filter">
                                        <span>Date Borrowed</span>
                                        <select id="sort-date-filter" name="sort_date" class="filter-select column-filter">
                                            <option value="desc" <?php echo ($sort_date == 'desc') ? 'selected' : ''; ?>>Newest First</option>
                                            <option value="asc" <?php echo ($sort_date == 'asc') ? 'selected' : ''; ?>>Oldest First</option>
                                        </select>
                                    </div>
                                </th>
                                <th>Due Date</th>
                                <th>
                                    <div class="header-with-filter"><span>Status</span><select id="status-filter" name="status" class="filter-select column-filter"><option value="Borrowed" <?php if($filter_status == 'Borrowed') echo 'selected'; ?>>Borrowed</option><option value="Overdue" <?php if($filter_status == 'Overdue') echo 'selected'; ?>>Overdue</option></select></div>
                                </th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($borrowed_books)): ?>
                                <tr><td colspan="7" style="text-align:center;">No books currently borrowed.</td></tr>
                            <?php else: ?>
                                <?php foreach ($borrowed_books as $book): ?>
                                <?php
                                    // Determine the status based on the due date
                                    $status = 'Borrowed';
                                    $status_class = 'borrowed';
                                    $due_date = strtotime($book['due_date']);
                                    $today = strtotime(date('Y-m-d'));

                                    if ($today > $due_date) {
                                        $status = 'Overdue';
                                        $status_class = 'overdue';
                                    }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($book['book_title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['category_name'] ?? 'N/A'); ?></td>
                                    <td><span class="highlight-info"><?php echo htmlspecialchars($book['borrower_name']); ?></span></td>
                                    <td><span class="highlight-info"><?php echo htmlspecialchars($book['borrower_account_number']); ?></span></td>
                                    <td><?php echo htmlspecialchars(date('d-M-Y', strtotime($book['borrow_date']))); ?></td>
                                    <td><?php echo htmlspecialchars(date('d-M-Y', strtotime($book['due_date']))); ?></td>
                                    <td><span class="operation-tag <?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                                    <td class="action-buttons">
                                        <form method="POST" class="action-dropdown-form" style="min-width: 120px;">
                                            <input type="hidden" name="operation_id" value="<?php echo $book['operation_id']; ?>">
                                            <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                            <select name="new_status" required onchange="handleStatusChange(this)">
                                                <option value="" disabled selected>Report Status</option>
                                                <option value="Returned">Return</option>
                                                <option value="Lost">Lost</option>
                                                <option value="Damaged">Damaged</option>
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="pagination-footer">
                        <div class="entry-info">
                            Showing <?php echo min($offset + 1, $total_entries); ?> to <?php echo min($offset + $entries_per_page, $total_entries); ?> of <?php echo $total_entries; ?> entries
                        </div>
                        <div class="pagination-controls">
                            <?php
                                $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '') . "&category=" . urlencode($filter_category ?? '') . "&status=" . urlencode($filter_status ?? '') . "&sort_date=" . urlencode($sort_date);
                                include_once __DIR__ . '/../pagination_controls.php';
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <?php include_once __DIR__ . '/../footer.php'; ?>
        <?php $mysqli->close(); ?>
    </div>
    <script>
        document.getElementById('category-filter').addEventListener('change', function() { document.getElementById('filter-form').submit(); });
        document.getElementById('status-filter').addEventListener('change', function() { document.getElementById('filter-form').submit(); });
        document.getElementById('sort-date-filter').addEventListener('change', function() { document.getElementById('filter-form').submit(); });

        function handleStatusChange(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            selectElement.className = 'status-' + selectElement.value.toLowerCase();
            
            if (confirm('Are you sure you want to update the status to "' + selectedOption.text + '"?')) {
                selectElement.form.submit();
            } else {
                selectElement.selectedIndex = 0; // Reset to the "Action" placeholder
                selectElement.className = ''; // Reset class
            }
        }
    </script>
</body>
</html>