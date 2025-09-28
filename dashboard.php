<?php
require 'db.php';
require 'functions.php';
require_login();
$user = current_user($db);
$stm = $db->prepare('SELECT id, credential_id, created_at FROM webauthn_credentials WHERE user_id = ?');
$stm->execute([$user['id']]);
$creds = $stm->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-black text-white">
  <div class="max-w-4xl mx-auto p-6">
    <div class="bg-card p-6 rounded-2xl">
      <div class="flex justify-between">
        <h1 class="text-xl font-semibold">Dashboard</h1>
        <a href="/logout.php" class="px-3 py-2 border rounded">Logout</a>
      </div>
      <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="p-4 bg-black/60 rounded">
          <h2 class="font-semibold">Account</h2>
          <p class="text-gray-400 mt-2">Username: <?php echo htmlspecialchars($user['username']); ?></p>
          <p class="text-gray-400">Email: <?php echo htmlspecialchars($user['email']); ?></p>
          <p class="text-gray-400">Name: <?php echo htmlspecialchars($user['name']); ?></p>
        </div>
        <div class="p-4 bg-black/60 rounded">
          <h2 class="font-semibold">Biometrics</h2>
          <?php if(empty($creds)): ?>
            <p class="text-gray-400 mt-2">No registered credentials.</p>
            <button id="regBtn" class="mt-3 px-3 py-2 bg-yellow-400 text-black rounded">Register Fingerprint</button>
          <?php else: ?>
            <ul class="mt-2 space-y-2">
              <?php foreach($creds as $c): ?>
                <li class="p-3 bg-black/40 rounded"><?php echo base64_encode($c['credential_id']); ?> <span class="text-gray-500 text-sm">registered <?php echo $c['created_at']; ?></span></li>
              <?php endforeach; ?>
            </ul>
            <button id="regBtn" class="mt-4 px-3 py-2 bg-yellow-400 text-black rounded">Register another</button>
          <?php endif; ?>
          <div id="msg" class="mt-3 text-sm"></div>
        </div>
      </div>
    </div>
  </div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const regBtn = document.getElementById('regBtn');
  const msgEl = document.getElementById('msg');

  async function registerCredential() {
    try {
      const resp = await fetch('/register_options.php', {method:'POST'});
      const opts = await resp.json();
      if (opts.error) { alert(opts.error); return; }

      // Convert to Uint8Array
      opts.challenge = base64ToBuffer(opts.challenge);
      opts.user.id = base64ToBuffer(opts.user.id);
      if (opts.excludeCredentials) {
        opts.excludeCredentials = opts.excludeCredentials.map(c => {
          return {...c, id: base64ToBuffer(c.id)};
        });
      }

      // Create credential (Windows Hello / platform biometric)
      const cred = await navigator.credentials.create({ publicKey: opts });

      // Encode for sending to server
      const rawId = bufferToBase64(cred.rawId);
      const clientDataJSON = bufferToBase64(cred.response.clientDataJSON);
      const attestationObject = bufferToBase64(cred.response.attestationObject);

      const res = await fetch('/register_response.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({
          id: rawId,
          rawId: rawId,
          response: { clientDataJSON, attestationObject }
        })
      });

      const parsed = await res.json();
      msgEl.innerText = parsed.message || JSON.stringify(parsed);
      if (parsed.success) window.location.reload();

    } catch (e) {
      console.error('WebAuthn error:', e);
      alert('WebAuthn error: ' + e);
    }
  }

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

  regBtn?.addEventListener('click', registerCredential);
});
</script>

</body></html>
