<?php
$current_level = 'dynamic-call';
include_once '../../config.php';

$result = '';
$error = '';
$is_windows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';


$func = $_GET['func'] ?? '';
$param1 = $_GET['param1'] ?? '';
$param2 = $_GET['param2'] ?? '';

if (!empty($func)) {
    $black_funcs = ['eval', 'assert', 'system', 'exec', 'shell_exec', 'passthru', 'popen', 'proc_open', 'create_function'];
    if (in_array(strtolower($func), $black_funcs)) {
        $error = "非法函数！禁止直接使用 " . htmlspecialchars($func) . "，试试通过回调函数间接调用";
    } else {
        ob_start();
        try {
            if (function_exists($func)) {
                if (!empty($param2)) {
                    $func($param1, $param2);
                } else {
                    $func($param1);
                }
                $raw_result = ob_get_clean();
                if ($is_windows && $raw_result !== null && $raw_result !== false) {
                    $result = mb_convert_encoding($raw_result, 'UTF-8', 'GBK');
                } else {
                    $result = $raw_result;
                }
            } else {
                ob_end_clean();
                $error = "函数不存在：" . htmlspecialchars($func);
            }
        } catch (Throwable $e) {
            ob_end_clean();
            $error = "执行错误：" . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less 06: 动态函数调用</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', 'Segoe UI', sans-serif; padding: 2rem; }
        .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        input { padding: 0.5rem; margin-right: 0.5rem; border: 1px solid #cbd5e0; border-radius: 4px; width: 180px; }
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
        <div class="hint">💡 提示：试试通过不同的函数调用方式来执行你的命令<br>有些函数可能被直接禁止，但或许可以通过其他方式间接调用</div>
        <h3 style="margin-bottom: 1rem;">函数调用测试器</h3>
        <form method="get">
            函数名: <input type="text" name="func" placeholder="输入函数名">
            参数1: <input type="text" name="param1" placeholder="输入参数1">
            参数2: <input type="text" name="param2" placeholder="输入参数2">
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