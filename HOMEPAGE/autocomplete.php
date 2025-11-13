<?php
header('Content-Type: application/json');

// Database connection
$mysqli = new mysqli('localhost', 'root', '', 'db.sql');
if ($mysqli->connect_error) {
    // In a real app, you'd log this error, not just die.
    // For this case, returning an empty array is safe.
    echo json_encode([]);
    exit();
}

$term = filter_input(INPUT_GET, 'term', FILTER_SANITIZE_STRING);
$suggestions = [];

if ($term && strlen($term) > 1) { // Only search if term is 2+ characters
    $search_like = "%" . $term . "%";
    
    $query = "SELECT DISTINCT book_title FROM iL_Books WHERE book_title LIKE ? ORDER BY book_title ASC LIMIT 10";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('s', $search_like);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $suggestions[] = $row['book_title'];
    }
    $stmt->close();
}

$mysqli->close();
echo json_encode($suggestions);
