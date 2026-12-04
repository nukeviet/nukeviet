<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_MOD_NEWS')) {
    exit('Stop!!!');
}
if (!defined('NV_IS_AJAX')) {
    exit('Wrong URL');
}

$contents = '';
$array_point = [1, 2, 3, 4, 5];

$id = $nv_Request->get_int('id', 'post', 0);
$point = $nv_Request->get_int('point', 'post', 0);

if (!csrf_check($nv_Request->get_string('checkss', 'post', ''), $module_name . '_' . $id)) {
    exit($nv_Lang->getGlobal('error_checkss') . '|0|0');
}

$time_set = $nv_Request->get_int($module_data . '_' . $op . '_' . $id, 'session', 0);

if (!empty($module_config[$module_name]['allowed_rating']) and $id > 0 and in_array($point, $array_point, true)) {
    if (!empty($time_set)) {
        exit($nv_Lang->getModule('rating_error2') . '|0|0');
    }

    $nv_Request->set_Session($module_data . '_' . $op . '_' . $id, NV_CURRENTTIME);
    $query = $db->query('SELECT listcatid, allowed_rating, total_rating, click_rating FROM ' . NV_PREFIXLANG . '_' . $module_data . '_rows WHERE id = ' . $id . ' AND status=1');
    $row = $query->fetch();
    if (isset($row['allowed_rating']) and $row['allowed_rating'] == 1) {
        $query = 'UPDATE ' . NV_PREFIXLANG . '_' . $module_data . '_rows SET total_rating=total_rating+' . $point . ', click_rating=click_rating+1 WHERE id=' . $id;
        $db->query($query);
        $array_catid = explode(',', $row['listcatid']);
        foreach ($array_catid as $catid_i) {
            $query = 'UPDATE ' . NV_PREFIXLANG . '_' . $module_data . '_' . $catid_i . ' SET total_rating=total_rating+' . $point . ', click_rating=click_rating+1 WHERE id=' . $id;
            $db->query($query);
        }
        $contents = $nv_Lang->getModule('stringrating', $row['total_rating'] + $point, $row['click_rating'] + 1);
        exit($contents . '|' . round(($row['total_rating'] + $point) / ($row['click_rating'] + 1), 1) . '|' . ($row['click_rating'] + 1));
    }
}

exit($nv_Lang->getModule('rating_error1') . '|0|0');
