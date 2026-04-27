<?php
if (!isset($current_level)) {
    $current_level = '';
}

$base_url = '/Wow~/xss/';
$home_url = '/Wow~/index.php';

// XSS关卡映射（key=文件夹名，name=显示名，next=下一个文件夹名）
$level_map = [
    'reflected'      => ['name' => 'Reflected XSS (反射型)', 'next' => 'stored'],
    'stored'         => ['name' => 'Stored XSS (存储型)', 'next' => 'dom'],
    'dom'            => ['name' => 'DOM Based XSS (DOM型)', 'next' => 'bypass'],
    'bypass'         => ['name' => 'XSS Filter Bypass (过滤绕过)', 'next' => 'http-header'],
    'http-header'    => ['name' => 'HTTP Header XSS (头注入)', 'next' => 'svg'],
    'svg'            => ['name' => 'SVG File XSS (文件型)', 'next' => 'mxss'],
    'mxss'           => ['name' => 'Mutation XSS (mXSS)', 'next' => 'self'],
    'self'           => ['name' => 'Self XSS (自盲型)', 'next' => 'template'],
    'template'       => ['name' => 'Template Injection XSS (模板注入)', 'next' => 'cors'],
    'cors'           => ['name' => 'CORS XSS (跨域型)', 'next' => ''],
];

$current_info = $level_map[$current_level] ?? ['name' => 'XSS跨站脚本', 'next' => ''];
$next_level = $current_info['next'];
$next_url = $next_level ? $base_url . $next_level . '/' : '#';
?>

<style>
.nav-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e2e8f0;
}
.nav-btn {
    padding: 0.8rem 1.5rem;
    border-radius: 6px;
    text-decoration: none;
    font-size: 1.1rem;
    font-weight: 500;
    transition: all 0.2s;
}
.home-btn {
    background: #e2e8f0;
    color: #2d3748;
}
.home-btn:hover {
    background: #cbd5e0;
}
.next-btn {
    background: #e53e3e;
    color: #fff;
}
.next-btn:hover {
    background: #c53030;
}
.next-btn.disabled {
    background: #a0aec0;
    cursor: not-allowed;
    pointer-events: none;
}
.level-title {
    font-size: 1.8rem;
    font-weight: 700;
    color: #2d3748;
}
</style>

<div class="nav-bar">
    <a href="<?php echo $home_url; ?>" class="nav-btn home-btn">← 返回主页</a>
    <div class="level-title"><?php echo $current_info['name']; ?></div>
    <?php if ($next_level): ?>
        <a href="<?php echo $next_url; ?>" class="nav-btn next-btn">下一关 →</a>
    <?php else: ?>
        <span class="nav-btn next-btn disabled">已是最后一关</span>
    <?php endif; ?>
</div>