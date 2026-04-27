<?php
session_start();
$current_level = 'token';
include_once '../../config.php';
include '../csrf_nav.php';
$message = '';
$test_accounts = [];
$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
if ($link) {
    $result = mysqli_query($link, "SELECT username, password FROM csrf_users");
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $test_accounts[] = $row;
        }
    }
    if (isset($_POST['login'])) {
        $username = mysqli_real_escape_string($link, $_POST['username']);
        $password = $_POST['password'];
        $check_result = mysqli_query($link, "SELECT * FROM csrf_users WHERE username = '$username' AND password = '$password'");
        if ($check_result && mysqli_num_rows($check_result) > 0) {
            $user = mysqli_fetch_assoc($check_result);
            $_SESSION['csrf_user_id'] = $user['id'];
            $_SESSION['csrf_username'] = $user['username'];
            header("Location: index.php");
            exit;
        } else {
            $message = "<p style='color:red'>❌ 用户名或密码错误</p>";
        }
    }
    mysqli_close($link);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录</title>
    <style>
        body { background-color: #edf2f7; color: #333; line-height: 1.6; font-family: 'Inter', 'Segoe UI', sans-serif; }
        .container { max-width: 400px; margin: 5rem auto; padding: 0 2rem; }
        .card { background: #fff; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 4px solid #d69e2e; }
        .card h2 { margin-bottom: 1.5rem; color: #2d3748; text-align: center; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input { width: 100%; padding: 0.8rem; border: 1px solid #e2e8f0; border-radius: 5px; font-size: 1rem; }
        .submit-btn { width: 100%; padding: 0.8rem; background: #d69e2e; color: #fff; border: none; border-radius: 5px; font-size: 1rem; cursor: pointer; }
        .submit-btn:hover { background: #b7791f; }
        .message-box { margin-top: 1rem; text-align: center; }
        .account-list { margin-top: 1.5rem; padding: 1rem; background: #f7fafc; border-radius: 5px; font-size: 0.9rem; }
        .account-list h4 { margin-bottom: 0.8rem; color: #2d3748; }
        .account-item { margin-bottom: 0.3rem; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2>用户登录</h2>
        <form method="post">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" name="login" class="submit-btn">登录</button>
        </form>
        <div class="message-box"><?php echo $message; ?></div>
        <?php if (!empty($test_accounts)): ?>
            <div class="account-list">
                <h4>测试账号</h4>
                <?php foreach ($test_accounts as $acc): ?>
                    <div class="account-item"><?php echo htmlspecialchars($acc['username']); ?> / <?php echo htmlspecialchars($acc['password']); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>