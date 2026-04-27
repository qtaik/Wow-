<?php
$current_level = 'domain-filter';
include_once '../../config.php';

$result = '';
$error = '';
$url = '';

$whitelist = ['example.com', 'www.example.com'];

if (isset($_POST['url'])) {
    $url = trim($_POST['url']);
    if (!empty($url)) {
        // 漏洞核心：仅简单检查域名是否包含白名单，存在绕过空间
        $host = parse_url($url, PHP_URL_HOST);
        if ($host) {
            $is_allowed = false;
            foreach ($whitelist as $domain) {
                if (strpos($host, $domain) !== false) {
                    $is_allowed = true;
                    break;
                }
            }
            if ($is_allowed) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                $result = curl_exec($ch);
                if (curl_errno($ch)) {
                    $error = "请求失败：" . curl_error($ch);
                }
                curl_close($ch);
            } else {
                $error = "🚫 仅允许访问白名单域名：" . implode(', ', $whitelist);
            }
        } else {
            $error = "URL解析失败，请检查格式";
        }
    } else {
        $error = "请输入URL";
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Domain Filter (域名过滤)</title>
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
            white-space: pre-wrap;
            word-break: break-all;
            font-family: 'Consolas', monospace;
            font-size: 0.9rem;
        }
        .error {
            margin-top: 1rem;
            padding: 1rem;
            background: #fed7d7;
            color: #742a2a;
            border-radius: 5px;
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
        <?php include '../ssrf_nav.php'; ?>
        
        <div class="hint-box">
            <strong>💡 关卡提示</strong><br>
            本关卡仅允许访问白名单域名（example.com），试试利用sslip.io和nip.io绕过。
        </div>

        <form method="post">
            目标URL: <input type="text" name="url" placeholder="http://example.com" value="<?php echo htmlspecialchars($url); ?>">
            <button type="submit">发起请求</button>
        </form>

        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($result): ?>
            <div class="result"><?php echo htmlspecialchars($result); ?></div>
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