<?php
session_start();
require "../config/db.php";

// 1. Security Check: Only allow logged-in admins
if(!isset($_SESSION['user_id'])){
    exit("Unauthorized");
}

$creator_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $creator_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if(!$user || $user['role'] !== 'admin'){
    exit("Access denied");
}

// 2. Validate and clean incoming POST data
$subject = trim($_POST['subject'] ?? '');
$assigned_to = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
$message = trim($_POST['message'] ?? '');

if($subject === '' || $message === '') {
    exit("Missing required data parameters");
}

// Automatically elevate status to 'in_progress' if an assignee is specified
$status = ($assigned_to !== null) ? 'in_progress' : 'open';

// 3. Start a transaction to ensure both the ticket and initial message save correctly
$conn->begin_transaction();

try {
    // Insert the ticket structure row
    $stmt = $conn->prepare("INSERT INTO tickets (user_id, assigned_to, subject, message, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $creator_id, $assigned_to, $subject, $message, $status);
    $stmt->execute();
    
    // Get the newly generated Ticket ID
    $ticket_id = $conn->insert_id;

    // Log the initial detail message into your conversations/messages table
    $msgStmt = $conn->prepare("INSERT INTO messages (ticket_id, sender_id, message) VALUES (?, ?, ?)");
    $msgStmt->bind_param("iis", $ticket_id, $creator_id, $message);
    $msgStmt->execute();

    // Commit the changes if both queries pass perfectly
    $conn->commit();
    echo "success";

} catch (Exception $e) {
    // Rollback the database if anything goes wrong to prevent partial data corruption
    $conn->rollback();
    echo "error";
}