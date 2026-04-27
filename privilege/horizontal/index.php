<?php
session_start();
$current_level = 'horizontal';
include_once '../../config.php';
$error_msg = '';
$success_msg = '';
$user_info = null;
$is_logged_in = false;
$all_normal_users = [];

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);

function get_all_normal_users($link) {
    $users = [];
    $query = "SELECT id, username FROM privilege_users WHERE role = 'user' ORDER BY id";
    $result = mysqli_query($link, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
    return $users;
}

function reset_privilege_data($link) {
    $reset_query = "UPDATE privilege_users SET 
        email = CASE id 
            WHEN 2 THEN 'user1@wow.com'
            WHEN 3 THEN 'user2@wow.com'
            ELSE email
        END,
        phone = CASE id 
            WHEN 2 THEN '13800138001'
            WHEN 3 THEN '13800138002'
            ELSE phone
        END,
        balance = CASE id 
            WHEN 2 THEN 1000.00
            WHEN 3 THEN 2000.00
            ELSE balance
        END
        WHERE id IN (2,3)";
    mysqli_query($link, $reset_query);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = md5(trim($_POST['password']));
    
    $query = "SELECT * FROM privilege_users WHERE username = '$username' AND password = '$password' AND role = 'user'";
    $result = mysqli_query($link, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['privilege_user_id'] = $user['id'];
        $_SESSION['privilege_username'] = $user['username'];
        $is_logged_in = true;
        header("Location: index.php");
        exit;
    } else {
        $error_msg = "用户名或密码错误";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transfer'])) {
    if (!isset($_SESSION['privilege_user_id'])) {
        $error_msg = "请先登录";
    } else {
        $is_logged_in = true;
        $to_user_id = intval($_POST['to_user_id']);
        $amount = floatval($_POST['amount']);
        
        if ($amount <= 0) {
            $error_msg = "转账金额必须大于0";
        } else {
            $current_user_id = $_SESSION['privilege_user_id'];
            $target_user_id = isset($_GET['id']) ? intval($_GET['id']) : $_SESSION['privilege_user_id'];
            
            if ($target_user_id == 1) {
                $error_msg = "权限不足";
            } else {
                $check_balance_query = "SELECT balance FROM privilege_users WHERE id = $target_user_id";
                $balance_result = mysqli_query($link, $check_balance_query);
                
                if (!$balance_result) {
                    $error_msg = "查询余额失败";
                } else {
                    $current_balance = mysqli_fetch_assoc($balance_result)['balance'];
                
                    if ($current_balance < $amount) {
                        $error_msg = "余额不足";
                    } else {
                        mysqli_begin_transaction($link);
                        
                        $deduct_query = "UPDATE privilege_users SET balance = balance - $amount WHERE id = $target_user_id";
                        mysqli_query($link, $deduct_query);
                        
                        $add_query = "UPDATE privilege_users SET balance = balance + $amount WHERE id = $to_user_id AND role = 'user'";
                        mysqli_query($link, $add_query);
                        
                        mysqli_commit($link);
                        $success_msg = "转账成功";
                    }
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modify_info'])) {
    if (!isset($_SESSION['privilege_user_id'])) {
        $error_msg = "请先登录";
    } else {
        $is_logged_in = true;
        $target_user_id = isset($_GET['id']) ? intval($_GET['id']) : $_SESSION['privilege_user_id'];
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        
        $update_query = "UPDATE privilege_users SET email = '$email', phone = '$phone' WHERE id = $target_user_id AND role = 'user'";
        mysqli_query($link, $update_query);
        
        $success_msg = "个人信息修改成功";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_data'])) {
    if (!isset($_SESSION['privilege_user_id'])) {
        $error_msg = "请先登录";
    } else {
        $is_logged_in = true;
        reset_privilege_data($link);
        $success_msg = "数据重置成功";
    }
}

if (isset($_SESSION['privilege_user_id'])) {
    $is_logged_in = true;
    $all_normal_users = get_all_normal_users($link);
    
    $target_user_id = isset($_GET['id']) ? intval($_GET['id']) : $_SESSION['privilege_user_id'];
    
    if ($target_user_id == 1) {
        $target_user_id = $_SESSION['privilege_user_id'];
    }
    
    $query = "SELECT * FROM privilege_users WHERE id = $target_user_id AND role = 'user'";
    $result = mysqli_query($link, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $user_info = mysqli_fetch_assoc($result);
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Less 01: 横向越权</title>
  <style>
    body {
      background: #edf2f7;
      font-family: 'Inter', 'Segoe UI', sans-serif;
      padding: 2rem;
    }
    .box {
      max-width: 1000px;
      margin: 0 auto;
      background: #fff;
      padding: 2rem;
      border-radius: 10px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    input, select {
      padding: 0.5rem;
      margin-bottom: 1rem;
      border: 1px solid #cbd5e0;
      border-radius: 4px;
      width: 100%;
      max-width: 300px;
    }
    button[type="submit"] {
      padding: 0.6rem 1.2rem;
      background: #f6ad55;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 1rem;
      transition: background 0.2s;
    }
    button[type="submit"]:hover {
      background: #ed8936;
    }
    .logout-btn, .reset-btn {
      padding: 0.4rem 0.8rem;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 0.9rem;
      text-decoration: none;
      display: inline-block;
      margin-bottom: 1rem;
      margin-right: 0.5rem;
    }
    .logout-btn {
      background: #e53e3e;
    }
    .logout-btn:hover {
      background: #c53030;
    }
    .reset-btn {
      background: #805ad5;
    }
    .reset-btn:hover {
      background: #6b46c1;
    }
    .user-card {
      margin-top: 1.5rem;
      padding: 1.5rem;
      background: #f7fafc;
      border-radius: 8px;
      border-left: 4px solid #f6ad55;
    }
    .user-card h4 {
      margin-bottom: 1rem;
      color: #2d3748;
    }
    .user-info-item {
      margin-bottom: 0.5rem;
      color: #4a5568;
    }
    .function-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.5rem;
      margin-top: 1.5rem;
    }
    .function-card {
      padding: 1.5rem;
      background: #fff5f5;
      border-radius: 8px;
      border-left: 4px solid #ed8936;
    }
    .function-card h4 {
      margin-bottom: 1rem;
      color: #c05621;
    }
    .error-msg {
      margin-top: 1rem;
      padding: 1rem;
      background: #fed7d7;
      color: #c53030;
      border-left: 4px solid #e53e3e;
      border-radius: 4px;
    }
    .success-msg {
      margin-top: 1rem;
      padding: 1rem;
      background: #c6f6d5;
      color: #22543d;
      border-left: 4px solid #38a169;
      border-radius: 4px;
    }
    .code-container {
      margin-top: 1.5rem;
      border-radius: 8px;
      overflow: hidden;
      background: #282c34;
    }
    .code-container pre {
      margin: 0;
      padding: 1.5rem;
      overflow-x: auto;
      line-height: 1.7;
      font-size: 0.95rem;
      font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
    }
    @media (max-width: 768px) {
      .function-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <div class="box">
    <?php include '../privilege_nav.php'; ?>
    
    <?php if (!$is_logged_in): ?>
      <h3 style="margin-bottom:1rem;">用户登录</h3>
      <form method="post">
        <div>
          <label style="display:block;margin-bottom:0.3rem;">用户名：</label>
          <input type="text" name="username" placeholder="请输入用户名（测试账号：user1）">
        </div>
        <div>
          <label style="display:block;margin-bottom:0.3rem;">密码：</label>
          <input type="password" name="password" placeholder="请输入密码（测试密码：user123）">
        </div>
        <button type="submit" name="login">登录</button>
      </form>
    <?php else: ?>
      <a href="index.php?logout=1" class="logout-btn">退出登录</a>
      <form method="post" style="display:inline;">
        <button type="submit" name="reset_data" class="reset-btn">🔄 重置测试数据</button>
      </form>
      <p style="margin-bottom:1rem;">当前登录用户：<strong><?php echo htmlspecialchars($_SESSION['privilege_username']); ?></strong>（ID: <?php echo $_SESSION['privilege_user_id']; ?>）</p>
      
      <?php if ($user_info): ?>
        <div class="user-card">
          <h4>用户信息（ID: <?php echo $user_info['id']; ?>）</h4>
          <div class="user-info-item">用户名：<?php echo htmlspecialchars($user_info['username']); ?></div>
          <div class="user-info-item">角色：<?php echo htmlspecialchars($user_info['role']); ?></div>
          <div class="user-info-item">邮箱：<?php echo htmlspecialchars($user_info['email']); ?></div>
          <div class="user-info-item">手机号：<?php echo htmlspecialchars($user_info['phone']); ?></div>
          <div class="user-info-item">账户余额：<strong style="color:#c53030;font-size:1.1rem;">¥<?php echo htmlspecialchars($user_info['balance']); ?></strong></div>
        </div>
      <?php endif; ?>

      <div class="function-grid">
        <div class="function-card">
          <h4>💰 转账功能</h4>
          <form method="post">
            <div>
              <label style="display:block;margin-bottom:0.3rem;">选择收款人：</label>
              <select name="to_user_id">
                <?php foreach ($all_normal_users as $u): ?>
                  <option value="<?php echo $u['id']; ?>">
                    <?php echo htmlspecialchars($u['username']); ?> (ID: <?php echo $u['id']; ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label style="display:block;margin-bottom:0.3rem;">转账金额：</label>
              <input type="number" name="amount" step="0.01" min="0.01" placeholder="请输入转账金额">
            </div>
            <button type="submit" name="transfer">确认转账</button>
          </form>
        </div>

        <div class="function-card">
          <h4>✏️ 修改当前页面用户的信息</h4>
          <form method="post">
            <div>
              <label style="display:block;margin-bottom:0.3rem;">新邮箱：</label>
              <input type="email" name="email" value="<?php echo htmlspecialchars($user_info['email']); ?>" placeholder="请输入新邮箱">
            </div>
            <div>
              <label style="display:block;margin-bottom:0.3rem;">新手机号：</label>
              <input type="text" name="phone" value="<?php echo htmlspecialchars($user_info['phone']); ?>" placeholder="请输入新手机号">
            </div>
            <button type="submit" name="modify_info">保存修改</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
      <div class="error-msg"><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <?php if ($success_msg): ?>
      <div class="success-msg"><?php echo $success_msg; ?></div>
    <?php endif; ?>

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
  </div>
</body>
</html>