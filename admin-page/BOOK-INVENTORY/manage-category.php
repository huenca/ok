<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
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

    // Pagination variables
    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;

    // --- Search Logic ---
    $searchable_columns = ['category_name', 'category_code'];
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
        $sql_where_clause = " WHERE " . implode(" OR ", $where_conditions);
    }

    // Fetch total number of categories for pagination
    $total_query = "SELECT COUNT(*) AS total FROM iL_Book_Category" . $sql_where_clause;
    $total_stmt = $mysqli->prepare($total_query);
    if (!empty($sql_params)) {
        $total_stmt->bind_param($sql_param_types, ...$sql_params);
    }
    $total_stmt->execute();
    $total_categories = $total_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_categories / $entries_per_page);
    $total_stmt->close();

    $query = "SELECT category_id, category_name, category_code 
              FROM iL_Book_Category" 
              . $sql_where_clause . " 
              ORDER BY category_name ASC 
              LIMIT ? OFFSET ?";
              
    // Fetch categories for the current page
    $query = "SELECT category_id, category_name, category_code FROM iL_Book_Category" . $sql_where_clause . " LIMIT ? OFFSET ?";
    $stmt = $mysqli->prepare($query);
    $final_params = array_merge($sql_params, [$entries_per_page, $offset]);
    $final_param_types = $sql_param_types . "ii";
    $stmt->bind_param($final_param_types, ...$final_params);
    $stmt->execute();
    $result = $stmt->get_result();
    $categories = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Handle Delete Request
    if (isset($_POST['delete_category'])) {
        $category_id_to_delete = filter_var($_POST['category_id'], FILTER_SANITIZE_NUMBER_INT);
        if ($category_id_to_delete) {
            $delete_query = "DELETE FROM iL_Book_Category WHERE category_id = ?";
            $stmt = $mysqli->prepare($delete_query);
            $stmt->bind_param('i', $category_id_to_delete);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Category deleted successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to delete category. It might be in use by some books.";
            }
            $stmt->close();
        }
        header("Location: manage-category.php");
        exit();
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Book Categories - Admin</title>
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
                ['label' => 'Books Inventory', 'url' => '#'],
                ['label' => 'Manage Book Categories']
            ];

            // Include the reusable top bar
            include __DIR__ . '/../top-navbar.php';
            // Include the reusable floater component
            include __DIR__ . '/../floater.php';
        ?>
        <main class="manage-categories">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">ACCLATAN Book Categories Record</h5>
                </div>
                
                <div class="card-body">
                    <div class="table-controls">
                            <div class="search-section">
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Book, student name/number..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                                <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
                            </div>
                        </div>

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

                    <table>
                        <thead>
                            <tr>
                                <th>Book Category Code</th>
                                <th>Book Category Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center;">No categories found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($category['category_code']); ?></td>
                                    <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                    <td class="action-buttons">
                                        <a href="update-category.php?id=<?php echo $category['category_id']; ?>" class="btn btn-action update">Update</a>
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this category? This might affect existing books.');">
                                            <input type="hidden" name="category_id" value="<?php echo htmlspecialchars($category['category_id']); ?>">
                                            <button type="submit" name="delete_category" class="btn btn-action delete">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <?php 
                        $total_entries = $total_categories; // Standardize variable name for the include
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