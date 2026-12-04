<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_MOD_2STEP_VERIFICATION')) {
    exit('Stop!!!');
}

// Các tính năng xác thực 2 bước ngoại trừ việc bật xác thực đều bắt buộc phải là thành viên đã full xác thực
if (!defined('NV_IS_USER')) {
    nv_redirect_location(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA);
}

$page_title = $module_info['site_title'];
$key_words = $module_info['keywords'];
$page_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&' . NV_NAME_VARIABLE . '=' . $module_name;

// Tự động chuyển đến trang thiết lập nếu hệ thống bắt buộc xác thực ở quản trị, hoặc tất cả các khu vực
if (empty($user_info['active2step']) and in_array((int) $global_config['two_step_verification'], [1, 3], true)) {
    nv_redirect_location(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&' . NV_NAME_VARIABLE . '=' . $module_name . '&' . NV_OP_VARIABLE . '=setup');
}

$array_data = [];
// Form gửi tới users/editinfo nên key CSRF dựng theo $csrf_key của editinfo, thay đổi cần cập nhật modules/users/funcs/editinfo.php
$array_data['checkss'] = csrf_create($user_info['userid'] . '_' . NV_BRIDGE_USER_MODULE . '_editinfo');
$array_data['form_url'] = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . NV_BRIDGE_USER_MODULE . '&amp;' . NV_OP_VARIABLE . '=editinfo/passkey';
$array_data['page_url'] = $page_url;
$array_data['show_type'] = $nv_Request->get_title('type', 'get', '');
$array_data['publicKeys'] = [];
$array_data['login_keys'] = 0;
$array_data['security_keys'] = 0;
$array_data['pref_2fa'] = $user_info['pref_2fa'];

// Lấy danh sách khóa đăng nhập, khóa bảo mật
$sql = 'SELECT id, keyid, created_at, last_used_at, clid, enable_login, nickname
FROM ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . '_passkey WHERE userid = :userid';
$stmt = $db->prepare($sql);
$stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
$stmt->execute();
while ($_row = $stmt->fetch()) {
    $array_data['publicKeys'][$_row['keyid']] = $_row;
    if (!empty($_row['enable_login'])) {
        $array_data['login_keys']++;
    } else {
        $array_data['security_keys']++;
    }
}
$stmt->closeCursor();

// Lưu phương thức xác thực 2 bước ưu thích
if ($nv_Request->isset_request('change_preferred_2fa', 'post')) {
    if (!defined('NV_IS_AJAX') or !csrf_check($nv_Request->get_string('checkss', 'post', ''), $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }
    $pref_2fa = $nv_Request->get_int('pref_2fa', 'post', 0);
    if (!in_array($pref_2fa, [1, 2], true)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => 'Invalid preferred 2fa!'
        ]);
    }
    if (empty($user_info['active2step'])) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => 'Please enable 2-step verification first!'
        ]);
    }
    if ($pref_2fa == 2 and empty($array_data['publicKeys'])) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => 'Please add a security key or passkey first!'
        ]);
    }
    if ($pref_2fa != $user_info['pref_2fa']) {
        $stmt = $db->prepare('UPDATE ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . ' SET pref_2fa = :pref_2fa, last_update = :last_update WHERE userid = :userid');
        $stmt->bindValue(':pref_2fa', $pref_2fa, PDO::PARAM_INT);
        $stmt->bindValue(':last_update', NV_CURRENTTIME, PDO::PARAM_INT);
        $stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
        $stmt->execute();
        nv_insert_logs(NV_LANG_DATA, $module_name, 'log_change_pref_2fa', $pref_2fa, $user_info['userid']);
    }
    nv_jsonOutput([
        'status' => 'ok',
        'mess' => 'OK'
    ]);
}

