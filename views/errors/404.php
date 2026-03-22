<?php
http_response_code(404);
$errorCode = '404';
$errorTitle = 'Page Not Found';
$errorDesc = 'The page you\'re looking for doesn\'t exist or has been moved.';
$errorIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>';
require __DIR__ . '/template.php';
