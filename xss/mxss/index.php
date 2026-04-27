<?php
$current_level = 'mxss';
include_once '../../config.php';

$data = '';
$input = '';

if (isset($_POST['content'])) {
    $input = $_POST['content'];
    $filter_content = str_replace(['<script', '</script>', 'javascript:'], ['&lt;script', '&lt;/script&gt;', 'javascript-blocked:'], $input);
    $data = $filter_content;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mutation XSS (mXSS)</title>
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
        textarea {
            padding: 0.5rem;
            border: 1px solid #cbd5e0;
            border-radius: 4px;
            width: 100%;
            height: 120px;
            box-sizing: border-box;
            margin-bottom: 1rem;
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
        
        <form method="post">
            输入内容:
            <textarea name="content" placeholder="请输入内容"></textarea>
            <button type="submit">渲染</button>
        </form>

        <?php if ($data): ?>
            <div class="result">
                <div id="renderBox"><?php echo $data; ?></div>
            </div>
            <script>
                var renderBox = document.getElementById("renderBox");
                // 触发mXSS的DOM操作
                setTimeout(function() {
                    // 使用innerHTML重新解析，触发mXSS
                    var originalContent = renderBox.innerHTML;
                    
                    // 创建一个包含noscript标签的payload
                    var tempDiv = document.createElement('div');
                    tempDiv.innerHTML = '<noscript>' + originalContent + '</noscript>';
                    
                    // 将noscript内容重新插入
                    renderBox.innerHTML = tempDiv.innerHTML;
                    
                    // 再次重新解析
                    renderBox.innerHTML = renderBox.innerHTML;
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