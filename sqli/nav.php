<?php
// ================== 导航栏配置 ==================
// 调用这个nav的时候，需要先在关卡文件里定义 $current_level = 'less-01'; 这样的变量
if (!isset($current_level)) {
    $current_level = '';
}

$base_url = '/Wow~/sqli/';
$home_url = '/Wow~/index.php';

// 关卡映射表：key是关卡ID，name是显示名，next是下一关的ID
$level_map = [
    'less-01' => ['name' => 'Less-01: 单引号字符型联合注入', 'next' => 'less-02'],
    'less-02' => ['name' => 'Less-02: 数字型联合注入', 'next' => 'less-03'],
    'less-03' => ['name' => 'Less-03: 单引号+括号联合注入', 'next' => 'less-04'],
    'less-04' => ['name' => 'Less-04: 双引号+括号联合注入', 'next' => 'less-05'],
    'less-05' => ['name' => 'Less-05: 布尔盲注', 'next' => 'less-06'],
    'less-06' => ['name' => 'Less-06: 报错注入(updatexml)', 'next' => 'less-07'],
    'less-07' => ['name' => 'Less-07: 时间盲注', 'next' => 'less-08'],
    'less-08' => ['name' => 'Less-08: 堆叠注入', 'next' => 'less-09'],
    'less-09' => ['name' => 'Less-09: 宽字节注入', 'next' => 'less-10'],
    'less-10' => ['name' => 'Less-10: 二次注入(注册/改密)', 'next' => 'less-11'],
    'less-11' => ['name' => 'Less-11: ORDER BY 注入', 'next' => 'less-12'],
    'less-12' => ['name' => 'Less-12: HTTP请求头多注入点', 'next' => 'waf-bypass'],
    'waf-bypass' => ['name' => 'WAF Bypass', 'next' => ''],
];

// 获取当前关卡信息
$current_info = isset($level_map[$current_level]) ? $level_map[$current_level] : ['name' => 'SQL注入关卡', 'next' => ''];
$next_level = $current_info['next'];

if ($next_level) {
    if ($next_level == 'waf-bypass') {
        $next_url = $base_url . 'waf-bypass/waf-bypass.php';
    } else {
        // 提取关卡数字，比如less-02 → 02
        $level_num = str_replace('less-', '', $next_level);
        $next_url = $base_url . $next_level . '/less-' . $level_num . '.php';
    }
} else {
    $next_url = '#';
}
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
        padding: 0.5rem 1rem;
        border-radius: 4px;
        text-decoration: none;
        font-size: 0.9rem;
        transition: background 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    .home-btn {
        background: #e2e8f0;
        color: #2d3748;
    }
    .home-btn:hover {
        background: #cbd5e0;
    }
    .next-btn {
        background: #3182ce;
        color: #fff;
    }
    .next-btn:hover {
        background: #2b6cb0;
    }
    .next-btn.disabled {
        background: #a0aec0;
        cursor: not-allowed;
        pointer-events: none;
    }
    .level-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2d3748;
    }
</style>

<div class="nav-bar">
    <a href="<?php echo $home_url; ?>" class="nav-btn home-btn">
        ← 返回主页
    </a>
    <div class="level-title">
        <?php echo $current_info['name']; ?>
    </div>
    <?php if ($next_level): ?>
        <a href="<?php echo $next_url; ?>" class="nav-btn next-btn">
            下一关 →
        </a>
    <?php else: ?>
        <span class="nav-btn next-btn disabled">
            已是最后一关
        </span>
    <?php endif; ?>
</div>