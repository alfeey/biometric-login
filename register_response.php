<?php
require 'vendor/autoload.php';
require 'db.php';
require 'functions.php';
use Webauthn\PublicKeyCredentialLoader;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;

header('Content-Type: application/json');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$input = json_decode(file_get_contents('php://input'), true);

try {
    if (empty($_SESSION['webauthn_create_challenge']) || empty($_SESSION['webauthn_create_user'])) {
        echo json_encode(['success'=>false,'message'=>'No registration in progress']); exit;
    }

    $challenge = base64url_decode($_SESSION['webauthn_create_challenge']);
    $user_id = $_SESSION['webauthn_create_user'];

    $loader = new PublicKeyCredentialLoader();
    $pkc = $loader->loadArray($input);

    $validator = new AuthenticatorAttestationResponseValidator(AttestationStatementSupportManager::create());
    $attestation = $validator->check($pkc, $challenge, 'localhost');

    $source = $attestation->getPublicKeyCredentialSource();

    $ins = $db->prepare('INSERT INTO webauthn_credentials (user_id, credential_id, public_key, user_handle, transports, attestation_type) VALUES (?,?,?,?,?,?)');
    $ins->execute([
        $user_id,
        $source->getPublicKeyCredentialId(),
        $source->getAttestedCredentialData()->getCredentialPublicKey(),
        $source->getUserHandle(),
        json_encode($source->getTransports()),
        $source->getAttestationType()
    ]);

    unset($_SESSION['webauthn_create_challenge'], $_SESSION['webauthn_create_user']);
    echo json_encode(['success'=>true,'message'=>'Registration successful']);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
