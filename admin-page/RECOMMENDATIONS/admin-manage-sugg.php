<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "suggestions";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // Pagination, Search, and Filtering
    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;
    $search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);

    $where_clause = "";
    $sql_params = [];
    $sql_param_types = "";

    if ($search_term) {
        $search_like = "%" . $search_term . "%";
        $where_clause .= "WHERE (r.reco_book_title LIKE ? OR r.reco_book_author LIKE ?)";
        $sql_params = [$search_like, $search_like];
        $sql_param_types = "ss";
    }

    $order_by = "ORDER BY latest_suggestion_date DESC";

    // Get total count
    $total_q = "SELECT COUNT(DISTINCT r.reco_book_title, r.reco_book_author) 
                FROM iL_Recommendations r 
                {$where_clause}";

    $total_stmt = $mysqli->prepare($total_q);
    if (!empty($sql_params)) $total_stmt->bind_param($sql_param_types, ...$sql_params);
    $total_stmt->execute();
    $total_entries = $total_stmt->get_result()->fetch_row()[0];
    $total_pages = ceil($total_entries / $entries_per_page);
    $total_stmt->close();
    
    // Fetch grouped suggestions
    $query = "SELECT 
                r.reco_book_title, 
                r.reco_book_author, 
                COUNT(r.reco_id) as suggestion_count,
                MAX(r.reco_date) as latest_suggestion_date
              FROM iL_Recommendations r 
              {$where_clause}
              GROUP BY r.reco_book_title, r.reco_book_author
              {$order_by}
              LIMIT ?, ?";

    $stmt = $mysqli->prepare($query);
    $final_params = array_merge($sql_params, [$offset, $entries_per_page]); // Parameters for query
    $final_types = $sql_param_types . "ii"; // Data types for parameters
    $stmt->bind_param($final_types, ...$final_params);
    $stmt->execute();
    $suggestions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Suggestions - Admin</title>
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

    <!-- Content -->
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Suggestions', 'url' => '#'],
                ['label' => 'Manage Suggestions']
            ];
            include __DIR__ . '/../top-navbar.php';
            include_once __DIR__ . '/../Side-bar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="manage-suggestions">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Book Suggestions</h5>
                </div>
                
                <div class="card-body">
                    <div class="table-controls">
                        <div class="search-section">
                            <form action="" method="GET" id="filter-form" class="search-form">
                                <input type="hidden" name="entries" value="<?php echo $entries_per_page; ?>">
                                <input type="hidden" name="page" value="1">

                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Title or author..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                            </form>
                        </div>
                    </div>
                    <div class="show-entries" style="margin-bottom: 15px;">
                        <span>Show</span>
                        <select onchange="window.location.href='?entries=' + this.value + '&search=<?php echo urlencode($search_term ?? ''); ?>&page=1'">
                            <option value="10" <?php echo ($entries_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($entries_per_page == 25) ? 'selected' : ''; ?>>25</option>
                        </select>
                        <span>entries</span>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Book Title</th>
                                <th>Book Author</th>
                                <th>No. of Suggestions</th>
                                <th>Last Suggested</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php if (empty($suggestions)): ?>
                                <tr><td colspan="5" style="text-align:center;">No suggestions found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($suggestions as $rec): ?>
                                <tr>
                                    <td data-label="Book Title"><?php echo htmlspecialchars($rec['reco_book_title']); ?></td>
                                    <td data-label="Book Author"><?php echo htmlspecialchars($rec['reco_book_author']); ?></td>
                                    <td data-label="No. of Suggestions"><?php echo htmlspecialchars($rec['suggestion_count']); ?></td>
                                    <td data-label="Last Suggested"><?php echo htmlspecialchars(date('d-M-Y', strtotime($rec['latest_suggestion_date']))); ?></td>
                                    <td class="action-buttons">
                                        <a href="view-suggestion.php?title=<?php echo urlencode($rec['reco_book_title']); ?>&author=<?php echo urlencode($rec['reco_book_author']); ?>" class="btn btn-action view">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php
                        $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '') . "&role=" . urlencode($filter_role ?? '') . "&sort_date=" . urlencode($sort_date ?? '');
                        include_once __DIR__ . '/../pagination_controls.php';
                    ?>
                </div>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
    <?php $mysqli->close(); ?>
</body>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    const selects = filterForm.querySelectorAll('select');
    selects.forEach(select => {
        select.addEventListener('change', () => filterForm.submit());
    });
});
</script>
</html>