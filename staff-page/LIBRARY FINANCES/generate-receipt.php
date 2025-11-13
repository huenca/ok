<?php
    session_start();
    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    $operation_id = filter_input(INPUT_GET, 'operation_id', FILTER_SANITIZE_NUMBER_INT);

    if (!$operation_id) {
        die("Invalid operation ID.");
    }

    // Fetch the complete operation and payment details
    $query = "SELECT 
                op.borrower_name, op.borrower_account_number,
                op.payment_reference_number, op.payment_amount, op.payment_date,
                b.book_title, c.category_name,
                pr.penalty_purpose
              FROM iL_Operations op
              LEFT JOIN iL_Books b ON op.book_id = b.book_id
              LEFT JOIN iL_Book_Category c ON b.book_category_id = c.category_id
              LEFT JOIN iL_Penalty_Rates pr ON pr.penalty_purpose = 
                CASE 
                    WHEN op.operation_status = 'Lost' THEN 'Lost Book'
                    WHEN op.operation_status = 'Damaged' THEN 'Damaged Book'
                    WHEN op.return_date > op.due_date THEN 'Overdue'
                    ELSE ''
                END
              WHERE op.operation_id = ? AND op.finance_status = 'Paid'";

    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('i', $operation_id);
    $stmt->execute();
    $receipt_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$receipt_data) {
        die("Receipt not found or penalty is not paid.");
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo htmlspecialchars($receipt_data['payment_reference_number']); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
            color: #333;
        }
        .receipt-container {
            width: 80mm;
            max-width: 400px;
            margin: 20px auto;
            padding: 20px;
            background-color: #fff;
            border: 1px solid #ccc;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
        }
        .receipt-header h1 {
            margin: 0;
            font-size: 24px;
            color: #0056b3;
        }
        .receipt-header p {
            margin: 5px 0;
            font-size: 12px;
        }
        .receipt-details, .payment-details {
            margin-bottom: 20px;
        }
        .receipt-details table, .payment-details table {
            width: 100%;
            border-collapse: collapse;
        }
        .receipt-details td, .payment-details td {
            padding: 8px 0;
            font-size: 14px;
        }
        .receipt-details td:first-child, .payment-details td:first-child {
            font-weight: bold;
            width: 40%;
        }
        .total {
            font-size: 18px;
            font-weight: bold;
            text-align: right;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 2px dashed #333;
        }
        .receipt-footer {
            text-align: center;
            font-size: 12px;
            margin-top: 20px;
        }
        .print-button {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        @media print {
            body { background-color: #fff; }
            .receipt-container { box-shadow: none; border: none; margin: 0; width: 100%; max-width: 100%; }
            .print-button { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <h1>ACCLATAN Library</h1>
            <p>Official Receipt</p>
        </div>

        <div class="receipt-details">
            <table>
                <tr><td>Date:</td><td><?php echo htmlspecialchars(date('d-M-Y H:i', strtotime($receipt_data['payment_date']))); ?></td></tr>
                <tr><td>Reference No:</td><td><?php echo htmlspecialchars($receipt_data['payment_reference_number']); ?></td></tr>
                <tr><td>Paid By:</td><td><?php echo htmlspecialchars($receipt_data['borrower_name']); ?></td></tr>
                <tr><td>Account No:</td><td><?php echo htmlspecialchars($receipt_data['borrower_account_number']); ?></td></tr>
            </table>
        </div>

        <div class="payment-details">
            <table>
                <tr><td>Penalty Purpose:</td><td><?php echo htmlspecialchars($receipt_data['penalty_purpose']); ?></td></tr>
                <?php if($receipt_data['book_title']): ?>
                <tr><td>Book Title:</td><td><?php echo htmlspecialchars($receipt_data['book_title']); ?></td></tr>
                <?php endif; ?>
                <?php if($receipt_data['category_name']): ?>
                <tr><td>Category:</td><td><?php echo htmlspecialchars($receipt_data['category_name']); ?></td></tr>
                <?php endif; ?>
            </table>
            <div class="total">
                Amount Paid: ₱<?php echo htmlspecialchars(number_format($receipt_data['payment_amount'], 2)); ?>
            </div>
        </div>

        <div class="receipt-footer">
            <p>Thank you for your payment.</p>
        </div>

        <button class="print-button" onclick="window.print()">Print Receipt</button>
    </div>
</body>
</html>