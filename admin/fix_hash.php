<?php
require "../config/db.php";

$employees = [
    ['name' => 'Alex Rivera', 'email' => 'alex@company.com'],
    ['name' => 'Sarah Chen', 'email' => 'sarah@company.com'],
    ['name' => 'Michael Bond', 'email' => 'michael@company.com']
];

$pass = '123456';
$hash = password_hash($pass, PASSWORD_DEFAULT);

echo "The hash your server created is: " . $hash . "<br>";

foreach ($employees as $e) {
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'employee')");
    $stmt->bind_param("sss", $e['name'], $e['email'], $hash);
    if($stmt->execute()) {
        echo "Inserted " . $e['email'] . "<br>";
    }
}
?>