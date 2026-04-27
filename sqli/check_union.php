<?php
// ================== 联合查询关卡强校验核心函数 ==================
function check_union_injection($input) {
    $original_input = $input;
    
    // 第1层：多层解码，防止编码绕过
    for ($i = 0; $i < 2; $i++) {
        $input = urldecode($input);
    }
    // 十六进制解码检测
    if (preg_match('/0x([0-9a-fA-F]+)/', $input, $matches)) {
        $hex_str = $matches[1];
        if (strlen($hex_str) % 2 == 0) {
            $decoded = hex2bin($hex_str);
            $input = str_replace($matches[0], $decoded, $input);
        }
    }

    // 第2层：归一化处理，防止混淆绕过
    $input_normalized = strtolower($input);
    
    // 移除MySQL内联注释 /*! ... */
    $input_normalized = preg_replace('/\/\*!(.*?)\*\//', '$1', $input_normalized);
    // 移除普通注释 /* ... */ 和 -- ...
    $input_normalized = preg_replace('/\/\*.*?\*\//s', '', $input_normalized);
    $input_normalized = preg_replace('/--.*$/m', '', $input_normalized);
    $input_normalized = preg_replace('/#.*$/m', '', $input_normalized);
    
    // 移除所有空白符（空格、TAB、换行、回车、换页）
    $input_normalized = preg_replace('/\s+/', '', $input_normalized);

    // 第3层：递归双写关键字检测
    $keywords = ['union', 'select', 'and', 'or', 'sleep', 'benchmark', 'updatexml', 'extractvalue', 'floor', 'exp'];
    $loop_count = 0;
    $max_loops = 10;
    while ($loop_count < $max_loops) {
        $has_change = false;
        foreach ($keywords as $word) {
            $double_word = $word . $word;
            if (strpos($input_normalized, $double_word) !== false) {
                $input_normalized = str_replace($double_word, $word, $input_normalized);
                $has_change = true;
            }
        }
        if (!$has_change) break;
        $loop_count++;
    }

    // 第4层：等价语法拦截
    $forbidden_equivalent = [
        'unionall',   // union all
        '&&',         // and 等价
        '||',         // or 等价
        '/*!',        // 内联注释残留
    ];
    foreach ($forbidden_equivalent as $eq) {
        if (strpos($input_normalized, $eq) !== false) {
            return "检测到语法等价绕过！本关推荐使用标准 UNION SELECT。";
        }
    }

    // 第5层：功能限制
    // 5.1 禁止报错注入函数
    $error_funcs = ['updatexml', 'extractvalue', 'floor(', 'exp(', 'name_const'];
    foreach ($error_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到报错注入Payload！本关只能使用 UNION 联合查询。";
        }
    }
    // 5.2 禁止时间盲注函数
    $time_funcs = ['sleep(', 'benchmark('];
    foreach ($time_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到时间盲注Payload！本关只能使用 UNION 联合查询。";
        }
    }
    // 5.3 禁止文件读写
    $file_funcs = ['load_file(', 'intooutfile', 'intodumpfile'];
    foreach ($file_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到文件读写Payload！请专注于 UNION 联合查询。";
        }
    }

    // 校验通过
    return true;
}
?>