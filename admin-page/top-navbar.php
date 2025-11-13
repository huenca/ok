<link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css?v=<?php echo time(); ?>">
<div class="top-navbar">
    <div class="navbar-left">
        <button class="sidebar-toggle-button" id="sidebar-toggle">
        <i class="fas fa-bars"></i>
    </button>
        <button class="back-button" onclick="history.back()" title="Go back to the previous page">
            <i class="fas fa-arrow-left"></i>
        </button>
        <div class="navbar-breadcrumbs">
            <?php foreach ($breadcrumbs as $index => $crumb): ?>
                <?php if (isset($crumb['url'])): ?>
                    <a href="<?php echo htmlspecialchars($crumb['url']); ?>"><?php echo htmlspecialchars($crumb['label']); ?></a>
                <?php else: ?>
                    <span class="current"><?php echo htmlspecialchars($crumb['label']); ?></span>
                <?php endif; ?>
                <?php if ($index < count($breadcrumbs) - 1): ?>
                    <span class="separator">/</span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="navbar-right">
        <!-- Profile Icon moved from Side-bar.php -->
        <div class="profile-container">
            <div class="profile-dropdown">
                <div class="profile-icon" id="profile-menu-toggle">
                <i class="fas fa-user-circle"></i>
                <span class="admin-text">Admin</span>
                <i class="fas fa-chevron-down dropdown-arrow"></i>
                </div>
                <div class="dropdown-content" id="profile-dropdown-content">
                    <a href="/GitHub/ACCLATAN/Login/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');

    if (sidebar && sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });

        // Optional: Close sidebar when clicking outside of it on mobile
        document.addEventListener('click', function(event) {
            const isClickInsideSidebar = sidebar.contains(event.target);
            const isClickOnToggle = sidebarToggle.contains(event.target);

            if (!isClickInsideSidebar && !isClickOnToggle && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('profile-menu-toggle');
    const content = document.getElementById('profile-dropdown-content');
    const dropdown = toggle.closest('.profile-dropdown');

    toggle.addEventListener('click', function(event) {
        event.stopPropagation();
        const isVisible = content.style.display === 'block';
        content.style.display = isVisible ? 'none' : 'block';
        dropdown.classList.toggle('open', !isVisible);
    });

    document.addEventListener('click', function(event) {
        if (!toggle.contains(event.target) && content.style.display === 'block') {
            content.style.display = 'none';
            dropdown.classList.remove('open');
        }
    });
});
</script>
