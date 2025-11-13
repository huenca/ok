<?php
    session_start();

    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "librarians";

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
    if(isset($_POST['create_librarian'])) {
        $librarian_name = $_POST['full_name'];
        $librarian_phone = $_POST['phone_number'];
        // $librarian_number is generated automatically, not from POST
        $librarian_address = $_POST['address'];
        $librarian_email = $_POST['email'];
        // For consistency with login forms, using sha1. Recommended: password_hash()
        // SECURITY NOTE: sha1 is insecure. Switched to password_hash().
        // Your login script must be updated to use password_verify().
        $librarian_password = password_hash($_POST['password'], PASSWORD_DEFAULT); 
        $librarian_bio = $_POST['bio'];
        $staff_status = 'Active'; // Explicitly set status to Active
        $staff_role = 'Librarian'; // Explicitly set role
        

        // Insert without the staff_number first to get the auto-incremented ID
        $insert_query = "INSERT INTO iL_staffs (staff_name, staff_phone, staff_address, staff_email, staff_password, staff_bio, staff_role, staff_account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $mysqli->prepare($insert_query);
        $stmt->bind_param('ssssssss', $librarian_name, $librarian_phone, $librarian_address, $librarian_email, $librarian_password, $librarian_bio, $staff_role, $staff_status);

        try {
            if($stmt->execute()) {
                // Get the new staff_id and generate the librarian number
                $new_staff_id = $stmt->insert_id;
                $librarian_number = 'LIB' . str_pad($new_staff_id, 3, '0', STR_PAD_LEFT);

                // Update the new record with the generated librarian number
                $update_query = "UPDATE iL_staffs SET staff_number = ? WHERE staff_id = ?";
                $update_stmt = $mysqli->prepare($update_query);
                $update_stmt->bind_param('si', $librarian_number, $new_staff_id);
                $update_stmt->execute();
                $update_stmt->close();

                $_SESSION['success_message'] = "Librarian account created successfully! Number: " . $librarian_number;
                // Redirect to prevent form resubmission
                header("Location: add-librarian.php");
                exit();
            }
        } catch (mysqli_sql_exception $e) {
            // Check for duplicate entry error (code 1062)
            if ($e->getCode() == 1062) {
                $_SESSION['error_message'] = "Failed to create account. The Email already exists.";
            } else {
                $_SESSION['error_message'] = "Failed to create librarian account. Please try again. Error: " . $e->getMessage();
            }
        }
        $stmt->close();
        // Redirect on error as well
        header("Location: add-librarian.php");
        exit();
    }
    

    // Generate a new librarian number
    // Fetches the highest existing ID and increments it to suggest the next number in the UI.
    // The final number is determined after insertion to prevent race conditions.
    $result = $mysqli->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = '{$db_name}' AND TABLE_NAME = 'iL_staffs'");
    $row = $result->fetch_assoc();
    $next_id = $row['AUTO_INCREMENT'] ?? 1;
    $suggested_librarian_number = 'LIB' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Librarian - Admin</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <!-- CSS Links -->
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
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

<!-- The 'content' class pushes the form to the right of the fixed sidebar -->
<div class="content">
    <?php
        // Define the breadcrumbs for this specific page
        $breadcrumbs = [
            ['label' => 'Librarians', 'url' => '#'], // A link to the main librarians page
            ['label' => 'Add Librarian']              // The current page
        ];

        // Include the reusable top bar
        include __DIR__ . '/../top-navbar.php';

        // Include the reusable floater component
        include __DIR__ . '/../floater.php';
    ?>
    <main class="new-librarian-account">
        <div class="form-container">
            <h2>Please Fill All Fields</h2>


            <form class="librarian-form" action="" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full-name">Librarian Full Name</label>
                        <input type="text" id="full-name" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label for="phone-number">Librarian Phone Number</label>
                        <input type="tel" id="phone-number" name="phone_number" required>
                    </div>

                    <div class="form-group">
                        <label for="librarian-number">Librarian Number</label>
                        <input type="text" id="librarian-number" name="librarian_number" 
                               value="<?php echo htmlspecialchars($suggested_librarian_number); ?>" 
                               readonly>
                        
                    </div>
                    <div class="form-group">
                        <label for="address">Librarian Address</label>
                        <input type="text" id="address" name="address">
                    </div>

                    <div class="form-group">
                        <label for="email">Librarian Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Librarian Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <div class="form-group form-group--span-2">
                        <label for="bio">Librarian Bio | About</label>
                        <textarea id="bio" name="bio" rows="4"></textarea>
                    </div>
                </div>

                <button type="submit" name="create_librarian" class="create-button">CREATE LIBRARIAN ACCOUNT</button>
            </form>
        </div>
    </main>
    <?php
        include_once __DIR__ . '/../footer.php';
    ?>
</div>

</body>
</html>