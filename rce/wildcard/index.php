<?php
$current_level = 'wildcard';
include_once '../../config.php';

$result = '';
$error = '';
$cmd_full = '';
$is_windows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

$flag_files = glob('flag_*.txt');
if (empty($flag_files)) {
    $test_file = 'flag_'.md5(time()).'.txt';
    file_put_contents($test_file, "Wow~ RCE Wildcard Bypass Success!\nFlag: RCE_WILDCARD_BYPASS_2026\n");
} else {
    $test_file = $flag_files[0];
}

if (isset($_POST['cmd'])) {
    $cmd = $_POST['cmd'];
    $trimmed_cmd = trim($cmd);
    
    $is_linux_allow = strtolower(substr($trimmed_cmd, 0, 3)) === 'cat';
    $is_windows_allow = strtolower(substr($trimmed_cmd, 0, 4)) === 'more';
    
    if (!$is_linux_allow && !$is_windows_allow) {
        $error = "命令执行失败！<br>试试用文件查看命令来读取目标文件内容";
    } else {
        $cmd_full = $cmd . ' 2>&1';
        $raw_result = shell_exec($cmd_full);
        
        if ($raw_result !== null && $raw_result !== false && trim($raw_result) !== '') {
            if ($is_windows) {
                $result = mb_convert_encoding($raw_result, 'UTF-8', 'GBK');
            } else {
                $result = $raw_result;
            }
        } else {
            $error = "命令执行失败！<br>完整执行命令：" . htmlspecialchars($cmd_full) . "<br>提示：试试用通配符匹配 flag_*.txt 文件";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less 04: 通配符匹配绕过</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', 'Segoe UI', sans-serif; padding: 2rem; }
        .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        input { padding: 0.5rem; margin-right: 0.5rem; border: 1px solid #cbd5e0; border-radius: 4px; width: 300px; }
        button[type="submit"] { padding: 0.5rem 1rem; background: #e36209; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .result { margin-top: 1.5rem; padding: 1rem; background: #f7fafc; border-radius: 5px; font-family: 'Consolas', monospace; white-space: pre-wrap; }
        .error { margin-top: 1rem; padding: 1rem; background: #fed7d7; color: #742a2a; border-radius: 5px; }
        .hint { margin-bottom: 1rem; padding: 1rem; background: #e6fffa; color: #234e52; border-radius: 5px; }
        .code-container { margin-top: 1.5rem; border-radius: 8px; overflow: hidden; background: #282c34; }
        .code-container pre { margin: 0; padding: 1.5rem; overflow-x: auto; line-height: 1.7; font-size: 0.95rem; font-family: 'Consolas', 'Monaco', 'Courier New', monospace; }
    </style>
</head>
<body>
    <div class="box">
        <?php include '../rce_nav.php'; ?>
        <div class="hint">💡 提示：当前目录下有一个 flag 文件，试试用通配符读取它！</div>
        <h3 style="margin-bottom: 1rem;">文件查看器</h3>
        <form method="post">
            输入命令: <input type="text" name="cmd" placeholder="输入命令" value="">
            <button type="submit">执行</button>
        </form>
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