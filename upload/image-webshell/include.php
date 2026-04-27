<?php
$file = $_GET['file'] ?? '';
$upload_dir = 'uploads/';

if ($file) {
    include $upload_dir . $file;
} else {
    echo "请通过 ?file=文件名 来包含文件";
}
?>