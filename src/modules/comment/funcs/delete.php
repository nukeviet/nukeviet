<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_MOD_COMMENT')) {
    exit('Stop!!!');
}

$cid = $nv_Request->get_int('cid', 'post');
$checkss = $nv_Request->get_string('checkss', 'post');

if (!csrf_check($checkss, 'comment_action')) {
    nv_jsonOutput([
        'status' => 'error',
        'mess' => $nv_Lang->getGlobal('error_checkss')
    ]);
}

if ($cid > 0) {
    $stmt = $db->prepare('SELECT cid, pid, module, id, attach FROM ' . NV_PREFIXLANG . '_' . $module_data . ' WHERE cid = :cid');
    $stmt->bindValue(':cid', $cid, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();
    $stmt->closeCursor();

    if (isset($row['cid'])) {
        $module = $row['module'];
        $id = $row['id'];

        // Kiểm tra lại quyền xóa comment
        $is_delete = false;
        if (defined('NV_IS_SPADMIN')) {
            $is_delete = true;
        } elseif (defined('NV_IS_MODADMIN')) {
            $adminscomm = array_map('intval', explode(',', $module_config[$module]['adminscomm']));
            if (in_array((int) $admin_info['admin_id'], $adminscomm, true)) {
                $is_delete = true;
            }
        }

        if ($is_delete) {
            $stmt = $db->prepare('DELETE FROM ' . NV_PREFIXLANG . '_' . $module_data . ' WHERE cid = :cid');
            $stmt->bindValue(':cid', $cid, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = $db->prepare('UPDATE ' . NV_PREFIXLANG . '_' . $module_data . ' SET pid = :new_pid WHERE pid = :cid');
            $stmt->bindValue(':new_pid', $row['pid'], PDO::PARAM_INT);
            $stmt->bindValue(':cid', $cid, PDO::PARAM_INT);
            $stmt->execute();

            if (!empty($row['attach'])) {
                nv_deletefile(NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/' . $row['attach']);
            }

            $mod_info = $site_mods[$module];
            if (module_file_exists($mod_info['module_file'] . '/comment.php')) {
                $row = [];
                $row['module'] = $module;
                $row['id'] = $id;
                include NV_ROOTDIR . '/modules/' . $mod_info['module_file'] . '/comment.php';
            }

            nv_jsonOutput([
                'status' => 'success',
                'mess' => '',
                'cid' => $cid
            ]);
        }
    }
}

nv_jsonOutput([
    'status' => 'error',
    'mess' => $nv_Lang->getModule('comment_unsuccess')
]);
