<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-blue-50 to-gray-100 min-h-screen flex items-center justify-center px-4">

<div class="text-center max-w-md w-full">
    <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-2xl shadow-lg mb-6">
        <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
    </div>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-800 mb-2">Support System</h1>
    <p class="text-gray-500 mb-8 text-sm sm:text-base">Manage and resolve support tickets efficiently.</p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="auth/login.php"
           class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-xl font-semibold text-sm transition shadow-sm">
            Sign In
        </a>
        <a href="auth/register.php"
           class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 px-8 py-3 rounded-xl font-semibold text-sm transition shadow-sm">
            Create Account
        </a>
    </div>
</div>

</body>
</html>
