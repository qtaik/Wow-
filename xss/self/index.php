<?php
$current_level = 'self';

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Self XSS (自盲型)</title>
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
        .warning-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #fff3cd;
            color: #856404;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
        }
        .warning-box strong {
            color: #856404;
        }
        .easter-egg {
            margin-top: 2rem;
            padding: 1.5rem;
            background: #f7fafc;
            border-radius: 8px;
            border: 2px dashed #3182ce;
        }
        .easter-egg h4 {
            color: #2d3748;
            margin-top: 0;
        }
        .code-block {
            margin-top: 1rem;
            padding: 1rem;
            background: #2d3748;
            color: #98c379;
            border-radius: 5px;
            font-family: 'Consolas', monospace;
            overflow-x: auto;
            cursor: pointer;
        }
        .tip {
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: #718096;
        }
        .result-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #e6fffa;
            color: #234e52;
            border-radius: 5px;
            border-left: 4px solid #38b2ac;
            display: none;
        }
        button[type="button"] {
            padding: 0.5rem 1rem;
            background: #3182ce;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 1rem;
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
        
        <div class="warning-box">
            <strong>⚠️ 什么是Self XSS（自盲型XSS）？</strong><br>
            这是一种<strong>仅能在当前用户浏览器中触发</strong>的XSS漏洞，无法直接攻击他人。<br>
            黑客通常通过<strong>社会工程学</strong>（如“复制这段代码领福利”）诱导用户自己执行恶意代码，从而窃取当前用户的Cookie或敏感数据。
        </div>

        <div class="easter-egg">
            <h4>🎉 发现页面彩蛋！</h4>
            <p>复制下面的代码，<strong>按F12打开浏览器控制台</strong>，粘贴并执行，即可查看神秘奖励！</p>
            <div class="code-block" id="codeBlock" onclick="copyCode()">
                (function(){var s=document.createElement('script');s.src='data:text/javascript,alert("Self XSS! 你的Cookie: "+document.cookie)';document.body.appendChild(s);})();
            </div>
            <div class="tip">💡 点击代码块即可复制</div>
            <div class="tip">⚠️ 注意：这段代码<strong>仅在你的当前浏览器生效</strong>，刷新页面后效果消失，无法攻击其他用户</div>
        </div>

        <div id="resultBox" class="result-box">
            <strong>✅ 执行成功！</strong><br>
            你已经触发了Self XSS！在真实场景中，黑客会用这种方式诱导你执行代码，从而窃取你的登录态。
        </div>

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
        // 复制代码功能
        function copyCode() {
            var codeBlock = document.getElementById("codeBlock");
            var textArea = document.createElement("textarea");
            textArea.value = codeBlock.textContent.trim();
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                var resultBox = document.getElementById("resultBox");
                resultBox.style.display = "block";
                resultBox.innerHTML += "<br><br>📋 代码已复制！现在去控制台粘贴执行吧~";
            } catch (e) {
                alert("复制失败，请手动复制");
            }
            document.body.removeChild(textArea);
        }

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