<?php
session_start();
// 清空CSRF专用会话
unset($_SESSION['csrf_user_id']);
unset($_SESSION['csrf_username']);
// 销毁会话
session_destroy();
// 跳转到当前关卡的登录页
header("Location: login.php");
exit;
?>