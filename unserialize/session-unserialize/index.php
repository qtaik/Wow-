<?php
$current_level = 'session-unserialize';
include_once '../../config.php';

$result = '';
$error = '';
$flag = 'Wow~{session_serialize_handler_mismatch}';

class VulnClass {
    public $cmd;
    public function __destruct() {
        if ($this->cmd === 'get_flag') {
            echo '<div class="result">' . htmlspecialchars($GLOBALS['flag']) . '</div>';
        }
    }
}

if (isset($_POST['data'])) {
    ini_set('session.serialize_handler', 'php_serialize');
    session_start();
    $_SESSION['user'] = $_POST['data'];
    session_write_close();
    $result = "Session数据已设置";
}

if (isset($_POST['trigger'])) {
    if (session_status() == PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    
    ini_set('session.serialize_handler', 'php');
    session_start();
    $dummy = $_SESSION;
    session_write_close();
    
    if (empty($result)) {
        $result = "Session反序列化触发";
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Less-06: Session反序列化</title>
  <style>
    body { background: #edf2f7; font-family: 'Inter', sans-serif; padding: 2rem; }
    .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    textarea { width: 100%; height: 150px; padding: 0.5rem; margin-bottom: 1rem; border: 1px solid #cbd5e0; border-radius: 4px; font-family: 'Consolas', monospace; }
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
    <form method="post">
      <label>设置Session数据:</label><br>
      <textarea name="data" placeholder="输入数据"><?php echo htmlspecialchars($_POST['data'] ?? ''); ?></textarea><br>
      <button type="submit">设置Session数据</button>
    </form>
    <br>
    <form method="post">
      <button type="submit" name="trigger">触发Session反序列化</button>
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