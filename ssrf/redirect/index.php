<?php
$current_level = 'redirect';
include_once '../../config.php';

$result = '';
$error = '';
$url = '';
$redirect_info = '';

// 处理请求
if (isset($_POST['url'])) {
    $url = trim($_POST['url']);
    if (!empty($url)) {
        // 漏洞核心：开启302重定向跟随，不对目标做任何校验
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // 开启302跟随（漏洞核心）
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_HEADER, 1); // 获取响应头，用于显示重定向信息
        
        $response = curl_exec($ch);
        
        // 解析重定向信息
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($response, 0, $header_size);
        $result = substr($response, $header_size);
        
        // 提取重定向信息
        if (preg_match_all('/Location:\s*(.+)/i', $headers, $matches)) {
            $redirect_info = "检测到重定向：\n";
            foreach ($matches[1] as $i => $location) {
                $redirect_info .= "重定向 " . ($i+1) . ": " . trim($location) . "\n";
            }
        }
        
        if (curl_errno($ch)) {
            $error = "请求失败：" . curl_error($ch);
        }
        curl_close($ch);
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
    <title>Redirect SSRF (重定向绕过)</title>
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
            <strong>💡 关卡提示 - 302重定向绕过机制（无限制模式）</strong><br>
            1. 当前模式：无任何限制，所有URL都可以访问<br>
            2. 漏洞：curl会自动跟随302重定向，不对重定向目标做校验<br>
            3. 测试思路：构造重定向链，观察重定向追踪信息<br>
            4. 示例：使用重定向服务跳转到任意目标
        </div>
        
        <button type="button" onclick="showTestFlow()" style="margin-top:1rem;padding:0.6rem 1.2rem;background:#38b2ac;color:#fff;border:none;border-radius:6px;cursor:pointer;">
            📋 显示测试流程
        </button>

        <form method="post">
            目标URL: <input type="text" name="url" placeholder="http://example.com/redirect.php?url=http://127.0.0.1" value="<?php echo htmlspecialchars($url); ?>">
            <button type="submit">发起请求</button>
        </form>

        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($redirect_info): ?>
            <div class="result" style="background:#fff3cd;color:#856404;border-left:4px solid #ffeaa7;">
                <strong>📋 重定向追踪信息</strong><br>
                <?php echo nl2br(htmlspecialchars($redirect_info)); ?>
            </div>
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
        
        function showTestFlow() {
            var testFlow = `
🔍 SSRF重定向绕过测试流程（双机局域网架构）

📋 实验架构：
[主机A：Wow~靶场 + 虚拟机] ←→ [主机B：重定向服务]
    物理机 + NAT虚拟机             局域网另一台主机
    ↓ 模拟目标服务器             ↓ 模拟攻击者控制的服务

🎯 实验步骤：
1. 在主机A安装Wow~靶场，并开启虚拟机（NAT模式）
2. 虚拟机开启80端口服务，内网IP如：192.168.122.100
3. 在主机B搭建HTTP服务，在web目录创建redirect.php
4. 主机A的IP如：192.168.1.100，主机B的IP如：192.168.1.50，虚拟机内网IP：192.168.122.100
5. 在主机B访问主机A的SSRF靶场，输入：http://192.168.1.50/redirect.php?url=http://192.168.122.100
6. 观察重定向追踪信息

💡 主机B的重定向服务代码（PHP）：
 &lt;?php
 // redirect.php - 部署在主机B（192.168.1.50）
 $target = $_GET['url'] ?? 'http://192.168.122.100';
 header("Location: $target", true, 302);
 echo "正在重定向到虚拟机内网: $target";
 ?&gt;

💡 虚拟机的目标服务代码（PHP）：
 &lt;?php
 // target.php - 部署在虚拟机（192.168.122.100）
 echo "🎯 成功通过重定向访问虚拟机内网！";
 echo "访问者IP: " . $_SERVER['REMOTE_ADDR'];
 echo "当前时间: " . date('Y-m-d H:i:s');
 ?&gt;

📊 预期结果：
• 显示重定向链：主机B → 虚拟机内网
• 成功访问虚拟机内网服务
• 验证SSRF重定向绕过机制

⚠️ 网络配置要求：
• 主机A和主机B在同一局域网
• 主机A的虚拟机使用NAT模式
• 主机B不能直接访问主机A的虚拟机（这是SSRF漏洞存在的条件）
• 确保主机B能访问主机A的靶场服务
`;
            
            // 创建自定义弹窗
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
            
            var content = document.createElement('div');
            content.style.cssText = `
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
            content.innerHTML = testFlow;
            
            modal.appendChild(content);
            document.body.appendChild(modal);
            
            // 点击背景关闭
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