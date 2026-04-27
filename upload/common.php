<?php
// 删除文件名末尾的点和空格
function deldot($s) {
    for ($i = strlen($s) - 1; $i >= 0; $i--) {
        $c = ord($s[$i]);
        if ($c == ord('.') || $c == ord(' ')) {
            $s = substr($s, 0, $i);
        } else {
            break;
        }
    }
    return $s;
}

// 检查文件是否为真实图片（校验文件头）
function is_real_image($file_path) {
    $image_type = exif_imagetype($file_path);
    return in_array($image_type, [IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG]);
}
?>