<?php

/**
 * NukeViet Content Management System
 * @version 4.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2022 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

namespace NukeViet\Core;

/**
 * NukeViet\Core\User
 *
 * @package NukeViet\Core
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2022 VINADES.,JSC. All rights reserved
 * @version 4.6.00
 * @access public
 */
class User
{
    public function __construct()
    {
    }

    /**
     * Lấy checknum cho một lần đăng nhập mới.
     * - Chỉ cho phép một phiên: luôn sinh checknum mới, phiên trước đó mất hiệu lực.
     * - Cho phép nhiều phiên: các thiết bị dùng chung checknum đang có trong CSDL,
     *   nhờ vậy khi checknum bị đổi hoặc xóa (đổi mật khẩu, lấy lại mật khẩu, admin buộc đăng xuất)
     *   thì mọi phiên đều mất hiệu lực.
     *
     * @param int    $userid
     * @param string $table Bảng thành viên, mặc định NV_USERS_GLOBALTABLE
     * @return string
     */
    public static function get_login_checknum($userid, $table = '')
    {
        global $db, $global_config;

        if (!empty($global_config['allowuserloginmulti'])) {
            $table = empty($table) ? NV_USERS_GLOBALTABLE : $table;
            $checknum = (string) $db->query('SELECT checknum FROM ' . $table . ' WHERE userid=' . (int) $userid)->fetchColumn();
            if (preg_match('/^[a-z0-9]{32}$/', $checknum)) {
                return $checknum;
            }
        }

        return md5(nv_genpass(10));
    }

    /**
     * Cấp lại cookie đăng nhập của phiên hiện tại theo checknum mới,
     * giữ nguyên các thông tin khác của phiên (thời điểm đăng nhập, IP, trình duyệt...)
     *
     * @param int    $userid   Chỉ cấp lại khi cookie hiện tại thuộc đúng thành viên này
     * @param string $checknum
     * @param bool   $remember
     * @return bool
     */
    public static function renew_userlogin_hash($userid, $checknum, $remember = false)
    {
        global $global_config, $client_info;

        $user = self::get_userlogin_hash();
        if (empty($user) or !isset($user['userid']) or (int) $user['userid'] !== (int) $userid) {
            return false;
        }

        unset($user['loginhash'], $user['loghash_time']);
        $user['userid'] = (int) $userid;
        $user['checknum'] = $checknum;
        $user['checkhash'] = md5($user['userid'] . $checknum . $global_config['sitekey'] . $client_info['browser']['key']);

        self::unset_userlogin_hash();
        self::set_userlogin_hash($user, $remember);

        return true;
    }

    /**
     * set_userlogin_hash()
     *
     * @param array $data
     * @param bool  $remember
     */
    public static function set_userlogin_hash($data, $remember = false)
    {
        global $nv_Request, $global_config;

        $live_cookie_time = $remember ? NV_LIVE_COOKIE_TIME : 0;
        $data['loghash_time'] = NV_CURRENTTIME;
        $nvloginhash_name = substr($data['checknum'], 5, 8);
        $nvloginhash_name_encrypt = 'ls' . substr(md5($nvloginhash_name . $global_config['sitekey']), 8, 10) . 'le';
        $nv_Request->set_Cookie('lghm', $nvloginhash_name, $live_cookie_time);
        $nv_Request->set_Cookie($nvloginhash_name_encrypt, json_encode($data), $live_cookie_time);
    }

    /**
     * unset_userlogin_hash()
     */
    public static function unset_userlogin_hash()
    {
        global $nv_Request, $global_config;

        $keys = array_keys($_COOKIE);
        $cookie_prefix = !empty($global_config['cookie_prefix']) ? preg_replace('/[^a-zA-Z0-9\_]+/', '', $global_config['cookie_prefix']) : 'NV4';

        foreach ($keys as $key) {
            unset($matches);
            if (preg_match('/^' . nv_preg_quote($cookie_prefix). '\_(ls([a-z0-9]{10})le)$/', $key, $matches)) {
                $nv_Request->unset_request($matches[1], 'cookie');
            }
        }
        $nv_Request->unset_request('lghm', 'cookie');
    }

    /**
     * get_userlogin_hash()
     *
     * @return array
     */
    public static function get_userlogin_hash()
    {
        global $nv_Request, $global_config;

        if (!$nv_Request->isset_request('lghm', 'cookie')) {
            return [];
        }

        $nvloginhash_name = $nv_Request->get_title('lghm', 'cookie', '');
        if (empty($nvloginhash_name)) {
            $nv_Request->unset_request('lghm', 'cookie');

            return [];
        }

        $nvloginhash_name_encrypt = 'ls' . substr(md5($nvloginhash_name . $global_config['sitekey']), 8, 10) . 'le';
        if (!$nv_Request->isset_request($nvloginhash_name_encrypt, 'cookie')) {
            $nv_Request->unset_request('lghm', 'cookie');

            return [];
        }

        $user = $nv_Request->get_string($nvloginhash_name_encrypt, 'cookie', '');
        $user = json_decode($user, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $nv_Request->unset_request('lghm', 'cookie');
            $nv_Request->unset_request($nvloginhash_name_encrypt, 'cookie');

            return [];
        }

        $user['loginhash'] = $nvloginhash_name;

        return $user;
    }
}
