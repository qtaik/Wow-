<?php
$current_level = 'waf-bypass';
include_once '../../config.php';

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
mysqli_set_charset($link, 'utf8mb4');

$login_msg = '';
$show_home_btn = false;

function ultimate_waf($str) {
    $blacklist = [
        'union', 'select', 'and', 'where', 'from', 'insert', 'delete', 'update',
        'updatexml', 'extractvalue', 'sleep', 'benchmark', 'count', 'sum', 'avg',
        ' ', '\t', '\n', '\r',
        '"', '=', '<', '>', ',', ';', '(', ')', '!', '#',
        'unionall', 'unionselect', 'andor', 'orand',
        '||', '&&', 'like', 'not', 'between', 'in', 'exists',
        'xor', 'is', 'null', 'true', 'false', 'any', 'all',
        '--', '/*', '*/', '#'
    ];
    $str = strtolower($str);
    foreach ($blacklist as $word) {
        if (strpos($str, $word) !== false) return false;
    }
    return true;
}

if (isset($_POST['submit'])) {
    $username = trim($_POST['user']);
    $password = md5(trim($_POST['pwd']));

    if (!ultimate_waf($username)) {
        $login_msg = "验证失败";
    } else {
        $sql = "SELECT * FROM waf_admin WHERE username='$username' LIMIT 1";
        $result = mysqli_query($link, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $login_msg = "success";
            $show_home_btn = true;
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $time = date('Y-m-d H:i:s');
            $log_sql = "INSERT INTO waf_bypass_log(username,login_time,ip_address) VALUES('$username','$time','$ip')";
            mysqli_query($link, $log_sql);
        } else {
            $login_msg = "验证失败";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>最终关 - WAF Bypass</title>
    <style>
        body{background:#0f172a;font-family:'Inter',sans-serif;padding:2rem;color:#f1f5f9}
        .box{max-width:450px;margin:80px auto;background:#1e293b;padding:2.5rem;border-radius:12px;box-shadow:0 8px 20px rgba(0,0,0,0.3)}
        input{padding:12px;margin:10px 0;border:1px solid #334155;border-radius:6px;width:100%;box-sizing:border-box;background:#334155;color:#fff;outline:none}
        button{padding:12px;background:#7c3aed;color:#fff;border:none;border-radius:6px;width:100%;cursor:pointer;font-weight:bold;margin-top:10px}
        .home-btn{background:#10b981;margin-top:15px}
        .msg{margin:15px 0;padding:12px;text-align:center;border-radius:4px}
        .success{background:#10b981}
        .fail{background:#ef4444}
        .code-container{margin-top:25px;border-radius:8px;overflow:auto;background:#0f172a;border:1px solid #334155;max-height:600px}
        .code-container pre{padding:1.5rem;overflow-x:auto;line-height:1.7;font-size:0.9rem;font-family:'Consolas',monospace}
        h2{text-align:center;margin-bottom:25px;color:#e2e8f0}
    </style>
</head>
<body>
<div class="box">
    <?php include '../nav.php'; ?>
    <h2>管理员认证</h2>

    <?php if($login_msg === 'success'): ?>
        <script>alert('🎉 恭喜！WAF绕过成功，通关全部靶场！');</script>
        <div class="msg success">登录成功！</div>
        <a href="../../index.php">
            <button class="home-btn">返回首页</button>
        </a>
    <?php else: ?>
        <?php if($login_msg): ?>
            <div class="msg fail"><?php echo $login_msg; ?></div>
        <?php endif; ?>
        <form method="post">
            <input name="user" placeholder="用户名" autocomplete="off" required>
            <input name="pwd" type="password" placeholder="密码" required>
            <button name="submit">验证身份</button>
        </form>
    <?php endif; ?>

    <button type="button" onclick="toggleCode()" id="codeBtn" style="margin-top:1.5rem;background:#475569;">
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
function toggleCode(){var box=document.getElementById("codeBox");var btn=document.getElementById("codeBtn");box.style.display==="none"?(box.style.display="block",btn.textContent="隐藏源代码"):(box.style.display="none",btn.textContent="查看源代码")}
</script>
</body>
</html>