<?php
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "audits";

    // Sample data - replace with database query
    $fines = [
        ['penalty_type' => 'Damaged Book', 'charge' => '200 Pesos', 'student_name' => 'Jester Calara', 'student_number' => '895476', 'status' => 'Paid'],
        ['penalty_type' => 'Lost', 'charge' => '500 Pesos', 'student_name' => 'Samantha Taña', 'student_number' => '895476', 'status' => 'Unpaid'],
        ['penalty_type' => 'Damaged Book', 'charge' => '200 Pesos', 'student_name' => 'Jester Calara', 'student_number' => '895476', 'status' => 'Paid'],
        ['penalty_type' => 'Damaged Book', 'charge' => '200 Pesos', 'student_name' => 'Jester Calara', 'student_number' => '895476', 'status' => 'Paid'],
        ['penalty_type' => 'Damaged Book', 'charge' => '200 Pesos', 'student_name' => 'Jester Calara', 'student_number' => '895476', 'status' => 'Paid'],
    ];
    $total_entries = count($fines);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/Admin.css"> <!-- Already good -->
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/LIBRARIANS/librarian.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/admin-footer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Fines/Payment Audit - Admin</title>
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

    <!-- Content -->
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Audits', 'url' => '#'],
                ['label' => 'Fines/Payment']
            ];
            include __DIR__ . '/../top-navbar.php';
        ?>
        <main class="audit-fines">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Fines/Payment Audit</h5>
                </div>
                <div class="card-body">
                    <div class="table-controls">
                        <div class="search-section">
                            <label>Search:</label>
                            <input type="text" id="searchInput" class="search-input">
                        </div>
                    </div>

                    <div class="show-entries" style="margin-bottom: 15px;">
                        <span>Show</span>
                        <select id="entriesSelect">
                            <option value="10">10</option>
                            <option value="25">25</option>
                        </select>
                        <span>entries</span>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Penalty Type</th>
                                <th>Penalty Charge</th>
                                <th>Student Name</th>
                                <th>Student Number</th>
                                <th>Penalty Status</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php foreach ($fines as $fine): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($fine['penalty_type']); ?></td>
                                <td><?php echo htmlspecialchars($fine['charge']); ?></td>
                                <td><?php echo htmlspecialchars($fine['student_name']); ?></td> 
                                <td><?php echo htmlspecialchars($fine['student_number']); ?></td>
                                <td><span class="status-tag <?php echo strtolower($fine['status']); ?>"><?php echo htmlspecialchars($fine['status']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="pagination-footer">
                        <div class="entry-info">
                            Showing 1 to <?php echo $total_entries; ?> of <?php echo $total_entries; ?> entries
                        </div>
                        <div class="pagination-controls">
                            <button class="btn btn-pagination disabled">Previous</button>
                            <button class="btn btn-pagination active">1</button>
                            <button class="btn btn-pagination disabled">Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <?php include_once __DIR__ . '/../footer.php'; ?>
    </div>
        
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Search functionality
            const searchInput = document.getElementById('searchInput');
            searchInput.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const rows = document.querySelectorAll('#tableBody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });

            // Entries per page
            const entriesSelect = document.getElementById('entriesSelect');
            entriesSelect.addEventListener('change', function(e) {
                console.log('Entries per page:', e.target.value);
                // Add your pagination logic here
            });
        });
    </script>
</body>
</html>