<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$ticket_id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT * FROM tickets WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $ticket_id, $user_id);
$stmt->execute();
$ticket = $stmt->get_result()->fetch_assoc();

if (!$ticket) die("Ticket not found");

$isClosed = $ticket['status'] === 'closed';
$statusColors = ['open'=>'bg-green-500','in_progress'=>'bg-yellow-500','verified'=>'bg-green-600','closed'=>'bg-blue-500'];
$sc = $statusColors[$ticket['status']] ?? 'bg-gray-500';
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
<nav class="bg-blue-600 text-white shadow-md sticky top-0 z-20">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-14 sm:h-16">
            <span class="font-bold text-sm sm:text-base">Ticket #<?= $ticket_id ?></span>
            <a href="my_ticket.php"
               class="bg-white text-blue-600 hover:bg-blue-50 px-3 sm:px-4 py-1.5 rounded-lg text-sm font-semibold transition flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Back
            </a>
        </div>
    </div>
</nav>

<div class="max-w-4xl mx-auto px-4 sm:px-6 py-5 space-y-4">

    <!-- Ticket Info Card -->
    <div class="bg-white rounded-2xl shadow p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <h2 class="text-lg sm:text-xl font-bold text-gray-800 flex-1 min-w-0">
                <?= htmlspecialchars($ticket['subject']) ?>
            </h2>
            <span id="statusBadge" class="px-3 py-1 rounded-full text-white text-xs font-bold uppercase <?= $sc ?> flex-shrink-0">
                <?= ucfirst(str_replace('_',' ',$ticket['status'])) ?>
            </span>
        </div>
        <p class="text-gray-600 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($ticket['message'])) ?></p>
    </div>

    <!-- Conversation -->
    <div class="bg-white rounded-2xl shadow flex flex-col" style="min-height:400px">
        <div class="px-5 py-3 border-b">
            <h3 class="font-bold text-gray-800 text-sm">Conversation</h3>
        </div>

        <div id="chatBox" class="flex-1 overflow-y-auto p-4 bg-gray-50 space-y-3" style="height:350px; max-height:50vh;"></div>

        <div class="border-t p-4">
            <?php if ($isClosed): ?>
                <div class="bg-gray-100 text-center p-3 text-gray-500 text-sm font-semibold rounded-xl">
                    This ticket is closed. No further messages allowed.
                </div>
            <?php else: ?>
                <div id="chatInputArea" class="flex gap-2">
                    <input type="text" id="message" placeholder="Type a message…"
                           class="flex-1 min-w-0 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
                    <button id="sendBtn"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 sm:px-6 py-2.5 rounded-xl text-sm font-semibold transition flex-shrink-0">
                        Send
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
let ticket_id = <?= $ticket_id ?>;
let isClosed  = <?= $isClosed ? 'true' : 'false' ?>;

function loadMessages() {
    $("#chatBox").load("../ajax/load_msg.php?ticket_id=" + ticket_id, function() {
        $("#chatBox").scrollTop($("#chatBox")[0].scrollHeight);
    });
}

loadMessages();

let chatInterval = setInterval(function() {
    if (!isClosed) loadMessages();
}, 2000);

$("#sendBtn").click(function() {
    if (isClosed) return;
    let msg = $("#message").val().trim();
    if (!msg) return;

    $.post("../ajax/send_msg.php", { ticket_id: ticket_id, message: msg }, function(res) {
        if (res.trim() === "closed") { handleLockdown(); return; }
        $("#message").val("");
        loadMessages();
    });
});

$("#message").keypress(function(e) {
    if (e.which === 13) { $("#sendBtn").click(); return false; }
});

function handleLockdown() {
    isClosed = true;
    clearInterval(chatInterval);
    $("#statusBadge").removeClass("bg-green-500 bg-yellow-500").addClass("bg-blue-500").text("Closed");
    $("#message").val("");
    $("#chatInputArea").html('<div class="bg-gray-100 text-center p-3 text-gray-500 text-sm font-semibold rounded-xl">This ticket is now closed.</div>');
}
</script>
</body>
</html>
