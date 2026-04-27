<?php

$upload_dirs = [
    'basic/uploads/',
    'mime/uploads/',
    'extension-blacklist/uploads/',
    'htaccess/uploads/',
    'file-header/uploads/',
    'null-truncation/uploads/',
    'race-condition/uploads/',
    'image-webshell/uploads/',
    'double-write/uploads/',
    'comprehensive/uploads/',
];

$cleared_count = 0;

foreach ($upload_dirs as $dir) {
    if (is_dir($dir)) {
        $files = glob($dir . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $cleared_count++;
            }
        }
    }
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit;
?>