<?php
session_start();   // OBLIGATOIRE : sans lui, il n'y a pas de session à détruire

$_SESSION=[];  // vide les données (équivalent de session_unset())
session_unset();
session_destroy();    // supprime la session côté serveur

// supprimer aussi le cookie PHPSESSID côté navigateur
if (ini_get('session.use_cookies')){
    $p = session_get_cookie_params();
    setcookie(session_name(), '',time() - 3600,$p['path'],$p['domain'], $p['secure'], $p['httponly']);
}
header('Location: login.php');
exit;