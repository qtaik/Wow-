<?php
$current_level = 'basic';
include_once '../../config.php';
$result = '';
$input = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['xml_content'])) {
    $input = trim($_POST['xml_content']);
    libxml_disable_entity_loader(false);
    libxml_use_internal_errors(true);
    
    $dom = new DOMDocument();
    $dom->loadXML($input, LIBXML_NOENT | LIBXML_DTDLOAD);
    $errors = libxml_get_errors();
    libxml_clear_errors();

    if ($errors) {
        $error_msg = "⚠️ XML解析失败，请检查XML格式是否正确";
    } else {
        $xml = simplexml_import_dom($dom);
        if ($xml && isset($xml->data)) {
            $result = htmlspecialchars((string)$xml->data);
        } else {
            $result = "✅ XML解析成功，未读取到data节点内容，请确保Payload包含<data>&xxe;</data>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less 01: 有回显XXE</title>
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
            padding: 0.8rem;
            border: 1px solid #cbd5e0;
            border-radius: 4px;
            width: 100%;
            min-height: 180px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 0.95rem;
            margin-bottom: 1rem;
            resize: vertical;
        }
        button[type="submit"] {
            padding: 0.6rem 1.2rem;
            background: #ff6b6b;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.2s;
        }
        button[type="submit"]:hover {
            background: #ee5a5a;
        }
        .result {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 5px;
            word-break: break-all;
            white-space: pre-wrap;
        }
        .error-msg {
            margin-top: 1rem;
            padding: 1rem;
            background: #fed7d7;
            color: #c53030;
            border-left: 4px solid #e53e3e;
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
        <?php include '../xxe_nav.php'; ?>
        <?php echo $nav_content; ?>
        <form method="post">
            <label style="display:block;margin-bottom:0.5rem;font-weight:500;">XML内容：</label>
            <textarea name="xml_content" placeholder="请输入XML内容"></textarea>
            <button type="submit">提交解析</button>
        </form>

        <?php if ($error_msg): ?>
            <div class="error-msg"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <?php if ($result): ?>
            <div class="result">
                <h4 style="margin-bottom:0.5rem;">解析结果（有回显）：</h4>
                <?php echo $result; ?>
            </div>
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