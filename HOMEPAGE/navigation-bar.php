<?php
if (!defined('HOME_BACKGROUND_VIDEO_RENDERED')) {
    define('HOME_BACKGROUND_VIDEO_RENDERED', true);
    echo '<video class="background-video" autoplay muted loop playsinline><source src="/GitHub/ACCLATAN/images/video-landingpagebackground.mp4" type="video/mp4"></video>';
}
?>
<nav>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Home.css">
    <div class="brand">
        <img src="/GitHub/ACCLATAN/images/homepage-logo.png" alt="ACCLATAN logo" class="brand-logo">
        <h1>ACCLATAN</h1>
    </div>
    <input type="checkbox" id="nav-toggle" class="nav-toggle">
    <label for="nav-toggle" class="nav-toggle-label">☰</label>
    <div class="nav-links">
        <a href="/GitHub/ACCLATAN/HOMEPAGE/Home.php">Home</a>
        <div class="dropdown">
            <a href="#" class="dropbtn" data-toggle="dropdown">Login ▾</a>
            <div class="dropdown-content">
                <a href="/GitHub/ACCLATAN/Login/admin/admin-login.php">Admin</a>
                <a href="/GitHub/ACCLATAN/Login/staff/staff-login.php">Staff</a>
                <a href="/GitHub/ACCLATAN/Login/student/student-login.php">Student</a>
            </div>
        </div>
        <a href="/GitHub/ACCLATAN/HOMEPAGE/About-us.php">About Us</a>
    </div>
</nav>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdownToggle = document.querySelector('[data-toggle="dropdown"]');
    if (dropdownToggle) {
        dropdownToggle.addEventListener('click', function(event) {
            // Prevent default link behavior, especially on mobile
            event.preventDefault();
            
            // Check if we are in mobile view (by checking if the nav-toggle-label is visible)
            const isMobile = window.getComputedStyle(document.querySelector('.nav-toggle-label')).display !== 'none';
            
            if (isMobile) {
                this.parentElement.classList.toggle('open');
            }
        });
    }
});
</script>