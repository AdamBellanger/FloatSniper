<?php
http_response_code(403);
$errorCode = '403';
$errorTitle = 'Access Denied';
$errorDesc = 'You don\'t have permission to access this page.';
$errorIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>';
require __DIR__ . '/template.php';
