<?php
require_once __DIR__ . '/../../config/app.php';

session_destroy();
header('Location: /FloatSniper/views/auth/login.php');
exit;
