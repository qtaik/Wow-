<?php
// ================== 归一化辅助函数（所有校验共用，先解码、去混淆、去双写） ==================
function normalize_input($input) {
    // 1. 2层URL解码，防编码绕过
    for ($i = 0; $i < 2; $i++) {
        $input = urldecode($input);
    }
    // 2. 转小写，防大小写绕过
    $input = strtolower($input);
    // 3. 移除所有注释（内联注释、普通注释、行注释），防注释拆分绕过
    $input = preg_replace('/\/\*!(.*?)\*\//', '$1', $input);
    $input = preg_replace('/\/\*.*?\*\//s', '', $input);
    $input = preg_replace('/--.*$/m', '', $input);
    $input = preg_replace('/#.*$/m', '', $input);
    // 4. 移除所有空白符（空格、TAB、换行、回车），防空白符拆分绕过
    $input = preg_replace('/\s+/', '', $input);
    // 5. 递归双写检测，防ununionion双写绕过
    $keywords = ['union', 'select', 'and', 'or', 'sleep', 'updatexml', 'extractvalue', 'benchmark'];
    $loop_count = 0;
    while ($loop_count < 10) {
        $has_change = false;
        foreach ($keywords as $word) {
            $double_word = $word . $word;
            if (strpos($input, $double_word) !== false) {
                $input = str_replace($double_word, $word, $input);
                $has_change = true;
            }
        }
        if (!$has_change) break;
        $loop_count++;
    }
    return $input;
}

// ================== 布尔盲注/时间盲注强效验 ==================
function check_blind_injection($input) {
    $input_normalized = normalize_input($input);
    
    // 禁止：UNION联合查询
    if (strpos($input_normalized, 'union') !== false) {
        return "检测到 UNION 联合查询！本关只能使用盲注（布尔/时间）。";
    }
    // 禁止：报错注入函数
    $error_funcs = ['updatexml', 'extractvalue', 'floor(', 'exp(', 'name_const('];
    foreach ($error_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到报错注入Payload！本关只能使用盲注。";
        }
    }
    
    return true;
}

// ================== 报错注入强效验 ==================
function check_error_injection($input) {
    $input_normalized = normalize_input($input);
    
    // 禁止：UNION联合查询
    if (strpos($input_normalized, 'union') !== false) {
        return "检测到 UNION 联合查询！本关只能使用报错注入。";
    }
    // 禁止：时间盲注函数
    $time_funcs = ['sleep(', 'benchmark('];
    foreach ($time_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到时间盲注Payload！本关只能使用报错注入。";
        }
    }
    
    return true;
}

// ================== 堆叠注入强效验 ==================
function check_stack_injection($input) {
    $input_normalized = normalize_input($input);
    
    // 禁止：纯UNION注入（不加分号的直接联合查询）
    if (strpos($input_normalized, 'union') !== false && strpos($input_normalized, ';') === false) {
        return "检测到非堆叠式UNION查询！本关核心考点是分号;执行多语句的堆叠注入。";
    }
    // 禁止：纯报错注入（不加分号的单语句报错）
    $error_funcs = ['updatexml', 'extractvalue'];
    $has_error_func = false;
    foreach ($error_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            $has_error_func = true;
            break;
        }
    }
    if ($has_error_func && strpos($input_normalized, ';') === false) {
        return "本关推荐使用堆叠注入（分号;执行多语句），请使用多语句语法。";
    }
    // 禁止：时间盲注函数
    $time_funcs = ['sleep(', 'benchmark('];
    foreach ($time_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到时间盲注Payload！本关只能使用堆叠注入。";
        }
    }
    
    return true;
}

// ================== 宽字节注入强效验 ==================
function check_widebyte_injection($input) {
    $decoded_input = $input; // 传入的已经是解码后的内容
    $input_normalized = normalize_input($input);

    // 1. 检查是否有单引号
    $has_quote = strpos($decoded_input, "'") !== false;
    // 2. 检查是否有宽字节（ASCII >= 128的高位字节）
    $has_widebyte = false;
    $input_length = strlen($decoded_input);
    for ($i = 0; $i < $input_length; $i++) {
        $ascii_code = ord($decoded_input[$i]);
        if ($ascii_code >= 128) {
            $has_widebyte = true;
            break;
        }
    }

    // 核心拦截规则
    if ($has_quote && !$has_widebyte) {
        return "检测到直接单引号注入！本关开启了addslashes转义，必须使用宽字节%df%27逃逸单引号。";
    }
    if (strpos($input_normalized, 'union') !== false && !$has_widebyte) {
        return "请使用宽字节语法完成注入，必须包含高位字节（%df/%aa等）。";
    }
    // 禁止报错注入
    $error_funcs = ['updatexml', 'extractvalue', 'floor(', 'exp('];
    foreach ($error_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到报错注入Payload！本关只能使用宽字节+UNION联合注入。";
        }
    }
    // 禁止时间盲注
    $time_funcs = ['sleep(', 'benchmark('];
    foreach ($time_funcs as $func) {
        if (strpos($input_normalized, $func) !== false) {
            return "检测到时间盲注Payload！本关只能使用宽字节注入。";
        }
    }

    return true;
}
// ================== 二次注入强效验 ==================
function check_secondary_injection($input){
    $n = normalize_input($input);
    if(strpos($n,'union')!==false) return "禁止UNION！本关是二次注入，注册时插入恶意用户名即可";
    if(strpos($n,'updatexml')!==false||strpos($n,'extractvalue')!==false) return "禁止报错注入！二次注入不需要";
    if(strpos($n,'sleep')!==false) return "禁止时间盲注！本关考点是二次注入";
    return true;
}

// ================== ORDER BY 注入强效验 ==================
function check_orderby_injection($input){
    $n = normalize_input($input);
    if(strpos($n,'union')!==false) return "ORDER BY注入不能用UNION！请用报错/盲注";
    if(strpos($n,'sleep')!==false) return "本关ORDER BY注入推荐使用报错注入";
    return true;
}

// ================== HTTP请求头多注入点强效验 ==================
function check_header_injection($input){
    $n = normalize_input($input);
    // 拦截 union / sleep / benchmark 等恶意行为
    if(strpos($n,'union')!==false || strpos($n,'unionall')!==false) return "非法请求！";
    if(strpos($n,'sleep')!==false || strpos($n,'benchmark')!==false) return "非法请求！";
    return true;
}
?>