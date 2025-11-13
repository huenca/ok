<?php
    session_start();
    date_default_timezone_set('Asia/Manila');
    $currentSection = "library_operations";

   
    if (!isset($_SESSION['staff_number']) || !isset($_SESSION['staff_name'])) {
      $_SESSION['error_message'] = "You must be logged in to perform this action.";
        
        header("Location: borrow-books.php"); 
        exit();
    }

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    $book_id = filter_input(INPUT_GET, 'book_id', FILTER_SANITIZE_NUMBER_INT);
    $book = null;

    if ($book_id) {
        $query = "SELECT b.book_id, b.book_title, b.book_isbn, c.category_name 
                  FROM iL_Books b 
                  LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id 
                  WHERE b.book_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('i', $book_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $book = $result->fetch_assoc();
        $stmt->close();
    }

    if (!$book) {
        $_SESSION['error_message'] = "Book not found or invalid ID.";
        header("Location: borrow-books.php");
        exit();
    }

    // Generate a unique library operation number
    $operation_number = 'LO-' . date('Ymd') . strtoupper(substr(uniqid(), 7, 6));

    // Set default due date to 7 days from now
    $default_due_date = date('Y-m-d', strtotime('+7 days'));

    // Handle form submission
    if (isset($_POST['confirm_borrow'])) {
        $book_id_to_borrow = filter_input(INPUT_POST, 'book_id', FILTER_SANITIZE_NUMBER_INT);
        $op_number = filter_input(INPUT_POST, 'operation_number', FILTER_SANITIZE_STRING);
        $due_date = filter_input(INPUT_POST, 'due_date', FILTER_SANITIZE_STRING);
        $borrower_number = filter_input(INPUT_POST, 'account_number', FILTER_SANITIZE_STRING);
        $borrower_name = filter_input(INPUT_POST, 'borrower_name', FILTER_SANITIZE_STRING);

        // --- Borrowing Limit Check ---
        $borrow_count_query = "SELECT COUNT(*) as count FROM iL_Operations WHERE borrower_account_number = ? AND operation_status = 'Borrowed'";
        $stmt_count = $mysqli->prepare($borrow_count_query);
        $stmt_count->bind_param('s', $borrower_number);
        $stmt_count->execute();
        $borrow_count = $stmt_count->get_result()->fetch_assoc()['count'];
        $stmt_count->close();

        if ($borrow_count >= 5) {
            $_SESSION['error_message'] = "Borrowing limit of 5 books reached. Please return a book to borrow another.";
            header("Location: borrow-books.php");
            exit();
        }

        $mysqli->begin_transaction();
        try {
            // 1. Decrement the available copies count in the iL_Books table
            $update_book_query = "UPDATE iL_Books SET book_copies_available = book_copies_available - 1 WHERE book_id = ? AND book_copies_available > 0";
            $stmt_update = $mysqli->prepare($update_book_query);
            $stmt_update->bind_param('i', $book_id_to_borrow);
            $stmt_update->execute();

            // Check if a copy was actually available to borrow
            if ($stmt_update->affected_rows == 0) {
                throw new Exception("No available copies for this book.");
            }
            $stmt_update->close();

            // 2. Insert a record into the new iL_Operations table
            $insert_op_query = "INSERT INTO iL_Operations (operation_number, book_id, borrower_account_number, borrower_name, due_date) VALUES (?, ?, ?, ?, ?)";
            $stmt_insert = $mysqli->prepare($insert_op_query);
            $stmt_insert->bind_param('sisss', $op_number, $book_id_to_borrow, $borrower_number, $borrower_name, $due_date);
            $stmt_insert->execute();
            $stmt_insert->close();

            // If all queries were successful, commit the transaction
            $mysqli->commit();
            $_SESSION['success_message'] = "Book borrowed successfully!";

        } catch (Exception $e) {
            $mysqli->rollback();
            $_SESSION['error_message'] = "Borrowing failed: " . $e->getMessage();
        }
        header("Location: borrow-books.php");
        exit();
    }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Staff</title>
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
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/forms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>  
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Library Operations', 'url' => 'borrow-books.php'],
                ['label' => 'Borrow Book', 'url' => 'borrow-books.php'],
                ['label' => 'Borrow Form']
            ];
            include __DIR__ . '/../top-navbar.php';
            include __DIR__ . '/../floater.php';
        ?>

        <main class="borrow-form-operation">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Borrow Book Form</h5>
                </div>
                <div class="card-body">
                    <form action="" method="POST" class="borrow-form">
                        <input type="hidden" name="book_id" value="<?php echo htmlspecialchars($book['book_id']); ?>">

                        <div class="form-grid">
                            <!-- Book Details -->
                            <div class="form-group">
                                <label for="book_title">Book Title</label>
                                <input type="text" id="book_title" name="book_title" value="<?php echo htmlspecialchars($book['book_title']); ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="book_isbn">ISBN No.</label>
                                <input type="text" id="book_isbn" name="book_isbn" value="<?php echo htmlspecialchars($book['book_isbn']); ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="book_category">Category</label>
                                <input type="text" id="book_category" name="book_category" value="<?php echo htmlspecialchars($book['category_name'] ?? 'N/A'); ?>" readonly>
                            </div>

                            <!-- Operation Details -->
                            <div class="form-group">
                                <label for="operation_number">Library Operation Number</label>
                                <input type="text" id="operation_number" name="operation_number" value="<?php echo htmlspecialchars($operation_number); ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="due_date">Date to be Returned</label>
                                <input type="date" id="due_date" name="due_date" value="<?php echo $default_due_date; ?>" required>
                            </div>

                            <!-- Borrower Details (Hidden) -->
                            <input type="hidden" name="account_number" value="<?php echo htmlspecialchars($_SESSION['staff_number'] ?? ''); ?>">
                            <input type="hidden" name="borrower_name" value="<?php echo htmlspecialchars($_SESSION['staff_name'] ?? ''); ?>">
                        </div>

                        <div class="form-actions">
                            <a href="borrow-books.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" name="confirm_borrow" class="btn btn-action borrow">Confirm Borrow</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>

        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
    <?php $mysqli->close(); ?>
</body>
</html>
