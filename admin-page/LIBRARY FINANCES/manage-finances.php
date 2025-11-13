

<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "library_finances";


    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }


    // Handle "Mark as Paid" action
if (isset($_POST['mark_as_paid'])) {
    $operation_id = filter_input(INPUT_POST, 'operation_id', FILTER_SANITIZE_NUMBER_INT);
    if ($operation_id) {
        $update_q = "UPDATE il_operations 
                     SET finance_status = 'Paid', 
                         date_paid = NOW() 
                     WHERE operation_id = ?";
        $stmt = $mysqli->prepare($update_q);
        $stmt->bind_param('i', $operation_id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Penalty marked as Paid successfully.";
        } else {
            $_SESSION['error_message'] = "Failed to update penalty status.";
        }
        $stmt->close();
    }
    header("Location: manage-finances.php");
    exit();
}

// Pagination, Search, and Filter
$entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
$current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
$offset = ($current_page - 1) * $entries_per_page;
$search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
$penalty_filter = filter_input(INPUT_GET, 'penalty_type', FILTER_SANITIZE_STRING);

// Base queries for each penalty type
$lost_damaged_query = "
    SELECT op.operation_id, op.borrower_name, op.borrower_account_number, 
           op.finance_status, op.date_issued, op.date_paid,
           pr.penalty_purpose, pr.penalty_amount, 
           op.return_date AS event_date,
           b.book_title, c.category_name
    FROM il_operations AS op
    LEFT JOIN il_books AS b ON op.book_id = b.book_id
    LEFT JOIN il_book_category AS c ON b.book_category_id = c.category_id
    JOIN il_penalty_rates AS pr ON pr.penalty_purpose = 
        CASE op.operation_status
            WHEN 'Lost' THEN 'Lost Book'
            WHEN 'Damaged' THEN 'Damaged Book'
            ELSE ''
        END
    WHERE op.operation_status IN ('Lost', 'Damaged')
";

$overdue_query = "
    SELECT op.operation_id, op.borrower_name, op.borrower_account_number, 
           op.finance_status, op.date_issued, op.date_paid,
           pr.penalty_purpose, pr.penalty_amount, 
           op.due_date AS event_date,
           b.book_title, c.category_name
    FROM il_operations AS op
    LEFT JOIN il_books AS b ON op.book_id = b.book_id
    LEFT JOIN il_book_category AS c ON b.book_category_id = c.category_id
    JOIN il_penalty_rates AS pr ON pr.penalty_purpose = 'Overdue'
    WHERE op.operation_status NOT IN ('Lost', 'Damaged') 
      AND (
        (op.operation_status = 'Borrowed' AND op.due_date < CURDATE()) 
        OR 
        (op.operation_status = 'Returned' AND DATE(op.return_date) > op.due_date)
      )
";

// Combine queries
$base_query = "($lost_damaged_query) UNION ($overdue_query)";

// Apply filters
$where_clause = " WHERE 1=1";
$sql_params = [];
$sql_param_types = "";

if ($search_term) {
    $search_like = "%" . $search_term . "%";
    $where_clause .= " AND (borrower_name LIKE ? OR borrower_account_number LIKE ? OR finance_status LIKE ?)";
    $sql_params = [$search_like, $search_like, $search_like];
    $sql_param_types = "sss";
}

if ($penalty_filter && in_array($penalty_filter, ['Lost Book', 'Damaged Book', 'Overdue'])) {
    $where_clause .= " AND penalty_purpose = ?";
    $sql_params[] = $penalty_filter;
    $sql_param_types .= "s";
}

// Get total count
$total_q = "SELECT COUNT(*) FROM ({$base_query}) AS combined_penalties {$where_clause}";
$total_stmt = $mysqli->prepare($total_q);
if (!empty($sql_params)) $total_stmt->bind_param($sql_param_types, ...$sql_params);
$total_stmt->execute();
$total_entries = $total_stmt->get_result()->fetch_row()[0];
$total_pages = ceil($total_entries / $entries_per_page);
$total_stmt->close();

