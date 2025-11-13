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

    // Handle form submission
    if (isset($_POST['add_book_button'])) {
        $title = $_POST['book_title'];
        $author = $_POST['book_author'];
        $isbn = $_POST['isbn_no'];
        $publisher = $_POST['publisher'];
        $year_published = $_POST['year_published'];
        $copies = $_POST['copies'];
        $category_id = $_POST['book_category'];
        $location = $_POST['book_location'];

        $insert_query = "INSERT INTO iL_Books (book_title, book_author, book_isbn, book_publisher, book_year_published, book_copies_available, book_category_id, book_location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        try {
            $stmt = $mysqli->prepare($insert_query);
            $stmt->bind_param('ssssiiis', $title, $author, $isbn, $publisher, $year_published, $copies, $category_id, $location);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Book added successfully!";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $_SESSION['error_message'] = "Failed to add book. The ISBN already exists.";
            } else {
                $_SESSION['error_message'] = "Database error: " . $e->getMessage();
            }
        } finally {
            if (isset($stmt)) $stmt->close();
            header("Location: add-books.php");
            exit();
        }
    }

    // Fetch categories for the dropdown
    $category_result = $mysqli->query("SELECT category_id, category_name FROM iL_Book_Category ORDER BY category_name ASC");
    $book_categories = $category_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Book - Admin</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/footer.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/card.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/table-and-search.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/operation-tags.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/floater.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Books Inventory', 'url' => '#'],
                ['label' => 'Add Book']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>
        <main class="add-book">
            <div class="form-container">
                <h2>Please Fill All Fields</h2>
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
                        <div class="form-group">
                            <label for="isbn_no">Book ISBN No</label>
                            <input type="text" id="isbn_no" name="isbn_no" required>
                        </div>
                        <div class="form-group">
                            <label for="publisher">Book Publisher</label>
                            <input type="text" id="publisher" name="publisher" required>
                        </div>
                        <div class="form-group">
                            <label for="copies">Number Of Copies</label>
                            <input type="number" id="copies" name="copies" required>
                        </div>
                        <div class="form-group">
                            <label for="year_published">Year Published</label>
                            <input type="number" id="year_published" name="year_published" placeholder="YYYY" min="1000" max="<?php echo date('Y'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="book_location">Book Location</label>
                            <input type="text" id="book_location" name="book_location" required>
                        </div>
                        <div class="form-group">
                            <label for="book_category">Book Category</label>
                            <select id="book_category" name="book_category" required>
                                <option value="" disabled selected>Select Book Category</option>
                                <?php foreach ($book_categories as $category): ?>
                                    <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="add_book_button" class="create-button">ADD BOOK</button>
                </form>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>