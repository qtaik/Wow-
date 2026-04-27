<?php
$current_level = 'less-04';
// 引入配置文件、导航和校验函数
include_once '../../config.php';
include_once '../check_union.php';

// 初始化变量
$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
$data = '';
$error = '';
$block_msg = '';

// 处理查询请求
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // 执行强校验
    $check_result = check_union_injection($id);
    if ($check_result !== true) {
        $block_msg = $check_result;
    } else {
        // 漏洞核心：双引号+括号包裹
        $sql = 'SELECT username, email FROM users WHERE id = ("'.$id.'") LIMIT 0,1';
        $result = mysqli_query($link, $sql);

        if ($result) {
            if (mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                $data = "用户名: " . htmlspecialchars($row['username']) . "<br>邮箱: " . htmlspecialchars($row['email']);
            } else {
                $data = "未查询到数据";
            }
        } else {
            $error = mysqli_error($link);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less-04: 双引号+括号联合注入</title>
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
        <?php include '../nav.php'; ?>
        
        <form method="get">
            ID: <input type="text" name="id" value="1">
            <button type="submit">查询</button>
        </form>

        <?php if ($block_msg): ?>
            <div class="block-msg">🚫 <?php echo $block_msg; ?></div>
        <?php endif; ?>

        <?php if ($data): ?>
            <div class="result"><?php echo $data; ?></div>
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