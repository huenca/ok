<?php
// This component expects session messages to be set.
// It will retrieve and then clear them to prevent repeated display.

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>

<!-- Floater element for error message -->
<div id="error-floater" class="floater error-floater">
    <!-- Message will be inserted here by JS -->
</div>

<!-- Floater element for success message -->
<div id="success-floater" class="floater">
    <!-- Message will be inserted here by JS -->
</div>

<style>
    /* Styles for the success floater */
    .floater {
        position: fixed;
        top: 20px;
        right: 20px;
        background-color: #28a745; /* Success green */
        color: white;
        padding: 16px 24px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 1050;
        opacity: 0;
        transform: translateY(-30px);
        transition: opacity 0.4s ease-out, transform 0.4s ease-out;
        visibility: hidden;
    }
    .floater.show {
        opacity: 1;
        transform: translateY(0);
        visibility: visible;
    }
    /* Styles for the error floater */
    .floater.error-floater {
        background-color: #dc3545; /* Danger red */
    }
</style>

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
