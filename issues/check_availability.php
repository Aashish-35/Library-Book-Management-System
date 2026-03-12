<?php
session_start();

if (!isset($_SESSION["username"])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

include("../config/db_config.php");

if (isset($_GET['book_id'])) {
    $book_id = intval($_GET['book_id']);
    
    $query = "
        SELECT b.total_copies,
               COUNT(i.issue_id) as issued_copies
        FROM book b
        LEFT JOIN issue i ON b.book_id = i.book_id AND i.return_date IS NULL
        WHERE b.book_id = ?
        GROUP BY b.book_id
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result) {
        $total = $result['total_copies'];
        $issued = $result['issued_copies'];
        $available = $total - $issued;
        
        header('Content-Type: application/json');
        echo json_encode([
            'total' => $total,
            'issued' => $issued,
            'available' => $available
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Book not found']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No book ID provided']);
}
?>