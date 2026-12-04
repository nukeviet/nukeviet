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

$page_title = $module_info['site_title'];
$key_words = $module_info['keywords'];
$page_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $op;

$nv_redirect = '';
if ($nv_Request->isset_request('nv_redirect', 'post,get')) {
    $nv_redirect = nv_get_redirect();
    if ($nv_Request->isset_request('nv_redirect', 'get')) {
        $page_url .= '&amp;nv_redirect=' . $nv_redirect;
    }
}

/**
 * nv_json_result()
 *
 * @param array $array
 * @return void
 */
function nv_json_result($array)
{
    global $nv_redirect;

    $array['redirect'] = $nv_redirect ? nv_redirect_decrypt($nv_redirect) : '';
    nv_jsonOutput($array);
}

if ($tokend_confirm_password != $tokend) {
    $checkss = $nv_Request->get_string('checkss', 'post', '');

    $blocker = new NukeViet\Core\Blocker(NV_ROOTDIR . '/' . NV_LOGS_DIR . '/ip_logs', NV_CLIENT_IP);
    $rules = [
        $global_config['login_number_tracking'],
        $global_config['login_time_tracking'],
        $global_config['login_time_ban']
    ];
    $blocker->trackLogin($rules, $global_config['is_login_blocker']);

    $stmt = $db->prepare('SELECT password FROM ' . $db_config['prefix'] . '_' . $site_mods[NV_BRIDGE_USER_MODULE]['module_data'] . ' WHERE userid = :userid');
    $stmt->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
    $stmt->execute();
    $db_password = $stmt->fetchColumn();
    $stmt->closeCursor();
    $is_pass_valid = !empty($db_password);

    if ($is_pass_valid and $nv_Request->isset_request('checkss', 'post')) {
        if (!csrf_check($checkss, $csrf_key)) {
            nv_json_result([
                'status' => 'error',
                'input' => '',
                'mess' => $nv_Lang->getGlobal('error_checkss')
            ]);
        }

        if ($global_config['login_number_tracking'] and $blocker->is_blocklogin($user_info['username'])) {
            nv_json_result([
                'status' => 'error',
                'input' => '',
                'mess' => $nv_Lang->getGlobal('userlogin_blocked', $global_config['login_number_tracking'], nv_datetime_format($blocker->login_block_end, 1))
            ]);
        }

        $nv_password = $nv_Request->get_title('password', 'post', '');

        // Bộ đếm sai mật khẩu xác nhận theo tài khoản, độc lập với IP
        $loginTracker = new NukeViet\Core\LoginTracker(
            $db,
            NV_USERS_GLOBALTABLE . '_login_attempts',
            (int) $global_config['login_number_tracking'],
            (int) $global_config['login_time_tracking'],
            (int) $global_config['login_time_ban']
        );
        $pwd_key = NukeViet\Core\LoginTracker::getScopeKey('pwd', (int) $user_info['userid']);

        if ($crypt->validate_password($nv_password, $db_password)) {
            $blocker->reset_trackLogin($user_info['username']);
            $loginTracker->reset($pwd_key);
            $nv_Request->set_Session($tokend_key, $tokend);
            nv_json_result([
                'status' => 'ok',
                'input' => '',
                'mess' => ''
            ]);
        }

        if ($global_config['login_number_tracking'] and !empty($nv_password)) {
            $blocker->set_loginFailed($user_info['username'], NV_CURRENTTIME);
        }

        // Sai đủ ngưỡng thì đăng xuất phiên này, phiên bị chiếm sẽ không dò tiếp được mật khẩu
        if (!empty($nv_password)) {
            $loginTracker->fail($pwd_key);
            if ($loginTracker->isRequired($pwd_key)) {
                $loginTracker->reset($pwd_key);
                $db->query('DELETE FROM ' . NV_USERS_GLOBALTABLE . '_login WHERE userid=' . (int) $user_info['userid'] . ' AND clid=' . $db->quote($client_info['clid']));
                NukeViet\Core\User::unset_userlogin_hash();
                nv_json_result([
                    'status' => 'error',
                    'input' => '',
                    'mess' => $nv_Lang->getGlobal('login_relogin_required')
                ]);
            }
        }

        nv_json_result([
            'status' => 'error',
            'input' => 'password',
            'mess' => $nv_Lang->getGlobal('incorrect_password')
        ]);
    }

    $contents = nv_theme_confirm_password($is_pass_valid);
} else {
    if (empty($nv_redirect)) {
        nv_redirect_location(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&' . NV_NAME_VARIABLE . '=' . $module_name);
    }
    nv_redirect_location(nv_redirect_decrypt($nv_redirect));
}

$canonicalUrl = getCanonicalUrl($page_url);

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
