<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employee') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id  = $_SESSION['user_id'];

$userStmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

$progressStmt = $conn->prepare("SELECT COUNT(*) c FROM tickets WHERE assigned_to = ? AND status IN ('in_progress', 'pending_closure')");
$progressStmt->bind_param("i", $user_id);
$progressStmt->execute();
$progress = $progressStmt->get_result()->fetch_assoc()['c'];

$closedStmt = $conn->prepare("SELECT COUNT(*) c FROM tickets WHERE assigned_to = ? AND status = 'closed'");
$closedStmt->bind_param("i", $user_id);
$closedStmt->execute();
$closed = $closedStmt->get_result()->fetch_assoc()['c'];

$stmt = $conn->prepare("SELECT * FROM tickets WHERE assigned_to = ? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Workspace</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        @media (max-width: 639px) {
            #taskTable thead { display: none; }
            #taskTable, #taskTable tbody,
            #taskTable tr, #taskTable td { display: block; width: 100%; }
            #taskTable tr {
                border: 1px solid #e5e7eb; border-radius: .75rem;
                margin-bottom: .75rem; padding: .85rem 1rem;
                background:#fff; box-shadow:0 1px 4px rgba(0,0,0,.06);
            }
            #taskTable td { border:none; padding:.25rem 0; display:flex; align-items:center; gap:.5rem; font-size:.85rem; }
            #taskTable td::before {
                content: attr(data-label);
                font-weight:700; font-size:.68rem; text-transform:uppercase;
                color:#6b7280; min-width:70px; flex-shrink:0;
            }
            #taskTable td:last-child { padding-top:.5rem; margin-top:.25rem; border-top:1px solid #f3f4f6; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">

<!-- NAVBAR -->
<nav class="bg-slate-800 text-white shadow-md sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-14 sm:h-16">
            <div>
                <h1 class="font-bold text-base sm:text-lg leading-tight">Employee Portal</h1>
                <p class="text-xs text-slate-400 hidden sm:block">
                    Logged in as <span class="text-amber-400 font-semibold"><?= htmlspecialchars($user['name']) ?></span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="sm:hidden text-xs text-amber-400 font-semibold"><?= htmlspecialchars($user['name']) ?></span>
                <a href="../auth/logout.php"
                   class="bg-red-600 hover:bg-red-700 text-white px-3 sm:px-4 py-1.5 rounded-lg text-sm font-semibold transition">
                    Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<div id="workspaceArea" class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-yellow-500 text-white p-4 sm:p-5 rounded-xl shadow-sm">
            <div class="text-3xl sm:text-4xl font-extrabold mb-1"><?= $progress ?></div>
            <div class="text-xs sm:text-sm font-semibold uppercase tracking-wide opacity-90">Active Tasks</div>
        </div>
        <div class="bg-blue-600 text-white p-4 sm:p-5 rounded-xl shadow-sm">
            <div class="text-3xl sm:text-4xl font-extrabold mb-1"><?= $closed ?></div>
            <div class="text-xs sm:text-sm font-semibold uppercase tracking-wide opacity-90">Completed</div>
        </div>
    </div>

    <!-- Task Queue -->
    <div class="bg-white rounded-xl shadow border p-4 sm:p-6">
        <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-4">Assigned Task Queue</h2>

        <div class="overflow-x-auto -mx-4 sm:mx-0 px-4 sm:px-0">
            <table id="taskTable" class="w-full border-collapse">
                <thead class="hidden sm:table-header-group">
                    <tr class="bg-gray-100 text-gray-700 text-sm">
                        <th class="border border-gray-200 p-3 text-left font-semibold">Task ID</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Subject</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Status</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result->num_rows === 0): ?>
                    <tr><td colspan="4" class="p-8 text-center text-gray-400 italic text-sm">No tasks assigned to you yet!</td></tr>
                <?php else:
                    while ($row = $result->fetch_assoc()):
                        $statusColor = ($row['status'] === 'closed')
                            ? 'bg-blue-100 text-blue-800'
                            : (($row['status'] === 'pending_closure') ? 'bg-yellow-600 text-white' : 'bg-yellow-100 text-yellow-800');
                ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50 text-sm transition-colors">
                    <td class="border border-gray-100 p-3 font-mono text-gray-500" data-label="Task ID">#<?= $row['id'] ?></td>
                    <td class="border border-gray-100 p-3 font-medium text-gray-800" data-label="Subject"><?= htmlspecialchars($row['subject']) ?></td>
                    <td class="border border-gray-100 p-3" data-label="Status">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase <?= $statusColor ?>">
                            <?= htmlspecialchars(str_replace('_', ' ', $row['status'])) ?>
                        </span>
                    </td>
                    <td class="border border-gray-100 p-3" data-label="Action">
                        <button class="openTaskBtn bg-slate-700 hover:bg-slate-800 text-white text-xs px-4 py-2 rounded-lg transition font-medium w-full sm:w-auto"
                                data-id="<?= $row['id'] ?>">
                            View &amp; Update
                        </button>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).on("click", ".openTaskBtn", function() {
    let id = $(this).data("id");
    $("#workspaceArea").load("../admin/view_ticket.php?id=" + id);
});
</script>
</body>
</html>
