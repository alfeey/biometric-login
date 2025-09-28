<?php
require 'db.php';
require 'functions.php';
$user = current_user($db);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>DigitalPro — Full WebAuthn</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>:root{--accent:#F6B21A;--bg:#000000;--card:#0b0b0b}</style>
</head>
<body class="min-h-screen flex items-center justify-center bg-black text-white">
  <div class="w-full max-w-3xl p-6">
    <div class="bg-card rounded-2xl p-8">
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-2xl font-semibold">DigitalPro</h1>
          <p class="text-gray-400">Full WebAuthn-enabled app</p>
        </div>
        <div>
        <?php if($user): ?>
          <a href="/dashboard.php" class="px-4 py-2 bg-yellow-400 text-black rounded">Dashboard</a>
          <a href="/logout.php" class="ml-3 px-4 py-2 border rounded">Logout</a>
        <?php else: ?>
          <a href="/login.php" class="px-4 py-2 bg-yellow-400 text-black rounded">Login</a>
          <a href="/register.php" class="ml-3 px-4 py-2 border rounded">Register</a>
        <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
