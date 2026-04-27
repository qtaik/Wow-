<?php
if (!isset($current_level)) {
    $current_level = '';
}
$base_url = '/Wow~/upload/';
$home_url = '/Wow~/index.php';
$clear_url = '/Wow~/upload/clear_uploads.php';
// 文件上传关卡映射
$level_map = [
    'basic'              => ['name' => 'Less 01: 前端JS校验绕过', 'next' => 'mime'],
    'mime'               => ['name' => 'Less 02: MIME类型校验绕过', 'next' => 'double-write'],
    'double-write'       => ['name' => 'Less 03: 双写后缀绕过', 'next' => 'image-webshell'],
    'image-webshell'     => ['name' => 'Less 04: 图片马+文件包含', 'next' => ''],
];
$current_info = $level_map[$current_level] ?? ['name' => '文件上传漏洞', 'next' => ''];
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
    gap: 1rem;
}
.nav-btn {
    padding: 0.6rem 1rem;
    border-radius: 6px;
    text-decoration: none;
    font-size: 1rem;
    font-weight: 500;
    transition: all 0.2s;
    white-space: nowrap;
    line-height: 1.4;
}
.home-btn {
    background: #e2e8f0;
    color: #2d3748;
}
.home-btn:hover {
    background: #cbd5e0;
}
.clear-btn {
    background: #d69e2e;
    color: #fff;
}
.clear-btn:hover {
    background: #b7791f;
}
.next-btn {
    background: #38a169;
    color: #fff;
}
.next-btn:hover {
    background: #276749;
}
.next-btn.disabled {
    background: #a0aec0;
    cursor: not-allowed;
    pointer-events: none;
}
.level-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #2d3748;
    text-align: center;
    flex: 1;
    white-space: nowrap;
    margin: 0;
}
.nav-left {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    flex-shrink: 0;
}
.nav-right {
    flex-shrink: 0;
}
</style>
<div class="nav-bar">
    <div class="nav-left">
        <a href="<?php echo $home_url; ?>" class="nav-btn home-btn">← 返回主页</a>
        <a href="<?php echo $clear_url; ?>" class="nav-btn clear-btn" onclick="return confirm('确定要清空所有上传的文件吗？');">🗑️ 清空上传</a>
    </div>
    <h2 class="level-title"><?php echo $current_info['name']; ?></h2>
    <div class="nav-right">
        <?php if ($next_level): ?>
            <a href="<?php echo $next_url; ?>" class="nav-btn next-btn">下一关 →</a>
        <?php else: ?>
            <span class="nav-btn next-btn disabled">已是最后一关</span>
        <?php endif; ?>
    </div>
</div>