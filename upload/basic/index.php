<?php
$current_level = 'basic';
include '../common.php';

$msg = "";
$upload_dir = "uploads/";
if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

if (isset($_POST['submit'])) {
    $temp_file = $_FILES['file']['tmp_name'];
    $img_path = $upload_dir . $_FILES['file']['name'];
    if (move_uploaded_file($temp_file, $img_path)) {
        $msg = "<p style='color:green'>上传成功！<a href='{$img_path}' target='_blank'>点击查看</a></p>";
    } else {
        $msg = "<p style='color:red'>上传失败！</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>Less 01: 前端JS校验绕过</title>
    <style>
        :root { --primary-color: #2d3748; --accent-color: #38a169; --bg-color: #edf2f7; --card-bg: #ffffff; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); color: #333; line-height: 1.6; }
        .container { max-width: 800px; margin: 3rem auto; padding: 0 2rem; }
        .upload-card { background: var(--card-bg); border-radius: 10px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 1.5rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        .file-input { width: 100%; padding: 0.5rem; border: 1px solid #e2e8f0; border-radius: 5px; }
        .submit-btn { background: var(--accent-color); color: white; border: none; padding: 0.8rem 2rem; border-radius: 5px; font-size: 1rem; cursor: pointer; }
        .submit-btn:hover { background: #276749; }
        .message-box { margin-top: 2rem; padding: 1rem; background: #f7fafc; border-radius: 5px; }
    </style>
</head>
<body>
<div class="container">
    <div class="upload-card">
        <?php include '../upload_nav.php'; ?>
        
        <!-- 源码查看按钮 -->
        <div style="margin-bottom: 1.5rem; text-align: right;">
            <button onclick="toggleSourceCode()" class="source-btn" style="background: #4a5568; color: white; border: none; padding: 0.5rem 1rem; border-radius: 5px; font-size: 0.9rem; cursor: pointer;">
                📄 查看源码
            </button>
        </div>
        
        <form id="uploadForm" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label">选择图片：</label>
                <input type="file" name="file" id="file" class="file-input" required>
            </div>
            <button type="submit" name="submit" class="submit-btn">上传</button>
        </form>
        <div class="message-box"><?php echo $msg; ?></div>
        
        <!-- 源码显示区域 -->
        <div id="sourceCode" style="display: none; margin-top: 2rem; border-radius: 8px; overflow: auto; background: #0f172a; border: 1px solid #334155; max-height: 600px;">
            <?php
            ini_set('highlight.default', '#abb2bf');
            ini_set('highlight.keyword', '#c678dd');
            ini_set('highlight.string',  '#98c379');
            ini_set('highlight.comment', '#5c6370');
            ini_set('highlight.html',    '#e06c75');
            highlight_file(__FILE__);
            ?>
        </div>
    </div>
    
    <script>
    function toggleSourceCode() {
        var sourceDiv = document.getElementById('sourceCode');
        var button = document.querySelector('.source-btn');
        if (sourceDiv.style.display === 'none') {
            sourceDiv.style.display = 'block';
            button.textContent = '📄 隐藏源码';
        } else {
            sourceDiv.style.display = 'none';
            button.textContent = '📄 查看源码';
        }
    }
    </script>
</div>
<script>
    document.getElementById('uploadForm').onsubmit = function() {
        var file = document.getElementById('file').value;
        if (file === "" || file === null) return false;
        var ext = file.substring(file.lastIndexOf('.') + 1).toLowerCase();
        if (ext !== 'jpg' && ext !== 'jpeg' && ext !== 'png' && ext !== 'gif') {
            alert('仅允许上传 jpg|jpeg|png|gif！');
            return false;
        }
        return true;
    };
</script>
</body>
</html>