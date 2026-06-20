<?php
session_start();
require "../config/db.php";

$ticket_id = $_GET['ticket_id'] ?? 0;

$stmt = $conn->prepare("
    SELECT m.message, m.sender_id, u.name, u.role
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.ticket_id = ?
    ORDER BY m.id ASC
");
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<div class="text-center text-gray-400 text-sm py-8">No messages yet. Start the conversation.</div>';
    exit;
}

while ($row = $result->fetch_assoc()) {
    $isMe = $row['sender_id'] == $_SESSION['user_id'];
    $align  = $isMe ? 'items-end'  : 'items-start';
    $bubble = $isMe ? 'bg-blue-600 text-white rounded-br-none' : 'bg-white text-gray-800 border border-gray-200 rounded-bl-none';
    $name   = htmlspecialchars($row['name']);
    $msg    = nl2br(htmlspecialchars($row['message']));
    $role   = ucfirst($row['role']);

    echo "
    <div class='flex flex-col {$align} mb-3'>
        <p class='text-xs text-gray-400 mb-1 px-1'>{$name} &bull; {$role}</p>
        <div class='chat-bubble max-w-[80%] sm:max-w-[70%] px-4 py-2.5 rounded-2xl text-sm {$bubble}'>
            {$msg}
        </div>
    </div>";
}
