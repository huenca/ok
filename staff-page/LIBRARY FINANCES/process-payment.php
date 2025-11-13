<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "library_finances";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // --- Handle Payment Submission ---
    if (isset($_POST['pay_penalty'])) {
        $op_id = filter_input(INPUT_POST, 'operation_id', FILTER_SANITIZE_NUMBER_INT);
        $amount_paid = filter_input(INPUT_POST, 'amount_paid', FILTER_VALIDATE_FLOAT);
        $penalty_amount = filter_input(INPUT_POST, 'penalty_amount', FILTER_VALIDATE_FLOAT);
        $ref_number = filter_input(INPUT_POST, 'reference_number', FILTER_SANITIZE_STRING);

        if ($op_id && $amount_paid !== false && $amount_paid >= $penalty_amount) {
            // Update the operation with payment details
            $update_q = "UPDATE iL_Operations SET 
                            finance_status = 'Paid', 
                            payment_reference_number = ?, 
                            payment_amount = ?, 
                            payment_date = CURRENT_TIMESTAMP 
                         WHERE operation_id = ?";
            $stmt = $mysqli->prepare($update_q);
            $stmt->bind_param('sdi', $ref_number, $amount_paid, $op_id);

            if ($stmt->execute()) {
                $change_due = $amount_paid - $penalty_amount;
                $_SESSION['success_message'] = "Payment successful! Change due: ₱" . number_format($change_due, 2);
            } else {
                $_SESSION['error_message'] = "Failed to update payment status.";
            }
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Payment failed. The amount paid must be equal to or greater than the penalty amount.";
            // Redirect back to the same payment form on failure
            header("Location: process-payment.php?operation_id=" . $op_id);
            exit();
        }
        // Redirect to the main finances page on success
        header("Location: manage-finances.php");
        exit();
    }

    // --- Fetch Penalty Details for Display ---
    $operation_id = filter_input(INPUT_GET, 'operation_id', FILTER_SANITIZE_NUMBER_INT);
    if (!$operation_id) {
        $_SESSION['error_message'] = "Invalid operation ID provided.";
        header("Location: manage-finances.php");
        exit();
    }

    // 1. Fetch the core operation record
    $op_query = "SELECT op.*, b.book_title, c.category_name 
                 FROM iL_Operations op
                 LEFT JOIN iL_Books b ON op.book_id = b.book_id
                 LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id
                 WHERE op.operation_id = ?";
    $stmt = $mysqli->prepare($op_query);
    $stmt->bind_param('i', $operation_id);
    $stmt->execute();
    $operation = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$operation) {
        $_SESSION['error_message'] = "Operation record not found.";
        header("Location: manage-finances.php");
        exit();
    }

    // 2. Determine the penalty purpose using PHP for clarity and robustness
    $penalty_purpose = '';
    if ($operation['operation_status'] == 'Lost') {
        $penalty_purpose = 'Lost Book';
    } elseif ($operation['operation_status'] == 'Damaged') {
        $penalty_purpose = 'Damaged Book';
    } elseif (($operation['operation_status'] == 'Borrowed' && strtotime($operation['due_date']) < strtotime(date('Y-m-d'))) || 
              ($operation['operation_status'] == 'Returned' && strtotime($operation['return_date']) > strtotime($operation['due_date'] . ' 23:59:59'))) {
        $penalty_purpose = 'Overdue';
    }

    if (empty($penalty_purpose)) {
        $_SESSION['error_message'] = "This operation does not have an active penalty.";
        header("Location: manage-finances.php");
        exit();
    }

    // 3. Fetch the penalty rate based on the determined purpose
    $rate_query = "SELECT penalty_amount FROM iL_Penalty_Rates WHERE penalty_purpose = ?";
    $stmt = $mysqli->prepare($rate_query);
    $stmt->bind_param('s', $penalty_purpose);
    $stmt->execute();
    $penalty_amount = $stmt->get_result()->fetch_assoc()['penalty_amount'] ?? 0;
    $stmt->close();

    // Generate a unique reference number
    $reference_number = 'PAY-' . date('Ymd') . strtoupper(substr(uniqid(), 7, 6));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Payment - Library Finances</title>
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
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/pagination_controls.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/buttons.css">
    <link rel="stylesheet" href="library-finances.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Library Finances', 'url' => 'manage-finances.php'],
                ['label' => 'Manage Finances', 'url' => 'manage-finances.php'],
                ['label' => 'Process Payment']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>

        <main class="add-penalty-rate"> <!-- Reusing styles from add-penalty-rate.php -->
            <div class="form-container">
                <h2>Process Penalty Payment</h2>
                <form action="" method="POST">
                    <input type="hidden" name="operation_id" value="<?php echo htmlspecialchars($operation['operation_id']); ?>">
                    <input type="hidden" name="penalty_amount" value="<?php echo htmlspecialchars($penalty_amount); ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Penalty Purpose</label>
                            <input type="text" value="<?php echo htmlspecialchars($penalty_purpose); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Penalty Amount</label>
                            <input type="text" value="₱<?php echo htmlspecialchars(number_format($penalty_amount, 2)); ?>" readonly style="font-weight: bold; color: #dc3545;">
                        </div>

                        <div class="form-group">
                            <label>Book Title</label>
                            <input type="text" value="<?php echo htmlspecialchars($operation['book_title'] ?? 'N/A'); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Category</label>
                            <input type="text" value="<?php echo htmlspecialchars($operation['category_name'] ?? 'N/A'); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Reference Number</label>
                            <input type="text" name="reference_number" value="<?php echo htmlspecialchars($reference_number); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="amount_paid">Amount Paid</label>
                            <input type="number" id="amount_paid" name="amount_paid" step="0.01" min="<?php echo htmlspecialchars($penalty_amount); ?>" placeholder="Enter amount received" required>
                        </div>
                    </div>

                    <div class="form-actions" style="justify-content: flex-end; display: flex; gap: 10px; margin-top: 20px;">
                        <button type="submit" name="pay_penalty" class="create-button" >PAY PENALTY</button>
                    </div>
                </form>
            </div>
        </main>

        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>
