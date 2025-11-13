<?php
    session_start();
    $currentSection = "books_inventory";

    // Database connection
    $db_host = 'localhost';
    $db_username = 'root';
    $db_password = '';
    $db_name = 'db.sql';
    $mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
    if ($mysqli->connect_error) {
        die("Database Connection Failed: " . $mysqli->connect_error);
    }

    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;

    $search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
    $filter_category = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_NUMBER_INT);
    $filter_status   = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING);

    // Fetch categories for dropdown
    $categories_query = "SELECT category_id, category_name FROM iL_Book_Category ORDER BY category_name ASC";
    $categories_result = $mysqli->query($categories_query);
    $categories = $categories_result ? $categories_result->fetch_all(MYSQLI_ASSOC) : [];
    $statuses = ["Available", "Unavailable"];

    // --- ALGORITHM APPLIED: "Conditional Search" (from your flowchart) ---
    $sql_where_clause = "";
    $sql_params = [];
    $sql_param_types = "";

    if (!empty($search_term)) {
        if (is_numeric($search_term)) {
            // ISBN PATH / Binary Search equivalent
            $sql_where_clause = " WHERE b.book_isbn = ?";
            $sql_params[] = $search_term;
            $sql_param_types = "s";
        } else {
            $search_like = "%" . $search_term . "%";
            $sql_where_clause = " WHERE b.book_author LIKE ? OR c.category_name LIKE ? OR b.book_title LIKE ?";
            $sql_params[] = $search_like;
            $sql_params[] = $search_like;
            $sql_params[] = $search_like;
            $sql_param_types = "sss";
        }
    }

    // Additional filtering for category and status
    $where_parts = [];
    if (!empty($sql_where_clause)) {
        $where_parts[] = substr($sql_where_clause, 7); // Remove " WHERE " prefix
    }
    
    if ($filter_category) {
        $where_parts[] = "c.category_id = ?";
        $sql_params[] = $filter_category;
        $sql_param_types .= "i";
    }
    if ($filter_status) {
        if ($filter_status === 'Available') {
            $where_parts[] = "b.book_copies_available > 0";
        } elseif ($filter_status === 'Unavailable') {
            $where_parts[] = "b.book_copies_available <= 0";
        }
    }
    
    // Rebuild the WHERE clause if we have additional filters
    if (!empty($where_parts)) {
        $sql_where_clause = " WHERE " . implode(" AND ", $where_parts);
    }

    // Pagination Count
    $total_query = "SELECT COUNT(*) AS total FROM iL_Books b LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id" . $sql_where_clause;
    $total_stmt = $mysqli->prepare($total_query);
    if (!empty($sql_params)) {
        $total_stmt->bind_param($sql_param_types, ...$sql_params);
    }
    $total_stmt->execute();
    $total_books = $total_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_books / $entries_per_page);
    $total_stmt->close();

    // Book Query
    $query = "SELECT b.book_id, b.book_title, b.book_author, c.category_name, b.book_copies_available, b.book_location
              FROM iL_Books b
              LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id"
              . $sql_where_clause . " ORDER BY b.book_title ASC LIMIT ? OFFSET ?";
    $stmt = $mysqli->prepare($query);
    $final_params = array_merge($sql_params, [$entries_per_page, $offset]);
    $final_param_types = $sql_param_types . "ii";
    $stmt->bind_param($final_param_types, ...$final_params);
    $stmt->execute();
    $result = $stmt->get_result();
    $books = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Handle Delete Request (unchanged)
    if (isset($_POST['delete_book'])) {
        $book_id_to_delete = filter_var($_POST['book_id'], FILTER_SANITIZE_NUMBER_INT);
        if ($book_id_to_delete) {
            $delete_query = "DELETE FROM iL_Books WHERE book_id = ?";
            $stmt = $mysqli->prepare($delete_query);
            $stmt->bind_param('i', $book_id_to_delete);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Book deleted successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to delete book.";
            }
            $stmt->close();
        }
        header("Location: manage-books.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Books - Admin</title>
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
    <style>
        .column-filter { width: 120px; margin-left: 8px; }
        th { vertical-align: middle !important; }
        .header-with-filter { display: flex; align-items: center; }
        .btn.disabled, .btn-action.disabled {
            pointer-events: none;
            cursor: not-allowed;
            background-color: #6c757d;
            color: #fff;
            opacity: 0.65;
        }

        /* --- Custom Status Styling --- */
        .book-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.9em;
            text-transform: uppercase;
        }

        .book-status.available {
            color: #155724; /* Dark green text */
            background-color: #d4edda; /* Light green background */
            border: 1px solid #c3e6cb;
        }

        .book-status.unavailable {
            color: #721c24; /* Dark red text */
            background-color: #f8d7da; /* Light red background */
            border: 1px solid #f5c6cb;
        }
        /* -------------------------- */
    </style>
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Books Inventory', 'url' => '#'],
                ['label' => 'Manage Books']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="manage-books">
            <div class="card">
                <div class="card-header"><h5 class="card-title">ACCLATAN Books Catalog Record</h5></div>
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
                            <span>Show</span>
                            <select name="entries" onchange="this.form.submit()">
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
                                    <th>Title</th>
                                    <th>Author</th>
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
                                    <th>Location</th>
                                    <th>Available Copies</th>
                                    <th>
                                        <div class="header-with-filter">
                                            <span>Status</span>
                                            <select id="status-filter" name="status" class="filter-select column-filter">
                                                <option value="">All</option>
                                                <?php foreach ($statuses as $status): ?>
                                                <option value="<?php echo $status; ?>" <?php echo ($filter_status == $status) ? 'selected' : ''; ?>>
                                                    <?php echo $status; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($books)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center;">No books found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($book['book_title']); ?></td>
                                        <td><?php echo htmlspecialchars($book['book_author']); ?></td>
                                        <td><?php echo htmlspecialchars($book['category_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($book['book_location'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($book['book_copies_available']); ?> Copies</td>
                                        <td>
                                            <?php if ((int)$book['book_copies_available'] > 0): ?>
                                                <span class="book-status available">Available</span>
                                            <?php else: ?>
                                                <span class="book-status unavailable">Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="update-book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-action update">Update</a>
                                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this book?');">
                                                <input type="hidden" name="book_id" value="<?php echo htmlspecialchars($book['book_id']); ?>">
                                                <button type="submit" name="delete_book" class="btn btn-action delete">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <?php
                            $total_entries = $total_books; // Fix for pagination_controls.php warning
                            $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '') . "&category=" . urlencode($filter_category ?? '') . "&status=" . urlencode($filter_status ?? '');
                            include_once __DIR__ . '/../pagination_controls.php';
                        ?>
                    </form>
                </div>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
        <?php $mysqli->close(); ?>
    </div>
    <script>
        document.getElementById('category-filter').addEventListener('change', function() { document.getElementById('filter-form').submit(); });
        document.getElementById('status-filter').addEventListener('change', function() { document.getElementById('filter-form').submit(); });
    </script>
</body>
</html>