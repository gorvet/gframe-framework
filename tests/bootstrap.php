<?php

$errorLog = tempnam(sys_get_temp_dir(), 'gframe-phpunit-');
if ($errorLog === false) {
    throw new RuntimeException('Cannot create a temporary PHPUnit error log.');
}

if (ini_set('error_log', $errorLog) === false) {
    unlink($errorLog);
    throw new RuntimeException('Cannot configure the temporary PHPUnit error log.');
}

require dirname(__DIR__) . '/packages/autoload.php';
