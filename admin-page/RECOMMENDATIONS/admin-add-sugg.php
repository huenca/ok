<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "suggestions";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // Handle form submission
    if (isset($_POST['submit_suggestion'])) {
        $book_title = filter_input(INPUT_POST, 'book_title', FILTER_SANITIZE_STRING);
        $book_author = filter_input(INPUT_POST, 'book_author', FILTER_SANITIZE_STRING);
        $reason = filter_input(INPUT_POST, 'reason', FILTER_SANITIZE_STRING);

        // Assuming the admin's ID is stored in the session upon login
        $admin_id = $_SESSION['admin_id'] ?? 0; // Default to 0 if not logged in

        if ($book_title && $book_author) {
            $insert_query = "INSERT INTO iL_Recommendations (reco_book_title, reco_book_author, reco_reason, reco_by_user_id, reco_by_user_type) VALUES (?, ?, ?, ?, 'Admin')";
            $stmt = $mysqli->prepare($insert_query);
            $stmt->bind_param('sssi', $book_title, $book_author, $reason, $admin_id);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Suggestion submitted successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to submit suggestion.";
            }
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Book Title and Author are required.";
        }
        header("Location: admin-add-sugg.php");
        exit();
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Suggestion - Admin</title>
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
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/buttons.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>


    <?php include_once __DIR__ . '/../Side-bar.php'; ?>


<div class="content">
    <?php
        // Define the breadcrumbs for this specific page
        $breadcrumbs = [
            ['label' => 'Suggestions', 'url' => '#'],
            ['label' => 'Add Suggestion']
        ];

        // Include the reusable top bar
        include __DIR__ . '/../top-navbar.php';
        // Include the reusable floater component for messages
        include __DIR__ . '/../floater.php';
    ?>
    <main class="add-suggestion">
            <div class="form-container">
                <h2>Add New Book Suggestion</h2>
                    <form action="" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="book_title">Book Title</label>
                                <input type="text" id="book_title" name="book_title" required>
                            </div>
                            <div class="form-group">
                                <label for="book_author">Book Author</label>
                                <input type="text" id="book_author" name="book_author" required>
                            </div>
                            <div class="form-group form-group--span-2">
                                <label for="reason">Reason for Suggestion (Optional)</label>
                                <textarea id="reason" name="reason" rows="4"></textarea>
                            </div>
                        </div>
                        <button type="submit" name="submit_suggestion" class="create-button">SUBMIT Suggestion</button>
                    </form>
            </div>
    </main>

    <?php include_once __DIR__ . '/../footer.php'; ?>
</div>
<?php $mysqli->close(); ?>

</html>  