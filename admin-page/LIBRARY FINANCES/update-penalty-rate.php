<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "library_finances";


    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }


    $penalty_rate_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);


// Handle form submission for updating the record
if (isset($_POST['update_penalty_rate'])) {
    $id_to_update = filter_input(INPUT_POST, 'penalty_rate_id', FILTER_SANITIZE_NUMBER_INT);
    $penalty_purpose = filter_input(INPUT_POST, 'penalty_purpose', FILTER_SANITIZE_STRING);
    $penalty_amount = filter_input(INPUT_POST, 'penalty_amount', FILTER_VALIDATE_FLOAT);


    if ($id_to_update && $penalty_purpose && $penalty_amount !== false) {
        $update_query = "UPDATE iL_Penalty_Rates SET penalty_purpose = ?, penalty_amount = ? WHERE penalty_rate_id = ?";
        $stmt = $mysqli->prepare($update_query);
        $stmt->bind_param('sdi', $penalty_purpose, $penalty_amount, $id_to_update);
       
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Penalty rate updated successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to update penalty rate.";
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Invalid data provided for update.";
    }
    header("Location: manage-penalty-rates.php");
    exit();
}


// Fetch the existing penalty rate data for the form
if (!$penalty_rate_id) {
    $_SESSION['error_message'] = "No penalty rate ID provided.";
    header("Location: manage-penalty-rates.php");
    exit();
}


$query = "SELECT penalty_rate_id, penalty_purpose, penalty_amount, penalty_code FROM iL_Penalty_Rates WHERE penalty_rate_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param('i', $penalty_rate_id);
$stmt->execute();
$result = $stmt->get_result();
$rate = $result->fetch_assoc();
$stmt->close();


if (!$rate) {
    $_SESSION['error_message'] = "Penalty rate not found.";
    header("Location: manage-penalty-rates.php");
    exit();
}


// Predefined penalty types for the dropdown
$penalty_types = ['Lost Book', 'Damaged Book', 'Overdue'];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Penalty Rate - Library Finances</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/containers.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/footer.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/card.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/table-and-search.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/operation-tags.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/floater.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/buttons.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/pagination_controls.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>


    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Library Finances', 'url' => 'manage-penalty-rates.php'],
                ['label' => 'Manage Penalty Rates', 'url' => 'manage-penalty-rates.php'],
                ['label' => 'Update Penalty Rate']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>


        <main class="add-penalty-rate">
            <div class="form-container">
                <h2>Update Penalty Rate</h2>


                <!-- Display session messages (success/error) -->
                <?php if(isset($_SESSION['success_message'])): ?>
                    <div class="alert success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
                <?php endif; ?>
                <?php if(isset($_SESSION['error_message'])): ?>
                    <div class="alert error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
                <?php endif; ?>


                <form action="" method="POST">
                    <input type="hidden" name="penalty_rate_id" value="<?php echo htmlspecialchars($rate['penalty_rate_id']); ?>">
                    <div class="form-grid">
                        <div class="form-group form-group--span-2">
                            <label for="penalty_purpose">Penalty Purpose</label>
                            <select id="penalty_purpose" name="penalty_purpose" required>
                                <option value="" disabled>Select Penalty Purpose</option>
                                <?php foreach ($penalty_types as $type): ?>
                                    <option value="<?php echo htmlspecialchars($type); ?>" <?php echo ($rate['penalty_purpose'] == $type) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>


                        <div class="form-group">
                            <label for="penalty_amount">Penalty Amount</label>
                            <input type="number" id="penalty_amount" name="penalty_amount" value="<?php echo htmlspecialchars($rate['penalty_amount']); ?>" placeholder="e.g., 1000" required>
                        </div>
                        <div class="form-group">
                            <label for="penalty_code">Penalty Code</label>
                            <input type="text" id="penalty_code" name="penalty_code" value="<?php echo htmlspecialchars($rate['penalty_code']); ?>" readonly>
                        </div>
                    </div>
                    <div class="form-actions" style="justify-content: flex-end; display: flex; gap: 10px; margin-top: 20px;">
                        <button type="submit" name="update_penalty_rate" class="create-button">UPDATE PENALTY RATE</button>
                    </div>
                </form>
            </div>
        </main>


        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
</body>
</html>