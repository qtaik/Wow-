<?php
//首页的数据库检测逻辑
include_once 'config.php';
$install_tip = "";

// 检测数据库是否初始化成功
try {
    // 尝试连接靶场数据库
    $link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
    // 检测users表是否存在，确认表已经创建
    $check_table = mysqli_query($link, "SHOW TABLES LIKE 'users'");
    if (mysqli_num_rows($check_table) == 0) {
        throw new Exception("数据表未创建");
    }
} catch (Exception $e) {
    // 连接失败/表不存在，说明未初始化，提示跳转到setup.php
    $install_tip = "
    <div style='background: #fff3cd; color: #856404; padding: 1rem; border-radius: 5px; margin-bottom: 2rem; text-align: center;'>
        ⚠️  靶场还未初始化！<a href='setup.php' style='color: #c53030; font-weight: bold;'>点击这里进行一键安装</a>
    </div>
    ";
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wow~ - 综合 Web 漏洞靶场</title>
    <style>
        :root {
            --primary-color: #2d3748;
            --accent-sql: #3182ce; /* 蓝色 */
            --accent-xss: #e53e3e; /* 红色 */
            --accent-upload: #38a169; /* 绿色 */
            --accent-csrf: #d69e2e; /* 黄色 */
            --accent-ssrf: #805ad5; /* 紫色 */
            --accent-rce: #e36209; /* 橙色-RCE专属 */
            --accent-file-include: #319795; /* 青绿色-文件包含专属 */
            --accent-unserialize: #9c27b0; /*深紫罗兰色*/
            --accent-xxe: #ff6b6b; /* 珊瑚红色-XXE专属 */
            --accent-privilege: #f6ad55; /* 浅橙色-越权漏洞专属 */
            --bg-color: #edf2f7;
            --card-bg: #ffffff;
            /* 全局字体基准再次放大 */
            --base-font-size: 18px;
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Inter', 'Segoe UI', sans-serif; 
            font-size: var(--base-font-size); /* 全局字体基准 */
        }

        body { 
            background-color: var(--bg-color); 
            color: #333; 
            line-height: 1.6; 
            font-size: 1.1em; /* 整体字体再次放大 */
        }

        /* 顶部导航 */
        header {
            background: var(--primary-color);
            color: white;
            padding: 1.3rem 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo { font-size: 2.2rem; font-weight: bold; letter-spacing: 1px; } /* 再次放大 */
        .logo span { color: #f6ad55; font-size: inherit; }

        /* 主容器 */
        .container {
            max-width: 1400px;
            margin: 1.5rem auto;
            padding: 0 1.5rem;
        }

        /* 欢迎横幅 */
        .hero {
            text-align: center;
            margin-bottom: 1.8rem;
        }
        .hero h2 { font-size: 2.2rem; margin-bottom: 0.6rem; } /* 再次放大 */
        .hero p { color: #666; font-size: 1.1em; line-height: 1.6; } /* 再次放大 */

        /* ==================== 3列瀑布流核心布局 ==================== */
        .vuln-grid {
            column-count: 3;
            column-gap: 0.9rem;
            width: 100%;
        }

        /* ==================== 卡片样式（适配放大后的字号） ==================== */
        .vuln-card {
            break-inside: avoid;
            margin-bottom: 0.9rem;
            background: var(--card-bg);
            border-radius: 8px;
            padding: 0.9rem; /* 微调内边距适配大字号 */
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
            transition: transform 0.15s, box-shadow 0.15s;
            border-top: 3px solid #ccc;
            width: 100%;
        }

        .vuln-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 0.7rem;
        }

        .icon {
            font-size: 2.1rem; /* 图标同步放大 */
            margin-right: 0.8rem;
            line-height: 1;
        }

        .card-title {
            font-size: 1.45rem; /* 卡片标题再次放大 */
            font-weight: 600;
            line-height: 1.3;
        }

        .card-desc {
            color: #666;
            font-size: 1.05em; /* 描述文本放大 */
            margin-bottom: 0.7rem;
            line-height: 1.5;
        }

        .level-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .level-list li {
            margin-bottom: 0.35rem; /* 微调间距适配大字号 */
        }

        .level-list a {
            display: block;
            padding: 0.45rem 0.7rem; /* 链接内边距适配大字号 */
            background: #f7fafc;
            color: #2d3748;
            text-decoration: none;
            border-radius: 4px;
            border-left: 2px solid #cbd5e0;
            transition: all 0.15s;
            font-size: 1.05em; /* 关卡链接字体放大 */
            line-height: 1.5;
        }

        .level-list a:hover {
            background: #edf2f7;
            border-left-width: 3px;
            font-weight: 500;
        }

        /* 不同模块的颜色区分 */
        .sql { border-color: var(--accent-sql); }
        .sql .level-list a:hover { border-left-color: var(--accent-sql); }
        
        .xss { border-color: var(--accent-xss); }
        .xss .level-list a:hover { border-left-color: var(--accent-xss); }
        
        .upload { border-color: var(--accent-upload); }
        .upload .level-list a:hover { border-left-color: var(--accent-upload); }
        
        .csrf { border-color: var(--accent-csrf); }
        .csrf .level-list a:hover { border-left-color: var(--accent-csrf); }
        
        .ssrf { border-color: var(--accent-ssrf); }
        .ssrf .level-list a:hover { border-left-color: var(--accent-ssrf); }

        /* RCE 专属颜色 */
        .rce { border-color: var(--accent-rce); }
        .rce .level-list a:hover { border-left-color: var(--accent-rce); }

        /* 文件包含 专属颜色 */
        .file-include { border-color: var(--accent-file-include); }
        .file-include .level-list a:hover { border-left-color: var(--accent-file-include); }
        
        /* XXE 专属颜色 */
        .xxe { border-color: var(--accent-xxe); }
        .xxe .level-list a:hover { border-left-color: var(--accent-xxe); }
        
        /* 反序列化 专属颜色 */
        .unserialize { border-color: var(--accent-unserialize); }
        .unserialize .level-list a:hover { border-left-color: var(--accent-unserialize); }
        
        /* 越权漏洞 专属颜色 */
        .privilege { border-color: var(--accent-privilege); }
        .privilege .level-list a:hover { border-left-color: var(--accent-privilege); }

        /* 底部 */
        footer {
            text-align: center;
            padding: 1.5rem;
            color: #888;
            margin-top: 2rem;
            font-size: 1.05em; /* 底部字体放大 */
        }

        .coming-soon {
            opacity: 0.6;
            pointer-events: none;
            position: relative;
        }
        .coming-soon::after {
            content: "即将上线";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 6px 18px;
            border-radius: 4px;
            font-size: 1em; /* 提示字体放大 */
        }

        /* ==================== 响应式优化（适配大字号） ==================== */
        @media (max-width: 1200px) {
            .vuln-grid { 
                column-count: 2;
            }
        }
        @media (max-width: 768px) {
            .vuln-grid { 
                column-count: 1;
                column-gap: 0;
            }
            .vuln-card {
                margin-bottom: 0.8rem;
            }
            .container { padding: 0 1rem; }
            .hero h2 { font-size: 1.9rem; }
            .card-title { font-size: 1.35rem; }
            .icon { font-size: 2rem; }
            :root {
            --base-font-size: 17px; /* 移动端略微降低基准字号，保证不溢出 */
        }
    }
    
    /* GitHub链接动画效果 */
    .github-link:hover {
        opacity: 1 !important;
        transform: translateY(-2px);
    }
    
    .github-link:hover .github-icon {
        transform: scale(1.1) rotate(5deg);
        filter: brightness(1.2);
    }
    
    .github-link:active .github-icon {
        transform: scale(0.95) rotate(-5deg);
        transition: all 0.1s ease;
    }
</style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">Wo<span>w~</span></div>
            <div style="display: flex; align-items: center; gap: 1rem;">
                <a href="setup.php" style="color: white; text-decoration: none; background: #e53e3e; padding: 0.6rem 1.2rem; border-radius: 5px; font-size: 1.05em; transition: background 0.2s;"
                   onmouseover="this.style.background='#c53030'"
                   onmouseout="this.style.background='#e53e3e'">
                    🔄 重置靶场
                </a>
                <a href="https://github.com/qtaik" target="_blank" class="github-link" style="display: inline-flex; align-items: center; text-decoration: none; opacity: 0.8; transition: all 0.3s ease;">
                    <img src="assets/github.png" alt="GitHub" style="width: 32px; height: 32px; transition: all 0.3s ease;" class="github-icon">
                </a>
            </div>
        </div>
    </header>

    <div class="container">
        <?php echo $install_tip; ?>
        
        <div class="hero">
            <h2>Web 安全训练场</h2>
            <p>⚠️ 合规前置声明：仅可对获得书面合法授权的目标进行测试，严禁未经授权入侵/测试他人系统，严格遵守《网络安全法》《数据安全法》等相关法律法规。</p>
        </div>

        <div class="vuln-grid">
            <!-- 1. SQL 注入模块 -->
            <div class="vuln-card sql">
                <div class="card-header">
                    <div class="icon">🗄️</div>
                    <div class="card-title">SQL 注入</div>
                </div>
                <p class="card-desc">最经典的数据库注入漏洞，包含联合查询、盲注、堆叠注入等。</p>
                <ul class="level-list">
                    <li><a href="sqli/less-01/less-01.php">Less 01: 单引号字符型注入</a></li>
                    <li><a href="sqli/less-02/less-02.php">Less 02: 数字型注入</a></li>
                    <li><a href="sqli/less-03/less-03.php">Less 03: 单引号+括号闭合</a></li>
                    <li><a href="sqli/less-04/less-04.php">Less 04: 双引号+括号闭合</a></li>
                    <li><a href="sqli/less-05/less-05.php">Less 05: 布尔盲注</a></li>
                    <li><a href="sqli/less-06/less-06.php">Less 06: 报错注入</a></li>
                    <li><a href="sqli/less-07/less-07.php">Less 07: 时间盲注</a></li>
                    <li><a href="sqli/less-08/less-08.php">Less 08: 堆叠注入</a></li>
                    <li><a href="sqli/less-09/less-09.php">Less 09: 宽字节注入</a></li>
                    <li><a href="sqli/less-10/less-10.php">Less 10: 二次注入</a></li>
                    <li><a href="sqli/less-11/less-11.php">Less 11: ORDER BY 注入</a></li>
                    <li><a href="sqli/less-12/less-12.php">Less 12: HTTP Header 注入</a></li>
                    <li><a href="sqli/waf-bypass/waf-bypass.php">WAF Bypass</a></li>
                </ul>
            </div>

            <!-- 2. XSS 模块 -->
            <div class="vuln-card xss">
                <div class="card-header">
                    <div class="icon">💉</div>
                    <div class="card-title">XSS 跨站脚本</div>
                </div>
                <p class="card-desc">前端注入之王，窃取 Cookie、钓鱼攻击的核心手段。</p>
                <ul class="level-list">
                    <li><a href="xss/reflected/">Less 01: Reflected (反射型)</a></li>
                    <li><a href="xss/stored/">Less 02: Stored (存储型)</a></li>
                    <li><a href="xss/dom/">Less 03: DOM Based (DOM型)</a></li>
                    <li><a href="xss/bypass/">Less 04: XSS Filter Bypass</a></li>
                    <li><a href="xss/http-header/">Less 05: HTTP Header XSS (头注入)</a></li>
                    <li><a href="xss/svg/">Less 06: SVG File XSS (文件型)</a></li>
                    <li><a href="xss/mxss/">Less 07: Mutation XSS (mXSS)</a></li>
                    <li><a href="xss/self/">Less 08: Self XSS (自盲型)</a></li>
                    <li><a href="xss/template/">Less 09: Template Injection XSS (模板注入)</a></li>
                    <li><a href="xss/cors/">Less 10: CORS XSS (跨域型)</a></li>
                </ul>
            </div>

            <!-- 3. SSRF 模块 -->
            <div class="vuln-card ssrf">
                <div class="card-header">
                    <div class="icon">🔗</div>
                    <div class="card-title">SSRF 服务端请求伪造</div>
                </div>
                <p class="card-desc">以服务器为跳板，探测内网、读取本地文件、攻击内网服务。</p>
                <ul class="level-list">
                    <li><a href="ssrf/basic/">Less 01: Basic SSRF (基础无过滤)</a></li>
                    <li><a href="ssrf/protocol-filter/">Less 02: Protocol Filter (协议过滤)</a></li>
                    <li><a href="ssrf/domain-filter/">Less 03: Domain Filter (域名过滤)</a></li>
                    <li><a href="ssrf/port-filter/">Less 04: Port Filter (端口过滤)</a></li>
                    <li><a href="ssrf/redirect/">Less 05: Redirect SSRF (重定向绕过)</a></li>
                    <li><a href="ssrf/file-read/">Less 06: Local File Read (本地文件读取)</a></li>
                    <li><a href="ssrf/gopher/">Less 07: Gopher Protocol (Gopher协议)</a></li>
                    <li><a href="ssrf/dns-rebind/">Less 08: DNS Rebinding (DNS重绑定)</a></li>
                </ul>
            </div>

            <!-- 4. 文件上传模块 -->
            <div class="vuln-card upload">
                <div class="card-header">
                    <div class="icon">📁</div>
                    <div class="card-title">文件上传漏洞</div>
                </div>
                <p class="card-desc">GetShell 最直接的途径，纯逻辑漏洞，PHP7.3.4原生兼容。</p>
                <ul class="level-list">
                    <li><a href="upload/basic/">Less 01: 前端JS校验绕过</a></li>
                    <li><a href="upload/mime/">Less 02: MIME类型校验绕过</a></li>
                    <li><a href="upload/double-write/">Less 03: 双写后缀绕过</a></li>
                    <li><a href="upload/image-webshell/">Less 04: 图片马+文件包含</a></li>
                </ul>
            </div>

            <!-- 5. CSRF 模块 -->
            <div class="vuln-card csrf">
                <div class="card-header">
                    <div class="icon">🎭</div>
                    <div class="card-title">CSRF 跨站请求伪造</div>
                </div>
                <p class="card-desc">在用户不知情的情况下，以用户身份执行恶意操作。</p>
                <ul class="level-list">
                    <li><a href="csrf/get/">Less 01: GET 型 CSRF</a></li>
                    <li><a href="csrf/post/">Less 02: POST 型 CSRF</a></li>
                    <li><a href="csrf/token/">Less 03: Token 验证绕过</a></li>
                </ul>
            </div>

            <!-- 6. RCE 命令执行模块 -->
            <div class="vuln-card rce">
                <div class="card-header">
                    <div class="icon">⚡</div>
                    <div class="card-title">RCE 命令执行</div>
                </div>
                <p class="card-desc">通过 Web 应用直接执行操作系统命令，获取服务器权限。</p>
                <ul class="level-list">
                    <li><a href="rce/basic/">Less 01: 基础命令执行</a></li>
                    <li><a href="rce/shell-operators/">Less 02: Shell 运算符</a></li>
                    <li><a href="rce/blacklist/">Less 03: 黑名单过滤绕过</a></li>
                    <li><a href="rce/wildcard/">Less 04: 通配符匹配绕过</a></li>
                    <li><a href="rce/php-functions/">Less 05: PHP 代码执行函数</a></li>
                    <li><a href="rce/dynamic-call/">Less 06: 动态函数调用</a></li>
                    <li><a href="rce/no-params/">Less 07: 无参命令执行</a></li>
                </ul>
            </div>

            <!-- 7. 反序列化漏洞模块 -->
            <div class="vuln-card unserialize">
                <div class="card-header">
                    <div class="icon">📦</div>
                    <div class="card-title">反序列化漏洞</div>
                </div>
                <p class="card-desc">PHP对象注入漏洞，GetShell核心手段，覆盖魔术方法、绕过技巧、phar协议等全场景。</p>
                <ul class="level-list">
                    <li><a href="unserialize/basic-unserialize/index.php">Less 01: 基础反序列化</a></li>
                    <li><a href="unserialize/wakeup-bypass/index.php">Less 02: __wakeup()绕过</a></li>
                    <li><a href="unserialize/private-protected/index.php">Less 03: 私有/保护属性</a></li>
                    <li><a href="unserialize/phar-unserialize/index.php">Less 04: Phar反序列化</a></li>
                    <li><a href="unserialize/session-unserialize/index.php">Less 05: Session反序列化</a></li>
                    <li><a href="unserialize/native-class/index.php">Less 06: 原生类反序列化</a></li>
                    <li><a href="unserialize/string-escape/index.php">Less 07: 字符串逃逸</a></li>
                </ul>
            </div>

            <!-- 8. 文件包含模块 -->
            <div class="vuln-card file-include">
                <div class="card-header">
                    <div class="icon">📄</div>
                    <div class="card-title">文件包含漏洞</div>
                </div>
                <p class="card-desc">通过文件包含读取服务器文件，实现代码执行。</p>
                <ul class="level-list">
                    <li><a href="file-include/basic/">Less 01: 基础文件包含</a></li>
                    <li><a href="file-include/filter-bypass/">Less 02: 过滤绕过</a></li>
                    <li><a href="file-include/remote-include/">Less 03: 远程文件包含</a></li>
                    <li><a href="file-include/log-poisoning/">Less 04: 日志投毒</a></li>
                </ul>
            </div>

            <!-- 9. XXE 外部实体注入模块 -->
            <div class="vuln-card xxe">
                <div class="card-header">
                    <div class="icon">📡</div>
                    <div class="card-title">XXE 外部实体注入</div>
                </div>
                <p class="card-desc">XML解析漏洞，通过外部实体注入读取服务器文件、探测内网、SSRF攻击。</p>
                <ul class="level-list">
                    <li><a href="xxe/basic/">Less 01: 基础XXE注入</a></li>
                    <li><a href="xxe/blind/">Less 02: 盲注XXE</a></li>
                </ul>
            </div>

            <!-- 10. 越权访问漏洞模块 -->
            <div class="vuln-card privilege">
                <div class="card-header">
                    <div class="icon">🔓</div>
                    <div class="card-title">越权访问漏洞</div>
                </div>
                <p class="card-desc">Web业务最常见的逻辑漏洞，无需破解密码，直接越权访问他人数据或管理员功能。</p>
                <ul class="level-list">
                    <li><a href="privilege/horizontal/">Less 01: 横向越权</a></li>
                    <li><a href="privilege/vertical/">Less 02: 垂直越权</a></li>
                </ul>
            </div>

        </div>
    </div>
    <footer>
        <p>&copy; 2026 Wow~. 安全是一场永恒的攻防博弈。</p>
    </footer>
</body>
</html>