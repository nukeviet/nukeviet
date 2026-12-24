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

$page_title = $nv_Lang->getModule('security_privacy');
$description = $keywords = 'no';
$page_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $op;

$array_mod_title[] = [
    'catid' => 0,
    'title' => $nv_Lang->getModule('editinfo_pagetitle'),
    'link' => NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=editinfo'
];
$array_mod_title[] = [
    'catid' => 1,
    'title' => $page_title,
    'link' => $page_url
];

/**
 * @param array $login
 * @return array
 */
function _getRow(array $login): array
{
    $browserInfo = new NukeViet\Client\Browser($login['agent']);

    return [
        'browser_key' => $browserInfo->getBrowserKey(),
        'browser_name' => $browserInfo->getBrowser(),
        'os_family' => $browserInfo->getPlatformFamily(),
        'os_name' => $browserInfo->getPlatform(),
        'ip' => $login['ip'],
        'current_login' => $login['logtime'],
        'current_login_text' => nv_datetime_format($login['logtime'], 1),
        'id' => $login['id']
    ];
}

$array = [];
$checkss = csrf_create($csrf_key);
$array['loadmorelogins'] = (bool) $nv_Request->get_bool('loadmorelogins', 'post', false);
$array['dellogin'] = (bool) $nv_Request->get_bool('dellogin', 'post', false);
$array['idlogin'] = $nv_Request->get_absint('idlogin', 'post', 0);
$array['delloginall'] = (bool) $nv_Request->get_bool('delloginall', 'post', false);
$array['checkss'] = $nv_Request->get_string('checkss', 'post', '');
$array['page'] = $nv_Request->get_page('page', 'get,post', 1);
$array['checkss_auto'] = false;
$array['auto_toast'] = '';

// Kiểm tra đã xác nhận mật khẩu
$confirm_pwd = is_verified_password('security_privacy');

// Lấy peding_action nếu không post và đã xác nhận mật khẩu
$pending_action = $nv_Request->get_string('pending_action', 'session', '');
$pending_action = $pending_action ? json_decode($pending_action, true) : [];
if (
    $confirm_pwd and is_array($pending_action) and ($pending_action['module'] ?? '') == $module_name and
    ($pending_action['area'] ?? '') == 'security_privacy' and isset($pending_action['time']) and
    (NV_CURRENTTIME - $pending_action['time'] < 1800) and csrf_check((string) ($pending_action['checkss'] ?? ''), $csrf_key)
) {
    if (!empty($pending_action['delloginall'])) {
        $array['delloginall'] = 1;
        $array['checkss_auto'] = true;
    } elseif (!empty($pending_action['dellogin']) and !empty($pending_action['idlogin'])) {
        $array['dellogin'] = 1;
        $array['idlogin'] = intval($pending_action['idlogin']);
        $array['checkss_auto'] = true;
    }
    if ($array['checkss_auto']) {
        $nv_Request->unset_request('pending_action', 'session');
        $array['page'] = intval($pending_action['page'] ?? 1);
        $array['page'] = ($array['page'] < 1 or $array['page'] > 9999) ? 1 : $array['page'];
    }
}

// Kiểm tra CSRF
if (($array['loadmorelogins'] or $array['dellogin'] or $array['delloginall']) and !$array['checkss_auto'] and !csrf_check($array['checkss'], $csrf_key)) {
    nv_jsonOutput([
        'status' => 'error',
        'mess' => $nv_Lang->getGlobal('error_checkss')
    ]);
}

// Các văn bản, mục đích đã phát hành và thao tác mới nhất của tài khoản với phiên bản hiện hành
$consent_items = nv_users_consent_published();
$consent_actions = [];
if (!empty($consent_items)) {
    $result = $db->query('SELECT version_id, action FROM ' . NV_MOD_TABLE . '_consent_log WHERE userid = ' . $user_info['userid'] . ' AND version_id IN (' . implode(',', array_map('intval', array_column($consent_items, 'version_id'))) . ') ORDER BY id DESC');
    while ($row = $result->fetch()) {
        isset($consent_actions[$row['version_id']]) || $consent_actions[$row['version_id']] = (int) $row['action'];
    }
}

// Đồng ý hoặc rút lại một mục đích không bắt buộc
if ($nv_Request->isset_request('consent_code', 'post')) {
    if (!csrf_check($array['checkss'], $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    $code = $nv_Request->get_title('consent_code', 'post', '');
    if (!isset($consent_items[$code]) or $code == 'terms' or $code == 'privacy' or !empty($consent_items[$code]['is_required'])) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_submit')
        ]);
    }

    // Trạng thái không đổi thì không ghi thêm nhật ký
    $action = (int) $nv_Request->get_bool('consent_action', 'post', false);
    if (($consent_actions[$consent_items[$code]['version_id']] ?? 0) !== $action) {
        nv_users_consent_save($user_info['userid'], [
            'versions' => [$consent_items[$code]['version_id']],
            'time' => NV_CURRENTTIME,
            'ip' => NV_CLIENT_IP
        ], 'security_privacy', $action);
    }

    nv_jsonOutput([
        'status' => 'ok',
        'mess' => $nv_Lang->getModule($action ? 'consent_agree_ok' : 'consent_withdraw_ok')
    ]);
}

