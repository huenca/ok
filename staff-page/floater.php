<?php
// This component expects session messages to be set.
// It will retrieve and then clear them to prevent repeated display.
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>
<link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/floater.css?v=<?php echo time(); ?>">
<!-- Floater element for error message -->
<div id="error-floater" class="floater error-floater">
    <!-- Message will be inserted here by JS -->
</div>

<!-- Floater element for success message -->
<div id="success-floater" class="floater">
    <!-- Message will be inserted here by JS -->
</div>


<script>
<?php if(isset($success_message)): ?>
document.addEventListener('DOMContentLoaded', function() {
    const floater = document.getElementById('success-floater');
    floater.innerHTML = "✓ <?php echo addslashes(htmlspecialchars($success_message)); ?>";
    floater.classList.add('show');
    
    setTimeout(() => floater.classList.remove('show'), 4000);
});
<?php endif; ?>

<?php if(isset($error_message)): ?>
document.addEventListener('DOMContentLoaded', function() {
    const floater = document.getElementById('error-floater');
    floater.innerHTML = "⚠️ <?php echo addslashes(htmlspecialchars($error_message)); ?>";
    floater.classList.add('show');
    
    setTimeout(() => floater.classList.remove('show'), 4000);
});
<?php endif; ?>
</script>
