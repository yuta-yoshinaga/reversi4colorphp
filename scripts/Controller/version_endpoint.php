<?php

require_once __DIR__ . '/VersionResponse.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo VersionResponse::body(getenv('RENDER_GIT_COMMIT'));

?>
