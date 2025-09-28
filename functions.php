<?php
session_start();

// Current logged in user
function current_user($db) {
    if (!empty($_SESSION['user_id'])) {
        $stm = $db->prepare('SELECT * FROM users WHERE id = ?');
        $stm->execute([$_SESSION['user_id']]);
        return $stm->fetch();
    }
    return null;
}

function require_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

// Base64 URL encode/decode
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}
