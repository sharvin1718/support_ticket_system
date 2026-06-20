<?php
session_start();
require "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$name = htmlspecialchars($_SESSION['name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Support System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        #mobileMenuOverlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:30; }
        #mobileMenuOverlay.active { display:block; }
        #mobileNav { transition: transform .3s ease, opacity .3s ease; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- NAVBAR -->
<nav class="bg-blue-600 text-white shadow-md sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center gap-3">
                <button id="mobileMenuBtn" class="sm:hidden p-2 rounded-lg hover:bg-blue-700 transition" aria-label="Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <span class="font-bold text-lg">Support Portal</span>
            </div>
            <div class="hidden sm:flex items-center gap-2">
                <a href="create_ticket.php" class="bg-white text-blue-600 hover:bg-blue-50 px-4 py-1.5 rounded-lg text-sm font-semibold transition">New Ticket</a>
                <a href="my_ticket.php"     class="bg-white text-blue-600 hover:bg-blue-50 px-4 py-1.5 rounded-lg text-sm font-semibold transition">My Tickets</a>
                <a href="../auth/logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-1.5 rounded-lg text-sm font-semibold transition">Logout</a>
            </div>
            <span class="sm:hidden text-sm font-medium opacity-80"><?= $name ?></span>
        </div>
    </div>
</nav>

<!-- Mobile menu overlay + drawer -->
<div id="mobileMenuOverlay"></div>
<div id="mobileNav" class="sm:hidden fixed top-16 left-0 right-0 bg-blue-700 text-white z-30 shadow-xl -translate-y-full opacity-0">
    <div class="px-5 py-4 border-b border-blue-600">
        <p class="text-sm text-blue-200">Signed in as <span class="font-semibold text-white"><?= $name ?></span></p>
    </div>
    <div class="px-5 py-3 space-y-1">
        <a href="create_ticket.php"  class="block px-3 py-2.5 rounded-lg hover:bg-blue-600 transition text-sm font-medium">🎫 New Ticket</a>
        <a href="my_ticket.php"      class="block px-3 py-2.5 rounded-lg hover:bg-blue-600 transition text-sm font-medium">📋 My Tickets</a>
        <a href="../auth/logout.php" class="block px-3 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 transition text-sm font-medium mt-2">Logout</a>
    </div>
</div>

<!-- MAIN -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
    <div class="bg-white rounded-2xl shadow p-6 sm:p-8 mb-6">
        <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Welcome back, <?= $name ?> 👋</h2>
        <p class="text-gray-500 mt-2 text-sm sm:text-base">Manage your support tickets from here.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <a href="create_ticket.php"
           class="bg-white rounded-2xl shadow hover:shadow-lg p-6 flex items-start gap-4 transition group">
            <div class="bg-blue-100 text-blue-600 rounded-xl p-3 group-hover:bg-blue-600 group-hover:text-white transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-800">Create Ticket</h3>
                <p class="text-sm text-gray-500 mt-1">Raise a new support request</p>
            </div>
        </a>

        <a href="my_ticket.php"
           class="bg-white rounded-2xl shadow hover:shadow-lg p-6 flex items-start gap-4 transition group">
            <div class="bg-green-100 text-green-600 rounded-xl p-3 group-hover:bg-green-600 group-hover:text-white transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-800">My Tickets</h3>
                <p class="text-sm text-gray-500 mt-1">View all your support tickets</p>
            </div>
        </a>
    </div>
</div>

<script>
const btn = document.getElementById('mobileMenuBtn');
const nav = document.getElementById('mobileNav');
const overlay = document.getElementById('mobileMenuOverlay');

function openMenu()  { nav.classList.remove('-translate-y-full','opacity-0'); overlay.classList.add('active'); }
function closeMenu() { nav.classList.add('-translate-y-full','opacity-0');    overlay.classList.remove('active'); }

btn.addEventListener('click', () => nav.classList.contains('-translate-y-full') ? openMenu() : closeMenu());
overlay.addEventListener('click', closeMenu);
</script>
</body>
</html>
