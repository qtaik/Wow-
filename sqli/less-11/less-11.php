<?php
$current_level = 'less-11';
include_once '../../config.php';
include_once '../check_special.php';

$link = mysqli_connect(DBHOST, DBUSER, DBPW, DBNAME);
mysqli_set_charset($link, 'utf8');

$data = [];
$block_msg = '';
$error_msg = '';
$sort = $_GET['sort'] ?? 'id';

$check = check_orderby_injection($sort);
if($check !== true){
    $block_msg = $check;
} else {
    $sql = "SELECT id,name,price,stock FROM goods ORDER BY $sort";
    $result = mysqli_query($link, $sql);
    if($result !== false){
        while($row = mysqli_fetch_assoc($result)){
            $data[] = $row;
        }
    } else {
        $error_msg = "SQL错误：" . mysqli_error($link);
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Less-11: ORDER BY 注入</title>
    <style>
        body { background: #edf2f7; font-family: 'Inter', sans-serif; padding: 2rem; }
        .box { max-width: 900px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        a{padding:8px 15px;background:#e2e8f0;border-radius:4px;text-decoration:none;color:#333;margin:0 5px;}
        table{width:100%;border-collapse:collapse;margin-top:15px}
        td,th{border:1px solid #ddd;padding:10px;text-align:left}
        th{background:#3182ce;color:white}
        .block-msg { margin-top: 1rem; padding: 1rem; background: #fef5e7; color: #9c4221; border-left: 4px solid #ed8936; border-radius: 4px; }
        .code-container { margin-top: 1.5rem; border-radius: 8px; overflow: hidden; background: #282c34; }
        .code-container pre { margin: 0; padding: 1.5rem; overflow-x: auto; line-height: 1.7; font-size: 0.95rem; font-family: 'Consolas', monospace; }
    </style>
</head>
<body>
    <div class="box">
        <?php include '../nav.php'; ?>

        <?php if($block_msg): ?>
        <div class="block-msg">🚫 <?=$block_msg?></div>
        <?php endif; ?>
        
        <?php if($error_msg): ?>
        <div style="margin-top: 1rem; padding: 1rem; background: #fed7d7; color: #c53030; border-left: 4px solid #fc8181; border-radius: 4px;">⚠️ <?=$error_msg?></div>
        <?php endif; ?>

        <a href="?sort=id">按ID排序</a>
        <a href="?sort=name">按商品名排序</a>
        <a href="?sort=price">按价格排序</a>
        <a href="?sort=stock">按库存排序</a>

        <table>
            <tr><th>ID</th><th>商品名</th><th>价格</th><th>库存</th></tr>
            <?php foreach($data as $v): ?>
            <tr>
                <td><?=$v['id']?></td>
                <td><?=$v['name']?></td>
                <td><?=$v['price']?></td>
                <td><?=$v['stock']?></td>
            </tr>
            <?php endforeach; ?>
        </table>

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
    </div>

<script>
function toggleCode() {
    var box = document.getElementById("codeBox");
    var btn = document.getElementById("codeBtn");
    box.style.display === "none" ? (box.style.display = "block", btn.textContent = "隐藏漏洞源代码") : (box.style.display = "none", btn.textContent = "显示漏洞源代码");
}
</script>
</body>
</html>