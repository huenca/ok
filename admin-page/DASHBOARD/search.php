<?php
    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Database Connection Failed: " . $mysqli->connect_error);
    }

    // Get search parameters
    $search_query = filter_input(INPUT_GET, 'q', FILTER_SANITIZE_STRING) ?: '';
    $category_id = filter_input(INPUT_GET, 'category_id', FILTER_SANITIZE_NUMBER_INT);

    // Pagination variables
    $entries_per_page = 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;

    // Build the SQL query
    $sql_where_parts = [];
    $sql_params = [];
    $sql_param_types = "";

    if (!empty($search_query)) {
        if (is_numeric($search_query)) {
            $sql_where_parts[] = "b.book_isbn = ?";
            array_push($sql_params, $search_query);
            $sql_param_types .= "s";
        } else {
            $search_like = "%" . $search_query . "%";
            $sql_where_parts[] = "(b.book_title LIKE ? OR b.book_author LIKE ?)";
            array_push($sql_params, $search_like, $search_like);
            $sql_param_types .= "ss";
        }
    }

    if (!empty($category_id)) {
        $sql_where_parts[] = "b.book_category_id = ?";
        array_push($sql_params, $category_id);
        $sql_param_types .= "i";
    }

    $sql_where_clause = "";
    if (!empty($sql_where_parts)) {
        $sql_where_clause = "WHERE " . implode(" AND ", $sql_where_parts);
    }

    // Dynamic ORDER BY
    $sql_order_by = "";
    if (!empty($category_id)) {
        // when a category is clicked, order by ISBN
        $sql_order_by = "ORDER BY b.book_isbn ASC";
    } else {
        $sql_order_by = "ORDER BY b.book_title ASC";
    }

    // Get total count for pagination
    $total_query = "SELECT COUNT(*) FROM iL_Books b " . $sql_where_clause;
    $total_stmt = $mysqli->prepare($total_query);
    if (!empty($sql_params)) {
        $total_stmt->bind_param($sql_param_types, ...$sql_params);
    }
    $total_stmt->execute();
    $total_entries = $total_stmt->get_result()->fetch_row()[0];
    $total_pages = ceil($total_entries / $entries_per_page);
    $total_stmt->close();

    // Fetch books for the current page
    $query = "SELECT b.book_title, b.book_author, c.category_name, b.book_copies_available
              FROM iL_Books b 
              LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id "
              . $sql_where_clause . " " . $sql_order_by . " LIMIT ?, ?";

    $stmt = $mysqli->prepare($query);
    $final_params = $sql_params;
    $final_params[] = $offset;
    $final_params[] = $entries_per_page;
    if (!empty($sql_params)) {
        $stmt->bind_param($sql_param_types . "ii", ...$final_params);
    } else {
        $stmt->bind_param("ii", $offset, $entries_per_page);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $books = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $mysqli->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - ACCLATAN</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/dashboard.css">
    <style>
        .search-results-container {
            max-width: 1200px;
            margin: 0;
            padding: 0;
        }
        .book-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 0.8rem;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        @media (max-width: 768px) {
            .book-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .book-availability {
                margin-top: 0.5rem;
            }
        }
        .book-item:last-child {
            border-bottom: none;
        }
        .book-details h3 {
            margin: 0 0 5px;
            font-size: 18px;
            color: #0056b3;
        }
        .book-details p {
            margin: 0;
            color: #555;
            font-size: 14px;
        }
        .no-results {
            text-align: center;
            padding: 50px 20px;
            color: #777;
        }
        .pagination-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            margin-top: 20px;
            border-top: 1px solid #f0f0f0;
        }

        /* Book Status Tags */
        .book-status {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            color: white;
        }
        .book-status.available {
            background-color: #28a745;
        }
        .book-status.unavailable {
            background-color: #dc3545;
        }

    </style>
</head>
<body>
    <div class="search-results-container">
        <?php if (empty($books)): ?>
            <div class="no-results">
                <p>No books found matching your criteria. Please try a different search.</p>
                <a href="Books.php" class="btn" style="text-decoration:none; background-color: #007bff; color: white; padding: 10px 20px; border-radius: 5px;">Back to Search</a>
            </div>
        <?php else: ?>
            <?php foreach ($books as $book): ?>
                <div class="book-item">
                    <div class="book-details">
                        <h3><?php echo htmlspecialchars($book['book_title']); ?></h3>
                        <p>by <?php echo htmlspecialchars($book['book_author']); ?> | Category: <?php echo htmlspecialchars($book['category_name'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="book-availability">
                        <?php if ($book['book_copies_available'] > 0): ?>
                            <span class="book-status available">Available</span>
                        <?php else: ?>
                            <span class="book-status unavailable">Unavailable</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($total_pages > 1): ?>
            <div class="pagination-footer">
                <?php
                    $base_url = "?q=" . urlencode($search_query) . "&category_id=" . urlencode($category_id);
                    include_once __DIR__ . '/../admin-page/pagination_controls.php';
                ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
