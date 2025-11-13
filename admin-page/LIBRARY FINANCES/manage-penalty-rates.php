<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "library_finances";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // Pagination and Search
    $entries_per_page = filter_input(INPUT_GET, 'entries', FILTER_SANITIZE_NUMBER_INT) ?: 10;
    $current_page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_NUMBER_INT) ?: 1;
    $offset = ($current_page - 1) * $entries_per_page;
    $search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);


    $where_clause = "";
    $sql_params = [];
    $sql_param_types = "";


    if ($search_term) {
        $search_like = "%" . $search_term . "%";
        $where_clause = "WHERE penalty_purpose LIKE ? OR penalty_code LIKE ?";
        $sql_params = [$search_like, $search_like];
        $sql_param_types = "ss";
    }


    // Get total count
    $total_q = "SELECT COUNT(*) FROM iL_Penalty_Rates {$where_clause}";
    $total_stmt = $mysqli->prepare($total_q);
    if (!empty($sql_params)) $total_stmt->bind_param($sql_param_types, ...$sql_params);
    $total_stmt->execute();
    $total_entries = $total_stmt->get_result()->fetch_row()[0];
    $total_pages = ceil($total_entries / $entries_per_page);
    $total_stmt->close();


    // Fetch penalty rates (limit to only 3 visible total)
    $query = "SELECT penalty_rate_id, penalty_purpose, penalty_amount, penalty_code
              FROM iL_Penalty_Rates {$where_clause}
              ORDER BY penalty_purpose ASC LIMIT ?, ?";
    $stmt = $mysqli->prepare($query);
    $final_params = array_merge($sql_params, [$offset, $entries_per_page]);
    $final_types = $sql_param_types . "ii";
    $stmt->bind_param($final_types, ...$final_params);
    $stmt->execute();
    $penalty_rates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Penalty Rates - Library Finances</title>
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
                ['label' => 'Manage Penalty Rates']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>


        <main class="manage-penalty-rates">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Library Penalty Rates</h5>
                </div>
               
                <div class="card-body">
                    <div class="table-controls">
                        <div class="search-section">
                            <form action="" method="GET" class="search-form">
                                <label for="search-input">Search:</label>
                                <input type="text" id="search-input" name="search" class="search-input" placeholder="Purpose or code..." value="<?php echo htmlspecialchars($search_term ?? ''); ?>">
                                <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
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
                                <th>Penalty Purpose</th>
                                <th>Penalty Amount</th>
                                <th>Penalty Code</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($penalty_rates)): ?>
                                <tr><td colspan="4" style="text-align:center;">No penalty rates found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($penalty_rates as $rate): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rate['penalty_purpose']); ?></td>
                                    <td>₱<?php echo htmlspecialchars(number_format($rate['penalty_amount'], 2)); ?></td>
                                    <td><?php echo htmlspecialchars($rate['penalty_code']); ?></td>
                                    <td class="action-buttons">
                                        <a href="update-penalty-rate.php?id=<?php echo $rate['penalty_rate_id']; ?>" class="btn btn-action update">Update</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>


                    <?php
                        $base_url = "?entries=$entries_per_page&search=" . urlencode($search_term ?? '');
                        include_once __DIR__ . '/../pagination_controls.php';
                    ?>
                </div>
            </div>
        </main>


        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>
