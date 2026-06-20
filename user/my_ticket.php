<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tickets</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Mobile card table */
        @media (max-width: 639px) {
            #myTicketsTable thead { display: none; }
            #myTicketsTable, #myTicketsTable tbody,
            #myTicketsTable tr, #myTicketsTable td { display: block; width: 100%; }
            #myTicketsTable tr {
                border: 1px solid #e5e7eb; border-radius: .75rem;
                margin-bottom: .75rem; padding: .85rem 1rem;
                background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.06);
            }
            #myTicketsTable td { border:none; padding: .25rem 0; display:flex; align-items:center; gap:.5rem; font-size:.85rem; }
            #myTicketsTable td::before {
                content: attr(data-label);
                font-weight: 700; font-size: .68rem; text-transform: uppercase;
                color: #6b7280; min-width: 70px; flex-shrink: 0;
            }
            #myTicketsTable td:last-child { padding-top:.5rem; margin-top:.25rem; border-top:1px solid #f3f4f6; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- NAVBAR -->
<nav class="bg-blue-600 text-white shadow-md sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-14 sm:h-16">
            <span class="font-bold text-base sm:text-lg">My Tickets</span>
            <div class="flex items-center gap-2">
                <a href="create_ticket.php"
                   class="hidden sm:inline-flex bg-white text-blue-600 hover:bg-blue-50 px-4 py-1.5 rounded-lg text-sm font-semibold transition">
                    + New Ticket
                </a>
                <a href="dashboard.php"
                   class="bg-white bg-opacity-20 hover:bg-opacity-30 px-3 py-1.5 rounded-lg text-sm font-semibold transition flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
    <!-- Mobile: New Ticket button -->
    <div class="sm:hidden mb-4">
        <a href="create_ticket.php"
           class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl text-sm font-semibold transition shadow-sm">
            + Create New Ticket
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow p-4 sm:p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Your Support Tickets</h2>

        <?php if ($result->num_rows === 0): ?>
            <div class="text-center py-12 text-gray-400">
                <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-sm font-medium">No tickets yet.</p>
                <a href="create_ticket.php" class="mt-2 inline-block text-blue-600 text-sm underline">Create your first ticket</a>
            </div>
        <?php else: ?>
        <div class="overflow-x-auto -mx-4 sm:mx-0 px-4 sm:px-0">
            <table id="myTicketsTable" class="w-full border-collapse">
                <thead class="hidden sm:table-header-group">
                    <tr class="bg-gray-100 text-gray-700 text-sm">
                        <th class="border border-gray-200 p-3 text-left font-semibold">ID</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Subject</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Status</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()):
                    if ($row['status'] == 'open')        $sc = 'bg-green-100 text-green-700';
                    elseif ($row['status'] == 'in_progress') $sc = 'bg-yellow-100 text-yellow-700';
                    else $sc = 'bg-blue-100 text-blue-700';
                    $statusLabel = ucfirst(str_replace('_',' ',$row['status']));
                ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors text-sm">
                    <td class="border border-gray-100 p-3 font-mono text-gray-500" data-label="ID">#<?= $row['id'] ?></td>
                    <td class="border border-gray-100 p-3 font-medium text-gray-800" data-label="Subject"><?= htmlspecialchars($row['subject']) ?></td>
                    <td class="border border-gray-100 p-3" data-label="Status">
                        <span class="px-2 py-1 rounded-full text-xs font-bold uppercase <?= $sc ?>"><?= $statusLabel ?></span>
                    </td>
                    <td class="border border-gray-100 p-3" data-label="Action">
                        <a href="view_ticket.php?id=<?= $row['id'] ?>"
                           class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-4 py-1.5 rounded-lg text-sm transition w-full sm:w-auto text-center">
                            View
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
