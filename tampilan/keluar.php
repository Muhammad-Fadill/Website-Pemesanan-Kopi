<?php
require __DIR__ . '/../Fitur/config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') session_destroy();
pindah('index.php');
