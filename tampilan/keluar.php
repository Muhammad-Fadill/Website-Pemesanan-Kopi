<?php
require __DIR__ . '/../Fitur/config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
}
pindah('index.php');
