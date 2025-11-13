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

    // Handle form submission
    if (isset($_POST['create_category_button'])) {
        $category_name = $_POST['category_name'];
        $category_code = $_POST['category_code']; // It's readonly, so it's submitted
        $category_description = $_POST['category_description'];

        $insert_query = "INSERT INTO iL_Book_Category (category_name, category_code, category_description) VALUES (?, ?, ?)";
        
        try {
            $stmt = $mysqli->prepare($insert_query);
            $stmt->bind_param('sss', $category_name, $category_code, $category_description);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Book category created successfully!";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) { // Duplicate entry for category_code
                $_SESSION['error_message'] = "Failed to create category. The Category Code already exists. Please refresh and try again.";
            } else {
                $_SESSION['error_message'] = "Database error: " . $e->getMessage();
            }
        } finally {
            if (isset($stmt)) $stmt->close();
            header("Location: add-category.php");
            exit();
        }
    }

    // Generate a unique category code
    $prefix = 'BC-';
    $random_part = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 5);
    $book_category_code = $prefix . $random_part;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Book Category - Admin</title>
    <!-- CSS Links -->
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/footer.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/card.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/table-and-search.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/operation-tags.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/floater.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">

    <!-- Global Admin CSS for sidebar and layout -->
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

    <div class="content">
        <?php
            // Define the breadcrumbs for this specific page
            $breadcrumbs = [
                ['label' => 'Books Inventory', 'url' => '#'],
                ['label' => 'Add Book Category']
            ];

            // Include the reusable top bar
            include __DIR__ . '/../top-navbar.php';
            // Include the reusable floater component
            include __DIR__ . '/../floater.php';
        ?>
        <main class="add-book-category">
            <div class="form-container">
                <h2>Please Fill All Fields</h2>
                <form action="" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="category_name">Book Category Name</label>
                            <input type="text" id="category_name" name="category_name" required>
                        </div>

                        <div class="form-group">
                            <label for="category_code">Book Category Code</label>
                            <input type="text" id="category_code" name="category_code" value="<?php echo htmlspecialchars($book_category_code); ?>" readonly>
                        </div>

                        <div class="form-group form-group--span-2">
                            <label for="category_description">Book Category Description</label>
                            <textarea id="category_description" name="category_description" rows="4"></textarea>
                        </div>
                    </div>
                    <button type="submit" name="create_category_button" class="create-button">CREATE BOOK CATEGORY</button>
                </form>
            </div>
        </main>

        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>