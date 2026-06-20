<?php
session_start();
require "../config/db.php";

if(!isset($_SESSION['user_id'])){
    exit("Unauthorized");
}

$creator_id = $_SESSION['user_id'];

// 1. Verify Caller is Admin
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $creator_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if(!$user || $user['role'] !== 'admin'){
    exit("Access denied");
}

// 2. Grab and Clean POST Data
$subject = trim($_POST['subject'] ?? '');
$assigned_to = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
$message = trim($_POST['message'] ?? '');

if($subject === '' || $message === '') {
    exit("Missing required data parameters");
}

// Set standard initial status based on whether an assignee was provided immediately
$status = ($assigned_to !== null) ? 'in_progress' : 'open';

// 3. Insert into tickets table
$stmt = $conn->prepare("INSERT INTO tickets (user_id, assigned_to, subject, message, status) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iisss", $creator_id, $assigned_to, $subject, $message, $status);

if($stmt->execute()) {
    echo "success";
} else {
    echo "Database Insertion Error";
}