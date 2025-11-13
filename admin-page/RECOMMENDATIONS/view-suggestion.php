<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "suggestions";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    $book_title = filter_input(INPUT_GET, 'title', FILTER_SANITIZE_STRING);
    $book_author = filter_input(INPUT_GET, 'author', FILTER_SANITIZE_STRING);

    // Handle Delete Requests
    if (isset($_POST['action']) && $_POST['action'] === 'Delete') {
        $reco_id = filter_input(INPUT_POST, 'reco_id', FILTER_SANITIZE_NUMBER_INT);
        if ($reco_id) {
            $stmt = $mysqli->prepare("DELETE FROM iL_Recommendations WHERE reco_id = ?");
            $stmt->bind_param('i', $reco_id);
            $stmt->execute();
            $_SESSION['success_message'] = "Suggestion deleted successfully.";
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Invalid suggestion ID for deletion.";
        }
        // Redirect back to the same view page to refresh the list
        $redirect_url = $_SERVER['PHP_SELF'] . "?" . http_build_query($_GET);
        header("Location: " . $redirect_url);
        exit();
    }

    if (!$book_title || !$book_author) {
        $_SESSION['error_message'] = "Invalid book details provided.";
        header("Location: admin-manage-sugg.php");
        exit();
    }

    // Filtering
    $filter_role = filter_input(INPUT_GET, 'role', FILTER_SANITIZE_STRING);
    $sort_date = filter_input(INPUT_GET, 'sort_date', FILTER_SANITIZE_STRING) ?: 'desc';

    // Fetch all recommendations for this book
    $where_conditions = "WHERE r.reco_book_title = ? AND r.reco_book_author = ?";
    $params = [$book_title, $book_author];
    $param_types = "ss";

    if ($filter_role) {
        $where_conditions .= " AND r.reco_by_user_type = ?";
        $params[] = $filter_role;
        $param_types .= "s";
    }

    $order_by = "ORDER BY r.reco_date " . ($sort_date === 'asc' ? 'ASC' : 'DESC');

    $query = "SELECT 
                r.reco_id,
                r.reco_reason,
                r.reco_date,
                r.reco_by_user_type,
                COALESCE(s.student_name, st.staff_name, a.admin_name) as suggester_name
              FROM iL_Recommendations r
              LEFT JOIN iL_Students s ON r.reco_by_user_id = s.student_id AND r.reco_by_user_type = 'Student'
              LEFT JOIN iL_Staffs st ON r.reco_by_user_id = st.staff_id AND r.reco_by_user_type = 'Staff'
              LEFT JOIN iL_Admins a ON r.reco_by_user_id = a.admin_id AND r.reco_by_user_type = 'Admin'
              {$where_conditions}
              {$order_by}";

    $stmt = $mysqli->prepare($query);
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $suggestions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Suggestion Details</title>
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
    <link rel="stylesheet" href="suggestions.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Suggestions', 'url' => 'admin-manage-sugg.php'],
                ['label' => 'Manage Suggestions', 'url' => 'admin-manage-sugg.php'],
                ['label' => 'View Suggestion Details']
            ];
            include __DIR__ . '/../top-navbar.php';
            include_once __DIR__ . '/../Side-bar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="view-suggestion">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title"><?php echo htmlspecialchars($book_title); ?></h5>
                    <p class="book-author">by <?php echo htmlspecialchars($book_author); ?></p>
                </div>
                <div class="card-body">
                    <div class="table-controls">
                        <form action="" method="GET" id="filter-form">
                            <input type="hidden" name="title" value="<?php echo htmlspecialchars($book_title); ?>">
                            <input type="hidden" name="author" value="<?php echo htmlspecialchars($book_author); ?>">
                            <label for="role-filter">Filter by Role:</label>
                            <select id="role-filter" name="role" class="filter-select">
                                <option value="">All Roles</option>
                                <option value="Admin" <?php echo ($filter_role == 'Admin') ? 'selected' : ''; ?>>Admin</option>
                                <option value="Staff" <?php echo ($filter_role == 'Staff') ? 'selected' : ''; ?>>Staff</option>
                                <option value="Student" <?php echo ($filter_role == 'Student') ? 'selected' : ''; ?>>Student</option>
                            </select>

                            <label for="sort-date-filter" style="margin-left: 15px;">Sort by Date:</label>
                            <select id="sort-date-filter" name="sort_date" class="filter-select">
                                <option value="desc" <?php echo ($sort_date == 'desc') ? 'selected' : ''; ?>>Newest First</option>
                                <option value="asc" <?php echo ($sort_date == 'asc') ? 'selected' : ''; ?>>Oldest First</option>
                            </select>
                        </form>
                    </div>

                    <?php foreach ($suggestions as $rec): ?>
                        <div class="suggestion-item">
                            <div class="suggestion-header">
                                <span class="suggester-name"><?php echo htmlspecialchars($rec['suggester_name'] ?? 'Unknown'); ?></span>
                                <span class="suggester-role">(<?php echo htmlspecialchars($rec['reco_by_user_type']); ?>)</span>
                                <span class="suggestion-date"><?php echo date('d-M-Y', strtotime($rec['reco_date'])); ?></span>
                                <form action="" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this specific suggestion?');">
                                    <input type="hidden" name="reco_id" value="<?php echo $rec['reco_id']; ?>">
                                    <button type="submit" name="action" value="Delete" class="btn-delete-small">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                            <div class="suggestion-body">
                                <p><?php echo nl2br(htmlspecialchars($rec['reco_reason'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (empty($suggestions)): ?>
                        <p style="text-align: center; padding: 20px;">No suggestions found for the selected filter.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const filterForm = document.getElementById('filter-form');
            const selects = filterForm.querySelectorAll('select');
            selects.forEach(select => {
                select.addEventListener('change', () => filterForm.submit());
            });
        });
    </script>
</body>
</html>
