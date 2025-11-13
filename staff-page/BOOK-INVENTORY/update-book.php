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

    $book_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    $book = null;

    if (isset($_POST['update_book_button'])) {
        $book_id_to_update = filter_input(INPUT_POST, 'book_id', FILTER_SANITIZE_NUMBER_INT);
        $title = $_POST['book_title'];
        $author = $_POST['book_author'];
        $isbn = $_POST['isbn_no'];
        $publisher = $_POST['publisher'];
        $year_published = $_POST['year_published'];
        $copies = $_POST['copies'];
        $category_id = $_POST['book_category'];
        $location = $_POST['book_location'];

        $update_query = "UPDATE iL_Books SET 
                            book_title = ?, 
                            book_author = ?, 
                            book_isbn = ?, 
                            book_publisher = ?, 
                            book_year_published = ?, 
                            book_copies_available = ?, 
                            book_category_id = ?,
                            book_location = ?
                        WHERE book_id = ?";

        try {
            $stmt = $mysqli->prepare($update_query);
            $stmt->bind_param('ssssiiisi', $title, $author, $isbn, $publisher, $year_published, $copies, $category_id, $location, $book_id_to_update);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Book updated successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to update book.";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $_SESSION['error_message'] = "Update failed: The ISBN already exists.";
            } else {
                $_SESSION['error_message'] = "Database error: " . $e->getMessage();
            }
        }
        $stmt->close();
        header("Location: manage-books.php");
        exit();
    }

    if ($book_id) {
        $query = "SELECT book_id, book_title, book_author, book_isbn, book_category_id, book_publisher, book_year_published, book_copies_available, book_location FROM iL_Books WHERE book_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('i', $book_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $book = $result->fetch_assoc();
        $stmt->close();

        $category_result = $mysqli->query("SELECT category_id, category_name FROM iL_Book_Category ORDER BY category_name ASC");
        $book_categories = $category_result->fetch_all(MYSQLI_ASSOC);
    }

    if (!$book) {
        $_SESSION['error_message'] = "Book not found.";
        header("Location: manage-books.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Book - Staff</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/footer.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/floater.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/card.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/table-and-search.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/operation-tags.css">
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
                ['label' => 'Books Inventory', 'url' => 'manage-books.php'],
                ['label' => 'Manage Books', 'url' => 'manage-books.php'],
                ['label' => 'Update Book']
            ];
            include __DIR__ . '/../top-navbar.php';
        ?>
        <main class="update-book">
            <div class="form-container">
                <h2>Update Book Details</h2>
                <form action="" method="POST">
                    <input type="hidden" name="book_id" value="<?php echo htmlspecialchars($book['book_id']); ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="book_title">Book Title</label>
                            <input type="text" id="book_title" name="book_title" value="<?php echo htmlspecialchars($book['book_title']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="book_author">Book Author</label>
                            <input type="text" id="book_author" name="book_author" value="<?php echo htmlspecialchars($book['book_author']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="isbn_no">Book ISBN No</label>
                            <input type="text" id="isbn_no" name="isbn_no" value="<?php echo htmlspecialchars($book['book_isbn']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="publisher">Book Publisher</label>
                            <input type="text" id="publisher" name="publisher" value="<?php echo htmlspecialchars($book['book_publisher']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="copies">Number Of Copies</label>
                            <input type="number" id="copies" name="copies" value="<?php echo htmlspecialchars($book['book_copies_available']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="year_published">Year Published</label>
                            <input type="number" id="year_published" name="year_published" value="<?php echo htmlspecialchars($book['book_year_published']); ?>" placeholder="YYYY" min="1000" max="<?php echo date('Y'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="book_location">Book Location</label>
                            <input type="text" id="book_location" name="book_location" value="<?php echo htmlspecialchars($book['book_location']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="book_category">Book Category</label>
                            <select id="book_category" name="book_category" required>
                                <option value="" disabled>Select Book Category</option>
                                <?php foreach ($book_categories as $category): ?>
                                    <option value="<?php echo $category['category_id']; ?>" <?php echo ($book['book_category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="update_book_button" class="create-button" style="background-color: #1e3a5f;">UPDATE BOOK</button>
                </form>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>