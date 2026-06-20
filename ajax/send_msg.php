<?php
session_start();
require "../config/db.php";

// 1. Basic Security & Data Validation
if(!isset($_SESSION['user_id'])) {
    exit("unauthorized");
}

$ticket_id = $_POST['ticket_id'] ?? 0;
$message = trim($_POST['message'] ?? '');

if(!$ticket_id || empty($message)) {
    exit("invalid_data");
}

$user_id = $_SESSION['user_id'];

// 2. Security Check: Block messages on closed tickets
$stmt = $conn->prepare("SELECT status FROM tickets WHERE id = ?");
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$ticket = $stmt->get_result()->fetch_assoc();

if(!$ticket) {
    exit("not_found");
}

if($ticket['status'] === "closed") {
    exit("ticket_closed"); // Prevents message injection on closed tickets
}

// 3. Save the new message
$stmt = $conn->prepare("INSERT INTO messages (ticket_id, sender_id, message) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $ticket_id, $user_id, $message);

if($stmt->execute()) {

    // 4. Update status: Only Admin triggers 'in_progress' when replying
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if($user && $user['role'] === "admin") {
        // If an admin replies to a ticket, move it to 'in_progress'
        $updateStmt = $conn->prepare("UPDATE tickets SET status = 'in_progress' WHERE id = ?");
        $updateStmt->bind_param("i", $ticket_id);
        $updateStmt->execute();
    }

    echo "success";
} else {
    echo "error_saving";
}
?>