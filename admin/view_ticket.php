<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$role      = $_SESSION['role'];
$ticket_id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT t.*, u.name FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$ticket = $stmt->get_result()->fetch_assoc();

if (!$ticket) die("Ticket not found");

$isClosed = $ticket['status'] === 'closed';
$sc       = $ticket['status'] === 'open' ? 'bg-green-500' : ($ticket['status'] === 'verified' ? 'bg-green-600' : 'bg-blue-500');
$backUrl  = ($role === 'employee') ? '../employee/dashboard.php' : 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?= $ticket_id ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        #chatBox { scroll-behavior: smooth; }
        .chat-bubble { word-break: break-word; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- NAVBAR -->
<nav class="<?= $role === 'employee' ? 'bg-slate-800' : 'bg-green-600' ?> text-white shadow-md sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-14 sm:h-16">
            <span class="font-bold text-sm sm:text-base">Ticket #<?= $ticket_id ?></span>
            <a href="<?= $backUrl ?>"
               class="bg-white bg-opacity-20 hover:bg-opacity-30 px-3 sm:px-4 py-1.5 rounded-lg text-sm font-semibold transition flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Dashboard
            </a>
        </div>
    </div>
</nav>

<div class="max-w-5xl mx-auto px-4 sm:px-6 py-5 space-y-4">

    <!-- Ticket Info -->
    <div class="bg-white rounded-2xl shadow p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <h2 class="text-lg sm:text-xl font-bold text-gray-800 flex-1 min-w-0">
                <?= htmlspecialchars($ticket['subject']) ?>
            </h2>
            <span class="px-3 py-1 rounded-full text-white text-xs font-bold uppercase <?= $sc ?> flex-shrink-0">
                <?= ucfirst(str_replace('_',' ',$ticket['status'])) ?>
            </span>
        </div>
        <p class="text-gray-600 text-sm leading-relaxed mb-3"><?= nl2br(htmlspecialchars($ticket['message'])) ?></p>
        <p class="text-xs text-gray-500"><span class="font-semibold">Client:</span> <?= htmlspecialchars($ticket['name']) ?></p>

        <?php if ($role == 'admin'): ?>
            <?php if ($ticket['status'] == 'verified'): ?>
                <div class="mt-4 p-4 bg-green-50 border-l-4 border-green-500 rounded-xl">
                    <p class="font-bold text-green-800 text-sm mb-2">Final Review Needed</p>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="changeStatus('closed')"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition">
                            Finalize &amp; Close
                        </button>
                        <button onclick="changeStatus('in_progress')"
                                class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm transition">
                            Reject / Reopen
                        </button>
                    </div>
                </div>
            <?php elseif ($ticket['status'] == 'closed'): ?>
                <div class="mt-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded-xl">
                    <p class="font-bold text-blue-800 text-sm mb-1">Ticket is Closed</p>
                    <p class="text-xs text-blue-700 mb-2">Need to address a new issue? You can re-open this ticket.</p>
                    <button onclick="reopenTicket()"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition">
                        Re-open Ticket
                    </button>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Assign Employee (admin only) -->
    <?php if ($role == 'admin'): ?>
    <div class="bg-white rounded-2xl shadow border p-5 sm:p-6">
        <h3 class="font-bold text-gray-800 mb-3 text-sm sm:text-base">Assign Task to Employee</h3>
        <form action="assign_ticket.php" method="POST"
              class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="ticket_id" value="<?= $ticket_id ?>">
            <select name="employee_id"
                    class="flex-1 border border-gray-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition <?= $isClosed ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= $isClosed ? 'disabled' : '' ?>>
                <option value="">-- Select an Employee --</option>
                <?php
                $emps = $conn->query("SELECT id, name FROM users WHERE role = 'employee'");
                while ($emp = $emps->fetch_assoc()): ?>
                    <option value="<?= $emp['id'] ?>" <?= $ticket['assigned_to'] == $emp['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit"
                    class="w-full sm:w-auto bg-gray-900 hover:bg-gray-700 text-white px-6 py-3 rounded-xl text-sm font-semibold transition <?= $isClosed ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= $isClosed ? 'disabled' : '' ?>>
                Assign
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Conversation -->
    <div class="bg-white rounded-2xl shadow flex flex-col" style="min-height:420px">
        <div class="px-5 py-3 border-b">
            <h3 class="font-bold text-gray-800 text-sm">Conversation</h3>
        </div>

        <div id="chatBox" class="flex-1 overflow-y-auto p-4 bg-gray-50" style="height:350px; max-height:50vh;"></div>

        <div class="border-t p-4">
            <?php if (!$isClosed): ?>
                <div id="controlsArea" class="space-y-3">
                    <?php if ($role == 'employee'): ?>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-1.5">Update Task Status</label>
                        <select id="statusSelect"
                                class="w-full border border-gray-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition">
                            <option value="in_progress" <?= $ticket['status']=='in_progress'?'selected':'' ?>>In Progress</option>
                            <option value="verified"    <?= $ticket['status']=='verified'?'selected':'' ?>>Mark as Verified</option>
                        </select>
                        <button id="updateStatusBtn"
                                class="w-full mt-2 bg-green-600 hover:bg-green-700 text-white py-2.5 rounded-xl text-sm font-semibold transition">
                            Submit for Final Review
                        </button>
                    </div>
                    <?php endif; ?>

                    <div class="flex flex-col sm:flex-row gap-2">
                        <input id="message" type="text" placeholder="Write a reply…"
                               class="flex-1 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition">
                        <div class="flex gap-2">
                            <button id="sendBtn"
                                    class="flex-1 sm:flex-none bg-gray-900 hover:bg-gray-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition">
                                Reply
                            </button>
                            <?php if ($role == 'admin'): ?>
                                <button id="closeTicket"
                                        class="flex-1 sm:flex-none bg-red-500 hover:bg-red-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition">
                                    Close
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-gray-100 text-center p-3 text-gray-500 font-semibold rounded-xl text-sm">
                    This ticket is closed. No further messages allowed.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
let ticket_id = <?= $ticket_id ?>;

function loadMessages() {
    $("#chatBox").load("../ajax/load_msg.php?ticket_id=" + ticket_id, function() {
        $("#chatBox").scrollTop($("#chatBox")[0].scrollHeight);
    });
}
loadMessages();
setInterval(loadMessages, 3000);

$("#sendBtn").click(function() {
    $.post("../ajax/send_msg.php", { ticket_id: ticket_id, message: $("#message").val() }, function() {
        $("#message").val(""); loadMessages();
    });
});

$("#message").keypress(function(e) {
    if (e.which === 13) { $("#sendBtn").click(); return false; }
});

$("#updateStatusBtn").click(function() {
    $.post("update_ticket.php", { ticket_id: ticket_id, status: $("#statusSelect").val() }, function(res) {
        if (res.trim() === "success") location.reload();
    });
});

function changeStatus(s) {
    $.post("update_status.php", { ticket_id: ticket_id, status: s }, function() { location.reload(); });
}

function reopenTicket() {
    if (confirm("Re-open this ticket for further work?")) changeStatus('in_progress');
}

$("#closeTicket").click(function() {
    if (confirm("Directly close this ticket?")) changeStatus("closed");
});
</script>
</body>
</html>
