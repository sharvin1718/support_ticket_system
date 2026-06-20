<?php
session_start();
require "../config/db.php";

// 1. Security Check
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employee'){
    exit("Unauthorized");
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $ticket_id = $_POST['ticket_id'];
    $requested_status = $_POST['status'];

    /* WORKFLOW LOGIC:
       The employee is restricted: 
       - They can only set a status to 'in_progress' or 'verified'.
       - They are forbidden from setting a status to 'closed'.
    */
    
    $final_status = ($requested_status === 'verified') ? 'verified' : 'in_progress';

    // Update the database
    $stmt = $conn->prepare("UPDATE tickets SET status = ? WHERE id = ? AND assigned_to = ?");
    $stmt->bind_param("sii", $final_status, $ticket_id, $_SESSION['user_id']);
    
    if($stmt->execute()){
        echo "success";
    } else {
        echo "Error updating status.";
    }
}
?>