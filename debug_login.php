<?php
require "config/db.php";

$email = 'alex@company.com';
$password = '123456';

$stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "User found!<br>";
    echo "Stored Hash: " . $user['password'] . "<br>";
    
    if (password_verify($password, $user['password'])) {
        echo "<h1 style='color:green;'>SUCCESS: Password Verified!</h1>";
    } else {
        echo "<h1 style='color:red;'>FAILURE: Password does not match the hash.</h1>";
    }
} else {
    echo "User not found. Check your SQL/Database connection.";
}
?>