// Tắt xác thực hai bước
if ($nv_Request->isset_request('turnoff2step', 'post')) {
    if (!defined('NV_IS_AJAX') or !csrf_check($nv_Request->get_string('checkss', 'post', ''), $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    $stmt = $db->prepare('UPDATE ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . ' SET active2step = 0, secretkey = \'\', last_update = :last_update WHERE userid = :userid');
    $stmt->bindValue(':last_update', NV_CURRENTTIME, PDO::PARAM_INT);
    $stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
    $stmt->execute();

    // Xóa security keys
    $stmt = $db->prepare('DELETE FROM ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . '_passkey WHERE userid = :userid AND enable_login = 0');
    $stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
    $stmt->execute();

    // Xóa mã dự phòng
    $stmt = $db->prepare('DELETE FROM ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . '_backupcodes WHERE userid = :userid');
    $stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
    $stmt->execute();

    // Gửi email thông báo bảo mật
    $send_data = [[
        'to' => $user_info['email'],
        'data' => [
            'greeting_user' => greeting_for_user_create($user_info['username'], $user_info['first_name'], $user_info['last_name'], $user_info['gender']),
            'Home' => urlRewriteWithDomain(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA, NV_MY_DOMAIN),
            'time' => nv_datetime_format(NV_CURRENTTIME, 0, 0),
            'ip' => NV_CLIENT_IP,
            'browser' => NV_USER_AGENT,
            'link' => urlRewriteWithDomain(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name, NV_MY_DOMAIN)
        ]
    ]];
    nv_sendmail_template_async([$module_file, NukeViet\Template\Email\Tpl2Step::DEACTIVATE_2STEP], $send_data);
    nv_insert_logs(NV_LANG_DATA, $module_name, 'log_deactive_2step', '', $user_info['userid']);
    nv_jsonOutput([
        'status' => 'ok',
        'mess' => 'OK'
    ]);
}

// Tạo lại mã dự phòng
if ($nv_Request->isset_request('changecode2step', 'post')) {
    if (!defined('NV_IS_AJAX') or !csrf_check($nv_Request->get_string('checkss', 'post', ''), $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }
    nv_creat_backupcodes();

    // Gửi email thông báo bảo mật
    $send_data = [[
        'to' => $user_info['email'],
        'data' => [
            'greeting_user' => greeting_for_user_create($user_info['username'], $user_info['first_name'], $user_info['last_name'], $user_info['gender']),
            'Home' => urlRewriteWithDomain(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA, NV_MY_DOMAIN),
            'time' => nv_datetime_format(NV_CURRENTTIME, 0, 0),
            'ip' => NV_CLIENT_IP,
            'browser' => NV_USER_AGENT,
            'link' => urlRewriteWithDomain(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name, NV_MY_DOMAIN)
        ]
    ]];
    nv_sendmail_template_async([$module_file, NukeViet\Template\Email\Tpl2Step::RENEW_BACKUPCODE], $send_data);
    nv_insert_logs(NV_LANG_DATA, $module_name, 'log_renew_backupcode', '', $user_info['userid']);
    nv_jsonOutput([
        'status' => 'ok',
        'mess' => 'OK'
    ]);
}

$stmt = $db->prepare('SELECT * FROM ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . '_backupcodes WHERE userid = :userid');
$stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
$stmt->execute();
$array_data['backupcodes'] = $stmt->fetchAll();
$stmt->closeCursor();

foreach ($array_data['backupcodes'] as $key => $code) {
    $array_data['backupcodes'][$key]['code'] = $crypt->decryptDeterministic($code['code']);
}

$array_data['print_code_url'] = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=print';
$array_data['download_code_url'] = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;downloadcode=' . md5('downloadcode' . NV_CHECK_SESSION);
$array_data['text_codes'] = [];
foreach ($array_data['backupcodes'] as $code) {
    if (!empty($code['is_used'])) {
        continue;
    }
    $array_data['text_codes'][] = $code['code'];
}
$array_data['text_codes'] = implode("\n", $array_data['text_codes']);

// Tải xuống code
if ($nv_Request->isset_request('downloadcode', 'get') and $nv_Request->get_title('downloadcode', 'get', '') == md5('downloadcode' . NV_CHECK_SESSION)) {
    $filename = change_alias(NV_SERVER_NAME) . '-recovery-codes.txt';
    $data = '';

    foreach ($array_data['backupcodes'] as $code) {
        if (!empty($code['is_used'])) {
            continue;
        }
        $data .= $code['code'] . "\n";
    }

    header('Pragma: public');
    header('Expires: 0');
    header('Cache-Control:');
    header('Cache-Control: public');
    header('Content-Description: File Transfer');
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    header('Last-Modified: ' . date('D, d M Y H:i:s \G\M\T', NV_CURRENTTIME));
    header('Content-Length: ' . strlen($data));

    echo $data;
    exit();
}

// In code ra
if ($array_op[0] ?? '' == 'print') {
    $page_url .= '&amp;' . NV_OP_VARIABLE . '=print';
    $canonicalUrl = getCanonicalUrl($page_url);

    $contents = nv_theme_print_code($array_data['backupcodes']);
    include NV_ROOTDIR . '/includes/header.php';
    echo nv_site_theme($contents, false);
    include NV_ROOTDIR . '/includes/footer.php';
}

// Sửa App
if ($array_data['show_type'] == 'app') {
    $array_data['secretkey'] = nv_get_secretkey();

    // Lưu thiết lập
    if ($nv_Request->isset_request('checkss', 'post')) {
        if (!csrf_check($nv_Request->get_string('checkss', 'post', ''), $csrf_key)) {
            nv_jsonOutput([
                'status' => 'error',
                'input' => '',
                'mess' => $nv_Lang->getGlobal('error_checkss')
            ]);
        }

        $opt = $nv_Request->get_title('opt', 'post', '');

        if (!$GoogleAuthenticator->verifyOpt($array_data['secretkey'], $opt)) {
            nv_jsonOutput([
                'status' => 'error',
                'input' => 'opt',
                'mess' => $nv_Lang->getModule('wrong_confirm')
            ]);
        }

        nv_insert_logs(NV_LANG_DATA, $module_name, 'log_edit_2step', '', $user_info['userid']);

        $stmt = $db->prepare('UPDATE ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . ' SET active2step = 1, secretkey = :secretkey, last_update = :last_update WHERE userid = :userid');
        $stmt->bindValue(':secretkey', $array_data['secretkey'], PDO::PARAM_STR);
        $stmt->bindValue(':last_update', NV_CURRENTTIME, PDO::PARAM_INT);
        $stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
        $stmt->execute();

        $nv_Request->unset_request($module_data . '_secretkey', 'session');

        nv_jsonOutput([
            'status' => 'ok',
            'redirect' => str_replace('&amp;', '&', nv_url_rewrite($page_url, true))
        ]);
    }
} elseif ($nv_Request->isset_request($module_data . '_secretkey', 'session')) {
    $nv_Request->unset_request($module_data . '_secretkey', 'session');
}

$canonicalUrl = getCanonicalUrl($page_url);

$contents = nv_theme_info_2step($array_data);

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
