<?php

    session_start();

    // If a user is already logged in, redirect them to their dashboard.
    if (isset($_SESSION['admin_id'])) {
        header("Location: /GitHub/ACCLATAN/admin-page/DASHBOARD/dashboard.php");
        exit();
    } elseif (isset($_SESSION['staff_id'])) {
        header("Location: /GitHub/ACCLATAN/staff-page/DASHBOARD/dashboard.php");
        exit();
    } elseif (isset($_SESSION['student_id'])) {
        header("Location: /GitHub/ACCLATAN/student-page/DASHBOARD/dashboard.php");
        exit();
    }

    
    $db_host = 'localhost';
    $db_username = 'root';
    $db_password = '';
    $db_name = 'db.sql'; 
    
    $mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
    
    if ($mysqli->connect_error) {
        die("Database Connection Failed: " . $mysqli->connect_error);
    }

    //==========================================
    // ADMIN LOGIN AUTHENTICATION
    //==========================================
    if(isset($_POST['admin_login_button']))
    {
        $input_email_or_admin_number = $_POST['admin_email_or_number'];
        $input_password = $_POST['admin_password'];
        
        $login_query = "SELECT admin_id, admin_name, admin_email, admin_number, admin_password, admin_account_status 
                        FROM iL_Admins  
                        WHERE (admin_email = ? OR admin_number = ?)";
        
        $login_statement = $mysqli->prepare($login_query);
        $login_statement->bind_param('ss', $input_email_or_admin_number, $input_email_or_admin_number);
        $login_statement->execute();
        $login_statement->bind_result($fetched_admin_id, $fetched_admin_name, $fetched_admin_email, $fetched_admin_number, $fetched_admin_password, $fetched_account_status);
        $user_exists = $login_statement->fetch();
        $credentials_are_correct = $user_exists && ($input_password === $fetched_admin_password);
        $login_statement->close(); // Close the statement here to prevent "Commands out of sync" error
        
        if($credentials_are_correct)
        {
            if($fetched_account_status == 'Active')
            {
                // Generate and store a unique login token
                $login_token = bin2hex(random_bytes(32));
                $update_token_q = "UPDATE iL_Admins SET login_token = ? WHERE admin_id = ?";
                $token_stmt = $mysqli->prepare($update_token_q);
                $token_stmt->bind_param('si', $login_token, $fetched_admin_id);
                $token_stmt->execute();
                $token_stmt->close();

                $_SESSION['admin_id'] = $fetched_admin_id;
                $_SESSION['admin_name'] = $fetched_admin_name;
                $_SESSION['admin_email'] = $fetched_admin_email;
                $_SESSION['admin_number'] = $fetched_admin_number; // Store admin number in session
                $_SESSION['user_name'] = $fetched_admin_name; // Standardize user name session variable
                $_SESSION['login_token'] = $login_token;
                
                header("location: /GitHub/ACCLATAN/admin-page/DASHBOARD/dashboard.php");
                exit();
            }
            else if($fetched_account_status == 'Pending')
            {
                $error_message = "Your account is pending approval. Please wait for administrator activation.";
            }
            else
            {
                $error_message = "Your account has been suspended. Please contact the administrator.";
            }
        }
        else
        {
            $error_message = "Invalid email/admin number or incorrect password.";
        }
        
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - The ACCLATAN Library Management System</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Home.css">

</head>
<body>
    <?php include __DIR__ . '/../../HOMEPAGE/navigation-bar.php'; ?>

    <div class="login-container">
        
        <div id="login_form">
            <div class="logo"><input type="image" src="/GitHub/ACCLATAN/images/homepage-logo.png" alt="homepage-logo" width="80px"height="80px"></div>
            
            <div class="login-header">
                <h1>Administrator Login</h1>
                <p>The ACCLATAN Library Management System</p>
            </div>
            
            <?php if(isset($error_message)): ?>
                <div class="alert alert-danger">
                    ⚠️ <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if(isset($success_message)): ?>
                <div class="alert alert-success">
                    ✓ <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="admin_email_input">Email or Admin Number</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="admin_email_input" 
                        name="admin_email_or_number" 
                        placeholder="Enter your email or admin number"
                        required
                    />
                    <span class="form-hint">Example: csantos@plm.edu.ph or ADMIN001</span>
                </div>
                
                <div class="form-group">
                    <label for="admin_password_input">Password</label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="admin_password_input" 
                        name="admin_password" 
                        placeholder="Enter your password"
                        required
                    />
                </div>
                
                <button type="submit" name="admin_login_button" class="btn btn-primary">
                    Sign In
                </button>
            </form>
            
            <div class="footer-links">
                <a href="/GitHub/ACCLATAN/HOMEPAGE/Home.php">Back to Home</a>
            </div>
        </div>
    </div>

    <script>
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    </script>

    <?php include('../footer.php');?>

</body>
</html>