<?php
    session_start();

    // Define the current page section to highlight the corresponding sidebar menu item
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

    // Handle form submission
    if(isset($_POST['create_student'])) {
        $student_name = $_POST['full_name'];
        $student_phone = $_POST['phone_number'];
        $student_address = $_POST['address'];
        $student_email = $_POST['email'];
        $student_gender = $_POST['gender'];
        $student_password = $_POST['password'];  // ✅ FIXED: Plain text password (no hashing)
        $student_status = 'Active';

        // Start transaction to ensure data consistency
        $mysqli->begin_transaction();

        try {
            // Insert without the student_number first
            $insert_query = "INSERT INTO iL_Students (student_name, student_phone, student_address, student_email, student_password, student_gender, student_account_status) VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $mysqli->prepare($insert_query);
            $stmt->bind_param('sssssss', $student_name, $student_phone, $student_address, $student_email, $student_password, $student_gender, $student_status);
            $stmt->execute();
            
            // Get the new student_id
            $new_student_id = $stmt->insert_id;
            
            // Generate student number: YEAR + 5-digit padded ID
            $current_year = date('Y');
            $student_number = $current_year . str_pad($new_student_id, 5, '0', STR_PAD_LEFT);

            // Update with generated student number
            $update_query = "UPDATE iL_Students SET student_number = ? WHERE student_id = ?";
            $update_stmt = $mysqli->prepare($update_query);
            $update_stmt->bind_param('si', $student_number, $new_student_id);
            $update_stmt->execute();
            $update_stmt->close();
            $stmt->close();

            // Commit the transaction
            $mysqli->commit();

            $_SESSION['success_message'] = "Student account created successfully! Student Number: " . $student_number;
            
        } catch (mysqli_sql_exception $e) {
            // Rollback on error
            $mysqli->rollback();
            
            if ($e->getCode() == 1062) {
                $_SESSION['error_message'] = "Failed to create account. The Email already exists.";
            } else {
                $_SESSION['error_message'] = "Failed to create student account. Error: " . $e->getMessage();
            }
        }
        
        // Redirect to prevent form resubmission
        header("Location: add-student.php");
        exit();
    }

    // Get suggested student number for display
    $current_year = date('Y');
    $result = $mysqli->query("SELECT MAX(student_id) as max_id FROM iL_Students");
    $row = $result->fetch_assoc();
    $next_id = ($row['max_id'] ?? 0) + 1;
    $suggested_student_number = $current_year . str_pad($next_id, 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Student - Admin</title>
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
<body>

    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

<div class="content">
    <?php
        $breadcrumbs = [
            ['label' => 'Students', 'url' => 'students.php'],
            ['label' => 'Add Student']
        ];

        include __DIR__ . '/../top-navbar.php';
        include __DIR__ . '/../floater.php';
    ?>
    <main class="new-student-account">
        <div class="form-container">
            <h2>Please Fill All Fields</h2>
            
            <?php if(isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    ✓ <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    ⚠ <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>
            
            <form class="student-form" action="" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full-name">Student Full Name *</label>
                        <input type="text" id="full-name" name="full_name" required placeholder="Enter full name">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone-number">Student Phone Number *</label>
                        <input type="tel" id="phone-number" name="phone_number" required placeholder="e.g., 09123456789">
                    </div>

                    <div class="form-group">
                        <label for="student-number">Student Number (Auto-generated)</label>
                        <input type="text" id="student-number" 
                               value="<?php echo htmlspecialchars($suggested_student_number); ?>" 
                               readonly
                               style="background-color: #f0f0f0; cursor: not-allowed;"
                               title="This will be auto-generated after submission">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Student Address</label>
                        <input type="text" id="address" name="address" placeholder="Enter address">
                    </div>

                    <div class="form-group">
                        <label for="email">Student Email *</label>
                        <input type="email" id="email" name="email" required placeholder="student@plm.edu.ph">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Student Password *</label>
                        <input type="password" id="password" name="password" required placeholder="Enter password" minlength="6">
                    </div>

                    <div class="form-group">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required>
                            <option value="" disabled selected>Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <button type="submit" name="create_student" class="create-button">
                    <i class="fas fa-user-plus"></i> CREATE STUDENT ACCOUNT
                </button>
            </form>
        </div>
    </main>
    <?php include_once __DIR__ . '/../footer.php'; ?>
</div>

<style>
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    animation: slideDown 0.3s ease-out;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

.alert-error {
    background-color: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);
</script>

</body>
</html>