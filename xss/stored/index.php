<?php
$current_level = 'stored';
include_once '../../config.php';

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);

$msg_list = [];
$error = '';
$success = '';

if (isset($_POST['reset'])) {
    mysqli_query($link, "TRUNCATE TABLE xss_message");
    $success = "留言板已重置！所有数据已清空";
}

if (isset($_POST['submit'])) {
    $username = trim($_POST['username'] ?? '') ?: '匿名用户';
    $content = trim($_POST['content'] ?? '');
    if (!empty($content)) {
        $create_time = date('Y-m-d H:i:s');
        $stmt = mysqli_prepare($link, "INSERT INTO xss_message (username, content, create_time) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sss', $username, $content, $create_time);
        if (mysqli_stmt_execute($stmt)) {
            $success = "留言发布成功！";
        } else {
            $error = "留言发布失败：" . mysqli_error($link);
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = "留言内容不能为空";
    }
}

$result = mysqli_query($link, "SELECT username, content, create_time FROM xss_message ORDER BY id DESC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $msg_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stored XSS (存储型)</title>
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
        input, textarea {
            padding: 0.5rem;
            margin-right: 0.5rem;
            border: 1px solid #cbd5e0;
            border-radius: 4px;
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 1rem;
        }
        textarea {
            height: 100px;
            resize: vertical;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
        }
        button[type="submit"] {
            padding: 0.5rem 1rem;
            background: #3182ce;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .reset-btn {
            padding: 0.5rem 1rem;
            background: #e53e3e;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .msg-item {
            margin-top: 1rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 5px;
            border-left: 4px solid #3182ce;
        }
        .msg-header {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
        }
        .msg-time {
            font-size: 0.85rem;
            color: #718096;
            font-weight: 400;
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
        
        <form method="post">
            用户名: <input type="text" name="username" placeholder="不填默认为匿名用户">
            留言内容: <textarea name="content" placeholder="请输入留言内容"></textarea>
            <div class="btn-group">
                <button type="submit" name="submit">发布留言</button>
                <button type="submit" name="reset" class="reset-btn" onclick="return confirm('确定要清空所有留言吗？')">重置留言板</button>
            </div>
        </form>

        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <h3 style="margin-top:2rem;color:#2d3748;">留言列表</h3>
        <?php if (!empty($msg_list)): ?>
            <?php foreach ($msg_list as $msg): ?>
                <div class="msg-item">
                    <div class="msg-header">
                        <span><?php echo htmlspecialchars($msg['username']); ?></span>
                        <span class="msg-time"><?php echo $msg['create_time']; ?></span>
                    </div>
                    <!-- 漏洞核心：留言内容无任何过滤直接输出 -->
                    <div class="msg-content"><?php echo $msg['content']; ?></div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="margin-top:1rem;color:#718096;">暂无留言，快来抢沙发吧~</div>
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