<?php
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "audits";

    // Sample data - replace with database query
    $books = [
        ['title' => 'Adobe Dreamweaver CS4 Complete', 'author' => 'Shelly Willis', 'category' => 'References', 'copies' => '86'],
        ['title' => 'Nineteen Eighty-Four', 'author' => 'George Orwell', 'category' => 'Fiction', 'copies' => '56'],
        ['title' => 'Practical Web 2.0 Applications With PHP', 'author' => 'Quentin Zervaas', 'category' => 'References', 'copies' => '37'],
        ['title' => 'The Immortal Life of Henrietta Lacks', 'author' => 'Rebecca Skloot', 'category' => 'Non-fiction', 'copies' => '198'],
        ['title' => 'Unix Fundamentals', 'author' => 'Harley Hann', 'category' => 'References', 'copies' => '46']
    ];
    $total_entries = count($books);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Records Audit - Admin</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/Admin.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/admin-page/LIBRARIANS/librarian.css">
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
                ['label' => 'Book Records']
            ];
            include __DIR__ . '/../top-navbar.php';
        ?>
        <main class="audit-book-records">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Book Records Audit</h5>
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
                                <th>Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Available Copies</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($book['title']); ?></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><?php echo htmlspecialchars($book['category']); ?></td> 
                                <td><?php echo htmlspecialchars($book['copies']); ?></td>
                                <td class="action-buttons">
                                    <button class="btn btn-action view" data-code="<?php echo htmlspecialchars($book['title']); ?>">View</button>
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