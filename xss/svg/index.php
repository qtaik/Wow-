<?php
$current_level = 'svg';
include_once '../../config.php';

$error = '';
$success = '';
$uploaded_file = '';
$upload_dir = './uploads/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if (isset($_POST['upload'])) {
    $file = $_FILES['svg_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = "文件上传失败，请重试";
    } else {
        $file_name = $file['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $file_type = mime_content_type($file['tmp_name']);
        // 仅校验后缀和MIME为svg，无内容校验
        if ($file_ext !== 'svg' || !in_array($file_type, ['image/svg+xml', 'image/svg'])) {
            $error = "仅允许上传SVG格式文件";
        } else {
            $save_name = uniqid() . '.' . $file_ext;
            $save_path = $upload_dir . $save_name;
            if (move_uploaded_file($file['tmp_name'], $save_path)) {
                $success = "文件上传成功！";
                $uploaded_file = $save_path;
            } else {
                $error = "文件保存失败，请检查目录权限";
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
    <title>SVG File XSS (文件型)</title>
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
        input[type="file"] {
            padding: 0.5rem;
            margin-right: 0.5rem;
            border: 1px solid #cbd5e0;
            border-radius: 4px;
        }
        button[type="submit"] {
            padding: 0.5rem 1rem;
            background: #3182ce;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 1rem;
        }
        .success {
            margin-top: 1rem;
            padding: 1rem;
            background: #c6f6d5;
            color: #22543d;
            border-radius: 5px;
        }
        .error {
            margin-top: 1rem;
            padding: 1rem;
            background: #fed7d7;
            color: #742a2a;
            border-radius: 5px;
        }
        .preview-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 5px;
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
        
        <form method="post" enctype="multipart/form-data">
            <div>上传SVG文件: <input type="file" name="svg_file" accept=".svg"></div>
            <button type="submit" name="upload">上传文件</button>
        </form>

        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
            <div class="preview-box">
                <h4>文件预览</h4>
                <!-- 漏洞核心：直接解析SVG文件，执行其中的脚本 -->
                <object data="<?php echo $uploaded_file; ?>" type="image/svg+xml" width="400" height="300"></object>
                <div style="margin-top:0.5rem;">文件地址: <a href="<?php echo $uploaded_file; ?>" target="_blank"><?php echo $uploaded_file; ?></a></div>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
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