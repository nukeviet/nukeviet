<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if ((!defined('NV_SYSTEM') and !defined('NV_ADMIN')) or !defined('NV_MAINFILE')) {
    exit('Stop!!!');
}

unset($language_array, $nv_parse_ini_timezone, $countries, $module_info, $site_mods);

global $db, $nv_Request, $headers, $nv_Lang, $global_config, $sys_info, $nv_BotManager, $custom_preloads;

$contents = ob_get_contents();
ob_end_clean();
$contents = nv_url_rewrite($contents);
if (!defined('NV_IS_AJAX')) {
    $contents = nv_change_buffer($contents);
    $optimizer = new NukeViet\Core\Optimizer($contents, NV_BASE_SITEURL, !empty($sys_info['is_http2']), $global_config['resource_preload'], $global_config);
    $contents = $optimizer->process(true, $custom_preloads);
    $optimizer->headerPreload($headers);
    if (defined('NV_IS_SPADMIN')) {
        $contents = str_replace('[MEMORY_TIME_USAGE]', $nv_Lang->getGlobal('memory_time_usage', nv_convertfromBytes(memory_get_usage()), number_format((microtime(true) - NV_START_TIME), 3, '.', '')), $contents);
    }
}

/**
 * @hook change_site_buffer Trước khi xuất nội dung trang, sau khi đã tối ưu HTML
 * @param array $global_config Cấu hình hệ thống
 * @param array $buffer Mảng gồm nội dung HTML và các header HTTP
 * @return array [$contents, $headers]
 */
[$contents, $headers] = nv_apply_hook('', 'change_site_buffer', [$global_config, [$contents, $headers]], [$contents, $headers]);

/**
 * @hook sector3 Cuối mỗi lượt truy cập, trước khi đóng kết nối CSDL và gửi header
 */
nv_apply_hook('', 'sector3');

//Close the connection by setting the PDO object
$db = null;

$html_headers = $global_config['others_headers'];
if (defined('NV_ADMIN') or !defined('NV_ANTI_IFRAME') or NV_ANTI_IFRAME != 0) {
    $html_headers['X-Frame-Options'] = 'SAMEORIGIN';
}

if (!empty($global_config['nv_csp_act']) and !empty($global_config['nv_csp'])) {
    $html_headers['Content-Security-Policy'] = parse_csp($global_config['nv_csp']);
}
if (!empty($global_config['nv_rp_act']) and !empty($global_config['nv_rp'])) {
    $html_headers['Referrer-Policy'] = $global_config['nv_rp'];
}
if (!empty($global_config['nv_pp_act']) and !empty($global_config['nv_pp'])) {
    $html_headers['Permissions-Policy'] = $global_config['nv_pp'];
}
if (!empty($global_config['nv_fp_act']) and !empty($global_config['nv_fp'])) {
    $html_headers['Feature-Policy'] = $global_config['nv_fp'];
}

$html_headers['Content-Type'] = 'text/html; charset=' . $global_config['site_charset'];
$html_headers['Last-Modified'] = gmdate('D, d M Y H:i:s', strtotime('-1 day')) . ' GMT';
$html_headers['Cache-Control'] = 'max-age=0, no-cache, no-store, must-revalidate'; // HTTP 1.1.
$html_headers['Pragma'] = 'no-cache'; // HTTP 1.0.
$html_headers['Expires'] = '-1'; // Proxies.

/*
 * Xuất cấu hình robot vào header
 * Chú ý kiểm tra biến $nv_BotManager vì có trường hợp undefined $nv_BotManager
 */
if (!empty($nv_BotManager)) {
    $nv_BotManager->outputToHeaders($headers, $sys_info);
}

if (!empty($headers)) {
    // $headers sẽ ghi đè $html_headers
    $html_headers = array_merge($html_headers, $headers);
}

foreach ([$global_config['cdn_url'], $global_config['nv_static_url'], $global_config['assets_cdn_url']] as $url) {
    $lks = [];
    if (!empty($url)) {
        $lks[] = '<' . $url . '>; rel=preconnect; crossorigin, <' . $url . '>; rel=dns-prefetch';
    }
    !empty($html_headers['link']) && $lks[] = $html_headers['link'];
    if (!empty($lks)) {
        $html_headers['link'] = implode(', ', $lks);
    }
}

if (!isset($_SERVER['HTTPS']) or $_SERVER['HTTPS'] != 'on') {
    unset($html_headers['Strict-Transport-Security']);
}

// Các header bảo mật luôn được gửi, không phụ thuộc vào server_headers đã lưu trong cache
$security_headers = ['x-frame-options', 'content-security-policy', 'referrer-policy', 'permissions-policy', 'feature-policy', 'strict-transport-security', 'x-content-type-options', 'x-xss-protection'];

foreach ($html_headers as $key => $value) {
    $_key = strtolower($key);
    if (in_array($_key, $security_headers, true) or !isset($sys_info['server_headers'][$_key])) {
        if (!is_array($value)) {
            $value = [$value];
        }

        foreach ($value as $val) {
            $replace = ($_key != 'link') ? true : false;
            header($key . ': ' . $val, $replace);
        }
    }
}

unset($global_config, $client_info);

echo $contents;
exit(0);
