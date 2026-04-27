<?php
//靶场初始化安装脚本
include_once 'config.php';

// 初始化提示信息
$message = "";
$link = null;

// 点击安装按钮后执行核心逻辑
if (isset($_POST['install'])) {
    // ================== 1. 验证数据库连接==================
    $link = @mysqli_connect(DBHOST, DBUSER, DBPW);
    if (!$link) {
        $message = "<p style='color:red'>❌ 数据库连接失败！请检查 config.php 里的账号密码是否正确，确认MySQL已启动</p>";
        goto end; // 连接失败直接终止
    }
    $message .= "<p style='color:green'>✅ 数据库连接成功！</p>";

    // ================== 2. 创建靶场数据库==================
    // 先删除已存在的靶场数据库，避免重复安装导致表结构冲突
    $drop_db_sql = "DROP DATABASE IF EXISTS " . DBNAME;
    if (!mysqli_query($link, $drop_db_sql)) {
        $message = "<p style='color:red'>❌ 旧数据库清理失败！请检查MySQL账号是否有操作权限</p>";
        goto end;
    }
    // 创建新的靶场数据库
    $create_db_sql = "CREATE DATABASE " . DBNAME . " DEFAULT CHARACTER SET utf8mb4;";
    if (!mysqli_query($link, $create_db_sql)) {
        $message = "<p style='color:red'>❌ 靶场数据库创建失败！请检查MySQL账号权限</p>";
        goto end;
    }
    $message .= "<p style='color:green'>✅ 靶场数据库 " . DBNAME . " 创建成功！</p>";

    // ================== 3. 选中数据库，创建所有漏洞场景需要的表==================
    mysqli_select_db($link, DBNAME); // 选中刚创建的靶场库

    // 3.1 创建 SQL注入 所需的 users 表（对应sqli文件夹的关卡）
    $create_users_table = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '用户ID',
        `username` VARCHAR(30) NOT NULL COMMENT '用户名',
        `password` VARCHAR(64) NOT NULL COMMENT '密码',
        `email` VARCHAR(100) DEFAULT NULL COMMENT '邮箱',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='SQL注入测试用户表';";
    mysqli_query($link, $create_users_table);

    // 3.2 创建 存储型XSS 所需的 message 表（对应xss文件夹的关卡）
    $create_xss_table = "CREATE TABLE IF NOT EXISTS `xss_message` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '留言ID',
        `content` VARCHAR(255) NOT NULL COMMENT '留言内容',
        `username` VARCHAR(30) DEFAULT '匿名用户' COMMENT '留言用户',
        `create_time` DATETIME NOT NULL COMMENT '留言时间',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='存储型XSS测试留言表';";
    mysqli_query($link, $create_xss_table);

    // 3.3 创建 HTTP头部注入 所需的 http_log 表
    $create_http_log_table = "CREATE TABLE IF NOT EXISTS `http_log` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '日志ID',
        `user_agent` VARCHAR(255) DEFAULT NULL COMMENT '浏览器UA',
        `referer` VARCHAR(255) DEFAULT NULL COMMENT '来源地址',
        `cookie` TEXT DEFAULT NULL COMMENT '会话Cookie',
        `ip_address` VARCHAR(50) DEFAULT NULL COMMENT '访问IP',
        `create_time` DATETIME NOT NULL COMMENT '访问时间',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='HTTP头部注入测试日志表';";
    mysqli_query($link, $create_http_log_table);

    // 3.4 二次注入专用表
    $create_second_injection_table = "CREATE TABLE IF NOT EXISTS `member` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '会员ID',
        `username` VARCHAR(30) NOT NULL COMMENT '用户名',
        `password` VARCHAR(64) NOT NULL COMMENT '密码',
        `phone` VARCHAR(20) DEFAULT NULL COMMENT '手机号',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='二次注入测试会员表';";
    mysqli_query($link, $create_second_injection_table);

    // 3.5 ORDER BY 注入专用表（商品表）
    $create_order_table = "CREATE TABLE IF NOT EXISTS `goods` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '商品ID',
        `name` VARCHAR(50) NOT NULL COMMENT '商品名',
        `price` INT NOT NULL COMMENT '价格',
        `stock` INT NOT NULL COMMENT '库存',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='ORDER BY注入测试商品表';";
    mysqli_query($link, $create_order_table);

    //3.7 WAF-Bypass 注入专用表
    $create_wafbypass_table = "CREATE TABLE IF NOT EXISTS `waf_bypass_log`(
        id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '日志ID',
        username VARCHAR(50) NOT NULL COMMENT '登录用户名',
        login_time DATETIME NOT NULL COMMENT '登录时间',
        ip_address VARCHAR(50) NOT NULL COMMENT '访问IP',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='WAF绕过测试日志表';";
    mysqli_query($link, $create_wafbypass_table);

    // 3.8 CSRF专用用户表
    $create_csrf_users_table = "CREATE TABLE IF NOT EXISTS `csrf_users` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '用户ID',
        `username` VARCHAR(30) NOT NULL COMMENT '用户名',
        `password` VARCHAR(64) NOT NULL COMMENT '密码',
        `email` VARCHAR(100) DEFAULT NULL COMMENT '邮箱',
        `money` DECIMAL(10,2) DEFAULT 10000.00 COMMENT '账户余额',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='CSRF测试专用用户表';";
    mysqli_query($link, $create_csrf_users_table);

    // 3.9 CSRF Token表
    $create_csrf_tokens_table = "CREATE TABLE IF NOT EXISTS `csrf_tokens` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Token ID',
        `token` VARCHAR(32) NOT NULL COMMENT 'Token值',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
        `used` TINYINT(1) DEFAULT 0 COMMENT '是否已使用',
        PRIMARY KEY (`id`),
        UNIQUE KEY `token` (`token`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='CSRF Token存储表';";
    mysqli_query($link, $create_csrf_tokens_table);

    // 3.10 越权漏洞专用用户表
    $create_privilege_users_table = "CREATE TABLE IF NOT EXISTS `privilege_users` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '用户ID',
        `username` VARCHAR(30) NOT NULL COMMENT '用户名',
        `password` VARCHAR(64) NOT NULL COMMENT '密码',
        `role` ENUM('user','admin') NOT NULL DEFAULT 'user' COMMENT '角色：user普通用户/admin管理员',
        `email` VARCHAR(100) DEFAULT NULL COMMENT '邮箱',
        `phone` VARCHAR(20) DEFAULT NULL COMMENT '手机号',
        `balance` DECIMAL(10,2) DEFAULT 0.00 COMMENT '账户余额',
        PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='越权漏洞测试用户表';";
    mysqli_query($link, $create_privilege_users_table);

    // 后续新增其他漏洞，只需要在这里加建表语句即可
    $message .= "<p style='color:green'>✅ 所有漏洞场景数据表创建成功！</p>";

    // ================== 4. 插入测试数据==================
    // 给users表插入测试用户，用于SQL注入关卡测试
    $insert_test_user = "INSERT INTO `users` (`username`, `password`, `email`) VALUES 
        ('admin', MD5('admin123'), 'admin@wow.com'),
        ('Wow', MD5('wow123'), 'Wow@wow.com'),
        ('Miku', MD5('miku39'), 'Miku@wow.com'),
        ('test', MD5('test123'), 'test@wow.com');";
    mysqli_query($link, $insert_test_user);

    // 插入商品测试数据
    $insert_goods_data = "INSERT INTO `goods` (`name`, `price`, `stock`) VALUES 
        ('iPhone 99', 9999, 100),
        ('MacBook Pro', 19999, 50),
        ('AirPods', 1999, 200),
        ('iPad', 4999, 150);";
    mysqli_query($link, $insert_goods_data);

    // 插入二次注入测试数据
    $insert_member_data = "INSERT INTO `member` (`username`, `password`, `phone`) VALUES 
        ('admin', MD5('admin123'), '13800138000'),
        ('Wow', MD5('wow123'), '13900139000'),
        ('Miku', MD5('miku39'), '13800138001'),
        ('test', MD5('test123'), '13700137000');";
    mysqli_query($link, $insert_member_data);

    // 插入WAF-Bypass最终关超强难管理员数据 
    $insert_waf_admin_data = "INSERT INTO `waf_admin` (`username`, `password`) VALUES
    ('W4f_Byp4ss_Ch4ll3ng3_2026', MD5('$2a$12$EixZaYb4xU58Gpq1R0yWbeb00LU5qUaK6x4h5l6K7j8L9M0n1O2p3Q4r5S6t7U8v9W')),
    ('Ultimate_Admin_999', MD5('CTF2026!@#$%^&*()_+-=[]{}|;:,.<>?~`'));";
    mysqli_query($link, $insert_waf_admin_data);

    // 插入CSRF测试用户数据
    $insert_csrf_user_data = "INSERT INTO `csrf_users` (`username`, `password`, `email`, `money`) VALUES 
        ('admin', 'admin123', 'admin@wow.com', 9999999.99),
        ('Wow', 'wow123', 'Wow@wow.com', 150000.25),
        ('Miku', 'miku39', 'Miku@wow.com', 393939.39),
        ('hacker', 'hacker123', 'hacker@wow.com', 100.75);";
    mysqli_query($link, $insert_csrf_user_data);

    // 插入越权测试用户数据
    $insert_privilege_user_data = "INSERT INTO `privilege_users` (`username`, `password`, `role`, `email`, `phone`, `balance`) VALUES 
        ('admin', MD5('admin123'), 'admin', 'admin@wow.com', '13800138000', 999999.99),
        ('user1', MD5('user123'), 'user', 'user1@wow.com', '13800138001', 1000.00),
        ('user2', MD5('user456'), 'user', 'user2@wow.com', '13800138002', 2000.00);";
    mysqli_query($link, $insert_privilege_user_data);

    $message .= "<p style='color:green'>✅ 测试数据插入成功！</p>";
    $message .= "<p style='color:green;font-weight:bold'>🎉 靶场初始化完成！<a href='index.php'>点击这里返回首页</a></p>";

    end:
}
?>

<!-- 安装页面UI-->
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wow~ 靶场初始化</title>
    <style>
        :root {
            --primary-color: #2d3748;
            --bg-color: #edf2f7;
            --card-bg: #ffffff;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', 'Segoe UI', sans-serif; }
        body { background-color: var(--bg-color); color: #333; line-height: 1.6; }
        header {
            background: var(--primary-color);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo { font-size: 1.8rem; font-weight: bold; letter-spacing: 1px; }
        .logo span { color: #f6ad55; }
        .container {
            max-width: 800px;
            margin: 3rem auto;
            padding: 0 2rem;
        }
        .install-card {
            background: var(--card-bg);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .install-card h2 { margin-bottom: 1.5rem; color: var(--primary-color); }
        .step-list { margin-bottom: 2rem; line-height: 2; }
        .install-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
        }
        .install-btn:hover { background: #1a202c; }
        .message-box { margin-top: 2rem; }
    </style>
</head>
<body>
<header>
    <div class="header-content">
        <div class="logo">Wo<span>w~</span></div>
        <div style="font-size: 0.9rem; opacity: 0.8;">靶场初始化</div>
    </div>
</header>

<div class="container">
    <div class="install-card">
        <h2>靶场一键初始化</h2>
        <div class="step-list">
            <p>📌 安装前请确认：</p>
            <p>1. 已启动 phpstudy 的 Apache 和 MySQL 服务</p>
            <p>2. 已修改 config.php 中的数据库配置，和你的phpstudy信息匹配</p>
            <p>3. 安装会自动创建靶场数据库，无需手动新建</p>
        </div>

        <form method="post">
            <button type="submit" name="install" class="install-btn">一键安装/初始化靶场</button>
        </form>

        <div class="message-box">
            <?php echo $message; ?>
        </div>
    </div>
</div>
</body>
</html>