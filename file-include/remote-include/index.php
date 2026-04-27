<?php
$current_level = 'remote-include';
include_once '../../config.php';

$readme_path = __DIR__ . '/readme.txt';
if (!file_exists($readme_path)) {
    $placeholder_content = "Wow~ 综合 Web 漏洞靶场\n\nWeb 安全是一场永恒的攻防博弈，需要持续学习、实践与思考。\n\n本靶场旨在为安全爱好者提供一个合法、合规、可控的学习与练习环境，帮助大家理解常见 Web 漏洞的原理、利用方式与防御手段。\n\n请严格遵守《网络安全法》《数据安全法》等相关法律法规，仅可对获得书面合法授权的目标进行测试，严禁未经授权入侵/测试他人系统。\n\n安全无小事，责任重于山。";
    file_put_contents($readme_path, $placeholder_content);
}

$file_content = '';
$error = '';
$block_msg = '';
$tip = "💡 本关仅支持远程协议包含！需开启 php.ini 中 allow_url_include = On 才可正常利用<br>💡 提示：尝试获取系统hosts文件内容，了解文件包含漏洞的危害性";

if (isset($_GET['file'])) {
    $file = $_GET['file'];
    
    $allow_url_include = ini_get('allow_url_include');
    if (strtolower($allow_url_include) !== 'on' && $allow_url_include !== '1') {
        $block_msg = "🚫 配置校验失败！请先在 php.ini 中开启 allow_url_include = On，重启Apache服务后再试";
    }

    elseif (empty($block_msg)) {
        $local_indicators = ['../', '..\\', './', '.\\', 'C:', 'D:', 'E:', 'F:', '/etc', '/var', '/home'];
        $is_local = false;
        foreach ($local_indicators as $indicator) {
            if (stripos($file, $indicator) !== false) {
                $is_local = true;
                break;
            }
        }
        
        $remote_protocols = ['http://', 'https://', 'data://', 'ftp://', 'ftps://'];
        $is_remote = false;
        foreach ($remote_protocols as $protocol) {
            if (stripos($file, $protocol) === 0) {
                $is_remote = true;
                break;
            }
        }

        if ($is_local) {
            $block_msg = "🚫 本关仅支持远程协议包含！禁止使用本地路径、目录跳转和绝对路径";
        } elseif (!$is_remote) {
            $block_msg = "🚫 本关仅支持远程协议包含！请使用 http://、https://、data:// 等远程协议开头的URL";
        } else {
            try {
                ob_start();
                include $file;
                $file_content = ob_get_clean();
            } catch (Exception $e) {
                $error = $e->getMessage();
            } catch (Error $e) {
                $error = $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Less-03: 远程文件包含</title>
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
    .tip {
      margin-bottom: 1rem;
      padding: 0.8rem;
      background: #e6fffa;
      color: #234e52;
      border-radius: 4px;
    }
    input {
      padding: 0.5rem;
      margin-right: 0.5rem;
      border: 1px solid #cbd5e0;
      border-radius: 4px;
      width: 400px;
    }
    button[type="submit"] {
      padding: 0.5rem 1rem;
      background: #319795;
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
    }
    .error {
      margin-top: 1rem;
      padding: 1rem;
      background: #fed7d7;
      color: #742a2a;
      border-radius: 5px;
    }
    .block-msg {
      margin-top: 1rem;
      padding: 1rem;
      background: #fef5e7;
      color: #9c4221;
      border-left: 4px solid #ed8936;
      border-radius: 4px;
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
    <?php include '../file-include_nav.php'; ?>
    <div class="tip"><?php echo $tip; ?></div>
    <form method="get">
      远程地址: <input type="text" name="file" placeholder="输入远程文件URL">
      <button type="submit">包含文件</button>
    </form>

    <?php if ($block_msg): ?>
      <div class="block-msg"><?php echo $block_msg; ?></div>
    <?php endif; ?>

    <?php if ($file_content): ?>
      <div class="result"><?php echo htmlspecialchars($file_content); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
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