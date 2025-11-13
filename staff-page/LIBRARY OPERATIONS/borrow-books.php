<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    $currentSection = "library_operations";

    // Database connection
    $db_host = 'localhost';
    $db_username = 'root';
    $db_password = '';
    $db_name = 'db.sql'; 
    
    $mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
    if ($mysqli->connect_error) {
        die("Database Connection Failed: " . $mysqli->connect_error);
    }

    // Pagination variables
    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;

    // --- Search and Filter Logic ---
    $search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
    $filter_category = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_NUMBER_INT);
    $filter_status = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING);

    $where_parts = [];
    $sql_params = [];
    $sql_param_types = "";

    if ($search_term) {
        $search_term_like = "%" . $search_term . "%";
        $where_parts[] = "(b.book_title LIKE ? OR b.book_author LIKE ? OR b.book_isbn LIKE ?)";
        array_push($sql_params, $search_term_like, $search_term_like, $search_term_like);
        $sql_param_types .= "sss";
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

    $sql_where_clause = "";
    if (!empty($where_parts)) {
        $sql_where_clause = " WHERE " . implode(" AND ", $where_parts);
    }

    // Fetch total number of books for pagination
    $total_query = "SELECT COUNT(*) FROM iL_Books b LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id" . $sql_where_clause;
    $total_stmt = $mysqli->prepare($total_query);
    if (!empty($sql_params)) {
        $total_stmt->bind_param($sql_param_types, ...$sql_params);
    }
    $total_stmt->execute();
    $total_entries = $total_stmt->get_result()->fetch_row()[0];
    $total_pages = ceil($total_entries / $entries_per_page);
    $total_stmt->close();

    // Fetch categories for dropdown
    $categories_query = "SELECT category_id, category_name FROM iL_Book_Category ORDER BY category_name ASC";
    $categories_result = $mysqli->query($categories_query);
    $categories = $categories_result->fetch_all(MYSQLI_ASSOC);

    // Define statuses for filter dropdown
    $statuses = ['Available', 'Unavailable'];

    // Fetch books for current page
    $query = "SELECT b.book_id, b.book_title, b.book_author, c.category_name, b.book_isbn, b.book_copies_available, b.book_location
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Book - Library Operations (Staff)</title>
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
        .search-form > div { flex-grow: 1; }
        .search-form .btn-search { align-self: flex-end; }
        .btn.disabled, .btn-action.disabled {
            pointer-events: none;
            cursor: not-allowed;
            background-color: #6c757d;
            color: #fff;
            opacity: 0.65;
        }
        .book-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.9em;
            text-transform: uppercase;
        }
        .book-status.available {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .book-status.unavailable {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        .btn.borrow { background-color: #28a745; color: #fff; }
    </style>
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Library Operations', 'url' => '#'],
                ['label' => 'Borrow Book']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="borrow-book-operation">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Books Catalog</h5>
                </div>
                <div class="card-body">
                    <form action="" method="GET" id="filter-form">
                        <div class="table-controls" style="display:flex;">
                            <div style="flex-grow: 1;">
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Title, author, ISBN..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                            </div>
                            <button type="submit" class="btn-search" style="align-self: flex-end;"><i class="fas fa-search"></i></button>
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
                                    <th>Author</th>
                                    <th>ISBN No.</th>
                                    <th>Location</th>
                                    <th>Available Copies</th>
                                    <th>
                                        <div class="header-with-filter">
                                            <span>Book Status</span>
                                            <select id="status-filter" name="status" class="filter-select column-filter">
                                                <option value="">All</option>
                                                <?php foreach ($statuses as $status): ?>
                                                    <option value="<?php echo $status; ?>" <?php echo ($filter_status == $status) ? 'selected' : ''; ?>><?php echo $status; ?></option>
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
                                        <td colspan="8" style="text-align: center;">No books found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($book['book_title']); ?></td>
                                        <td><?php echo htmlspecialchars($book['category_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($book['book_author']); ?></td>
                                        <td><?php echo htmlspecialchars($book['book_isbn']); ?></td>
                                        <td><?php echo htmlspecialchars($book['book_location'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($book['book_copies_available']); ?> Copies</td>
                                        <td>
                                            <?php if ($book['book_copies_available'] > 0): ?>
                                                <span class="book-status available">AVAILABLE</span>
                                            <?php else: ?>
                                                <span class="book-status unavailable">UNAVAILABLE</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="borrow-form.php?book_id=<?php echo $book['book_id']; ?>" class="btn btn-action borrow <?php echo ($book['book_copies_available'] <= 0) ? 'disabled' : ''; ?>">Borrow</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <?php 
                            $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '') . "&category=" . urlencode($filter_category ?? '') . "&status=" . urlencode($filter_status ?? '');
                            include_once __DIR__ . '/../pagination_controls.php'; 
                        ?>
                    </form>
                </div>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
    <script>
        document.getElementById('category-filter').addEventListener('change', function() { document.getElementById('filter-form').submit(); });
        document.getElementById('status-filter').addEventListener('change', function() { document.getElementById('filter-form').submit(); });
    </script>
</body>
</html>