<?php
require 'vendor/autoload.php';
require 'db.php';
require 'functions.php';
use Webauthn\PublicKeyCredentialLoader;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\PublicKeyCredentialSource;

header('Content-Type: application/json');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$input = json_decode(file_get_contents('php://input'), true);

try {
    if (empty($_SESSION['webauthn_login_challenge']) || empty($_SESSION['webauthn_login_user'])) {
        echo json_encode(['success'=>false,'message'=>'No login in progress']); exit;
    }

    $challenge = base64url_decode($_SESSION['webauthn_login_challenge']);
    $user_id = $_SESSION['webauthn_login_user'];

    $loader = new PublicKeyCredentialLoader();
    $pkc = $loader->loadArray($input);

    $credId = $pkc->getRawId();
    $stm = $db->prepare('SELECT * FROM webauthn_credentials WHERE user_id=? AND credential_id=?');
    $stm->execute([$user_id,$credId]);
    $row = $stm->fetch(PDO::FETCH_ASSOC);
    if (!$row) { echo json_encode(['success'=>false,'message'=>'Credential not found']); exit; }

    $source = new PublicKeyCredentialSource(
        $row['credential_id'],
        $row['public_key'],
        $row['user_handle'] ?: (string)$user_id,
        json_decode($row['transports'], true),
        $row['attestation_type'] ?? null,
        null
    );

    $validator = new AuthenticatorAssertionResponseValidator();
    $validator->check($pkc, $challenge, $source, 'localhost');

    unset($_SESSION['webauthn_login_challenge'], $_SESSION['webauthn_login_user']);
    $_SESSION['user_id'] = $user_id;

    echo json_encode(['success'=>true,'message'=>'Login successful']);
} catch(Exception $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
