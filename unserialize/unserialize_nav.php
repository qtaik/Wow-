<?php
if (!isset($current_level)) {
    $current_level = '';
}
$base_url = '/Wow~/unserialize/';
$home_url = '/Wow~/index.php';

$level_map = [
    'basic-unserialize'   => ['name' => 'Less 01: 基础反序列化', 'next' => 'wakeup-bypass'],
    'wakeup-bypass'       => ['name' => 'Less 02: __wakeup()绕过', 'next' => 'private-protected'],
    'private-protected'   => ['name' => 'Less 03: 私有/保护属性', 'next' => 'phar-unserialize'],
    'phar-unserialize'    => ['name' => 'Less 04: Phar反序列化', 'next' => 'session-unserialize'],
    'session-unserialize' => ['name' => 'Less 05: Session反序列化', 'next' => 'native-class'],
    'native-class'        => ['name' => 'Less 06: 原生类反序列化', 'next' => 'string-escape'],
    'string-escape'       => ['name' => 'Less 07: 字符串逃逸', 'next' => ''],
];

$current_info = $level_map[$current_level] ?? ['name' => '反序列化漏洞', 'next' => ''];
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
    background: #9c27b0; /* 反序列化专属深紫罗兰色，和首页配色统一 */
    color: #fff;
}
.next-btn:hover {
    background: #7b1fa2;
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