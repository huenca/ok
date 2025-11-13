<?php
    // This check should be at the very top of a file included on all authenticated pages.
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    // If user is not logged in, redirect to login page.
    if (!isset($_SESSION['admin_id']) || !isset($_SESSION['login_token'])) {
        header("Location: /GitHub/ACCLATAN/Login/admin/admin-login.php");
        exit();
    }

    // Check if the session token matches the one in the database.
    $db_check = new mysqli('localhost', 'root', '', 'db.sql');
    $stmt = $db_check->prepare("SELECT login_token FROM iL_Admins WHERE admin_id = ?");
    $stmt->bind_param('i', $_SESSION['admin_id']);
    $stmt->execute();
    $db_token = $stmt->get_result()->fetch_assoc()['login_token'];
    $stmt->close();
    $db_check->close();

    if ($_SESSION['login_token'] !== $db_token) {
        session_destroy();
        header("Location: /GitHub/ACCLATAN/Login/admin/admin-login.php?error=session_expired");
        exit();
    }
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management Sidebar</title>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <nav class="sidebar">
    <div class="sidebar-logo">
        <a href="/GitHub/ACCLATAN/admin-page/DASHBOARD/dashboard.php"> <!-- Link to your main dashboard -->
            <img src="/GitHub/ACCLATAN/images/white-logo.png" alt="ACCLATAN Logo">
            <span>ACCLATAN</span>
        </a>
    </div>
    <ul class="sidebar-menu">
        <li class="menu-item">
            <a href="/GitHub/ACCLATAN/admin-page/DASHBOARD/dashboard.php"><i class="fas fa-chart-line"></i>Dashboard</a>
            
        </li>
        <li class="menu-item has-submenu <?php echo (isset($currentSection) && $currentSection === 'librarians') ? 'active' : ''; ?>">
            <a href="#"><i class="fas fa-user-tie"></i>Librarians<i class="fas fa-chevron-down submenu-arrow"></i></a>
            <ul class="submenu">
                <li><a href="/GitHub/ACCLATAN/admin-page/LIBRARIANS/add-librarian.php">Add Librarian</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/LIBRARIANS/manage-librarian.php">Manage Librarians</a></li>
            </ul>
        </li>

        <li class="menu-item has-submenu <?php echo (isset($currentSection) && $currentSection === 'students') ? 'active' : ''; ?>">
            <a href="#"><i class="fas fa-user-graduate"></i>Students<i class="fas fa-chevron-down submenu-arrow"></i></a>
            <ul class="submenu">
                <li><a href="/GitHub/ACCLATAN/admin-page/STUDENTS/add-student.php">Add Student</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/STUDENTS/manage-student.php">Manage Students</a></li>
            </ul>
        </li>

        <li class="menu-item has-submenu <?php echo (isset($currentSection) && $currentSection === 'books_inventory') ? 'active' : ''; ?>">
            <a href="#"><i class="fas fa-book-open"></i>Books Inventory<i class="fas fa-chevron-down submenu-arrow"></i></a>
            <ul class="submenu">
                <li><a href="/GitHub/ACCLATAN/admin-page/BOOK-INVENTORY/add-category.php">Add Book Category</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/BOOK-INVENTORY/manage-category.php">Manage Book Categories</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/BOOK-INVENTORY/add-books.php">Add Books</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/BOOK-INVENTORY/manage-books.php">Manage Books</a></li>
            </ul>
        </li>

        <li class="menu-item has-submenu <?php echo (isset($currentSection) && $currentSection === 'library_operations') ? 'active' : ''; ?>">
            <a href="#"><i class="fas fa-cogs"></i>Library Operations<i class="fas fa-chevron-down submenu-arrow"></i></a>
            <ul class="submenu">
                <li><a href="/GitHub/ACCLATAN/admin-page/LIBRARY OPERATIONS/borrow-books.php">Borrow Book</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/LIBRARY OPERATIONS/borrowed-records.php">Borrowed Book Records</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/LIBRARY OPERATIONS/manage-operations.php">Manage Operations</a></li>
            </ul>
        </li>

        <li class="menu-item has-submenu <?php echo (isset($currentSection) && $currentSection === 'library_finances') ? 'active' : ''; ?>">
            <a href="#"><i class="fas fa-money-bill-wave"></i>Library Finances<i class="fas fa-chevron-down submenu-arrow"></i></a>
            <ul class="submenu">
                <li><a href="/GitHub/ACCLATAN/admin-page/LIBRARY FINANCES/manage-penalty-rates.php">Manage Penalty Rates</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/LIBRARY FINANCES/manage-finances.php">Manage Finances</a></li>
            </ul>
        </li>

        <li class="menu-item has-submenu <?php echo (isset($currentSection) && $currentSection === 'suggestions') ? 'active' : ''; ?>">
            <a href="#"><i class="fas fa-thumbs-up"></i>Suggestions<i class="fas fa-chevron-down submenu-arrow"></i></a>
            <ul class="submenu">

                <li><a href="/GitHub/ACCLATAN/admin-page/RECOMMENDATIONS/admin-add-sugg.php">Add Suggestion</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/RECOMMENDATIONS/admin-manage-sugg.php">Manage Suggestions</a></li>
            </ul>
        </li>

        <li class="menu-item has-submenu <?php echo (isset($currentSection) && $currentSection === 'password_resets') ? 'active' : ''; ?>">
            <a href="#"><i class="fas fa-lock"></i>Password Resets<i class="fas fa-chevron-down submenu-arrow"></i></a>
            <ul class="submenu">
                <li><a href="/GitHub/ACCLATAN/admin-page/PASSWORD-RESETS/admin-lib-pwresets.php">Manage Librarian Password Resets</a></li>
                <li><a href="/GitHub/ACCLATAN/admin-page/PASSWORD-RESETS/admin-student-pwresets.php">Manage Student Password Resets</a></li>
            </ul>
        </li>
    </ul>
</nav>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const menuItems = document.querySelectorAll('.has-submenu');
    
    menuItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Check if the clicked element is a link inside a submenu.
            // If it is, allow the default navigation and do nothing else.
            if (e.target.closest('.submenu')) {
                return;
            }

            // If the click is on the main menu item, prevent navigation and toggle the submenu.
            e.preventDefault();

            const wasActive = this.classList.contains('active');

            // Close all other submenus
            menuItems.forEach(i => i.classList.remove('active'));

            // If the clicked menu was not already active, open it.
            if (!wasActive) {
                this.classList.add('active');
            }
        });
    });
});
</script>    
</body>
</html>
</script>