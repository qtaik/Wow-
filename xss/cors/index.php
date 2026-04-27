<?php
$current_level = 'cors';
include_once '../../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (!empty($origin)) {
        header("Access-Control-Allow-Origin: " . $origin);
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type");
    }
    exit();
}

// 处理API接口请求（仅当带action=getUserInfo时才返回JSON）
if (isset($_GET['action']) && $_GET['action'] === 'getUserInfo') {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (!empty($origin)) {
        header("Access-Control-Allow-Origin: " . $origin);
        header("Access-Control-Allow-Credentials: true");
    }
    header("Content-Type: application/json; charset=utf-8");
    
    // 模拟用户敏感数据
    $user_info = [
        'username' => 'admin',
        'email' => 'admin@xss-lab.com',
        'phone' => '13800138000',
        'api_key' => 'flag{this_is_cors_vulnerability_flag}'
    ];
    
    // 输出JSON后直接exit，绝不输出后面的HTML内容
    echo json_encode([
        'code' => 200,
        'data' => $user_info,
        'msg' => '获取成功'
    ]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CORS XSS (跨域型)</title>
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
        .info-card {
            margin-top: 1rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 5px;
            border-left: 4px solid #3182ce;
        }
        .api-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #2d3748;
            color: #fff;
            border-radius: 5px;
            font-family: 'Consolas', monospace;
            overflow-x: auto;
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
        .warning-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #fff3cd;
            color: #856404;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
        }
        .hint-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #e6fffa;
            color: #234e52;
            border-radius: 5px;
            border-left: 4px solid #38b2ac;
        }
        .hint-box a {
            color: #3182ce;
            font-weight: 600;
            text-decoration: none;
        }
        .hint-box a:hover {
            text-decoration: underline;
        }
        .payload-box {
            margin-top: 1rem;
            padding: 1rem;
            background: #2d3748;
            color: #98c379;
            border-radius: 5px;
            font-family: 'Consolas', monospace;
            overflow-x: auto;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="box">
        <?php include '../xss_nav.php'; ?>
        
        <div class="warning-box">
            <strong>⚠️ 漏洞原理</strong><br>
            本关卡错误配置了CORS跨域规则，<strong>信任任意来源的跨域请求</strong>，配合XSS漏洞可以跨域窃取当前用户的敏感数据。
        </div>

        <div class="hint-box">
            <strong>💡 如何模拟跨域攻击？</strong><br>
            1. 点击下方链接，跳转到「反射型XSS」关卡；<br>
            2. 复制下方的跨域攻击Payload，粘贴到反射型XSS的输入框中；<br>
            3. 提交后即可看到跨域窃取到的敏感数据！<br><br>
            <a href="../reflected/" target="_blank">→ 点击前往反射型XSS关卡</a>
        </div>

        <div class="payload-box" id="payloadBox" onclick="copyPayload()">
            &lt;script&gt;
              fetch('<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF']; ?>?action=getUserInfo', {
                credentials: 'include'
              })
              .then(res =&gt; res.json())
              .then(data =&gt; {
                alert('跨域窃取到的敏感数据:\n' + JSON.stringify(data, null, 2));
              });
            &lt;/script&gt;
        </div>
        <div style="margin-top:0.5rem;font-size:0.9rem;color:#718096;">💡 点击代码块即可复制Payload</div>

        <h3 style="color:#2d3748;margin-top:2rem;">用户中心</h3>
        <div class="info-card">
            <div><strong>用户名：</strong>admin</div>
            <div><strong>邮箱：</strong>admin@xss-lab.com</div>
        </div>

        <h4 style="margin-top:2rem;color:#2d3748;">用户信息API接口</h4>
        <div class="api-box">GET <?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF']; ?>?action=getUserInfo</div>
        <button type="button" onclick="getUserInfo()">获取当前用户信息</button>
        <div id="apiResult" class="info-card" style="display:none;margin-top:1rem;"></div>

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
        function copyPayload() {
            var payloadBox = document.getElementById("payloadBox");
            var textArea = document.createElement("textarea");
            var payload = payloadBox.textContent.trim()
                .replace(/&lt;/g, '<')
                .replace(/&gt;/g, '>')
                .replace(/&amp;/g, '&');
            textArea.value = payload;
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                alert("✅ Payload已复制！现在去反射型XSS关卡粘贴执行吧~");
            } catch (e) {
                alert("复制失败，请手动复制");
            }
            document.body.removeChild(textArea);
        }

        function getUserInfo() {
            fetch('?action=getUserInfo', {
                credentials: 'include'
            })
            .then(res => res.json())
            .then(data => {
                var resultBox = document.getElementById("apiResult");
                resultBox.style.display = "block";
                resultBox.innerHTML = "<pre>" + JSON.stringify(data, null, 2) + "</pre>";
            })
            .catch(err => {
                var resultBox = document.getElementById("apiResult");
                resultBox.style.display = "block";
                resultBox.innerHTML = "请求失败：" + err;
                resultBox.style.background = "#fed7d7";
                resultBox.style.color = "#742a2a";
            });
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