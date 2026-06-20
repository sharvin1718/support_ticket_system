<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id'])) exit("Unauthorized");

$status = $_POST['status'] ?? 'all';

if ($status === 'all') {
    $stmt = $conn->prepare("SELECT t.*, u.name AS assignee_name FROM tickets t LEFT JOIN users u ON t.assigned_to = u.id ORDER BY t.id DESC");
} else {
    $stmt = $conn->prepare("SELECT t.*, u.name AS assignee_name FROM tickets t LEFT JOIN users u ON t.assigned_to = u.id WHERE t.status = ? ORDER BY t.id DESC");
    $stmt->bind_param("s", $status);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<tr><td colspan='6' class='p-6 text-center text-gray-400 italic text-sm'>No tickets match this filter.</td></tr>";
    exit;
}

while ($row = $result->fetch_assoc()) {
    $sc = 'bg-gray-100 text-gray-800';
    if ($row['status'] === 'open')        $sc = 'bg-green-100 text-green-800';
    elseif ($row['status'] === 'in_progress') $sc = 'bg-yellow-100 text-yellow-800';
    elseif ($row['status'] === 'closed')  $sc = 'bg-blue-100 text-blue-800';

    $assignee = $row['assignee_name']
        ? htmlspecialchars($row['assignee_name'])
        : '<span class="text-gray-400 italic">Unassigned</span>';

    $subject = htmlspecialchars($row['subject']);
    $statusLabel = htmlspecialchars($row['status']);

    echo "
    <tr class='ticket-row hover:bg-gray-50 transition-colors text-sm' data-ticket-id='{$row['id']}'>
        <td class='border border-gray-100 p-3 font-mono text-gray-500' data-label='Ticket ID'>#{$row['id']}</td>
        <td class='border border-gray-100 p-3 text-gray-600' data-label='User ID'>{$row['user_id']}</td>
        <td class='border border-gray-100 p-3 font-medium text-gray-800' data-label='Subject'>{$subject}</td>
        <td class='border border-gray-100 p-3 text-gray-600' data-label='Assigned To'>{$assignee}</td>
        <td class='border border-gray-100 p-3' data-label='Status'>
            <span class='px-2 py-1 rounded-full text-xs font-bold uppercase {$sc}'>{$statusLabel}</span>
        </td>
        <td class='border border-gray-100 p-3' data-label='Action'>
            <button class='openBtn bg-blue-500 hover:bg-blue-600 text-white px-4 py-1.5 rounded-lg text-sm transition w-full md:w-auto' data-id='{$row['id']}'>
                Open
            </button>
        </td>
    </tr>";
}
