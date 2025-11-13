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

    $reset_token_length = 20;    
    $password_reset_token = substr(str_shuffle('0123456789QWERTYUIOPLKJHGFDSAZXCVBNM'), 1, $reset_token_length);
    
    $temporary_password_length = 10;
    $temporary_password = substr(str_shuffle('0123456789QWERTYUIOPLKJHGFDSAZXCVBNM'), 1, $temporary_password_length);

    if(isset($_POST['student_login_button']))
    {
        $input_email_or_student_number = $_POST['student_email_or_number'];
        $input_password = $_POST['student_password'];
        
        $login_query = "SELECT student_id, student_name, student_email, student_number, student_password, student_account_status 
                        FROM iL_Students  
                        WHERE (student_email = ? OR student_number = ?)";
        
        $login_statement = $mysqli->prepare($login_query);
        $login_statement->bind_param('ss', $input_email_or_student_number, $input_email_or_student_number);
        $login_statement->execute();
        $login_statement->bind_result($fetched_student_id, $fetched_student_name, $fetched_student_email, $fetched_student_number, $fetched_student_password, $fetched_account_status);
        $user_exists = $login_statement->fetch();
        $credentials_are_correct = $user_exists && ($input_password === $fetched_student_password);  // ✅ Plain text comparison
        $login_statement->close(); // Close the statement here to prevent "Commands out of sync" error
        
        if($credentials_are_correct)
        {
            if($fetched_account_status == 'Active')
            {
                // Generate and store a unique login token
                $login_token = bin2hex(random_bytes(32));
                $update_token_q = "UPDATE iL_Students SET login_token = ? WHERE student_id = ?";
                $token_stmt = $mysqli->prepare($update_token_q);
                $token_stmt->bind_param('si', $login_token, $fetched_student_id);
                $token_stmt->execute();
                $token_stmt->close();

                $_SESSION['student_id'] = $fetched_student_id;
                $_SESSION['student_name'] = $fetched_student_name;
                $_SESSION['student_email'] = $fetched_student_email;
                $_SESSION['login_token'] = $login_token;

                header("location: /GitHub/ACCLATAN/student-page/DASHBOARD/dashboard.php");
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
            $error_message = "Invalid email/student number or incorrect password.";
        }
        
    }
    
    //==========================================
    // PASSWORD RESET REQUEST
    //==========================================
    if(isset($_POST['password_reset_button']))
    {
        $reset_email = filter_input(INPUT_POST, 'reset_email', FILTER_VALIDATE_EMAIL);
        $reset_name = filter_input(INPUT_POST, 'reset_name', FILTER_SANITIZE_STRING);
        $reset_phone = filter_input(INPUT_POST, 'reset_phone', FILTER_SANITIZE_STRING);
        $reset_number = filter_input(INPUT_POST, 'reset_number', FILTER_SANITIZE_STRING);

        if (!$reset_email || !$reset_name || !$reset_phone || !$reset_number) {
            $error_message = "Please fill in all fields to verify your identity.";
        }
        else
        {
            // Verify if a student exists with all the provided details
            $verify_query = "SELECT student_id FROM iL_Students WHERE student_email = ? AND student_name = ? AND student_phone = ? AND student_number = ?";
            $verify_stmt = $mysqli->prepare($verify_query);
            $verify_stmt->bind_param('ssss', $reset_email, $reset_name, $reset_phone, $reset_number);
            $verify_stmt->execute();
            $result = $verify_stmt->get_result();

            if ($result->num_rows > 0) {
                $student = $result->fetch_assoc();
                $student_id = $student['student_id'];

                // Check for an existing pending request
                $check_query = "SELECT reset_id FROM iL_Student_Password_Resets WHERE student_id = ? AND status = 'Pending'";
                $check_stmt = $mysqli->prepare($check_query);
                $check_stmt->bind_param('i', $student_id);
                $check_stmt->execute();
                $check_stmt->store_result();

                if ($check_stmt->num_rows > 0) {
                    $error_message = "You already have a pending password reset request. Please wait for an admin to approve it.";
                } else {
                    // Insert new request with the default password "student"
                    $insert_query = "INSERT INTO iL_Student_Password_Resets (student_id, new_password, status) VALUES (?, 'student', 'Pending')";
                    $insert_stmt = $mysqli->prepare($insert_query);
                    $insert_stmt->bind_param('i', $student_id);
                    $insert_stmt->execute();
                    $success_message = "Verification successful! Your password reset request has been sent for admin approval.";
                }
            } else {
                $error_message = "The details provided do not match any student record. Please try again.";
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - The ACCLATAN Library Management System</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Home.css">
</head>
<body>
    <?php include __DIR__ . '/../../HOMEPAGE/navigation-bar.php'; ?>

    <div class="login-container">
        <!-- MAIN LOGIN FORM -->
        <div id="login_form">
            <div class="logo"><input type="image" src="/GitHub/ACCLATAN/images/homepage-logo.png" alt="homepage-logo" width="80px"height="80px"></div>
            
            <div class="login-header">
                <h1>Student Login</h1>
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
                    <label for="student_email_input">Email or Student Number</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="student_email_input" 
                        name="student_email_or_number" 
                        placeholder="Enter your email or student number"
                        required
                    />
                    <span class="form-hint">Example: cdalisay@plm.edu.ph or 202410401</span>
                </div>
                
                <div class="form-group">
                    <label for="student_password_input">Password</label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="student_password_input" 
                        name="student_password" 
                        placeholder="Enter your password"
                        required
                    />
                </div>
                
                <button type="submit" name="student_login_button" class="btn btn-primary">
                    Sign In
                </button>
            </form>
            
            <div class="footer-links">
                <a href="#" id="show_forgot_password">Forgot Password?</a>
                <span style="color: #ddd;">|</span>
                <a href="/GitHub/ACCLATAN/HOMEPAGE/Home.php">Back to Home</a>
            </div>
        </div>
        
        <!-- PASSWORD RESET FORM -->
        <div id="reset_form" class="hidden">
            <button class="back-button" id="back_to_login">← Back to Login</button>
            
            <div class="login-header">
                <h1>Reset Password</h1>
                <p>Enter your email to receive reset instructions</p>
            </div>
            
            <div class="help-section">
                <h3>Before resetting, try these:</h3>
                <ul>
                    <li>Check if Caps Lock is OFF</li>
                    <li>Verify your email/number is correct</li>
                    <li>Make sure you're using the right password</li>
                </ul>
            </div>
            
            <form method="POST" action="" style="margin-top: 20px;">
                <div class="form-group">
                    <label for="reset_email">Your Email Address</label>
                    <input 
                        type="email" 
                        class="form-control" 
                        id="reset_email" 
                        name="reset_email" 
                        placeholder="Enter your registered email"
                        required
                    />
                </div>
                <div class="form-group">
                    <label for="reset_name">Full Name</label>
                    <input type="text" class="form-control" id="reset_name" name="reset_name" placeholder="Enter your full name" required />
                </div>
                <div class="form-group">
                    <label for="reset_phone">Phone Number</label>
                    <input type="tel" class="form-control" id="reset_phone" name="reset_phone" placeholder="Enter your phone number" required />
                </div>
                <div class="form-group">
                    <label for="reset_number">Student Number</label>
                    <input type="text" class="form-control" id="reset_number" name="reset_number" placeholder="Enter your student number" required />
                </div>
                
                <button type="submit" name="password_reset_button" class="btn btn-primary">
                    Request Reset Password
                </button>
                
                <button type="button" class="btn btn-secondary" id="cancel_reset">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    <script>
        
        const loginForm = document.getElementById('login_form');
        const resetForm = document.getElementById('reset_form');
        const showForgotPassword = document.getElementById('show_forgot_password');
        const backToLogin = document.getElementById('back_to_login');
        const cancelReset = document.getElementById('cancel_reset');
        
        showForgotPassword.addEventListener('click', function(e) {
            e.preventDefault();
            loginForm.classList.add('hidden');
            resetForm.classList.remove('hidden');
        });
        
        backToLogin.addEventListener('click', function() {
            resetForm.classList.add('hidden');
            loginForm.classList.remove('hidden');
        });
        
        cancelReset.addEventListener('click', function() {
            resetForm.classList.add('hidden');
            loginForm.classList.remove('hidden');
        });
        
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