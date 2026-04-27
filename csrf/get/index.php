<?php
session_start();
include_once '../../config.php';
$current_level = 'get';
include '../csrf_nav.php';
if (!isset($_SESSION['csrf_user_id'])) {
    header("Location: login.php");
    exit;
}
$message = '';
$user = null;
$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
if ($link) {
    $user_id = $_SESSION['csrf_user_id'];
    $result = mysqli_query($link, "SELECT * FROM csrf_users WHERE id = $user_id");
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
    }
    if (isset($_GET['action']) && $_GET['action'] == 'change_email' && isset($_GET['email'])) {
        $new_email = mysqli_real_escape_string($link, $_GET['email']);
        $update_sql = "UPDATE csrf_users SET email = '$new_email' WHERE id = $user_id";
        if (mysqli_query($link, $update_sql)) {
            $message = "<p style='color:green'>✅ 邮箱修改成功</p>";
            $result = mysqli_query($link, "SELECT * FROM csrf_users WHERE id = $user_id");
            $user = mysqli_fetch_assoc($result);
        }
    }
    if (isset($_GET['action']) && $_GET['action'] == 'transfer' && isset($_GET['to_user']) && isset($_GET['amount'])) {
        $to_user = mysqli_real_escape_string($link, $_GET['to_user']);
        $amount = floatval($_GET['amount']);
        if ($amount <= 0) {
            $message = "<p style='color:red'>❌ 转账金额必须大于0</p>";
        } else {
            $check_to = mysqli_query($link, "SELECT * FROM csrf_users WHERE username = '$to_user'");
            if ($check_to && mysqli_num_rows($check_to) > 0) {
                if ($user['money'] >= $amount) {
                    mysqli_begin_transaction($link);
                    try {
                        $update_my_money = "UPDATE csrf_users SET money = money - $amount WHERE id = $user_id";
                        $update_to_money = "UPDATE csrf_users SET money = money + $amount WHERE username = '$to_user'";
                        mysqli_query($link, $update_my_money);
                        mysqli_query($link, $update_to_money);
                        mysqli_commit($link);
                        $message = "<p style='color:green'>✅ 转账成功</p>";
                        $result = mysqli_query($link, "SELECT * FROM csrf_users WHERE id = $user_id");
                        $user = mysqli_fetch_assoc($result);
                    } catch (Exception $e) {
                        mysqli_rollback($link);
                        $message = "<p style='color:red'>❌ 转账失败</p>";
                    }
                } else {
                    $message = "<p style='color:red'>❌ 余额不足</p>";
                }
            } else {
                $message = "<p style='color:red'>❌ 收款人不存在</p>";
            }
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
    <title>GET 型 CSRF</title>
    <style>
        body { background-color: #edf2f7; color: #333; line-height: 1.6; font-family: 'Inter', 'Segoe UI', sans-serif; }
        .container { max-width: 800px; margin: 3rem auto; padding: 0 2rem; }
        .card { background: #fff; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 4px solid #d69e2e; margin-bottom: 2rem; }
        .user-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0; }
        .user-info { padding: 1rem; background: #f7fafc; border-radius: 5px; margin-bottom: 1.5rem; }
        .form-section { margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px dashed #e2e8f0; }
        .form-section:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input { width: 100%; padding: 0.8rem; border: 1px solid #e2e8f0; border-radius: 5px; font-size: 1rem; }
        .submit-btn { padding: 0.8rem 1.5rem; background: #d69e2e; color: #fff; border: none; border-radius: 5px; font-size: 1rem; cursor: pointer; }
        .submit-btn:hover { background: #b7791f; }
        .logout-btn { background: #e53e3e; color: #fff; padding: 0.8rem 1.5rem; text-decoration: none; border-radius: 5px; }
        .logout-btn:hover { background: #c53030; }
        .message-box { margin-top: 1rem; }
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
                <p><strong>邮箱：</strong><?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>账户余额：</strong><span style="color: #38a169; font-weight: bold; font-size: 1.2rem;"><?php echo number_format($user['money'], 2); ?></span> 元</p>
            </div>
            <div class="form-section">
                <h4>修改邮箱</h4>
                <form method="get">
                    <input type="hidden" name="action" value="change_email">
                    <div class="form-group">
                        <label>新邮箱</label>
                        <input type="email" name="email" required>
                    </div>
                    <button type="submit" class="submit-btn">确认修改</button>
                </form>
            </div>
            <div class="form-section">
                <h4>转账</h4>
                <form method="get">
                    <input type="hidden" name="action" value="transfer">
                    <div class="form-group">
                        <label>收款人</label>
                        <input type="text" name="to_user" required>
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
                        <input type="number" name="amount" step="0.01" min="0.01" required>
                    </div>
                    <button type="submit" class="submit-btn">确认转账</button>
                </form>
            </div>
        <?php else: ?>
            <p style="color:red">获取用户信息失败</p>
        <?php endif; ?>
        <div class="message-box"><?php echo $message; ?></div>
    </div>
</div>
</body>
</html>