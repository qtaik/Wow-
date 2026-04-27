<?php
session_start();
include_once '../../config.php';

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
$error_msg = '';
$success_msg = '';
$all_users = [];

function check_login() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

if (!check_login()) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_user'])) {
        $username = trim($_POST['username']);
        $password = md5(trim($_POST['password']));
        $role = trim($_POST['role']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $balance = floatval($_POST['balance']);
        
        $stmt = mysqli_prepare($link, "INSERT INTO privilege_users (username, password, role, email, phone, balance) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssssd", $username, $password, $role, $email, $phone, $balance);
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "✅ 用户创建成功";
        } else {
            $error_msg = "❌ 用户创建失败：" . mysqli_error($link);
        }
        mysqli_stmt_close($stmt);
    }

    if (isset($_POST['delete_user'])) {
        $delete_id = intval($_POST['delete_id']);
        if ($delete_id != 1) {
            mysqli_query($link, "DELETE FROM privilege_users WHERE id = $delete_id");
            $success_msg = "✅ 用户删除成功";
        } else {
            $error_msg = "❌ 禁止删除超级管理员账户";
        }
    }

    if (isset($_POST['update_user'])) {
        $update_id = intval($_POST['update_id']);
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $balance = floatval($_POST['balance']);
        
        $stmt = mysqli_prepare($link, "UPDATE privilege_users SET username=?, email=?, phone=?, balance=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssssi", $username, $email, $phone, $balance, $update_id);
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "✅ 用户信息修改成功";
        } else {
            $error_msg = "❌ 用户信息修改失败";
        }
        mysqli_stmt_close($stmt);
    }
}

$result = mysqli_query($link, "SELECT * FROM privilege_users ORDER BY id");
while ($row = mysqli_fetch_assoc($result)) {
    $all_users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>超级管理后台</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', 'Segoe UI', sans-serif; padding: 2rem; }
        .box { max-width: 1200px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        input, select { padding: 0.5rem; margin-bottom: 1rem; border: 1px solid #cbd5e0; border-radius: 4px; width: 100%; max-width: 300px; }
        button[type="submit"], .btn { padding: 0.6rem 1.2rem; background: #f6ad55; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; margin-right: 0.5rem; text-decoration: none; display: inline-block; }
        button[type="submit"]:hover, .btn:hover { background: #ed8936; }
        .back-btn { background: #2d3748; }
        .danger-btn { background: #e53e3e; padding: 0.3rem 0.6rem; font-size: 0.8rem; }
        .edit-btn { background: #38a169; padding: 0.3rem 0.6rem; font-size: 0.8rem; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .admin-header h2 { margin: 0; color: #2d3748; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; margin: 1.5rem 0; }
        .form-card { padding: 1.5rem; background: #f7fafc; border-radius: 8px; border-left: 4px solid #f6ad55; }
        .form-card h4 { margin-top: 0; margin-bottom: 1rem; color: #2d3748; }
        .user-table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
        .user-table th, .user-table td { border: 1px solid #cbd5e0; padding: 0.8rem; text-align: left; }
        .user-table th { background: #edf2f7; font-weight: 600; }
        .error-msg { margin-top: 1rem; padding: 1rem; background: #fed7d7; color: #c53030; border-left: 4px solid #e53e3e; border-radius: 4px; }
        .success-msg { margin-top: 1rem; padding: 1rem; background: #c6f6d5; color: #22543d; border-left: 4px solid #38a169; border-radius: 4px; }
        .warn-box { margin-top: 1.5rem; padding: 1rem; background: #fff5f5; color: #c53030; border-radius: 5px; border-left: 4px solid #e53e3e; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="box">
        <?php include_once '../privilege_nav.php'; ?>
        <div class="admin-header">
            <h2>🔐 超级管理后台</h2>
            <a href="index.php" class="btn back-btn">← 返回个人中心</a>
        </div>

        <?php if ($error_msg): ?><div class="error-msg"><?php echo $error_msg; ?></div><?php endif; ?>
        <?php if ($success_msg): ?><div class="success-msg"><?php echo $success_msg; ?></div><?php endif; ?>

        <div class="warn-box">
            <strong>⚠️ 越权成功提示：</strong>你当前登录的用户是 <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>，角色是 <strong><?php echo htmlspecialchars($_SESSION['role']); ?></strong>，已成功越权访问超级管理员后台！
        </div>

        <div class="form-grid">
            <div class="form-card">
                <h4>创建新用户</h4>
                <form method="post">
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">用户名：</label>
                        <input type="text" name="username" placeholder="必填" required>
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">密码：</label>
                        <input type="password" name="password" placeholder="必填" required>
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">用户角色：</label>
                        <select name="role">
                            <option value="user">普通用户</option>
                            <option value="admin">管理员</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">邮箱：</label>
                        <input type="email" name="email" placeholder="选填">
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">手机号：</label>
                        <input type="text" name="phone" placeholder="选填">
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">账户余额：</label>
                        <input type="number" name="balance" step="0.01" min="0" value="0">
                    </div>
                    <button type="submit" name="create_user">创建用户</button>
                </form>
            </div>

            <div class="form-card">
                <h4>修改用户信息</h4>
                <form method="post">
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">用户ID：</label>
                        <input type="number" name="update_id" placeholder="必填" required>
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">新用户名：</label>
                        <input type="text" name="username" placeholder="必填" required>
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">新邮箱：</label>
                        <input type="email" name="email" placeholder="选填">
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">新手机号：</label>
                        <input type="text" name="phone" placeholder="选填">
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:0.3rem;">新余额：</label>
                        <input type="number" name="balance" step="0.01" min="0" value="0">
                    </div>
                    <button type="submit" name="update_user">修改用户</button>
                </form>
            </div>
        </div>

        <h4 style="margin-top:2rem;">全平台用户列表</h4>
        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户名</th>
                    <th>角色</th>
                    <th>邮箱</th>
                    <th>手机号</th>
                    <th>余额</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_users as $user): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo htmlspecialchars($user['role']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                    <td>¥<?php echo htmlspecialchars($user['balance']); ?></td>
                    <td>
                        <form method="post" style="display:inline;margin:0 0.2rem;">
                            <input type="hidden" name="delete_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" name="delete_user" class="danger-btn" <?php echo $user['id'] == 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''; ?>>删除</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>