// Kiểm tra xác nhận mật khẩu
if (($array['dellogin'] or $array['delloginall']) and !$confirm_pwd) {
    $pending_action = [
        'module' => $module_name,
        'area' => 'security_privacy',
        'time' => NV_CURRENTTIME,
        'checkss' => $array['checkss'],
        'dellogin' => $array['dellogin'],
        'idlogin' => $array['idlogin'],
        'delloginall' => $array['delloginall'],
        'page' => $array['page']
    ];
    $nv_Request->set_Session('pending_action', json_encode($pending_action, NV_JSON_ENCODE));
    nv_jsonOutput([
        'status' => 'not_verified',
        'redirect' => go_verified_password('security_privacy', $page_url, false)
    ]);
}

// Xóa toàn bộ phiên đăng nhập
if ($array['delloginall']) {
    nv_insert_logs(NV_LANG_DATA, $module_name, 'log_logout_all', 'userid ' . $user_info['userid'], $user_info['userid']);

    $sql = "DELETE FROM " . NV_MOD_TABLE . "_login WHERE userid=" . $user_info['userid'];
    if (!defined('NV_IS_ADMIN')) {
        $sql .= " AND clid!=" . $db->quote($client_info['clid']);
    }
    $db->exec($sql);

    if ($array['checkss_auto']) {
        $array['auto_toast'] = $nv_Lang->getModule('active_success');
    } else {
        nv_jsonOutput([
            'status' => 'ok',
            'mess' => $nv_Lang->getModule('active_success')
        ]);
    }
}

// Xóa phiên đăng nhập cụ thể
if ($array['dellogin'] and $array['idlogin'] > 0) {
    $sql = "DELETE FROM " . NV_MOD_TABLE . "_login WHERE userid=" . $user_info['userid'] . " AND id=" . $array['idlogin'];
    $num = $db->exec($sql);

    if ($num > 0) {
        nv_insert_logs(NV_LANG_DATA, $module_name, 'log_logout', 'userid ' . $user_info['userid'] . ' idlogin ' . $array['idlogin'], $user_info['userid']);
        $mess = $nv_Lang->getModule('active_success');
    } else {
        $mess = 'Wrong data!!!';
    }
    if ($array['checkss_auto']) {
        $array['auto_toast'] = $mess;
    } else {
        $redirect = nv_url_rewrite($page_url . ($array['page'] > 1 ? '&page=' . $array['page'] : '' ), true);
        nv_jsonOutput([
            'status' => 'ok',
            'mess' => $mess,
            'redirect' => $redirect
        ]);
    }
}

$limit = $per_page = $array['loadmorelogins'] ? 6 : ($array['page'] * 5 + 1);

// Xác định các phiên đăng nhập
$login_offset = $nv_Request->get_absint('login_offset', 'post,get', 0);
$array_logins = [];

if (!$array['loadmorelogins'] and defined('NV_IS_ADMIN')) {
    // Phiên đăng nhập quản trị
    $per_page--;
    $browserInfo = new NukeViet\Client\Browser($admin_info['current_agent'] ?? NV_USER_AGENT);
    $array_logins[] = [
        'browser_key' => $browserInfo->getBrowserKey(),
        'browser_name' => $browserInfo->getBrowser(),
        'os_family' => $browserInfo->getPlatformFamily(),
        'os_name' => $browserInfo->getPlatform(),
        'ip' => $admin_info['current_ip'],
        'current_login' => $admin_info['current_login'],
        'current_login_text' => nv_datetime_format($admin_info['current_login'], 1),
        'is_current' => 1,
        'is_admin' => 1,
        'id' => 0
    ];
} elseif (!$array['loadmorelogins']) {
    // Phiên người dùng hiện tại
    $sql = "SELECT * FROM " . NV_MOD_TABLE . "_login WHERE userid=" . $user_info['userid'] . " AND clid=" . $db->quote($client_info['clid']);
    $current_login = $db->query($sql)->fetch();
    if (!empty($current_login)) {
        $row = _getRow($current_login);
        $row['is_current'] = 1;
        $row['is_admin'] = 0;
        $array_logins[] = $row;
        $per_page--;
    }
}
// Các phiên người dùng khác
$sql = "SELECT * FROM " . NV_MOD_TABLE . "_login WHERE userid=" . $user_info['userid'] . " AND clid!=" . $db->quote($client_info['clid']);
if ($login_offset > 0) {
    $sql .= " AND id <= " . $login_offset;
}
$sql .= " ORDER BY id DESC LIMIT " . $per_page;
$result = $db->query($sql);
while ($row = $result->fetch()) {
    $row = _getRow($row);
    $row['is_current'] = 0;
    $row['is_admin'] = 0;
    $array_logins[] = $row;
}

$array['link_delete'] = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=datadeletion';

// Danh sách đồng ý: văn bản và mục đích bắt buộc chỉ xem trạng thái, mục đích không bắt buộc được bật tắt
$array_consents = [];
foreach ($consent_items as $code => $item) {
    $is_doc = ($code == 'terms' or $code == 'privacy');
    $array_consents[] = [
        'code' => $code,
        'title' => $item['title'],
        'link' => NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . ($is_doc ? $module_info['alias'][$code] : $module_info['alias']['privacy'] . '#purpose-' . $code),
        'required' => ($is_doc or !empty($item['is_required'])),
        'agreed' => !empty($consent_actions[$item['version_id']])
    ];
}

$contents = user_security_privacy($array, $array_logins, $array_consents);

if ($array['loadmorelogins']) {
    nv_jsonOutput([
        'status' => 'ok',
        'contents' => $contents,
        'more' => count($array_logins) >= $limit,
        'next_offset' => end($array_logins)['id'] ?? 0
    ]);
}

$canonicalUrl = getCanonicalUrl($page_url);

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
