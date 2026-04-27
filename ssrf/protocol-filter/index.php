<?php
$current_level = 'protocol-filter';
include_once '../../config.php';

$result = '';
$error = '';
$url = '';
// 内网IP段黑名单
$blacklist_ip = [
    '/^127\./',
    '/^10\./',
    '/^192\.168\./',
    '/^172\.(1[6-9]|2[0-9]|3[01])\./',
    '/^0\./',
    '/^::1$/',
    '/^fc00:/',
    '/^fe80:/'
];

if (isset($_POST['url'])) {
    $url = trim($_POST['url']);
    if (!empty($url)) {
        // 1. 强制校验协议必须是http/https
        if (!preg_match('/^https?:\/\//i', $url)) {
            $error = "🚫 仅允许 http:// 和 https:// 协议，禁止其他协议";
        } else {
            // 2. 解析URL获取host
            $host = parse_url($url, PHP_URL_HOST);
            if (!$host) {
                $error = "URL解析失败，请检查格式";
            } else {
                // 3. 解析host对应的IP，拦截内网IP
                $ip = gethostbyname($host);
                $is_inner_ip = false;
                foreach ($blacklist_ip as $regex) {
                    if (preg_match($regex, $ip)) {
                        $is_inner_ip = true;
                        break;
                    }
                }
                if ($is_inner_ip) {
                    $error = "🚫 禁止访问内网IP，当前解析IP：" . $ip;
                } else {
                    // 4. 仅允许公网http/https请求，关闭跳转跟随
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 0); // 关闭跳转跟随，防止重定向绕过
                    $result = curl_exec($ch);
                    if (curl_errno($ch)) {
                        $error = "请求失败：" . curl_error($ch);
                    }
                    curl_close($ch);
                }
            }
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
    <title>Protocol Filter (协议过滤)</title>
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
            本关卡限制：<br>
            1. 仅允许 http:// 和 https:// 协议<br>
            2. 禁止访问所有内网IP段（127.0.0.1/192.168/10/172.16-31）<br>
            3. 关闭了302跳转跟随<br>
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