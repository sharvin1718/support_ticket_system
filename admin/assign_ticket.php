<?php
session_start();
require "../config/db.php";

if($_SESSION['role'] !== 'admin') die("Unauthorized");

$ticket_id = $_POST['ticket_id'];
$employee_id = $_POST['employee_id'];

// Assign and automatically move status to 'in_progress'
$stmt = $conn->prepare("UPDATE tickets SET assigned_to = ?, status = 'in_progress' WHERE id = ?");
$stmt->bind_param("ii", $employee_id, $ticket_id);

if($stmt->execute()){
    header("Location: view_ticket.php?id=$ticket_id&success=1");
} else {
    echo "Error updating assignment.";
}
?>
