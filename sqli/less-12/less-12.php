<?php
$current_level = 'less-12';
include_once '../../config.php';
include_once '../check_special.php';

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
mysqli_set_charset($link, 'utf8mb4');

// 初始化变量
$login_success = false;
$block_msg = '';
$sql_error = '';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '未获取到';
$referer = $_SERVER['HTTP_REFERER'] ?? '无来源页面';
$cookie = $_SERVER['HTTP_COOKIE'] ?? '无Cookie';
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// 登录逻辑：验证通过后展示请求头数据
if(isset($_POST['login'])){
    // 实际登录校验：根据users表验证
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    // 转义用户名，对密码进行MD5加密
    $username_esc = mysqli_real_escape_string($link, $username);
    $password_md5 = md5($password);
    $password_esc = mysqli_real_escape_string($link, $password_md5);
    
    // 查询users表验证登录
    $login_sql = "SELECT * FROM users WHERE username='$username_esc' AND password='$password_esc'";
    $login_result = mysqli_query($link, $login_sql);
    
    if(mysqli_num_rows($login_result) > 0){
        // 登录成功，校验注入点
        $check_ua = check_header_injection($user_agent);
        $check_ref = check_header_injection($referer);
        $check_cookie = check_header_injection($cookie);
        if($check_ua !== true) $block_msg = $check_ua;
        elseif($check_ref !== true) $block_msg = $check_ref;
        elseif($check_cookie !== true) $block_msg = $check_cookie;
        
        // 核心漏洞：直接将请求头插入数据库，无转义 → 全量可注入
        // 无论注入检测是否通过，都执行SQL语句，以便触发报错注入
        $sql = "INSERT INTO `http_log` (`user_agent`, `referer`, `cookie`, `ip_address`, `create_time`) 
                VALUES ('$user_agent', '$referer', '$cookie', '$ip_address', NOW())";
        $result = mysqli_query($link, $sql);
        
        // 捕获SQL错误，用于显示报错注入结果
        if(!$result){
            $sql_error = mysqli_error($link);
        }
        
        if($block_msg === ''){
            // 设置登录cookie
            session_start();
            $_SESSION['username'] = $username;
            $_SESSION['login_time'] = time();
            
            // 设置cookie，有效期1小时
            setcookie('username', $username, time() + 3600, '/');
            setcookie('is_login', 'true', time() + 3600, '/');
            
            $login_success = true;
        }
    } else {
        // 登录失败
        $block_msg = "登录失败：用户名或密码错误";
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less-12: 管理员登录</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', sans-serif; padding: 2rem; min-height: 100vh; overflow-y: auto; }
        .box { max-width: 800px; margin: 50px auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.08); max-height: 90vh; overflow-y: auto; }
        input { padding: 10px; margin: 8px 0; border: 1px solid #ddd; border-radius: 5px; width: 100%; box-sizing: border-box; }
        button { padding: 10px; background: #3182ce; color: #fff; border: none; border-radius: 5px; width: 100%; cursor: pointer; margin-top: 5px; }
        .info { background: #f7fafc; padding: 12px 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #3182ce; max-height: 150px; overflow-y: auto; }
        .title { font-size: 14px; color: #4a5568; font-weight: bold; margin-bottom: 5px; }
        .content { color: #2d3748; word-break: break-all; }
        .block-msg { margin: 10px 0; padding: 12px; background: #fef5e7; color: #9c4221; border-left: 4px solid #ed8936; border-radius: 4px; }
        .sql-error { margin: 10px 0; padding: 12px; background: #fed7d7; color: #c53030; border-left: 4px solid #fc8181; border-radius: 4px; font-family: 'Consolas', monospace; max-height: 100px; overflow-y: auto; }
        .code-container { margin-top: 20px; border-radius: 8px; overflow: auto; background: #282c34; max-height: 600px; }
        .code-container pre { padding: 1.5rem; overflow-x: auto; line-height: 1.7; font-size: 0.95rem; font-family: 'Consolas', monospace; }
        h2 { text-align: center; color: #333; margin-bottom: 20px; }
        h3 { color: #333; margin-top: 20px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
    </style>
</head>
<body>
<div class="box">
    <?php include '../nav.php'; ?>
    <?php if($block_msg): ?>
        <div class="block-msg">🚫 <?=$block_msg?></div>
    <?php endif; ?>
    
    <?php if($sql_error): ?>
        <div class="sql-error">⚠️ SQL错误：<?=$sql_error?></div>
    <?php endif; ?>

    <!-- 未登录：显示登录框 -->
    <?php if(!$login_success): ?>
        <h2>管理员登录</h2>
        <form method="post">
            <input name="username" placeholder="管理员账号" required>
            <input name="password" type="password" placeholder="登录密码" required>
            <button name="login">登录系统</button>
        </form>
    <?php else: ?>
        <!-- 登录成功：展示请求头数据 -->
        <h2>登录成功！</h2>
        <h3>当前请求头信息</h3>
        
        <div class="info">
            <div class="title">User-Agent:</div>
            <div class="content"><?php echo htmlspecialchars($user_agent); ?></div>
        </div>

        <div class="info">
            <div class="title">Referer:</div>
            <div class="content"><?php echo htmlspecialchars($referer); ?></div>
        </div>

        <div class="info">
            <div class="title">Cookie:</div>
            <div class="content"><?php echo htmlspecialchars($cookie); ?></div>
        </div>
        
        <div class="info">
            <div class="title">已设置的Cookie:</div>
            <div class="content">username=<?php echo htmlspecialchars($_COOKIE['username'] ?? '未设置'); ?><br>
is_login=<?php echo htmlspecialchars($_COOKIE['is_login'] ?? '未设置'); ?></div>
        </div>
    <?php endif; ?>

    <!-- 查看源代码按钮 -->
    <button type="button" onclick="toggleCode()" id="codeBtn" style="margin-top:1.5rem;padding:0.6rem 1.2rem;background:#2d3748;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:0.95rem;width:100%">
        查看源代码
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
    box.style.display === "none" ? (box.style.display = "block", btn.textContent = "隐藏源代码") : (box.style.display = "none", btn.textContent = "查看源代码");
}
</script>
</body>
</html>