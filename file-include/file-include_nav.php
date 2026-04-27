<?php
if (!isset($current_level)) {
    $current_level = '';
}
$base_url = '/Wow~/file-include/';
$home_url = '/Wow~/index.php';

$level_map = [
    'basic'          => ['name' => 'Less 01: 基础文件包含', 'next' => 'filter-bypass'],
    'filter-bypass'  => ['name' => 'Less 02: 过滤绕过', 'next' => 'remote-include'],
    'remote-include' => ['name' => 'Less 03: 远程文件包含', 'next' => 'log-poisoning'],
    'log-poisoning'  => ['name' => 'Less 04: 日志投毒', 'next' => ''],
];

$current_info = $level_map[$current_level] ?? ['name' => '文件包含漏洞', 'next' => ''];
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
    background: #319795; /* 文件包含专属青绿色 */
    color: #fff;
}
.next-btn:hover {
    background: #2c7a7b;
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