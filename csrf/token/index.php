<?php
session_start();
include_once '../../config.php';
$current_level = 'token';
include '../csrf_nav.php';

if (!isset($_SESSION['csrf_user_id'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['mode'])) {
    $_SESSION['defect_mode'] = intval($_GET['mode']);
    unset($_SESSION['real_csrf_token']);
    header("Location: index.php");
    exit;
}
$defect_mode = $_SESSION['defect_mode'] ?? 1;

if (!isset($_SESSION['real_csrf_token'])) {
    $_SESSION['real_csrf_token'] = md5(uniqid(mt_rand(), true));
    
    if ($defect_mode == 1) {
        $link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
        if ($link) {
            $token_value = $_SESSION['real_csrf_token'];
            mysqli_query($link, "INSERT INTO csrf_tokens (token) VALUES ('$token_value')");
            mysqli_close($link);
        }
    }
}
$token = $_SESSION['real_csrf_token'];

$message = '';
$user = null;
$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);

if ($link) {
    $user_id = $_SESSION['csrf_user_id'];
    $user = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM csrf_users WHERE id = $user_id"));

    if (isset($_POST['action']) || isset($_GET['action'])) {
        $action = $_POST['action'] ?? $_GET['action'];
        $client_token = $_POST['token'] ?? $_GET['token'] ?? '';
        $to_user = mysqli_real_escape_string($link, $_POST['to_user'] ?? $_GET['to_user'] ?? '');
        $amount = floatval($_POST['amount'] ?? $_GET['amount'] ?? 0);
        $pass_check = false;
        
        $token_used = false;
        if (isset($_SESSION['used_tokens']) && is_array($_SESSION['used_tokens'])) {
            if (in_array($client_token, $_SESSION['used_tokens'])) {
                $token_used = true;
            }
        }

        switch ($defect_mode) {
            case 1:
                if (!empty($client_token) && !$token_used) {
                    $token_check = mysqli_query($link, "SELECT * FROM csrf_tokens WHERE token = '$client_token' AND used = 0");
                    if ($token_check && mysqli_num_rows($token_check) > 0) {
                        $pass_check = true;
                    }
                }
                break;
            case 2:
                $pass_check = true;
                break;
        }

        if ($pass_check && $action == 'transfer') {
            $to_user_exists = mysqli_num_rows(mysqli_query($link, "SELECT id FROM csrf_users WHERE username='$to_user'"));
            if ($to_user_exists && $amount > 0 && $user['money'] >= $amount) {
                mysqli_query($link, "UPDATE csrf_users SET money=money-$amount WHERE id=$user_id");
                mysqli_query($link, "UPDATE csrf_users SET money=money+$amount WHERE username='$to_user'");
                $message = "✅ 转账成功";
                $user = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM csrf_users WHERE id=$user_id"));
                
                if (!empty($client_token)) {
                    if (!isset($_SESSION['used_tokens'])) {
                        $_SESSION['used_tokens'] = [];
                    }
                    $_SESSION['used_tokens'][] = $client_token;
                    if (count($_SESSION['used_tokens']) > 100) {
                        array_shift($_SESSION['used_tokens']);
                    }
                    
                    if ($defect_mode == 1) {
                        mysqli_query($link, "UPDATE csrf_tokens SET used = 1 WHERE token = '$client_token'");
                    }
                }
            } else {
                $message = "❌ 金额/收款人错误";
            }
        } elseif (!$pass_check) {
            $message = "❌ Token 验证失败";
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
    <title>CSRF Token</title>
    <style>
        body { background-color: #edf2f7; color: #333; line-height: 1.6; font-family: 'Inter', 'Segoe UI', sans-serif; }
        .container { max-width: 800px; margin: 3rem auto; padding: 0 2rem; }
        .card { background: #fff; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 4px solid #d69e2e; margin-bottom: 2rem; }
        .user-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0; }
        .user-info { padding: 1rem; background: #f7fafc; border-radius: 5px; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: #4a5568; }
        .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #cbd5e0; border-radius: 5px; font-size: 1rem; }
        .form-group input:focus { outline: none; border-color: #4299e1; box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1); }
        .submit-btn { background: #d69e2e; color: #fff; padding: 0.8rem 1.5rem; border: none; border-radius: 5px; font-size: 1rem; cursor: pointer; transition: background 0.2s; }
        .submit-btn:hover { background: #b7791f; }
        .logout-btn { background: #e53e3e; color: #fff; padding: 0.8rem 1.5rem; text-decoration: none; border-radius: 5px; }
        .logout-btn:hover { background: #c53030; }
        .message-box { margin-top: 1rem; }
        .mode-switch { margin-bottom: 1.5rem; padding: 1rem; background: #fff3cd; border: 1px solid #ecc94b; border-radius: 5px; }
        .mode-btn { padding: 0.5rem 1rem; border: none; border-radius: 3px; color: white; margin-right: 0.5rem; margin-bottom: 0.5rem; cursor: pointer; text-decoration: none; display: inline-block; }
        .mode-btn.active { opacity: 0.7; font-weight: bold; }
        .vulnerability-info { margin-bottom: 1.5rem; padding: 1rem; background: #f0fff4; border: 1px solid #9ae6b4; border-radius: 5px; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="user-header">
            <h3>个人中心</h3>
            <a href="logout.php" class="logout-btn">退出登录</a>
        </div>
        <?php if ($user): ?>
            <div class="user-info">
                <p><strong>用户名：</strong><?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>账户余额：</strong><span style="color: #38a169; font-weight: bold; font-size: 1.2rem;"><?php echo number_format($user['money'], 2); ?></span> 元</p>
            </div>

    <div class="mode-switch">
                <h4>💡 漏洞模式选择</h4>
                <a href="?mode=1" class="mode-btn" style="background:#3182ce; <?=$defect_mode==1?'active':''?>">1. 数据库Token校验</a>
                <a href="?mode=2" class="mode-btn" style="background:#e53e3e; <?=$defect_mode==2?'active':''?>">2. 前端Token校验</a>
            </div>

            <form method="post" id="transferForm">
                <input type="hidden" name="action" value="transfer">
                <input type="hidden" name="token" value="<?=$defect_mode==1?$token:''?>" id="tokenInput">
                <div class="form-group">
                    <label>收款人</label>
                    <input type="text" name="to_user" value="" placeholder="请输入收款人用户名" required>
                    <?php
                    $link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
                    if ($link) {
                        $current_user = $user['username'];
                        $users_result = mysqli_query($link, "SELECT username FROM csrf_users WHERE username != '$current_user' ORDER BY username");
                        if ($users_result && mysqli_num_rows($users_result) > 0) {
                            echo '<div style="margin-top: 0.5rem; font-size: 0.9rem; color: #666;">';
                            echo '<strong>可用收款人：</strong>';
                            $user_list = [];
                            while ($row = mysqli_fetch_assoc($users_result)) {
                                $user_list[] = htmlspecialchars($row['username']);
                            }
                            echo implode(', ', $user_list);
                            echo '</div>';
                        }
                        mysqli_close($link);
                    }
                    ?>
                </div>
                <div class="form-group">
                    <label>转账金额</label>
                    <input type="number" name="amount" step="0.01" min="0.01" placeholder="请输入转账金额" required>
                </div>
                <button type="submit" class="submit-btn" onclick="return validateToken()">确认转账</button>
            </form>
            
            <script>
             if (<?=$defect_mode?> == 2) {
                 var frontendToken = generateFrontendToken();
                 localStorage.setItem('csrf_frontend_token', frontendToken);
                 
                 document.getElementById('tokenInput').value = frontendToken;
             }
            
            function generateFrontendToken() {
                var timestamp = Date.now().toString(36);
                var random = Math.random().toString(36).substr(2, 9);
                return timestamp + '_' + random;
            }
            
            function validateToken() {
                if (<?=$defect_mode?> == 2) {
                    var frontendToken = localStorage.getItem('csrf_frontend_token');
                    var cookieToken = getCookie('csrf_token');
                    
                    if (!frontendToken || !cookieToken || frontendToken !== cookieToken) {
                        alert('前端Token验证失败！LocalStorage与Cookie不匹配。');
                        return false;
                    }
                }
                return true;
            }
            
            function getCookie(name) {
                var nameEQ = name + "=";
                var ca = document.cookie.split(';');
                for(var i=0;i < ca.length;i++) {
                    var c = ca[i];
                    while (c.charAt(0)==' ') c = c.substring(1,c.length);
                    if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
                }
                return null;
            }
            
            window.onload = function() {
                if (<?=$defect_mode?> == 2) {
                    var frontendToken = localStorage.getItem('csrf_frontend_token');
                    if (frontendToken) {
                        document.cookie = "csrf_token=" + frontendToken + "; path=/";
                    }
                } else {
                    document.cookie = "csrf_token=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/";
                }
            };
            </script>

            <?php if ($message): ?>
                <div class="message-box" style="color:red;margin-top:1rem;"><?=$message?></div>
            <?php endif; ?>
        <?php else: ?>
            <p style="color:red">获取用户信息失败</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>