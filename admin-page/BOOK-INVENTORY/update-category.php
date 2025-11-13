<?php
    session_start();

    // Define the current page section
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

    $category_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    $category = null;

    // Handle form submission for update
    if (isset($_POST['update_category_button'])) {
        $category_id_to_update = filter_input(INPUT_POST, 'category_id', FILTER_SANITIZE_NUMBER_INT);
        $category_name = $_POST['category_name'];
        $category_description = $_POST['category_description'];

        $update_query = "UPDATE iL_Book_Category SET category_name = ?, category_description = ? WHERE category_id = ?";
        
        try {
            $stmt = $mysqli->prepare($update_query);
            $stmt->bind_param('ssi', $category_name, $category_description, $category_id_to_update);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Category updated successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to update category.";
            }
        } catch (mysqli_sql_exception $e) {
            $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        }
        $stmt->close();
        header("Location: manage-category.php");
        exit();
    }

    // Fetch existing category data for the form
    if ($category_id) {
        $query = "SELECT category_id, category_name, category_code, category_description FROM iL_Book_Category WHERE category_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('i', $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $category = $result->fetch_assoc();
        $stmt->close();
    }

    if (!$category) {
        $_SESSION['error_message'] = "Category not found.";
        header("Location: manage-category.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Book Category - Admin</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/footer.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/floater.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/card.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/table-and-search.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/buttons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

<div class="content">
    <?php
        $breadcrumbs = [
            ['label' => 'Books Inventory', 'url' => 'manage-books.php'],
            ['label' => 'Manage Categories', 'url' => 'manage-category.php'],
            ['label' => 'Update Category']
        ];
        include __DIR__ . '/../top-navbar.php';
    ?>
    <main class="update-category">
        <div class="form-container">
            <h2>Update Book Category</h2>

            <form class="librarian-form" action="update-category.php?id=<?php echo htmlspecialchars($category['category_id']); ?>" method="POST">
                <input type="hidden" name="category_id" value="<?php echo htmlspecialchars($category['category_id']); ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="category_name">Book Category Name</label>
                        <input type="text" id="category_name" name="category_name" value="<?php echo htmlspecialchars($category['category_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="category_code">Book Category Code</label>
                        <input type="text" id="category_code" name="category_code" value="<?php echo htmlspecialchars($category['category_code']); ?>" readonly>
                    </div>

                    <div class="form-group form-group--span-2">
                        <label for="category_description">Book Category Description</label>
                        <textarea id="category_description" name="category_description" rows="4"><?php echo htmlspecialchars($category['category_description']); ?></textarea>
                    </div>
                </div>

                <button type="submit" name="update_category_button" class="create-button" style="background-color: #173956;">UPDATE CATEGORY</button>
            </form>
        </div>
    </main>
    <?php
        include_once __DIR__ . '/../footer.php';
    ?>
</div>

</body>
</html>
