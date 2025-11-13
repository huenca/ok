<?php
session_start();

// Database connection
$mysqli = new mysqli('localhost', 'root', '', 'db.sql');
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Clear the login token from the database to allow new logins
if (isset($_SESSION['admin_id'])) {
    $stmt = $mysqli->prepare("UPDATE iL_Admins SET login_token = NULL WHERE admin_id = ?");
    $stmt->bind_param('i', $_SESSION['admin_id']);
    $stmt->execute();
    $stmt->close();
} elseif (isset($_SESSION['staff_id'])) {
    $stmt = $mysqli->prepare("UPDATE iL_staffs SET login_token = NULL WHERE staff_id = ?");
    $stmt->bind_param('i', $_SESSION['staff_id']);
    $stmt->execute();
    $stmt->close();
} elseif (isset($_SESSION['student_id'])) {
    $stmt = $mysqli->prepare("UPDATE iL_Students SET login_token = NULL WHERE student_id = ?");
    $stmt->bind_param('i', $_SESSION['student_id']);
    $stmt->execute();
    $stmt->close();
}

$mysqli->close();

// Unset all of the session variables.
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session.
session_destroy();

// Redirect to the homepage
header("Location: /GitHub/ACCLATAN/HOMEPAGE/Home.php");
exit();
