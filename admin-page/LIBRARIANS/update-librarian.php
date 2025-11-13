<?php
    session_start();

    // Define the current page section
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

    $librarian_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    $librarian = null;

    // Handle form submission for update
    if (isset($_POST['update_librarian'])) {
        $staff_id = filter_input(INPUT_POST, 'staff_id', FILTER_SANITIZE_NUMBER_INT);
        $librarian_name = $_POST['full_name'];
        $librarian_phone = $_POST['phone_number'];
        $librarian_address = $_POST['address'];
        $librarian_email = $_POST['email'];
        $staff_status = $_POST['status'];
        $new_password = $_POST['password'];

        $update_parts = [
            "staff_name = ?",
            "staff_phone = ?",
            "staff_address = ?",
            "staff_email = ?",
            "staff_account_status = ?"
        ];
        $params = [$librarian_name, $librarian_phone, $librarian_address, $librarian_email, $staff_status];
        $types = "sssss";

        // Only update password if a new one is provided
        if (!empty($new_password)) {
            $update_parts[] = "staff_password = ?";
            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
            $types .= "s";
        }

        $params[] = $staff_id;
        $types .= "i";

        $update_query = "UPDATE iL_staffs SET " . implode(", ", $update_parts) . " WHERE staff_id = ?";
        
        try {
            $stmt = $mysqli->prepare($update_query);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Librarian account updated successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to update librarian account.";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) { // Duplicate entry
                $_SESSION['error_message'] = "Update failed: The email address is already in use by another account.";
            } else {
                $_SESSION['error_message'] = "Database error: " . $e->getMessage();
            }
        }
        $stmt->close();
        header("Location: manage-librarian.php");
        exit();
    }

    // Fetch existing librarian data for the form
    if ($librarian_id) {
        $query = "SELECT staff_id, staff_name, staff_number, staff_phone, staff_email, staff_address, staff_account_status FROM iL_staffs WHERE staff_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('i', $librarian_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $librarian = $result->fetch_assoc();
        $stmt->close();
    }

    if (!$librarian) {
        // Redirect or show an error if librarian not found
        $_SESSION['error_message'] = "Librarian not found.";
        header("Location: manage-librarian.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Librarian - Admin</title>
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
            ['label' => 'Librarians', 'url' => 'manage-librarian.php'],
            ['label' => 'Update Librarian']
        ];
        include __DIR__ . '/../top-navbar.php';
    ?>
    <main class="update-librarian-account">
        <div class="form-container">
            <h2>Update Librarian Account</h2>

            <form class="librarian-form" action="update-librarian.php?id=<?php echo htmlspecialchars($librarian['staff_id']); ?>" method="POST">
                <input type="hidden" name="staff_id" value="<?php echo htmlspecialchars($librarian['staff_id']); ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full-name">Librarian Full Name</label>
                        <input type="text" id="full-name" name="full_name" value="<?php echo htmlspecialchars($librarian['staff_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone-number">Librarian Phone Number</label>
                        <input type="tel" id="phone-number" name="phone_number" value="<?php echo htmlspecialchars($librarian['staff_phone']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="librarian-number">Librarian Number</label>
                        <input type="text" id="librarian-number" name="librarian_number" 
                               value="<?php echo htmlspecialchars($librarian['staff_number']); ?>" 
                               readonly>
                    </div>
                    <div class="form-group">
                        <label for="address">Librarian Address</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($librarian['staff_address']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Librarian Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($librarian['staff_email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Account Status</label>
                        <select id="status" name="status" required>
                            <?php
                                $current_status = $librarian['staff_account_status'];
                                $other_status = ($current_status === 'Active') ? 'Inactive' : 'Active';
                            ?>
                            <option value="<?php echo htmlspecialchars($current_status); ?>" selected><?php echo htmlspecialchars($current_status); ?></option>
                            <option value="<?php echo htmlspecialchars($other_status); ?>"><?php echo htmlspecialchars($other_status); ?></option>
                        </select>
                    </div>

                    <div class="form-group form-group--span-2">
                        <label for="password">New Password (leave blank to keep current password)</label>
                        <input type="password" id="password" name="password" placeholder="Enter new password">
                    </div>
                </div>

                <button type="submit" name="update_librarian" class="create-button">UPDATE ACCOUNT</button>
            </form>
        </div>
    </main>
    <?php
        include_once __DIR__ . '/../footer.php';
    ?>
</div>

</body>
</html>