// Fetch finance records
$query = "SELECT * FROM ({$base_query}) AS combined_penalties
          {$where_clause}
          ORDER BY event_date DESC
          LIMIT ?, ?";
$stmt = $mysqli->prepare($query);
$final_params = array_merge($sql_params, [$offset, $entries_per_page]);
$final_types = $sql_param_types . "ii";
$stmt->bind_param($final_types, ...$final_params);
$stmt->execute();
$result = $stmt->get_result();
$finance_records = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Finances - Library Finances</title>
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
                ['label' => 'Library Finances', 'url' => '#'],
                ['label' => 'Manage Finances']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="manage-finances">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Library Finance Records</h5>
                </div>
                
                <div class="card-body">
                    <div class="table-controls">
                        <div class="search-section">
                            <form action="" method="GET" class="search-form">
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" 
                                       placeholder="Name, number, or status..." 
                                       value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                                <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
                            </form>
                        </div>
                    </div>

                    <div class="show-entries" style="margin-bottom: 15px;">
                        <span>Show</span>
                        <select onchange="window.location.href='?entries=' + this.value + '&search=<?php echo urlencode($search_term ?? ''); ?>&penalty_type=<?php echo urlencode($penalty_filter ?? ''); ?>&page=1'">
                            <option value="10" <?php echo ($entries_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($entries_per_page == 25) ? 'selected' : ''; ?>>25</option>
                        </select>
                        <span>entries</span>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>
                                    <div class="header-with-filter">
                                        <span>Penalty Purpose</span>
                                        <select name="penalty_type" onchange="this.form.submit()" class="filter-select column-filter">
                                            <option value="">All Types</option>
                                            <option value="Lost Book" <?php echo ($penalty_filter == 'Lost Book') ? 'selected' : ''; ?>>Lost Book</option>
                                            <option value="Damaged Book" <?php echo ($penalty_filter == 'Damaged Book') ? 'selected' : ''; ?>>Damaged Book</option>
                                            <option value="Overdue" <?php echo ($penalty_filter == 'Overdue') ? 'selected' : ''; ?>>Overdue</option>
                                        </select>
                                    </div>
                                </th>
                                <th>Penalty Charges</th>
                                <th>Book Title</th>
                                <th>Category</th>
                                <th>Borrower Name</th>
                                <th>Account Number</th>
                                <th>Fine Issued Date</th>
                                <th>Date Paid</th>
                                <th>Penalty Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($finance_records)): ?>
                                <tr><td colspan="10" style="text-align:center;">No finance records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($finance_records as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['penalty_purpose']); ?></td>
                                    <td>₱<?php echo htmlspecialchars(number_format($record['penalty_amount'], 2)); ?></td>
                                    <td><?php echo htmlspecialchars($record['book_title'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['category_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['borrower_name']); ?></td>
                                    <td><span class="highlight-info"><?php echo htmlspecialchars($record['borrower_account_number']); ?></span></td>
                                    <td><?php echo htmlspecialchars($record['date_issued'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['date_paid'] ?? '—'); ?></td>
                                    <td><span class="status-tag <?php echo strtolower($record['finance_status']); ?>">
                                        <?php echo htmlspecialchars($record['finance_status']); ?></span>
                                    </td>
                                    <td class="action-buttons">
                                        <?php if ($record['finance_status'] == 'Unpaid'): ?>
                                            <a href="process-payment.php?operation_id=<?php echo $record['operation_id']; ?>" class="btn btn-action pay">Pay</a>
                                        <?php elseif ($record['finance_status'] == 'Paid'): ?>
                                            <a href="generate-receipt.php?operation_id=<?php echo $record['operation_id']; ?>" class="btn btn-action get-receipt" target="_blank">Get Receipt</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <?php
                        $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '') . "&penalty_type=" . urlencode($penalty_filter ?? '');
                        include_once __DIR__ . '/../pagination_controls.php';
                    ?>
                </div>
            </div>
        </main>

        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>