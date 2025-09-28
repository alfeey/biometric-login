<?php
require 'vendor/autoload.php';
require 'db.php';
require 'functions.php';
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialParameters;

header('Content-Type: application/json');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

require_login();
$user = current_user($db);

$challenge = random_bytes(32);

// Exclude existing credentials
$stm = $db->prepare('SELECT credential_id FROM webauthn_credentials WHERE user_id = ?');
$stm->execute([$user['id']]);
$exclude = [];
foreach ($stm->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $exclude[] = [
        'type' => 'public-key',
        'id' => base64url_encode($r['credential_id'])
    ];
}

// Save to session
$_SESSION['webauthn_create_challenge'] = base64url_encode($challenge);
$_SESSION['webauthn_create_user'] = $user['id'];

$response = [
    'rp' => [
        'name' => 'DigitalPro Demo',
        'id'   => 'localhost'
    ],
    'user' => [
        'id' => base64url_encode((string)$user['id']),
        'name' => $user['email'],
        'displayName' => $user['name']
    ],
    'challenge' => base64url_encode($challenge),
    'pubKeyCredParams' => [
        ['type'=>'public-key','alg'=>-7],
        ['type'=>'public-key','alg'=>-257]
    ],
    'timeout' => 60000,
    'attestation' => 'direct',
    'authenticatorSelection' => [
        'authenticatorAttachment' => 'platform',
        'userVerification' => 'required'
    ]
];

if (!empty($exclude)) $response['excludeCredentials'] = $exclude;

echo json_encode($response);
