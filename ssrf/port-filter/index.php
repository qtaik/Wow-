<?php
$current_level = 'port-filter';
include_once '../../config.php';

$result = '';
$error = '';
$url = '';

if (isset($_POST['url'])) {
    $url = trim($_POST['url']);
    if (!empty($url)) {
        $allowed_ports = [80, 443];
        $is_blocked = false;
        $detected_port = null;

        // 1. 协议校验
        if (!preg_match('/^https?:\/\//i', $url)) {
            $error = "🚫 仅允许 http:// / https:// 协议";
        } else {
            // 2. 先拆分 @ 符号，只分析 WAF 看到的“主域名部分”
            // 真实WAF会先拆主机，而不是拿整个字符串parse_url
            $at_pos = strpos($url, '@');
            $host_part = $url;
            if ($at_pos !== false) {
                // 协议头后、@前的部分（WAF视角）
                $host_part = substr($url, 0, $at_pos);
            }

            // 3. 提取端口（WAF用 parse_url 从 host_part 提取）
            $port = parse_url($host_part, PHP_URL_PORT);
            
            // 4. 过滤逻辑：只要不是80/443，拦截
            if ($port !== null && !in_array($port, $allowed_ports)) {
                $is_blocked = true;
                $detected_port = $port;
            }

            if ($is_blocked) {
                $error = "🚫 仅允许80/443端口，当前检测端口：{$detected_port}";
            } else {
                // 5. 放行，curl实际请求（curl会正确解析 @ 后的真实目标）
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                $result = curl_exec($ch);
                if (curl_errno($ch)) {
                    $error = "请求失败：" . curl_error($ch);
                }
                curl_close($ch);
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
    <title>Port Filter (端口过滤)</title>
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
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        input {
            padding: 0.6rem 0.8rem;
            width: 70%;
            border: 1px solid #cbd5e0;
            border-radius: 6px;
            font-size: 1rem;
        }
        button {
            padding: 0.6rem 1.2rem;
            background: #2d3748;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            margin-left: 0.5rem;
        }
        button:hover {
            background: #4a5568;
        }
        .result {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 6px;
            white-space: pre-wrap;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            font-size: 0.95rem;
        }
        .error {
            margin-top: 1rem;
            padding: 1rem;
            background: #fed7d7;
            color: #742a2a;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .hint {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #e6fffa;
            border-left: 4px solid #38b2ac;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .code-container {
            display: none;
            margin-top: 1.5rem;
            background: #282c34;
            padding: 1.5rem;
            border-radius: 8px;
            overflow: auto;
        }
        #codeBtn {
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="box">
        <?php include '../ssrf_nav.php'; ?>
        
        <div class="hint">
            <strong>💡 关卡提示</strong><br>
            1. 仅允许 <strong>80 / 443</strong> 端口<br>
            2. WAF先拆分 @ 符号，仅检查<strong>协议头后第一个冒号</strong><br>
            3. 绕过思路：<strong>@符号分隔</strong>，让WAF看到80/443，curl实际请求目标端口
        </div>
        
        <form method="post" style="margin-top:1.5rem;">
            目标URL: <input type="text" name="url" value="<?=htmlspecialchars($url)?>" placeholder="请输入URL">
            <button type="submit">发起请求</button>
        </form>
        
        <?php if($error): ?>
            <div class="error"><?=$error?></div>
        <?php endif; ?>
        
        <?php if($result): ?>
            <div class="result"><?=htmlspecialchars($result)?></div>
        <?php endif; ?>
        
        <button type="button" onclick="toggleCode()" id="codeBtn">
            显示漏洞源代码
        </button>
        
        <div id="codeBox" class="code-container">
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
                var codeBox = document.getElementById('codeBox');
                codeBox.style.display = codeBox.style.display === 'none' ? 'block' : 'none';
            }
        </script>
    </div>
</body>
</html>