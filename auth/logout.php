<?php
session_start();
// Destroy session data
$_SESSION = array();
session_destroy();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Logging Out...</title>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">

    <div class="bg-white p-8 rounded-xl shadow-lg text-center">
        <h2 class="text-2xl font-bold text-gray-700">Logging out...</h2>
        <p class="text-gray-500 mt-2">Please wait while we secure your session.</p>
        
        <div class="mt-6 flex justify-center">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        </div>
    </div>

    <script>
        // Wait 2 seconds (2000 milliseconds) then redirect
        setTimeout(function() {
            window.location.href = "login.php?msg=logout_success";
        }, 2000);
    </script>
</body>
</html>