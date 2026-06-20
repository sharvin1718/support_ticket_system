<?php
session_start();
require "../config/db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: ../auth/login.php");
    exit;
}

$user_id=$_SESSION['user_id'];

$stmt=$conn->prepare(
    "SELECT role,name
    FROM users
    WHERE id=?"
);

$stmt->bind_param("i",$user_id);
$stmt->execute();

$user=$stmt->get_result()->fetch_assoc();

if(!$user || $user['role']!='admin'){
    die("Access denied");
}

/* COUNT */

$open=$conn->query(
    "SELECT COUNT(*) c
    FROM tickets
    WHERE status='open'"
)->fetch_assoc()['c'];

$progress=$conn->query(
    "SELECT COUNT(*) c
    FROM tickets
    WHERE status='in_progress'"
)->fetch_assoc()['c'];

$closed=$conn->query(
    "SELECT COUNT(*) c
    FROM tickets
    WHERE status='closed'"
)->fetch_assoc()['c'];

/* GET TICKETS WITH ASSIGNEE NAMES */
$result=$conn->query(
    "SELECT t.*, u.name AS assignee_name 
     FROM tickets t
     LEFT JOIN users u ON t.assigned_to = u.id
     ORDER BY t.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        /* Smooth transitions */
        * { box-sizing: border-box; }

        /* Mobile: turn table rows into cards */
        @media (max-width: 767px) {
            #tickets-table thead { display: none; }

            #tickets-table,
            #tickets-table tbody,
            #tickets-table .ticket-row,
            #tickets-table td { display: block; width: 100%; }

            #tickets-table .ticket-row {
                border: 1px solid #e5e7eb;
                border-radius: 0.75rem;
                margin-bottom: 0.75rem;
                padding: 0.85rem 1rem;
                background: #fff;
                box-shadow: 0 1px 4px rgba(0,0,0,0.07);
            }

            #tickets-table td {
                border: none;
                padding: 0.3rem 0;
                display: flex;
                align-items: center;
                gap: 0.5rem;
                font-size: 0.85rem;
            }

            #tickets-table td::before {
                content: attr(data-label);
                font-weight: 700;
                font-size: 0.68rem;
                text-transform: uppercase;
                color: #6b7280;
                min-width: 82px;
                flex-shrink: 0;
            }

            #tickets-table td:last-child {
                padding-top: 0.6rem;
                margin-top: 0.3rem;
                border-top: 1px solid #f3f4f6;
            }
        }

        /* Sidebar overlay for mobile */
        #mobileMenuOverlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 30;
        }
        #mobileMenuOverlay.active { display: block; }

        /* Animated toast */
        #notificationToast {
            transition: transform 0.3s ease, opacity 0.3s ease;
        }

        /* Modal scroll on small screens */
        #createTicketModal .modal-inner {
            max-height: 90vh;
            overflow-y: auto;
        }

        /* Card hover */
        .stat-card { transition: transform 0.15s ease, box-shadow 0.15s ease; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.12); }

        /* Active filter card */
        .status-filter-btn.active-filter {
            ring: 3px;
            outline: 3px solid rgba(255,255,255,0.7);
            outline-offset: -3px;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- ═══════════════════════════════════════════
     NOTIFICATION TOAST
════════════════════════════════════════════ -->
<div id="notificationToast" class="fixed bottom-4 right-4 bg-gray-900 text-white p-4 rounded-xl shadow-2xl border border-gray-700 flex flex-col gap-1 translate-y-20 opacity-0 max-w-xs sm:max-w-sm z-50 pointer-events-none w-[calc(100%-2rem)] sm:w-auto">
    <div class="flex justify-between items-center border-b border-gray-700 pb-1">
        <span class="text-xs font-bold text-green-400 uppercase tracking-wider">🔔 New Ticket Created</span>
    </div>
    <p class="text-sm font-semibold mt-1" id="toastSubject">Loading subject...</p>
    <p class="text-xs text-gray-400" id="toastCustomer">By Client</p>
</div>

<!-- ═══════════════════════════════════════════
     TOP NAVBAR
════════════════════════════════════════════ -->
<nav class="bg-black text-white shadow-lg sticky top-0 z-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            <!-- Left: Hamburger (mobile) + Title -->
            <div class="flex items-center gap-3">
                <button id="mobileMenuBtn" class="sm:hidden p-2 rounded-md hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-white transition" aria-label="Open menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div>
                    <h1 class="text-lg sm:text-2xl font-bold leading-tight">Admin Dashboard</h1>
                    <p class="text-xs text-gray-400 hidden sm:block">Welcome, <?= htmlspecialchars($user['name']) ?></p>
                </div>
            </div>

            <!-- Right: Desktop name + logout -->
            <div class="flex items-center gap-3">
                <span class="hidden sm:inline text-sm text-gray-300"><?= htmlspecialchars($user['name']) ?></span>
                <a href="../auth/logout.php"
                   class="bg-red-500 hover:bg-red-600 text-white text-sm px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg font-medium transition">
                    Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- ═══════════════════════════════════════════
     MOBILE SLIDE-DOWN MENU
════════════════════════════════════════════ -->
<div id="mobileMenuOverlay"></div>
<div id="mobileMenu" class="sm:hidden fixed top-16 left-0 right-0 bg-gray-900 text-white z-30 transform -translate-y-full opacity-0 transition-all duration-300 shadow-xl">
    <div class="px-5 py-4 border-b border-gray-700">
        <p class="text-sm text-gray-300">Signed in as <span class="font-semibold text-white"><?= htmlspecialchars($user['name']) ?></span></p>
    </div>
    <div class="px-5 py-3 space-y-2">
        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">Filter by Status</p>
        <button class="status-filter-btn mobile-menu-link w-full text-left px-3 py-2 rounded-lg hover:bg-gray-800 transition text-sm flex items-center gap-2" data-status="all">
            <span class="w-2 h-2 rounded-full bg-gray-400 inline-block"></span> All Tickets
        </button>
        <button class="status-filter-btn mobile-menu-link w-full text-left px-3 py-2 rounded-lg hover:bg-gray-800 transition text-sm flex items-center gap-2" data-status="open">
            <span class="w-2 h-2 rounded-full bg-green-400 inline-block"></span> Open
        </button>
        <button class="status-filter-btn mobile-menu-link w-full text-left px-3 py-2 rounded-lg hover:bg-gray-800 transition text-sm flex items-center gap-2" data-status="in_progress">
            <span class="w-2 h-2 rounded-full bg-yellow-400 inline-block"></span> In Progress
        </button>
        <button class="status-filter-btn mobile-menu-link w-full text-left px-3 py-2 rounded-lg hover:bg-gray-800 transition text-sm flex items-center gap-2" data-status="closed">
            <span class="w-2 h-2 rounded-full bg-blue-400 inline-block"></span> Closed
        </button>
    </div>
    <div class="px-5 py-3 border-t border-gray-700">
        <a href="../auth/logout.php" class="block w-full text-center bg-red-500 hover:bg-red-600 px-4 py-2 rounded-lg text-sm font-medium transition">
            Logout
        </a>
    </div>
</div>

<!-- ═══════════════════════════════════════════
     MAIN CONTENT
════════════════════════════════════════════ -->
<div id="dashboardArea" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">

    <!-- STAT CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="stat-card status-filter-btn bg-green-500 text-white p-5 sm:p-6 rounded-xl cursor-pointer shadow" data-status="open">
            <div class="text-4xl font-extrabold mb-1"><?= $open ?></div>
            <div class="text-sm font-semibold uppercase tracking-wide opacity-90">Open Tickets</div>
        </div>
        <div class="stat-card status-filter-btn bg-yellow-500 text-white p-5 sm:p-6 rounded-xl cursor-pointer shadow" data-status="in_progress">
            <div class="text-4xl font-extrabold mb-1"><?= $progress ?></div>
            <div class="text-sm font-semibold uppercase tracking-wide opacity-90">In Progress</div>
        </div>
        <div class="stat-card status-filter-btn bg-blue-500 text-white p-5 sm:p-6 rounded-xl cursor-pointer shadow" data-status="closed">
            <div class="text-4xl font-extrabold mb-1"><?= $closed ?></div>
            <div class="text-sm font-semibold uppercase tracking-wide opacity-90">Closed Tickets</div>
        </div>
    </div>

    <!-- TICKETS TABLE PANEL -->
    <div class="bg-white rounded-xl shadow p-4 sm:p-6">
        <!-- Panel header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <h2 id="table-title" class="text-xl sm:text-2xl font-bold text-gray-800">All Support Tickets</h2>
            <button id="openCreateModalBtn"
                    class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition shadow-sm">
                + Create &amp; Assign Ticket
            </button>
        </div>

        <!-- 
            SINGLE responsive container:
            • Mobile  (<768px) : each <tr> is rendered as a card via CSS
            • Desktop (≥768px) : normal table layout
        -->
        <div class="overflow-x-auto -mx-4 sm:mx-0 px-4 sm:px-0">
            <table id="tickets-table" class="w-full border-collapse">
                <thead class="hidden md:table-header-group">
                    <tr class="bg-gray-100 text-gray-700 text-sm">
                        <th class="border border-gray-200 p-3 text-left font-semibold">Ticket ID</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">User ID</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Subject</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Assigned To</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Status</th>
                        <th class="border border-gray-200 p-3 text-left font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody id="tickets-table-body">
                    <?php
                    $result->data_seek(0);
                    while($row = $result->fetch_assoc()){ 
                        $statusClass = $row['status'] === 'open'
                            ? 'bg-green-100 text-green-800'
                            : ($row['status'] === 'in_progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800');
                    ?>
                    <tr class="ticket-row hover:bg-gray-50 transition-colors text-sm" data-ticket-id="<?= $row['id'] ?>">
                        <td class="border border-gray-200 p-3 font-mono text-gray-600" data-label="Ticket ID">#<?= $row['id'] ?></td>
                        <td class="border border-gray-200 p-3 text-gray-600" data-label="User ID"><?= $row['user_id'] ?></td>
                        <td class="border border-gray-200 p-3 font-medium text-gray-800" data-label="Subject"><?= htmlspecialchars($row['subject']) ?></td>
                        <td class="border border-gray-200 p-3 text-gray-600" data-label="Assigned To">
                            <?= $row['assignee_name'] ? htmlspecialchars($row['assignee_name']) : '<span class="text-gray-400 italic">Unassigned</span>' ?>
                        </td>
                        <td class="border border-gray-200 p-3" data-label="Status">
                            <span class="px-2 py-1 rounded-full text-xs font-bold uppercase <?= $statusClass ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                        <td class="border border-gray-200 p-3" data-label="Action">
                            <button class="openBtn bg-blue-500 hover:bg-blue-600 active:bg-blue-700 text-white px-4 py-1.5 rounded-lg text-sm transition shadow-sm w-full md:w-auto" data-id="<?= $row['id'] ?>">
                                Open
                            </button>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <!-- Empty state (hidden by default, shown via JS when needed) -->
        <div id="emptyState" class="hidden text-center py-12 text-gray-400">
            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm font-medium">No tickets found for this filter.</p>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════
     CREATE TICKET MODAL
════════════════════════════════════════════ -->
<div id="createTicketModal" class="fixed inset-0 bg-black bg-opacity-60 z-50 flex items-end sm:items-center justify-center hidden opacity-0 transition-opacity duration-300 p-0 sm:p-4">
    <div class="modal-inner bg-white w-full sm:rounded-xl sm:max-w-lg shadow-2xl transform translate-y-8 sm:translate-y-0 sm:scale-95 transition-all duration-300 rounded-t-2xl sm:rounded-2xl">
        <!-- Modal header -->
        <div class="flex justify-between items-center border-b px-5 sm:px-6 py-4">
            <h3 class="text-lg font-bold text-gray-800">Create &amp; Assign New Ticket</h3>
            <button id="closeModalBtn" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition" aria-label="Close">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Modal body -->
        <div class="px-5 sm:px-6 py-5">
            <form id="adminCreateTicketForm" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Ticket Subject</label>
                    <input type="text" id="newSubject" required placeholder="e.g., Database Server Migration Issue"
                           class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Assign to Employee / Admin</label>
                    <select id="assigneeId" class="w-full border border-gray-300 rounded-lg p-3 text-sm bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition">
                        <option value="">— Leave Unassigned (Open) —</option>
                        <?php
                        $empQuery = $conn->query("SELECT id, name, role FROM users WHERE role = 'admin' OR role = 'employee' ORDER BY name ASC");
                        while($emp = $empQuery->fetch_assoc()) {
                            echo "<option value='{$emp['id']}'>{$emp['name']} (" . ucfirst($emp['role']) . ")</option>";
                        }
                        ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Task Description</label>
                    <textarea id="newMessage" rows="4" required placeholder="Describe the problem or work instructions..."
                              class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition resize-none"></textarea>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2">
                    <button type="button" id="cancelModalBtn"
                            class="w-full sm:w-auto bg-gray-100 hover:bg-gray-200 text-gray-700 px-5 py-2.5 rounded-lg text-sm font-medium transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition shadow-sm">
                        Create Ticket
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════
     JAVASCRIPT
════════════════════════════════════════════ -->
<script>
$(document).ready(function () {
    let currentFilterStatus = 'all';

    /* ── Mobile Menu ── */
    $("#mobileMenuBtn").click(function () {
        const menu = $("#mobileMenu");
        const isOpen = !menu.hasClass("-translate-y-full");
        if (isOpen) {
            menu.addClass("-translate-y-full opacity-0");
            $("#mobileMenuOverlay").removeClass("active");
        } else {
            menu.removeClass("-translate-y-full opacity-0");
            $("#mobileMenuOverlay").addClass("active");
        }
    });

    $("#mobileMenuOverlay").click(function () {
        $("#mobileMenu").addClass("-translate-y-full opacity-0");
        $(this).removeClass("active");
    });

    $(".mobile-menu-link").click(function () {
        $("#mobileMenu").addClass("-translate-y-full opacity-0");
        $("#mobileMenuOverlay").removeClass("active");
    });

    /* ── Refresh table (AJAX) ── */
    function refreshTicketTable(statusValue) {
        $.ajax({
            url: "fetch_filtered_tickets.php",
            type: "POST",
            data: { status: statusValue },
            success: function (htmlResponse) {
                $("#tickets-table-body").html(htmlResponse);
                updateMaxTicketId();
            }
        });
    }

    /* ── Open ticket view ── */
    $(document).on("click", ".openBtn", function () {
        const id = $(this).data("id");
        $("#dashboardArea").load("view_ticket.php?id=" + id);
    });

    /* ── Status filter (cards + mobile menu) ── */
    $(document).on("click", ".status-filter-btn", function (e) {
        e.preventDefault();
        currentFilterStatus = $(this).data("status");

        const titleMap = {
            all: "All Support Tickets",
            open: "Open Tickets",
            in_progress: "In Progress Tickets",
            closed: "Closed Tickets"
        };
        $("#table-title").text(titleMap[currentFilterStatus] || "Support Tickets");
        refreshTicketTable(currentFilterStatus);
    });

    /* ── Modal: Open ── */
    $("#openCreateModalBtn").click(function () {
        $("#createTicketModal").removeClass("hidden");
        setTimeout(function () {
            $("#createTicketModal").removeClass("opacity-0");
            $("#createTicketModal .modal-inner").removeClass("translate-y-8 scale-95");
        }, 20);
    });

    /* ── Modal: Close ── */
    function closeModal() {
        $("#createTicketModal").addClass("opacity-0");
        $("#createTicketModal .modal-inner").addClass("translate-y-8 sm:scale-95");
        setTimeout(function () {
            $("#createTicketModal").addClass("hidden");
            $("#adminCreateTicketForm")[0].reset();
        }, 300);
    }

    $("#closeModalBtn, #cancelModalBtn").click(closeModal);

    // Close on backdrop click
    $("#createTicketModal").click(function (e) {
        if ($(e.target).is("#createTicketModal")) closeModal();
    });

    // Close modal on Escape key
    $(document).keydown(function (e) {
        if (e.key === "Escape") closeModal();
    });

    /* ── Submit new ticket ── */
    $("#adminCreateTicketForm").submit(function (e) {
        e.preventDefault();
        const $btn = $(this).find('[type="submit"]');
        $btn.text("Saving…").prop("disabled", true);

        $.ajax({
            url: "create_internal_ticket.php",
            type: "POST",
            data: {
                subject: $("#newSubject").val(),
                assigned_to: $("#assigneeId").val(),
                message: $("#newMessage").val()
            },
            success: function (res) {
                if (res.trim() === "success") {
                    closeModal();
                    window.location.reload();
                } else {
                    alert("Error saving record: " + res);
                    $btn.text("Create Ticket").prop("disabled", false);
                }
            },
            error: function () {
                alert("Network error. Please try again.");
                $btn.text("Create Ticket").prop("disabled", false);
            }
        });
    });

    /* ── Real-time ticket alerts ── */
    let masterLastTicketId = 0;

    function updateMaxTicketId() {
        let foundIds = [];
        $("#tickets-table-body .ticket-row").each(function () {
            let id = parseInt($(this).data("ticket-id"));
            if (!isNaN(id)) foundIds.push(id);
        });
        if (foundIds.length > 0) masterLastTicketId = Math.max(...foundIds);
    }

    updateMaxTicketId();

    setInterval(function () {
        $.getJSON("check_new_activity.php", { last_id: masterLastTicketId }, function (data) {
            if (data && data.new_activity) {
                masterLastTicketId = data.id;

                $("#toastSubject").text(data.subject);
                $("#toastCustomer").text("Opened by: " + data.customer);

                $("#notificationToast")
                    .removeClass("translate-y-20 opacity-0 pointer-events-none")
                    .addClass("translate-y-0 opacity-100");

                refreshTicketTable(currentFilterStatus);

                setTimeout(function () {
                    $("#notificationToast")
                        .removeClass("translate-y-0 opacity-100")
                        .addClass("translate-y-20 opacity-0 pointer-events-none");
                }, 6000);
            }
        });
    }, 4000);
});
</script>

</body>
</html>
