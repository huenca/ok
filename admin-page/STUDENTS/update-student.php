<?php
    session_start();

    // Define the current page section
    $currentSection = "students";

    // Database connection
    $db_host = 'localhost';
    $db_username = 'root';
    $db_password = '';
    $db_name = 'db.sql'; 
    
    $mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
    
    if ($mysqli->connect_error) {
        die("Database Connection Failed: " . $mysqli->connect_error);
    }

    $student_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
    $student = null;

    // Handle form submission for update
    if (isset($_POST['update_student'])) {
        $student_id_to_update = filter_input(INPUT_POST, 'student_id', FILTER_SANITIZE_NUMBER_INT);
        $student_name = $_POST['full_name'];
        $student_phone = $_POST['phone_number'];
        $student_address = $_POST['address'];
        $student_email = $_POST['email'];
        $student_gender = $_POST['gender'];
        $student_status = $_POST['status'];
        $new_password = $_POST['password'];

        $update_parts = [
            "student_name = ?",
            "student_phone = ?",
            "student_address = ?",
            "student_email = ?",
            "student_gender = ?",
            "student_account_status = ?"
        ];
        $params = [$student_name, $student_phone, $student_address, $student_email, $student_gender, $student_status];
        $types = "ssssss";

        // Only update password if a new one is provided
        if (!empty($new_password)) {
            $update_parts[] = "student_password = ?";
            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
            $types .= "s";
        }

        $params[] = $student_id_to_update;
        $types .= "i";

        $update_query = "UPDATE iL_Students SET " . implode(", ", $update_parts) . " WHERE student_id = ?";
        
        try {
            $stmt = $mysqli->prepare($update_query);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Student account updated successfully!";
            } else {
                $_SESSION['error_message'] = "Failed to update student account.";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) { // Duplicate entry
                $_SESSION['error_message'] = "Update failed: The email address is already in use by another account.";
            } else {
                $_SESSION['error_message'] = "Database error: " . $e->getMessage();
            }
        }
        $stmt->close();
        header("Location: manage-student.php");
        exit();
    }

    // Fetch existing student data for the form
    if ($student_id) {
        $query = "SELECT student_id, student_name, student_number, student_phone, student_email, student_address, student_gender, student_account_status FROM iL_Students WHERE student_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('i', $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        $stmt->close();
    }

    if (!$student) {
        // Redirect or show an error if student not found
        $_SESSION['error_message'] = "Student not found.";
        header("Location: manage-student.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Student - Admin</title>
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
            ['label' => 'Students', 'url' => 'manage-student.php'],
            ['label' => 'Update Student']
        ];
        include __DIR__ . '/../top-navbar.php';
    ?>
    <main class="update-student-account">
        <div class="form-container">
            <h2>Update Student Account</h2>

            <form class="student-form" action="update-student.php?id=<?php echo htmlspecialchars($student['student_id']); ?>" method="POST">
                <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($student['student_id']); ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full-name">Student Full Name</label>
                        <input type="text" id="full-name" name="full_name" value="<?php echo htmlspecialchars($student['student_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="student-number">Student Number</label>
                        <input type="text" id="student-number" name="student_number" 
                               value="<?php echo htmlspecialchars($student['student_number']); ?>" 
                               readonly>
                    </div>
                    <div class="form-group">
                        <label for="email">Student Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($student['student_email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone-number">Student Phone Number</label>
                        <input type="tel" id="phone-number" name="phone_number" value="<?php echo htmlspecialchars($student['student_phone']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Student Address</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($student['student_address']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender" required>
                            <option value="Male" <?php echo ($student['student_gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($student['student_gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($student['student_gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Account Status</label>
                        <select id="status" name="status" required>
                            <?php
                                $current_status = $student['student_account_status'];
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

                <button type="submit" name="update_student" class="create-button">UPDATE ACCOUNT</button>
            </form>
        </div>
    </main>
    <?php
        include_once __DIR__ . '/../footer.php';
    ?>
</div>

</body>
</html>
