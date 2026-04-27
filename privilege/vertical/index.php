<?php
session_start();
$current_level = 'vertical';
include_once '../../config.php';

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
$error_msg = '';
$success_msg = '';
$is_logged_in = false;
$is_admin = false;
$user_info = [];
$user_count = 0;
$total_balance = 0;

function check_login() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role']);
}
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function reset_privilege_data($link) {
    mysqli_query($link, "DELETE FROM privilege_users WHERE id NOT IN (1,2,3)");

    $check_admin = mysqli_query($link, "SELECT id FROM privilege_users WHERE id=1");
    if (mysqli_num_rows($check_admin) === 0) {
        mysqli_query($link, "INSERT INTO privilege_users (id, username, password, role, email, phone, balance) 
            VALUES (1, 'admin', MD5('admin123'), 'admin', 'admin@wow.com', '13800138000', 999999.99)");
    }
    $check_user1 = mysqli_query($link, "SELECT id FROM privilege_users WHERE id=2");
    if (mysqli_num_rows($check_user1) === 0) {
        mysqli_query($link, "INSERT INTO privilege_users (id, username, password, role, email, phone, balance) 
            VALUES (2, 'user1', MD5('user123'), 'user', 'user1@wow.com', '13800138001', 1000.00)");
    }
    $check_user2 = mysqli_query($link, "SELECT id FROM privilege_users WHERE id=3");
    if (mysqli_num_rows($check_user2) === 0) {
        mysqli_query($link, "INSERT INTO privilege_users (id, username, password, role, email, phone, balance) 
            VALUES (3, 'user2', MD5('user456'), 'user', 'user2@wow.com', '13800138002', 2000.00)");
    }

    mysqli_query($link, "ALTER TABLE privilege_users AUTO_INCREMENT = 4");
    
    $reset_query = "UPDATE privilege_users SET 
        username = CASE id 
            WHEN 1 THEN 'admin'
            WHEN 2 THEN 'user1'
            WHEN 3 THEN 'user2'
            ELSE username
        END,
        password = CASE id 
            WHEN 1 THEN MD5('admin123')
            WHEN 2 THEN MD5('user123')
            WHEN 3 THEN MD5('user456')
            ELSE password
        END,
        role = CASE id 
            WHEN 1 THEN 'admin'
            WHEN 2 THEN 'user'
            WHEN 3 THEN 'user'
            ELSE role
        END,
        email = CASE id 
            WHEN 1 THEN 'admin@wow.com'
            WHEN 2 THEN 'user1@wow.com'
            WHEN 3 THEN 'user2@wow.com'
            ELSE email
        END,
        phone = CASE id 
            WHEN 1 THEN '13800138000'
            WHEN 2 THEN '13800138001'
            WHEN 3 THEN '13800138002'
            ELSE phone
        END,
        balance = CASE id 
            WHEN 1 THEN 999999.99
            WHEN 2 THEN 1000.00
            WHEN 3 THEN 2000.00
            ELSE balance
        END
        WHERE id IN (1,2,3)";
    mysqli_query($link, $reset_query);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_data'])) {
    reset_privilege_data($link);
    $success_msg = "✅ 数据重置成功，所有用户信息已恢复初始状态";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = md5(trim($_POST['password']));
    
    $stmt = mysqli_prepare($link, "SELECT * FROM privilege_users WHERE username=? AND password=?");
    mysqli_stmt_bind_param($stmt, "ss", $username, $password);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        setcookie("user_role", $user['role'], time()+86400, "/");
        header("Location: index.php");
        exit;
    } else {
        $error_msg = "❌ 用户名或密码错误";
    }
    mysqli_stmt_close($stmt);
}

if (isset($_GET['logout'])) {
    session_destroy();
    setcookie("user_role", "", time()-3600, "/");
    setcookie(session_name(), "", time()-3600, "/");
    header("Location: index.php");
    exit;
}

if (check_login()) {
    $is_logged_in = true;
    $is_admin = is_admin();
    $user_id = $_SESSION['user_id'];
    
    $stmt = mysqli_prepare($link, "SELECT * FROM privilege_users WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $user_result = mysqli_stmt_get_result($stmt);
    $user_info = mysqli_fetch_assoc($user_result);
    mysqli_stmt_close($stmt);
    
    if ($is_admin) {
        $count_result = mysqli_query($link, "SELECT COUNT(*) as count FROM privilege_users");
        $user_count = mysqli_fetch_assoc($count_result)['count'];
        $balance_result = mysqli_query($link, "SELECT SUM(balance) as total FROM privilege_users");
        $total_balance = mysqli_fetch_assoc($balance_result)['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less 02: 垂直越权</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', 'Segoe UI', sans-serif; padding: 2rem; }
        .box { max-width: 1000px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        input { padding: 0.5rem; margin-bottom: 1rem; border: 1px solid #cbd5e0; border-radius: 4px; width: 100%; max-width: 300px; }
        button[type="submit"], .btn { padding: 0.6rem 1.2rem; background: #f6ad55; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; margin-right: 0.5rem; text-decoration: none; display: inline-block; }
        button[type="submit"]:hover, .btn:hover { background: #ed8936; }
        .logout-btn { background: #e53e3e; }
        .reset-btn { background: #805ad5; }
        .admin-btn { background: #38a169; }
        .card-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin: 1.5rem 0; }
        .stat-card { padding: 1.5rem; background: #f7fafc; border-radius: 8px; border-left: 4px solid #f6ad55; }
        .stat-card h5 { margin: 0 0 0.5rem 0; color: #718096; font-size: 0.9rem; }
        .stat-card p { margin: 0; font-size: 1.5rem; font-weight: 700; color: #2d3748; }
        .user-card { margin-top: 1.5rem; padding: 1.5rem; background: #f7fafc; border-radius: 8px; border-left: 4px solid #f6ad55; }
        .user-card h4 { margin-bottom: 1rem; color: #2d3748; }
        .info-item { margin-bottom: 0.5rem; color: #4a5568; }
        .menu-box { margin: 1.5rem 0; }
        .menu-box .btn { margin-bottom: 0.5rem; }
        .error-msg { margin-top: 1rem; padding: 1rem; background: #fed7d7; color: #c53030; border-left: 4px solid #e53e3e; border-radius: 4px; }
        .success-msg { margin-top: 1rem; padding: 1rem; background: #c6f6d5; color: #22543d; border-left: 4px solid #38a169; border-radius: 4px; }
        .hint-box { margin-top: 1.5rem; padding: 1rem; background: #e6fffa; color: #234e52; border-radius: 5px; border-left: 4px solid #38b2ac; }
        .code-container { margin-top: 1.5rem; border-radius: 8px; overflow: hidden; background: #282c34; }
        .code-container pre { margin: 0; padding: 1.5rem; overflow-x: auto; line-height: 1.7; font-size: 0.95rem; font-family: 'Consolas', 'Monaco', monospace; color: #abb2bf; }
        @media (max-width: 768px) { .card-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="box">
        <?php include_once '../privilege_nav.php'; ?>
        <?php echo $nav_content; ?>
        
        <?php if (!$is_logged_in): ?>
            <h3 style="margin-bottom:1rem;">用户登录</h3>
            <p>测试账号：<code>admin / admin123</code>（超级管理员） | <code>user1 / user123</code>（普通用户）</p>
            <form method="post">
                <div>
                    <label style="display:block;margin-bottom:0.3rem;">用户名：</label>
                    <input type="text" name="username" placeholder="请输入用户名" required>
                </div>
                <div>
                    <label style="display:block;margin-bottom:0.3rem;">密码：</label>
                    <input type="password" name="password" placeholder="请输入密码" required>
                </div>
                <button type="submit" name="login">登录</button>
            </form>
        <?php else: ?>
            <div style="display:flex;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:1rem;">
                <a href="index.php?logout=1" class="btn logout-btn">退出登录</a>
                <form method="post" style="display:inline;margin:0;">
                    <button type="submit" name="reset_data" class="btn reset-btn">🔄 重置测试数据</button>
                </form>
            </div>
            <p>当前登录用户：<strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> | 角色：<strong id="user-role"><?php echo htmlspecialchars($_SESSION['role']); ?></strong></p>
            
            <?php if ($is_admin): ?>
                <div class="card-grid">
                    <div class="stat-card">
                        <h5>总用户数</h5>
                        <p><?php echo $user_count; ?> 人</p>
                    </div>
                    <div class="stat-card">
                        <h5>平台总余额</h5>
                        <p>¥ <?php echo number_format($total_balance, 2); ?></p>
                    </div>
                    <div class="stat-card">
                        <h5>当前登录ID</h5>
                        <p><?php echo $_SESSION['user_id']; ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="user-card">
                <h4>个人中心</h4>
                <div class="info-item">用户ID：<?php echo $user_info['id']; ?></div>
                <div class="info-item">用户名：<?php echo htmlspecialchars($user_info['username']); ?></div>
                <div class="info-item">邮箱：<?php echo htmlspecialchars($user_info['email']); ?></div>
                <div class="info-item">手机号：<?php echo htmlspecialchars($user_info['phone']); ?></div>
                <div class="info-item">账户余额：¥ <?php echo htmlspecialchars($user_info['balance']); ?></div>
            </div>

            <div class="menu-box">
                <h4>功能菜单</h4>
                <a href="index.php" class="btn">个人中心</a>
                <?php 
                $show_admin_menu = $is_admin || (isset($_COOKIE['user_role']) && $_COOKIE['user_role'] === 'admin');
                if ($show_admin_menu): ?>
                    <a href="admin.php" class="btn admin-btn">超级管理后台</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?><div class="error-msg"><?php echo $error_msg; ?></div><?php endif; ?>
        <?php if ($success_msg): ?><div class="success-msg"><?php echo $success_msg; ?></div><?php endif; ?>

        <button type="button" onclick="toggleCode()" id="codeBtn" style="margin-top:1.5rem;padding:0.6rem 1.2rem;background:#2d3748;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:0.95rem;">
            显示漏洞源代码
        </button>
        <div id="codeBox" class="code-container" style="display:none;">
            <?php
            ini_set('highlight.default', '#abb2bf');
            ini_set('highlight.keyword', '#c678dd');
            ini_set('highlight.string',  '#98c379');
            ini_set('highlight.comment', '#5c6370');
            ini_set('highlight.html',    '#e06c75');
            highlight_file(__FILE__);
            ?>
        </div>
    </div>

    <script>
    function toggleCode() {
        var box = document.getElementById("codeBox");
        var btn = document.getElementById("codeBtn");
        if (box.style.display === "none") {
            box.style.display = "block";
            btn.textContent = "隐藏漏洞源代码";
        } else {
            box.style.display = "none";
            btn.textContent = "显示漏洞源代码";
        }
    }
    </script>
</body>
</html>