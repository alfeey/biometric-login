<?php
require 'db.php';
require 'functions.php';
$errors = [];

// PASSWORD LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password_login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) $errors[] = 'Username and password required';

    if (empty($errors)) {
        $stm = $db->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stm->execute([$username, $username]);
        $user = $stm->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            header('Location: /dashboard.php');
            exit;
        } else {
            $errors[] = 'Invalid credentials';
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-black text-white flex items-center justify-center">
<div class="max-w-md w-full p-6">
    <div class="bg-card p-6 rounded-2xl">
        <h2 class="text-2xl font-semibold">Welcome back</h2>

        <?php if(!empty($_GET['registered'])): ?>
            <div class="mt-3 bg-green-900/40 p-2 rounded text-green-200">
                Account created. Please login.
            </div>
        <?php endif; ?>

        <?php if($errors): ?>
            <div class="mt-3 bg-red-900/40 p-2 rounded">
                <?php foreach($errors as $e) echo '<div class="text-red-300">'.htmlspecialchars($e).'</div>'; ?>
            </div>
        <?php endif; ?>

        <!-- PASSWORD LOGIN -->
        <form method="post" class="mt-4 space-y-3">
            <input name="username" placeholder="Username or email" class="w-full p-3 rounded bg-black/60 border border-gray-800" required>
            <input type="password" name="password" placeholder="Password" class="w-full p-3 rounded bg-black/60 border border-gray-800" required>
            <div class="flex justify-between items-center">
                <button name="password_login" class="px-4 py-2 bg-yellow-400 text-black rounded">Login</button>
                <a href="/register.php" class="text-gray-400">Create account</a>
            </div>
        </form>

        <!-- WEBAUTHN LOGIN -->
        <div class="mt-6 border-t border-gray-800 pt-4">
            <button id="webauthnBtn" class="w-full px-4 py-3 bg-black/60 border border-gray-800 rounded">
                Login with Fingerprint
            </button>
            <p class="text-sm text-gray-500 mt-2">
                Use this if you've previously registered a biometric from your dashboard.
            </p>
        </div>
    </div>
</div>

<script>
async function loginWithFingerprint() {
    try {
        const email = prompt('Enter your username or email to begin WebAuthn login:');
        if (!email) return;

        const resp = await fetch('/login_options.php', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({email})
        });

        // Attempt JSON parse
        const opts = await resp.json();
        if (opts.error) { alert(opts.error); return; }

        // Convert challenge and allowCredentials to ArrayBuffer
        opts.challenge = base64ToBuffer(opts.challenge);
        if (opts.allowCredentials) {
            opts.allowCredentials = opts.allowCredentials.map(c => {
                return {...c, id: base64ToBuffer(c.id)};
            });
        }

        // Trigger platform authenticator (Windows Hello / Touch ID)
        const assertion = await navigator.credentials.get({publicKey: opts});

        // Encode response to send to server
        const clientDataJSON = bufferToBase64(assertion.response.clientDataJSON);
        const authenticatorData = bufferToBase64(assertion.response.authenticatorData);
        const signature = bufferToBase64(assertion.response.signature);
        const rawId = bufferToBase64(assertion.rawId);

        const res = await fetch('/login_response.php', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({
                id: rawId,
                rawId: rawId,
                response: {clientDataJSON, authenticatorData, signature}
            })
        });

        const parsed = await res.json();
        alert(parsed.message || JSON.stringify(parsed));
        if (parsed.success) window.location='/dashboard.php';

    } catch (e) {
        console.error('WebAuthn error:', e);
        alert('WebAuthn error: ' + e);
    }
}

// Base64 <-> ArrayBuffer helpers
function base64ToBuffer(b64) {
    const bin = atob(b64.replace(/-/g,'+').replace(/_/g,'/'));
    const len = bin.length;
    const buf = new ArrayBuffer(len);
    const arr = new Uint8Array(buf);
    for (let i=0;i<len;i++) arr[i]=bin.charCodeAt(i);
    return buf;
}

function bufferToBase64(buf) {
    const bytes = new Uint8Array(buf);
    let str='';
    for (let i=0;i<bytes.byteLength;i++) str+=String.fromCharCode(bytes[i]);
    return btoa(str).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');
}

document.getElementById('webauthnBtn').addEventListener('click', loginWithFingerprint);
</script>
</body>
</html>