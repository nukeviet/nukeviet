<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_MOD_USER')) {
    exit('Stop!!!');
}

/*
 * Trang công khai của Điều khoản sử dụng, dùng chung cho Chính sách bảo mật (funcs/privacy.php)
 * Luôn hiển thị bản đã phát hành, không cần đăng nhập
 */
$code = $op_file == 'privacy' ? 'privacy' : 'terms';
$consent_items = nv_users_consent_published();
if (!isset($consent_items[$code])) {
    nv_error404();
}

// Trang công khai cho phép máy tìm kiếm lập chỉ mục, khác với các trang còn lại của module
$nv_BotManager->reset();

$page_title = $consent_items[$code]['title'];
$description = $module_info['funcs'][$op]['description'] ?: $module_info['description'];
$key_words = $module_info['keywords'];
$page_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&' . NV_NAME_VARIABLE . '=' . $module_name . '&' . NV_OP_VARIABLE . '=' . $module_info['alias'][$code];
$canonicalUrl = getCanonicalUrl($page_url);

// Chính sách bảo mật kèm danh sách mục đích xử lý dữ liệu
$purposes = [];
if ($code == 'privacy') {
    foreach ($consent_items as $_code => $_item) {
        if ($_code != 'terms' and $_code != 'privacy') {
            $purposes[$_code] = $_item;
        }
    }
}

// Liên kết sang văn bản còn lại
$other_code = $code == 'terms' ? 'privacy' : 'terms';
$other_doc = isset($consent_items[$other_code]) ? [
    'title' => $consent_items[$other_code]['title'],
    'link' => NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $module_info['alias'][$other_code]
] : [];

$contents = user_consent_page($consent_items[$code], $purposes, $other_doc);

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
