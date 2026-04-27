<?php
$current_level = 'blacklist';
include_once '../../config.php';

$result = '';
$error = '';
$block_msg = '';
$cmd_full = '';
$is_windows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
$ping_count = $is_windows ? '-n 2' : '-c 2';

if (isset($_POST['ip'])) {
    $ip = $_POST['ip'];
    $raw_ip = $ip;

    $ip = preg_replace('/\s+/', '', $ip);
    $black_list = [';', '&&', '||', '&', '`', '$', '(', ')', '>', '<'];
    foreach ($black_list as $char) {
        if (strpos($ip, $char) !== false) {
            $block_msg = "🚫 非法字符被拦截！禁止使用 {$char}";
            goto end;
        }
    }
    
    $keyword_black = ['whoami', 'cat', 'ls', 'dir', 'ipconfig', 'ifconfig'];
    foreach ($keyword_black as $keyword) {
        if (stripos($ip, $keyword) !== false) {
            $block_msg = "🚫 非法关键字被拦截！禁止使用 {$keyword}";
            goto end;
        }
    }

    $cmd = "ping " . $ping_count . " " . $ip;
    $cmd_full = $cmd;
    
    $raw_result = shell_exec($cmd);
    if ($is_windows && $raw_result !== null && $raw_result !== false) {
        $result = mb_convert_encoding($raw_result, 'UTF-8', 'GBK');
    } else {
        $result = $raw_result;
    }
    
    if ($result === null || $result === false || trim($result) === '') {
        $error = "命令执行失败！<br>完整执行命令：" . htmlspecialchars($cmd_full) . "<br>提示：空格、分号、部分关键字已被过滤";
    }

    end:
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less 03: 黑名单过滤绕过</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', 'Segoe UI', sans-serif; padding: 2rem; }
        .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        input { padding: 0.5rem; margin-right: 0.5rem; border: 1px solid #cbd5e0; border-radius: 4px; width: 300px; }
        button[type="submit"] { padding: 0.5rem 1rem; background: #e36209; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .result { margin-top: 1.5rem; padding: 1rem; background: #f7fafc; border-radius: 5px; font-family: 'Consolas', monospace; white-space: pre-wrap; }
        .error { margin-top: 1rem; padding: 1rem; background: #fed7d7; color: #742a2a; border-radius: 5px; }
        .block-msg { margin-top: 1rem; padding: 1rem; background: #fef5e7; color: #9c4221; border-left: 4px solid #ed8936; border-radius: 4px; }
        .code-container { margin-top: 1.5rem; border-radius: 8px; overflow: hidden; background: #282c34; }
        .code-container pre { margin: 0; padding: 1.5rem; overflow-x: auto; line-height: 1.7; font-size: 0.95rem; font-family: 'Consolas', 'Monaco', 'Courier New', monospace; }
    </style>
</head>
<body>
    <div class="box">
        <?php include '../rce_nav.php'; ?>
        <h3 style="margin-bottom: 1rem;">网络诊断工具 (安全加固版)</h3>
        <form method="post">
            目标 IP: <input type="text" name="ip" placeholder="请输入 IP 地址" value="127.0.0.1">
            <button type="submit">执行 Ping</button>
        </form>
        <?php if ($block_msg): ?>
            <div class="block-msg"><?php echo $block_msg; ?></div>
        <?php endif; ?>
        <?php if ($result): ?>
            <div class="result"><?php echo htmlspecialchars($result); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <button type="button" onclick="toggleCode()" id="codeBtn" style="margin-top:1.5rem;padding:0.6rem 1.2rem;background:#2d3748;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:0.95rem;">显示漏洞源代码</button>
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