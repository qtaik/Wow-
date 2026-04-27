<?php
$current_level = 'less-10';
include_once '../../config.php';
include_once '../check_special.php';

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
mysqli_set_charset($link, 'utf8');

$msg = '';
$block_msg = '';
$users = [];

// 查询当前数据库中的所有用户名
$user_query = "SELECT username FROM member";
$user_result = mysqli_query($link, $user_query);
if($user_result !== false){
    while($user_row = mysqli_fetch_assoc($user_result)){
        $users[] = $user_row['username'];
    }
}

// 注册功能（二次注入存储点）
if(isset($_POST['reg'])){
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);

    $check = check_secondary_injection($user);
    if($check !== true){
        $block_msg = $check;
    } else {
        // 存入数据库转义，存储恶意 payload
        $user_esc = mysqli_real_escape_string($link, $user);
        $sql = "INSERT INTO member(username,password) VALUES('$user_esc','$pass')";
        if(mysqli_query($link,$sql)){
            $msg = "✅ 注册成功！用户名：".$user;
        } else {
            $msg = "❌ 注册失败：".mysqli_error($link);
        }
    }
}

// 修改密码功能（二次注入触发点）
if(isset($_POST['change'])){
    $user = trim($_POST['username']);
    $old_pwd = trim($_POST['oldpwd']);
    $new_pwd = trim($_POST['newpwd']);

    //使用预编译语句验证原密码
    $stmt = mysqli_prepare($link, "SELECT id FROM member WHERE username = ? AND password = ?");
    mysqli_stmt_bind_param($stmt, "ss", $user, $old_pwd);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if(mysqli_stmt_num_rows($stmt) > 0){
        //核心漏洞：直接拼接SQL，不转义（保持二次注入漏洞）
        $sql = "UPDATE member SET password='$new_pwd' WHERE username='$user'";
        if(mysqli_query($link,$sql)){
            $msg = "✅ 密码修改成功！受影响行数：".mysqli_affected_rows($link);
        } else {
            $msg = "❌ 修改失败：".mysqli_error($link);
        }
    } else {
        $msg = "❌ 原密码错误！";
    }
    
    mysqli_stmt_close($stmt);
}

// 登录功能（验证二次注入结果）
if(isset($_POST['login'])){
    $user = trim($_POST['login_user']);
    $pass = trim($_POST['login_pwd']);
    
    $user_esc = mysqli_real_escape_string($link, $user);
    $pass_esc = mysqli_real_escape_string($link, $pass);
    $sql = "SELECT * FROM member WHERE username='$user_esc' AND password='$pass_esc'";
    $result = mysqli_query($link, $sql);
    
    if(mysqli_num_rows($result) > 0){
        $msg = "🎉 登录成功！欢迎：".$user;
    } else {
        $msg = "❌ 登录失败：用户名或密码错误";
    }
}

// 重置数据库功能
if(isset($_POST['reset'])){
    // 清空member表数据
    $truncate_sql = "TRUNCATE TABLE member";
    mysqli_query($link, $truncate_sql);
    
    // 重新插入测试数据
    $insert_test_data = "INSERT INTO member(username, password, phone) VALUES 
        ('admin', MD5('admin123'), '13800138000'),
        ('michuan', MD5('ctf2026'), '13900139000'),
        ('Miku', MD5('miku39'), '13800138001'),
        ('test', MD5('test123'), '13700137000');";
    
    if(mysqli_query($link, $insert_test_data)){
        $msg = "✅ 数据库重置成功！测试数据已恢复";
    } else {
        $msg = "❌ 重置失败：".mysqli_error($link);
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less-10: 二次注入（含登录验证）</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', sans-serif; padding: 2rem; }
        .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        input { padding: 0.5rem; margin: 5px 0; border: 1px solid #cbd5e0; border-radius: 4px; width: 300px; }
        button { padding: 0.5rem 1rem; background: #3182ce; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .msg { margin-top: 1rem; padding: 1rem; background: #c6f6d5; color: #22543d; border-radius: 5px; }
        .block-msg { margin-top: 1rem; padding: 1rem; background: #fef5e7; color: #9c4221; border-left: 4px solid #ed8936; border-radius: 4px; }
        .code-container { margin-top: 1.5rem; border-radius: 8px; overflow: hidden; background: #282c34; }
        .code-container pre { margin: 0; padding: 1.5rem; overflow-x: auto; line-height: 1.7; font-size: 0.95rem; font-family: 'Consolas', monospace; }
        .module { margin: 20px 0; padding: 15px; border: 1px solid #eee; border-radius: 8px; }
        h3 { color: #333; margin-top: 0; }
    </style>
</head>
<body>
    <div class="box">
        <?php include '../nav.php'; ?>

        <?php if($block_msg): ?>
        <div class="block-msg">🚫 <?=$block_msg?></div>
        <?php endif; ?>

        <?php if($msg): ?>
        <div class="msg"><?=$msg?></div>
        <?php endif; ?>

        <!-- 注册模块 -->
        <div class="module">
            <h3>注册账号</h3>
            <form method="post">
                用户名：<input name="username" placeholder="输入注入用户名"><br>
                密码：<input name="password" placeholder="设置密码"><br>
                <button name="reg">注册</button>
            </form>
        </div>

        <!-- 修改密码模块 -->
        <div class="module">
            <h3>修改密码</h3>
            <form method="post">
                目标用户名：<input name="username" placeholder="输入目标用户名"><br>
                原密码：<input name="oldpwd" type="password" placeholder="输入原密码"><br>
                新密码：<input name="newpwd" placeholder="设置新密码"><br>
                <button name="change">修改密码</button>
            </form>
        </div>

        <!-- 登录验证模块 -->
        <div class="module">
            <h3>登录验证</h3>
            <form method="post">
                用户名：<input name="login_user" placeholder="输入登录用户名"><br>
                密码：<input name="login_pwd" placeholder="输入登录密码"><br>
                <button name="login">登录</button>
            </form>
        </div>

        <!-- 数据库重置模块 -->
        <div class="module">
            <h3>重置数据库</h3>
            <form method="post">
                <button name="reset" style="background: #e53e3e;">重置数据库</button>
                <small style="color: #718096; display: block; margin-top: 5px;">重置将清空所有数据并恢复初始测试账号</small>
            </form>
        </div>

        <!-- 列出当前数据库中的用户名 -->
        <div class="module">
            <h3>当前数据库中的用户名</h3>
            <?php if(!empty($users)): ?>
            <ul style="list-style: none; padding: 0; margin: 10px 0;">
                <?php foreach($users as $username): ?>
                <li style="padding: 5px 10px; background: #f7fafc; border-radius: 4px; margin: 5px 0; display: inline-block; margin-right: 10px;">
                    📌 <?=$username?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <p style="color: #718096;">数据库中暂无用户</p>
            <?php endif; ?>
        </div>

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
    box.style.display === "none" ? (box.style.display = "block", btn.textContent = "隐藏漏洞源代码") : (box.style.display = "none", btn.textContent = "显示漏洞源代码");
}
</script>
</body>
</html>