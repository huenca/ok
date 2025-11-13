<?php
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "audits";

    // Sample data - replace with database query
    $operations = [
        ['optype' => 'Returned', 'optime' => '23-Apr-2020 06:04', 'opsum' => 'zdrimafphnwuvbyxtjcq', 'opnum' => '895476'],
        ['optype' => 'Damaged', 'optime' => '23-Apr-2020 06:04', 'opsum' => 'nwrgnuszehjnyvcqpzjq', 'opnum' => '801293'],
        ['optype' => 'Lost', 'optime' => '23-Apr-2020 07:04', 'opsum' => 'mifauywpfnhdsmjgrukcq', 'opnum' => '259640'],
        ['optype' => 'Returned', 'optime' => '24-Apr-2020 06:04', 'opsum' => '505d90c4a8d21c13f1f1', 'opnum' => '481207'],
        ['optype' => 'Damaged', 'optime' => '28-Apr-2020 06:04', 'opsum' => 'mgypzhaurpedbajlcnw', 'opnum' => '840327']
    ];
    $total_entries = count($operations);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Operations Audit - Admin</title>
    <!-- Global Admin CSS -->
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/Admin.css">
    <!-- Page-specific CSS (reusing from LIBRARIANS for consistent table styling) -->
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/LIBRARIANS/librarian.css">
    <!-- Footer CSS -->
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/admin-footer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>

    <!-- Content -->
    <div class="content">
        <?php
            $breadcrumbs = [
                ['label' => 'Audits', 'url' => '#'],
                ['label' => 'Library Operations']
            ];
            include __DIR__ . '/../top-navbar.php';
        ?>
        <main class="audit-library-operations">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Library Operations Audit</h5>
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
                                <th>Operation Type</th>
                                <th>Operation Timestamp</th>
                                <th>Operation Checksum</th>
                                <th>Operation Number</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php foreach ($operations as $op): ?>
                            <tr>
                                <td><span class="operation-tag <?php echo strtolower($op['optype']); ?>"><?php echo htmlspecialchars($op['optype']); ?></span></td>
                                <td><?php echo htmlspecialchars($op['optime']); ?></td>
                                <td><?php echo htmlspecialchars($op['opsum']); ?></td>
                                <td><?php echo htmlspecialchars($op['opnum']); ?></td>
                                <td class="action-buttons">
                                    <button class="btn btn-action view">View</button>
                                </td>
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