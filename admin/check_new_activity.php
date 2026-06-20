'
]/<?php
session_start();
require "../config/db.php";


header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    exit(json_encode(['new_activity' => false, 'error' => 'Unauthorized']));
}

$last_ticket_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;

if ($last_ticket_id > 0) {
 
    $stmt = $conn->prepare("
        SELECT t.id, t.subject, u.name 
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.id > ? 
        ORDER BY t.id DESC LIMIT 1
    ");
    
    if ($stmt) {
        $stmt->bind_param("i", $last_ticket_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $new_ticket = $result->fetch_assoc();

        if ($new_ticket) {
            echo json_encode([
                'new_activity' => true,
                'id' => intval($new_ticket['id']),
                'subject' => htmlspecialchars($new_ticket['subject']),
                'customer' => htmlspecialchars($new_ticket['name'])
            ]);
            exit;
        }
    } else {
        echo json_encode(['new_activity' => false, 'error' => 'Database query preparation failed']);
        exit;
    }
}

echo json_encode(['new_activity' => false]);