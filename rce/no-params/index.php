<?php
$current_level = 'no-params';
include_once '../../config.php';

$result = '';
$error = '';
$is_windows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

$test_file = 'flag_no_params.txt';
if (!file_exists($test_file)) {
    file_put_contents($test_file, "Wow~ RCE No-Params Bypass Success!\nFlag: RCE_NO_PARAMS_BYPASS_2026\n");
}

if (isset($_GET['code'])) {
    $code = $_GET['code'];
    
    if (preg_match('/[\'\"0-9\$]/', $code)) {
        $error = "禁止使用引号、数字、变量！只能使用无参函数嵌套组合";
        goto end;
    }
    
    ob_start();
    try {
        eval($code . ';');
        $raw_result = ob_get_clean();
        if ($is_windows && $raw_result !== null && $raw_result !== false) {
            $result = mb_convert_encoding($raw_result, 'UTF-8', 'GBK');
        } else {
            $result = $raw_result;
        }
    } catch (ParseError $e) {
        ob_end_clean();
        $error = "PHP 语法错误：" . htmlspecialchars($e->getMessage());
    } catch (Throwable $e) {
        ob_end_clean();
        $error = "执行错误：" . htmlspecialchars($e->getMessage());
    }
    
    end:
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less 07: 无参命令执行</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', 'Segoe UI', sans-serif; padding: 2rem; }
        .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        input { padding: 0.5rem; margin-right: 0.5rem; border: 1px solid #cbd5e0; border-radius: 4px; width: 600px; }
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
        <div class="hint">💡 提示：试试通过无参函数的组合来完成你的任务<br>有些操作可能被直接禁止，但或许可以通过其他方式间接实现</div>
        <h3 style="margin-bottom: 1rem;">无参函数测试器</h3>
        <form method="get">
            输入代码 (无需php标签): <input type="text" name="code" placeholder="输入无参函数组合">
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