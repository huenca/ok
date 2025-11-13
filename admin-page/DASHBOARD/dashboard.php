<?php
    session_start();
    // Define the current page section to highlight the corresponding sidebar menu item
    $currentSection = "dashboard";

    // Database connection
    $mysqli = new mysqli('localhost', 'root', '', 'db.sql');
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // --- Fetch KPI Data ---

    // Borrowed Books
    $borrowed_books_q = "SELECT COUNT(*) as count FROM iL_Operations WHERE operation_status = 'Borrowed'";
    $borrowed_books = $mysqli->query($borrowed_books_q)->fetch_assoc()['count'] ?? 0;

    // Overdue Books
    $overdue_books_q = "SELECT COUNT(*) as count FROM iL_Operations WHERE operation_status = 'Borrowed' AND due_date < CURDATE()";
    $overdue_books = $mysqli->query($overdue_books_q)->fetch_assoc()['count'] ?? 0;

    // Total Users (Students + Staff)
    $total_students_q = "SELECT COUNT(*) as count FROM iL_Students";
    $total_students = $mysqli->query($total_students_q)->fetch_assoc()['count'] ?? 0;
    $total_staff_q = "SELECT COUNT(*) as count FROM iL_staffs";
    $total_staff = $mysqli->query($total_staff_q)->fetch_assoc()['count'] ?? 0;
    $total_users = $total_students + $total_staff;

    // Total Recommendations
    $total_reco_q = "SELECT COUNT(*) as count FROM iL_Recommendations";
    $total_reco = $mysqli->query($total_reco_q)->fetch_assoc()['count'] ?? 0;

    // Pending Password Resets
    $pending_student_resets_q = "SELECT COUNT(*) as count FROM iL_Student_Password_Resets WHERE status = 'Pending'";
    $pending_student_resets = $mysqli->query($pending_student_resets_q)->fetch_assoc()['count'] ?? 0;
    $pending_staff_resets_q = "SELECT COUNT(*) as count FROM iL_Staff_Password_Resets WHERE status = 'Pending'";
    $pending_staff_resets = $mysqli->query($pending_staff_resets_q)->fetch_assoc()['count'] ?? 0;
    $total_pending_resets = $pending_student_resets + $pending_staff_resets;

    // --- Fetch Categories for Search ---
    $categories = [];
    $category_result = $mysqli->query("SELECT category_id, category_name FROM iL_Book_Category ORDER BY category_name ASC");
    if ($category_result) {
        $categories = $category_result->fetch_all(MYSQLI_ASSOC);
        $category_result->close();
    }

    // --- Fetch Chart Data ---
    
    // Operations distribution for pie chart
    $operations_data = [
        'Borrowed' => 0,
        'Returned' => 0,
        'Lost/Damaged' => 0
    ];
    $ops_query = "SELECT operation_status, COUNT(*) as total FROM iL_Operations GROUP BY operation_status";
    if ($ops_result = $mysqli->query($ops_query)) {
        while ($row = $ops_result->fetch_assoc()) {
            $status = $row['operation_status'];
            if ($status === 'Borrowed') {
                $operations_data['Borrowed'] = (int)$row['total'];
            } elseif ($status === 'Returned') {
                $operations_data['Returned'] = (int)$row['total'];
            } elseif (in_array($status, ['Lost', 'Damaged'])) {
                $operations_data['Lost/Damaged'] += (int)$row['total'];
            }
        }
        $ops_result->close();
    }

    // Category distribution for pie chart
    $category_data = [];
    $cat_query = "SELECT c.category_name, COUNT(b.book_id) as total 
                  FROM iL_Book_Category c 
                  LEFT JOIN iL_Books b ON c.category_id = b.book_category_id 
                  GROUP BY c.category_id, c.category_name 
                  ORDER BY c.category_name";
    if ($cat_result = $mysqli->query($cat_query)) {
        while ($row = $cat_result->fetch_assoc()) {
            $category_data[] = [
                'label' => $row['category_name'],
                'value' => (int)$row['total']
            ];
        }
        $cat_result->close();
    }

    // --- Fetch Recent Activity ---

    // Recently Borrowed
    $recent_borrowed_q = "SELECT b.book_title, op.borrower_name, op.borrow_date 
                          FROM iL_Operations op 
                          JOIN iL_Books b ON op.book_id = b.book_id 
                          ORDER BY op.borrow_date DESC LIMIT 5";
    $recent_borrowed = $mysqli->query($recent_borrowed_q)->fetch_all(MYSQLI_ASSOC);

    // Recently Returned
    $recent_returned_q = "SELECT b.book_title, op.borrower_name, op.return_date 
                          FROM iL_Operations op 
                          JOIN iL_Books b ON op.book_id = b.book_id 
                          WHERE op.operation_status = 'Returned'
                          ORDER BY op.return_date DESC LIMIT 5";
    $recent_returned = $mysqli->query($recent_returned_q)->fetch_all(MYSQLI_ASSOC);

    $mysqli->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/dashboard.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/top-navbar.css">
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Side-bar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include_once __DIR__ . '/../Side-bar.php'; ?>
    
    <div class="page-wrapper">
    <div class="content">
        <?php
            $breadcrumbs = [['label' => 'Dashboard']];
            include __DIR__ . '/../top-navbar.php';
        ?>

        <main class="dashboard">
            <!-- Hero Section -->
            <section class="dashboard-hero">
                <div class="hero-content">
                    <div class="hero-left">
                        <img src="/GitHub/ACCLATAN/images/dashboard-design1.png" alt="Books illustration" class="hero-image">
                    </div>
                    <div class="hero-center">
                        <h1>Hi, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator'); ?></h1>
                        <p>The library serves as a welcoming home for knowledge seekers and avid readers alike</p>
                        <div class="search-bar">
                            <form id="dashboard-search-form" autocomplete="off" onsubmit="return handleDashboardSearch(event);">
                                <select id="search-category" name="category_id" class="search-select">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['category_id']); ?>">
                                            <?php echo htmlspecialchars($cat['category_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="search-input-wrapper">
                                    <input type="text" id="hero-search-input" name="q" placeholder="Search books by title, author, or ISBN..." class="search-input">
                                    <div id="hero-suggestions" class="search-suggestions"></div>
                                </div>
                                <button type="submit" class="search-button">Search</button>
                            </form>
                        </div>
                    </div>
                    <div class="hero-right">
                        <img src="/GitHub/ACCLATAN/images/dashboard-design2.png" alt="Books illustration" class="hero-image">
                    </div>
                </div>
            </section>

            <!-- KPI Cards -->
            <div class="kpi-grid">
                <div class="kpi-card" data-key="borrowed_books" data-count="<?php echo (int)$borrowed_books; ?>">
                    <div class="card-icon"><i class="fas fa-hand-holding"></i></div>
                    <div class="card-info">
                        <span class="card-value"><?php echo number_format($borrowed_books); ?></span>
                        <span class="card-label">Books Borrowed</span>
                    </div>
                </div>
                <div class="kpi-card" data-key="overdue_books" data-count="<?php echo (int)$overdue_books; ?>">
                    <div class="card-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="card-info">
                        <span class="card-value"><?php echo number_format($overdue_books); ?></span>
                        <span class="card-label">Overdue Books</span>
                    </div>
                </div>
                 <div class="kpi-card" data-key="total_students" data-count="<?php echo (int)$total_students; ?>">
                    <div class="card-icon"><i class="fas fa-user-graduate"></i></div>
                    <div class="card-info">
                        <span class="card-value"><?php echo number_format($total_students); ?></span>
                        <span class="card-label">Total Students</span>
                    </div>
                </div>
                <div class="kpi-card" data-key="total_staff" data-count="<?php echo (int)$total_staff; ?>">
                    <div class="card-icon"><i class="fas fa-user-tie"></i></div>
                    <div class="card-info">
                        <span class="card-value"><?php echo number_format($total_staff); ?></span>
                        <span class="card-label">Total Staff</span>
                    </div>
                </div>
                <div class="kpi-card" data-key="total_reco" data-count="<?php echo (int)$total_reco; ?>">
                    <div class="card-icon"><i class="fas fa-thumbs-up"></i></div>
                    <div class="card-info">
                        <span class="card-value"><?php echo number_format($total_reco); ?></span>
                        <span class="card-label">Total Recommendations</span>
                    </div>
                </div>
                <div class="kpi-card" data-key="total_pending_resets" data-count="<?php echo (int)$total_pending_resets; ?>">
                    <div class="card-icon"><i class="fas fa-lock"></i></div>
                    <div class="card-info">
                        <span class="card-value"><?php echo number_format($total_pending_resets); ?></span>
                        <span class="card-label">Pending Password Resets</span>
                    </div>
                </div>
            </div>

            <!-- Charts and Activity Section -->
            
                <!-- Left Column: Charts -->
                    <div class="chart-container">
                        <h3 class="chart-title">Library Operations At Glance</h3>
                        <canvas id="operationsChart"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3 class="chart-title">Percentage Number of Books Per Category</h3>
                        <canvas id="categoryChart"></canvas>
                    </div>
            

                <!-- Right Column: Recent Activity -->
                <div class="activity-column">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Recently Returned Books</h5>
                        </div>
                        <div class="card-body">
                            <ul class="activity-list">
                                <?php if (empty($recent_returned)): ?>
                                    <li>No recent return activity.</li>
                                <?php else: ?>
                                    <?php foreach ($recent_returned as $item): ?>
                                        <li>
                                            <span class="activity-title"><?php echo htmlspecialchars($item['book_title']); ?></span>
                                            <span class="activity-meta">by <?php echo htmlspecialchars($item['borrower_name']); ?> on <?php echo date('d-M-Y', strtotime($item['return_date'])); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Recently Borrowed Books</h5>
                        </div>
                        <div class="card-body">
                            <ul class="activity-list">
                                <?php if (empty($recent_borrowed)): ?>
                                    <li>No recent borrowing activity.</li>
                                <?php else: ?>
                                    <?php foreach ($recent_borrowed as $item): ?>
                                        <li>
                                            <span class="activity-title"><?php echo htmlspecialchars($item['book_title']); ?></span>
                                            <span class="activity-meta">by <?php echo htmlspecialchars($item['borrower_name']); ?> on <?php echo date('d-M-Y', strtotime($item['borrow_date'])); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            
        </main>

        <!-- Search Results Modal -->
        <div id="search-modal" class="search-modal" onclick="if(event.target === this) closeSearchModal()">
            <div class="search-modal-content">
                <div class="search-modal-header">
                    <h2>Search Results</h2>
                    <button class="search-modal-close" onclick="closeSearchModal()">&times;</button>
                </div>
                <div class="search-modal-body">
                    <p id="search-results-info"></p>
                    <div id="search-results-container"></div>
                </div>
            </div>
        </div>

        <?php include_once __DIR__ . '/../footer.php'; ?>

    </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script>
        // Search modal functions
        function closeSearchModal() {
            document.getElementById('search-modal').style.display = 'none';
        }
        
        function openSearchModal() {
            document.getElementById('search-modal').style.display = 'flex';
        }
        
        // Handle dashboard search - inline handler
        function handleDashboardSearch(event) {
            event.preventDefault();
            
            const searchInput = document.getElementById('hero-search-input');
            const query = searchInput.value.trim();
            const categoryId = document.getElementById('search-category').value;
            
            if (!query) {
                alert('Please enter a search term');
                return false;
            }
            
            // Show modal immediately
            document.getElementById('search-results-info').textContent = 'Searching...';
            document.getElementById('search-results-container').innerHTML = '<p style="text-align:center; padding:2rem;">Loading results...</p>';
            openSearchModal();
            
            // Build URL and fetch
            let searchUrl = `/GitHub/ACCLATAN/admin-page/DASHBOARD/search.php?q=${encodeURIComponent(query)}`;
            if (categoryId) {
                searchUrl += `&category_id=${encodeURIComponent(categoryId)}`;
            }
            
            fetch(searchUrl)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const resultsContainer = doc.querySelector('.search-results-container');
                    
                    if (resultsContainer) {
                        const bookItems = resultsContainer.querySelectorAll('.book-item');
                        const noResults = resultsContainer.querySelector('.no-results');
                        
                        if (bookItems.length > 0) {
                            document.getElementById('search-results-info').textContent = `Showing ${bookItems.length} result(s) for "${query}"`;
                            document.getElementById('search-results-container').innerHTML = resultsContainer.innerHTML;
                        } else if (noResults) {
                            document.getElementById('search-results-info').textContent = `No results found for "${query}"`;
                            document.getElementById('search-results-container').innerHTML = '<p style="text-align:center; padding:2rem; color:#666;">No books found matching your search.</p>';
                        } else {
                            document.getElementById('search-results-info').textContent = `Results for "${query}"`;
                            document.getElementById('search-results-container').innerHTML = resultsContainer.innerHTML;
                        }
                    } else {
                        document.getElementById('search-results-info').textContent = 'Error loading results';
                        document.getElementById('search-results-container').innerHTML = '<p style="color:red; text-align:center; padding:2rem;">Could not load search results.</p>';
                    }
                })
                .catch(err => {
                    console.error('Search error:', err);
                    document.getElementById('search-results-info').textContent = 'Error';
                    document.getElementById('search-results-container').innerHTML = '<p style="color:red; text-align:center; padding:2rem;">An error occurred. Please try again.</p>';
                });
            
            return false;
        }
        
        // Search autocomplete and form submission
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('hero-search-input');
            const suggestions = document.getElementById('hero-suggestions');
            const searchForm = document.getElementById('dashboard-search-form');
            
            // Autocomplete
            if (searchInput && suggestions) {
                searchInput.addEventListener('keyup', function() {
                    const term = searchInput.value.trim();
                    if (term.length < 2) {
                        suggestions.innerHTML = '';
                        return;
                    }
                    
                    fetch(`/GitHub/ACCLATAN/HOMEPAGE/autocomplete.php?term=${encodeURIComponent(term)}`)
                        .then(response => response.json())
                        .then(data => {
                            suggestions.innerHTML = '';
                            if (data.length > 0) {
                                data.forEach(item => {
                                    const div = document.createElement('div');
                                    div.textContent = item;
                                    div.className = 'suggestion-item';
                                    div.addEventListener('click', function() {
                                        searchInput.value = item;
                                        suggestions.innerHTML = '';
                                    });
                                    suggestions.appendChild(div);
                                });
                            }
                        })
                        .catch(err => console.error('Autocomplete error:', err));
                });
                
                document.addEventListener('click', function(e) {
                    if (!searchInput.contains(e.target)) {
                        suggestions.innerHTML = '';
                    }
                });
            }
            
            
            // Operations Chart
            const opsData = <?php echo json_encode($operations_data); ?>;
            const opsCtx = document.getElementById('operationsChart');
            if (opsCtx) {
                const opsChart = new Chart(opsCtx, {
                    type: 'pie',
                    data: {
                        labels: Object.keys(opsData),
                        datasets: [{
                            data: Object.values(opsData),
                            backgroundColor: ['#f9c74f', '#4b9494ff', '#f94144'],
                            hoverBackgroundColor: ['#ffd166', '#a8dadc', '#ff6b6b'],
                            borderWidth: 2,
                            borderColor: '#fff',
                            hoverBorderWidth: 3,
                            hoverBorderColor: '#1a837eff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            animateRotate: true,
                            animateScale: true
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    font: { size: 12 }
                                },
                                onClick: function(e, legendItem, legend) {
                                    const index = legendItem.index;
                                    const chart = legend.chart;
                                    const meta = chart.getDatasetMeta(0);
                                    meta.data[index].hidden = !meta.data[index].hidden;
                                    chart.update();
                                }
                            },
                            tooltip: {
                                enabled: true,
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: { size: 14, weight: 'bold' },
                                bodyFont: { size: 13 },
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((value / total) * 100).toFixed(1);
                                        return label + ': ' + value + ' (' + percentage + '%)';
                                    }
                                }
                            },
                            datalabels: {
                                color: '#fff',
                                font: {
                                    weight: 'bold',
                                    size: 14
                                },
                                formatter: (value, context) => {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return value + '\n' + percentage + '%';
                                }
                            }
                        },
                        onClick: (event, activeElements) => {
                            if (activeElements.length > 0) {
                                const index = activeElements[0].index;
                                const label = opsChart.data.labels[index];
                                const value = opsChart.data.datasets[0].data[index];
                                console.log(`Clicked: ${label} - ${value}`);
                            }
                        },
                        onHover: (event, activeElements) => {
                            event.native.target.style.cursor = activeElements.length > 0 ? 'pointer' : 'default';
                        }
                    }
                });
            }
            
            // Category Chart
            const catData = <?php echo json_encode($category_data); ?>;
            const catCtx = document.getElementById('categoryChart');
            if (catCtx && catData.length > 0) {
                const catChart = new Chart(catCtx, {
                    type: 'pie',
                    data: {
                        labels: catData.map(c => c.label),
                        datasets: [{
                            data: catData.map(c => c.value),
                            backgroundColor: ['#f94144', '#f3722c', '#f8961e', '#f9c74f', '#3e898bff', '#43aa8b', '#577590', '#4d908e', '#f8ad9d', '#c9ada7'],
                            hoverBackgroundColor: ['#ff6b6b', '#ff8c42', '#ffb347', '#ffd166', '#a8dadc', '#52b788', '#6c8ebf', '#70a9a1', '#ffcdb2', '#ddbea9'],
                            borderWidth: 2,
                            borderColor: '#fff',
                            hoverBorderWidth: 3,
                            hoverBorderColor: '#007767ff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            animateRotate: true,
                            animateScale: true
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 8,
                                    font: { size: 10 },
                                    boxWidth: 12,
                                    boxHeight: 12,
                                    usePointStyle: false
                                },
                                display: true,
                                onClick: function(e, legendItem, legend) {
                                    const index = legendItem.index;
                                    const chart = legend.chart;
                                    const meta = chart.getDatasetMeta(0);
                                    meta.data[index].hidden = !meta.data[index].hidden;
                                    chart.update();
                                }
                            },
                            tooltip: {
                                enabled: true,
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: { size: 14, weight: 'bold' },
                                bodyFont: { size: 13 },
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((value / total) * 100).toFixed(1);
                                        return label + ': ' + value + ' books (' + percentage + '%)';
                                    }
                                }
                            },
                            datalabels: {
                                color: '#fff',
                                font: {
                                    weight: 'bold',
                                    size: 12
                                },
                                formatter: (value, context) => {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return percentage + '%';
                                }
                            }
                        },
                        layout: {
                            padding: {
                                bottom: 10
                            }
                        },
                        onClick: (event, activeElements) => {
                            if (activeElements.length > 0) {
                                const index = activeElements[0].index;
                                const label = catChart.data.labels[index];
                                const value = catChart.data.datasets[0].data[index];
                                console.log(`Clicked: ${label} - ${value} books`);
                            }
                        },
                        onHover: (event, activeElements) => {
                            event.native.target.style.cursor = activeElements.length > 0 ? 'pointer' : 'default';
                        }
                    }
                });
            }

            // KPI flash + canvas darken on new records
            try {
                const cards = document.querySelectorAll('.kpi-card[data-key][data-count]');
                const currentCounts = {};
                cards.forEach(card => {
                    const key = card.getAttribute('data-key');
                    const count = parseInt(card.getAttribute('data-count'), 10) || 0;
                    currentCounts[key] = count;
                });

                const lastRaw = localStorage.getItem('dashboard_last_counts');
                const lastCounts = lastRaw ? JSON.parse(lastRaw) : {};

                cards.forEach(card => {
                    const key = card.getAttribute('data-key');
                    const curr = currentCounts[key] || 0;
                    const prev = Number.isFinite(lastCounts[key]) ? lastCounts[key] : 0;
                    if (curr > prev) {
                        card.classList.add('kpi-flash');
                        setTimeout(() => card.classList.remove('kpi-flash'), 2200);
                        if (key === 'total_reco') {
                            const canvases = document.querySelectorAll('.charts-column canvas');
                            canvases.forEach(cv => cv.classList.add('canvas-darken'));
                            setTimeout(() => canvases.forEach(cv => cv.classList.remove('canvas-darken')), 5000);
                        }
                    }
                });

                // Persist latest counts when leaving the dashboard
                window.addEventListener('beforeunload', function() {
                    try {
                        localStorage.setItem('dashboard_last_counts', JSON.stringify(currentCounts));
                    } catch (_) {}
                });
            } catch (e) {
                console.error('KPI highlight error:', e);
            }
        });
    </script>
</body>
</html>