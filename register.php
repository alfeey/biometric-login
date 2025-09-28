<?php
require 'db.php';
require 'functions.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$email || !$password) $errors[] = 'username, email and password required';
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stm = $db->prepare('INSERT INTO users (username,name,email,password) VALUES (?,?,?,?)');
        try {
            $stm->execute([$username,$name,$email,$hash]);
            header('Location: /login.php?registered=1'); exit;
        } catch (Exception $e) {
            $errors[] = 'Could not create user: '.$e->getMessage();
        }
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Register</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-black text-white flex items-center justify-center">
<div class="max-w-md w-full p-6">
<div class="bg-card p-6 rounded-2xl">
<h2 class="text-2xl font-semibold">Create an account</h2>
<?php if($errors): ?>
<div class="mt-3 bg-red-900/40 p-2 rounded">
<?php foreach($errors as $e) echo '<div class="text-red-300">'.htmlspecialchars($e).'</div>'; ?>
</div>
<?php endif; ?>
<form method="post" class="mt-4 space-y-3">
<input name="username" placeholder="Username" class="w-full p-3 rounded bg-black/60 border border-gray-800" required>
<input name="name" placeholder="Full name" class="w-full p-3 rounded bg-black/60 border border-gray-800">
<input type="email" name="email" placeholder="Email" class="w-full p-3 rounded bg-black/60 border border-gray-800" required>
<input type="password" name="password" placeholder="Password" class="w-full p-3 rounded bg-black/60 border border-gray-800" required>
<div class="flex justify-between items-center">
<button class="px-4 py-2 bg-yellow-400 text-black rounded">Create account</button>
<a href="/login.php" class="text-gray-400">Already have an account?</a>
</div>
</form>
</div>
</div>
</body>
</html>
