<?php
session_start();
// Points up one directory out of 'ajax/', then into 'config/'
require "../config/db.php"; 

if(!isset($_SESSION['user_id'])){
    exit("Unauthorized");
}

$user_id = $_SESSION['user_id'];

// Confirm user identity is admin
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if(!$user || $user['role'] != 'admin'){
    exit("Access denied");
}

$status = $_POST['status'] ?? 'all';

// Build conditional MySQLi queries
if ($status === 'all') {
    $stmt = $conn->prepare("SELECT * FROM tickets ORDER BY id DESC");
} else {
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE status = ? ORDER BY id DESC");
    $stmt->bind_param("s", $status);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<tr><td colspan="5" class="text-center p-4 text-gray-500">No tickets found in this category.</td></tr>';
    exit;
}

while($row = $result->fetch_assoc()){ ?>
    <tr class="hover:bg-gray-50 transition-colors">
        <td class="border p-3">#<?= $row['id'] ?></td>
        <td class="border p-3"><?= $row['user_id'] ?></td>
        <td class="border p-3"><?= htmlspecialchars($row['subject']) ?></td>
        <td class="border p-3">
            <span class="px-2 py-1 rounded text-xs font-semibold uppercase 
                <?= $row['status'] === 'open' ? 'bg-green-100 text-green-800' : ($row['status'] === 'in_progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') ?>">
                <?= htmlspecialchars($row['status']) ?>
            </span>
        </td>
        <td class="border p-3">
            <button class="openBtn bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded transition shadow-sm" data-id="<?= $row['id'] ?>">
                Open
            </button>
        </td>
    </tr>
<?php } ?>