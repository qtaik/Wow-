<?php
$current_level = 'bypass';
include_once '../../config.php';

$data = '';
$input = '';
$block_msg = '';

if (isset($_GET['content'])) {
    $input = $_GET['content'];
    $filter_content = $input;
    $filter_content = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $filter_content);
    $filter_content = preg_replace('/\s+on(?!toggle)\w+\s*=\s*["\'][^"\']*["\']/i', '', $filter_content);
    $filter_content = preg_replace('/\s+on(?!toggle)\w+\s*=\s*[^\s>]+/i', '', $filter_content);
    $filter_content = preg_replace('/(javascript|data|vbscript):/i', '', $filter_content);
    $filter_content = preg_replace('/(eval|alert|confirm|setTimeout|setInterval|Function|execScript)\s*\(/i', '', $filter_content);
    $filter_content = preg_replace('/<(iframe|object|embed|applet|frameset|frame|svg)[^>]*>.*?<\/\1>/is', '', $filter_content);
    $filter_content = preg_replace('/style\s*=\s*["\'][^"\']*(expression|javascript|url\s*\(\s*["\']?javascript)[^"\']*["\']/i', '', $filter_content);
    
    if ($filter_content !== $input) {
        $block_msg = "🚫 检测到恶意内容，已拦截部分关键词";
    }
    
    $data = $filter_content;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XSS Filter Bypass (过滤绕过 - 高难度版)</title>
    <style>
        body {
            background: #edf2f7;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            padding: 2rem;
        }
        .box {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        input {
            padding: 0.5rem;
            margin-right: 0.5rem;
            border: 1px solid #cbd5e0;
            border-radius: 4px;
            width: 70%;
        }
        button[type="submit"] {
            padding: 0.5rem 1rem;
            background: #3182ce;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .result {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 5px;
        }
        .block-msg {
            margin-top: 1rem;
            padding: 1rem;
            background: #fef5e7;
            color: #9c4221;
            border-left: 4px solid #ed8936;
            border-radius: 4px;
        }
        .hint-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #e6fffa;
            color: #234e52;
            border-radius: 5px;
            border-left: 4px solid #38b2ac;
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
    </style>
</head>
<body>
    <div class="box">
        <?php include '../xss_nav.php'; ?>

        <form method="get">
            输入内容: <input type="text" name="content" placeholder="请输入内容">
            <button type="submit">预览</button>
        </form>

        <?php if ($block_msg): ?>
            <div class="block-msg"><?php echo $block_msg; ?></div>
        <?php endif; ?>
        <?php if ($data): ?>
            <div class="result">
                <div id="previewBox"><?php echo $data; ?></div>
            </div>
            <script>
                var previewBox = document.getElementById('previewBox');
                previewBox.innerHTML = previewBox.innerHTML;
                
                setTimeout(function() {
                    var details = previewBox.getElementsByTagName('details');
                    for (var i = 0; i < details.length; i++) {
                        var detail = details[i];
                        if (detail.getAttribute('ontoggle')) {
                            detail.open = true;
                            var event = new Event('toggle');
                            detail.dispatchEvent(event);
                        }
                    }
                }, 100);
            </script>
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