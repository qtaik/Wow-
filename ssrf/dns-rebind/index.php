<?php
$current_level = 'dns-rebind';
include_once '../../config.php';

$result = '';
$error = '';
$url = '';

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
        if (!preg_match('/^https?:\/\//i', $url)) {
            $error = "🚫 仅允许 http:// 和 https:// 协议";
        } else {
            $host = parse_url($url, PHP_URL_HOST);
            if (!$host) {
                $error = "URL解析失败，请检查格式";
            } else {
                // 第一次DNS解析：安全校验，检查IP是否为内网
                $check_ip = gethostbyname($host);
                $is_inner_ip = false;
                foreach ($blacklist_ip as $regex) {
                    if (preg_match($regex, $check_ip)) {
                        $is_inner_ip = true;
                        break;
                    }
                }
                if ($is_inner_ip) {
                    $error = "🚫 禁止访问内网IP，校验阶段解析IP：" . $check_ip;
                } else {
                    // 预留5秒操作窗口，模拟真实DNS解析的时间差，方便手动修改hosts测试
                    sleep(5);
                    
                    // 第二次DNS解析：curl发起请求时独立执行，禁用DNS缓存，与第一次校验完全隔离
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 0);
                    curl_setopt($ch, CURLOPT_DNS_CACHE_TIMEOUT, 0);
                    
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
    <title>DNS Rebinding (DNS重绑定)</title>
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
        .flow-btn {
            margin-top: 1rem;
            margin-right: 0.5rem;
            padding: 0.6rem 1.2rem;
            background: #38b2ac;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="box">
        <?php include '../ssrf_nav.php'; ?>
        
        <div class="hint-box">
            <strong>💡 关卡原理 </strong><br>
            本关卡严格拦截所有内网IP，仅允许公网IP访问。<br>
            漏洞核心：代码执行了<strong>两次独立的DNS解析</strong>：<br>
            1. 第一次解析域名，校验IP是否为公网<br>
            2. 校验通过后，curl发起请求时会执行第二次独立解析<br>
            利用两次解析的5秒时间差，控制DNS解析结果，即可绕过防护。
        </div>
        
        <button type="button" onclick="showHostsFlow()" class="flow-btn">
            📋 手动改Hosts测试流程
        </button>
        <button type="button" onclick="showToolFlow()" class="flow-btn">
            🔧 在线工具测试流程
        </button>

        <form method="post" style="margin-top:1.5rem;">
            目标URL: <input type="text" name="url" placeholder="http://test.dnsrebind.com" value="<?php echo htmlspecialchars($url); ?>">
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
        
        function showHostsFlow() {
            var flow = `
🔍 DNS重绑定手动改Hosts测试流程

📋 核心原理：
利用代码中两次独立DNS解析的5秒时间差，手动修改hosts文件控制解析结果。

🎯 详细步骤：
1. 打开靶场服务器的hosts文件
   • Windows路径：C:\\Windows\\System32\\drivers\\etc\\hosts
   • Linux/Mac路径：/etc/hosts

2. 第一次配置hosts（公网IP）
   在hosts文件末尾添加一行：
   114.114.114.114  test.dnsrebind.com
   保存文件，确保生效。

3. 发起第一次请求
   打开关卡页面，输入URL：http://test.dnsrebind.com
   点击「发起请求」。

4. 关键操作：5秒内修改hosts
   点击请求后，立刻回到hosts文件
   把刚才的记录改成内网IP：
   127.0.0.1  test.dnsrebind.com
   保存文件，必须在5秒内完成。

5. 验证绕过结果
   等待请求完成，你会看到：
   • 校验阶段解析IP：114.114.114.114（公网IP，通过校验）
   • 成功返回127.0.0.1的内网页面内容
   • 恭喜！你亲手完成了一次完整的DNS重绑定攻击！

💡 注意事项：
• 必须在靶场服务器上修改hosts文件
• 5秒的操作窗口足够完成修改，不用太着急
• 如果失败，多试几次，熟练掌握时间差即可
`;
            showModal(flow);
        }
        
        function showToolFlow() {
            var flow = `
🔍 DNS重绑定在线工具测试流程

📋 推荐工具：
https://lock.cmpxchg8b.com/rebinder.html

🎯 详细步骤：
1. 打开工具官网：https://lock.cmpxchg8b.com/rebinder.html

2. 配置工具参数：
   • A IP：填写公网IP，比如 114.114.114.114
   • B IP：填写目标内网IP，比如 127.0.0.1
   • 底下的框会生成测试域名

3. 复制生成的域名
   格式类似：72727272.7f000001.rbndr.us

4. 填入关卡测试
   在URL输入框中输入：http://生成的域名
   多次点击「发起请求」（因为是随机轮询，需要碰运气）

5. 成功标志
   当某次请求满足：
   • 校验阶段解析到公网IP（无拦截报错）
   • 成功返回内网页面内容
   • 攻击成功！

💡 注意事项：
• 如果失败多尝试几次,，可以观察上方title是否处于加载状态不要点过了
`;
            showModal(flow);
        }
        
        function showModal(content) {
            var modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.7);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 1000;
            `;
            
            var box = document.createElement('div');
            box.style.cssText = `
                background: white;
                padding: 2rem;
                border-radius: 10px;
                max-width: 80%;
                max-height: 80%;
                overflow-y: auto;
                font-family: 'Consolas', monospace;
                font-size: 0.9rem;
                line-height: 1.4;
                white-space: pre-wrap;
            `;
            box.textContent = content;
            
            modal.appendChild(box);
            document.body.appendChild(modal);
            
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    document.body.removeChild(modal);
                }
            });
        }
        </script>
    </div>
</body>
</html>