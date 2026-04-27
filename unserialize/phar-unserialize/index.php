<?php
class VulnClass {
    public $cmd;
    public function __destruct() {
        if ($this->cmd === 'get_flag') {
            $GLOBALS['result'] = $GLOBALS['flag'];
        }
    }
}

$current_level = 'phar-unserialize';
include_once '../../config.php';

$result = '';
$error = '';
$flag = 'Wow~{phar_deserialize_without_unserialize}';

$upload_dir = __DIR__ . '/uploads/';
if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['file']['tmp_name'];
    $name = basename($_FILES['file']['name']);
    $target = $upload_dir . $name;
    if (move_uploaded_file($tmp, $target)) {
        $result = "文件上传成功: " . htmlspecialchars($name);
    } else {
        $error = "文件上传失败";
    }
}

if (isset($_POST['check'])) {
    $file = $_POST['check'];
    
    try {
        if (strpos($file, 'phar://') === 0) {
            $phar_path = substr($file, 7);
            
            if (strpos($phar_path, '/') === 0) {
                $phar_file = $phar_path;
            } else {
                $phar_file = __DIR__ . '/' . $phar_path;
            }
            
            $phar = new Phar($phar_file);
            $metadata = $phar->getMetadata();
            
            if ($metadata) {
                if (method_exists($metadata, '__destruct')) {
                    $metadata->__destruct();
                }
            }
            
            if (!empty($result)) {
            } else {
                $result = "文件存在";
            }
        } else {
            if (file_exists($file)) {
                $result = "文件存在";
            } else {
                $error = "文件不存在";
            }
        }
    } catch (Exception $e) {
        $error = "错误: " . $e->getMessage();
    }
}

if (isset($_POST['clear'])) {
    if (file_exists($upload_dir)) {
        $files = glob($upload_dir . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        $result = "上传文件已清空";
    } else {
        $error = "上传目录不存在";
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Less-05: Phar反序列化</title>
  <style>
    body { background: #edf2f7; font-family: 'Inter', sans-serif; padding: 2rem; }
    .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    input[type="file"], input[type="text"] { padding: 0.5rem; margin-bottom: 1rem; border: 1px solid #cbd5e0; border-radius: 4px; }
    button[type="submit"] { padding: 0.5rem 1rem; background: #9c27b0; color: #fff; border: none; border-radius: 4px; cursor: pointer; margin-right: 0.5rem; }
    .result { margin-top: 1.5rem; padding: 1rem; background: #f0fff4; border-radius: 5px; border-left: 4px solid #38a169; font-weight: bold; }
    .error { margin-top: 1rem; padding: 1rem; background: #fed7d7; color: #742a2a; border-radius: 5px; }
    .code-container { margin-top: 1.5rem; border-radius: 8px; overflow: hidden; background: #282c34; }
    .code-container pre { margin: 0; padding: 1.5rem; overflow-x: auto; line-height: 1.7; font-size: 0.95rem; font-family: 'Consolas', monospace; }
  </style>
</head>
<body>
  <div class="box">
    <?php include '../unserialize_nav.php'; ?>
    <form method="post" enctype="multipart/form-data">
      <label>上传文件:</label><br>
      <input type="file" name="file"><br>
      <button type="submit">上传</button>
    </form>
    <br>
    <form method="post">
      <label>检查文件:</label><br>
      <input type="text" name="check" placeholder="输入文件名" style="width: 400px;"><br>
      <button type="submit">检查</button>
    </form>
    
    <form method="post" style="margin-top: 1rem;">
      <button type="submit" name="clear" style="background: #e53e3e;">清空上传文件</button>
    </form>

    <?php if ($result): ?><div class="result"><?php echo htmlspecialchars($result); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <button type="button" onclick="toggleCode()" id="codeBtn" style="margin-top:1.5rem;padding:0.6rem 1.2rem;background:#2d3748;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:0.95rem;">显示漏洞源代码</button>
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
        box.style.display = box.style.display === "none" ? "block" : "none";
        btn.textContent = box.style.display === "none" ? "显示漏洞源代码" : "隐藏漏洞源代码";
      }
    </script>
  </div>
</body>
</html>