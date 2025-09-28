<?php
require 'vendor/autoload.php';
require 'db.php';
require 'functions.php';
header('Content-Type: application/json');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';
if (!$email) { echo json_encode(['error'=>'Email required']); exit; }

$stm = $db->prepare('SELECT * FROM users WHERE username=? OR email=? LIMIT 1');
$stm->execute([$email,$email]);
$user = $stm->fetch(PDO::FETCH_ASSOC);
if (!$user) { echo json_encode(['error'=>'User not found']); exit; }

$challenge = random_bytes(32);

$stm = $db->prepare('SELECT credential_id FROM webauthn_credentials WHERE user_id=?');
$stm->execute([$user['id']]);
$creds = [];
foreach ($stm->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $creds[] = ['type'=>'public-key','id'=>base64url_encode($r['credential_id']),'transports'=>['internal']];
}

// Save to session
$_SESSION['webauthn_login_challenge'] = base64url_encode($challenge);
$_SESSION['webauthn_login_user'] = $user['id'];

$response = [
    'challenge' => base64url_encode($challenge),
    'timeout' => 60000,
    'rpId' => 'localhost',
    'allowCredentials' => $creds,
    'userVerification' => 'required'
];

echo json_encode($response);
