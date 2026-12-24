<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_INFORM')) {
    exit('Stop!!!');
}

if (empty($global_config['inform_active']) or !defined('NV_IS_USER')) {
    nv_redirect_location(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA);
}

$base_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name;
$u_groups = array_unique(array_filter(array_map(function ($gr) {
    return $gr >= 10 ? (int) $gr : 0;
}, $user_info['in_groups'])));

// Key chung của module inform ngoài site: inform_userid_nhóm (khớp với block và includes/core/check_inform.php)
$_csrf_key = 'inform_' . $user_info['userid'] . '_' . implode(',', $u_groups);

$where_arr = [];
$params = [];
$where_arr[] = "(mtb.receiver_grs = '' AND mtb.receiver_ids = '')";
if (!empty($u_groups)) {
    $where_arr[] = "(mtb.receiver_grs != '' AND (CONCAT(',', mtb.receiver_grs, ',') REGEXP :u_groups_regexp))";
    $params[':u_groups_regexp'] = [',(' . implode('|', $u_groups) . '),', PDO::PARAM_STR];
}
$where_arr[] = "(mtb.receiver_ids != '' AND FIND_IN_SET(:userid, mtb.receiver_ids))";
$params[':userid'] = [$user_info['userid'], PDO::PARAM_INT];

$where_str = '(' . implode(' OR ', $where_arr) . ') AND (mtb.add_time <= :current_time1) AND (mtb.exp_time = 0 OR mtb.exp_time > :current_time2)';
$params[':current_time1'] = [NV_CURRENTTIME, PDO::PARAM_INT];
$params[':current_time2'] = [NV_CURRENTTIME, PDO::PARAM_INT];

if (!empty($u_groups)) {
    $where_str .= ' AND (mtb.sender_role != \'group\' OR (mtb.sender_role = \'group\' AND mtb.sender_group IN (' . implode(',', array_map('intval', $u_groups)) . ')))';
} else {
    $where_str .= " AND (mtb.sender_role != 'group')";
}

// Lấy tổng số thông báo chưa xem
/*if (defined('NV_IS_AJAX') and $nv_Request->isset_request('getNew', 'post')) {
    $where .= ' AND NOT EXISTS (SELECT * FROM ' . NV_INFORM_STATUS_GLOBALTABLE . ' AS exc WHERE (exc.pid = mtb.id AND exc.userid = ' . $user_info['userid'] . ') AND (exc.shown_time != 0 OR exc.hidden_time != 0))';
    $sql = 'SELECT mtb.id FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb WHERE ' . $where . ' ORDER BY mtb.id DESC';
    $result = $db->query($sql);
    $count = $result->rowCount();
    if ($result) {
        nv_jsonOutput([
            'count' => $count
        ]);
    }

    nv_jsonOutput([
        'count' => 0
    ]);
}*/

// Thay đổi trạng thái đã xem/chưa xem, đã ẩn/chưa ẩn
if ($nv_Request->isset_request('setStatus', 'post')) {
    if (!csrf_check($nv_Request->get_string('checkss', 'post'), $_csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    $status = $nv_Request->get_title('setStatus', 'post', '');
    if (!in_array($status, ['viewed', 'unviewed', 'favorite', 'unfavorite', 'hidden', 'unhidden'], true)) {
        $status = '';
    }
    $id = $nv_Request->get_int('id', 'post', 0);
    if (!empty($status) and $id) {
        /**
         * @hook set_status_inform Trước khi thành viên đổi trạng thái của một thông báo
         * @param int $id ID thông báo
         * @param string $status Trạng thái mới: viewed, unviewed, favorite, unfavorite, hidden, unhidden
         * @param array $user_info Thành viên đang đăng nhập
         */
        nv_apply_hook($module_name, 'set_status_inform', [$id, $status, $user_info]);

        switch ($status) {
            case 'viewed':
                $field_name = 'viewed_time';
                $field_value = NV_CURRENTTIME;
                break;
            case 'unviewed':
                $field_name = 'viewed_time';
                $field_value = 0;
                break;
            case 'favorite':
                $field_name = 'favorite_time';
                $field_value = NV_CURRENTTIME;
                break;
            case 'unfavorite':
                $field_name = 'favorite_time';
                $field_value = 0;
                break;
            case 'hidden':
                $field_name = 'hidden_time';
                $field_value = NV_CURRENTTIME;
                break;
            case 'unhidden':
                $field_name = 'hidden_time';
                $field_value = 0;
                break;
        }

        $sth = $db->prepare('SELECT mtb.id, IFNULL(jtb.shown_time, 0) AS shown_time, IFNULL(jtb.viewed_time, 0) AS viewed_time, IFNULL(jtb.favorite_time, 0) AS favorite_time, IFNULL(jtb.hidden_time, 0) AS hidden_time
            FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb
            LEFT JOIN ' . NV_INFORM_STATUS_GLOBALTABLE . ' AS jtb ON (jtb.pid = mtb.id AND jtb.userid = :jtb_userid)
            WHERE ' . $where_str . ' AND mtb.id = :id');
        $sth->bindValue(':id', $id, PDO::PARAM_INT);
        $sth->bindValue(':jtb_userid', $user_info['userid'], PDO::PARAM_INT);
        foreach ($params as $key => $val) {
            $sth->bindValue($key, $val[0], $val[1]);
        }
        $sth->execute();
        $row = $sth->fetch();
        $sth->closeCursor();

        if (!empty($row['id'])) {
            if (empty($row['shown_time']) and empty($row['viewed_time']) and empty($row['favorite_time']) and empty($row['hidden_time'])) {
                $sth = $db->prepare('INSERT IGNORE INTO ' . NV_INFORM_STATUS_GLOBALTABLE . ' (pid, userid, ' . $field_name . ') VALUES (:id, :userid, :field_value)');
            } else {
                $sth = $db->prepare('UPDATE ' . NV_INFORM_STATUS_GLOBALTABLE . ' SET ' . $field_name . ' = :field_value WHERE pid = :id AND userid = :userid');
            }
            $sth->bindValue(':id', $id, PDO::PARAM_INT);
            $sth->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
            $sth->bindValue(':field_value', $field_value, PDO::PARAM_INT);
            $sth->execute();
        }

        nv_jsonOutput([
            'status' => 'OK'
        ]);
    }
    nv_jsonOutput([
        'status' => 'error'
    ]);
}

// Danh sách các thông báo gửi đến người dùng hiện tại
if (defined('NV_IS_AJAX') or $nv_Request->isset_request('ajax', 'get')) {
    $inform_filter_default = $nv_Request->get_title('inform_filter', 'session', 'all');
    $filter = $nv_Request->get_title('filter', 'get', '');
    !in_array($filter, ['unviewed', 'favorite', 'hidden'], true) && $filter = '';
    !empty($filter) && $base_url .= '&amp;filter=' . $filter;
    if (defined('NV_IS_AJAX') and $filter != $inform_filter_default) {
        $nv_Request->set_Session('inform_filter', $filter);
    }
    if ($nv_Request->isset_request('ajax', 'get')) {
        $base_url .= '&amp;ajax=' . nv_genpass(10);
    }
    $page_url = $base_url;
    $page = $nv_Request->get_page('page', 'get', 1);
    if ($page > 1) {
        $page_url .= '&page=' . $page;
    }
    $per_page = defined('NV_IS_AJAX') ? $global_config['inform_numrows'] : 20;

    /**
     * @hook get_list_inform Lấy danh sách thông báo của thành viên, dùng để thay cách lấy mặc định
     * @param array $user_info Thành viên đang đăng nhập
     * @param string $filter Bộ lọc: rỗng, unviewed, favorite, hidden
     * @param int $page Trang hiện tại
     * @param int $per_page Số thông báo mỗi trang
     * @return array [$num_items, $items, $count] gồm tổng số thông báo, các thông báo, số thông báo mới hiển thị. Phần tử đầu là null thì dùng cách lấy mặc định
     */
    [$num_items, $items, $count] = nv_apply_hook($module_name, 'get_list_inform', [
        $user_info,
        $filter,
        $page,
        $per_page
    ], [null, null, null]);

    if (is_null($num_items)) {
        $where_inform = $where_str;
        $add_param = false;
        if ($filter == 'unviewed') {
            $where_inform .= ' AND NOT EXISTS (
                SELECT 1 FROM ' . NV_INFORM_STATUS_GLOBALTABLE . ' AS exc
                WHERE exc.pid = mtb.id AND exc.userid = :exc_userid AND (
                    exc.viewed_time != 0 OR exc.hidden_time != 0
                )
            )';
            $add_param = true;
        } elseif ($filter == 'favorite') {
            $where_inform .= ' AND EXISTS (
                SELECT 1 FROM ' . NV_INFORM_STATUS_GLOBALTABLE . ' AS exc
                WHERE exc.pid = mtb.id AND exc.userid = :exc_userid AND (
                    exc.favorite_time != 0 AND exc.hidden_time = 0
                )
            )';
            $add_param = true;
        } elseif ($filter == 'hidden') {
            $where_inform .= ' AND EXISTS (
                SELECT 1 FROM ' . NV_INFORM_STATUS_GLOBALTABLE . ' AS exc
                WHERE exc.pid = mtb.id AND exc.userid = :exc_userid AND exc.hidden_time != 0
            )';
            $add_param = true;
        } else {
            $where_inform .= ' AND NOT EXISTS (
                SELECT 1 FROM ' . NV_INFORM_STATUS_GLOBALTABLE . ' AS exc
                WHERE exc.pid = mtb.id AND exc.userid = :exc_userid AND exc.hidden_time != 0
            )';
            $add_param = true;
        }
        $add_param && $params[':exc_userid'] = [$user_info['userid'], PDO::PARAM_INT];

        $sth = $db->prepare('SELECT COUNT(*) FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb WHERE ' . $where_inform);
        foreach ($params as $key => $val) {
            $sth->bindValue($key, $val[0], $val[1]);
        }
        $sth->execute();
        $num_items = $sth->fetchColumn();

        if ($num_items) {
            // Không cho tùy ý đánh số page + xác định trang trước, trang sau
            betweenURLs($page, ceil($num_items / $per_page), $base_url, '&amp;page=', $prevPage, $nextPage);
        }
        $params[':jtb_userid'] = [$user_info['userid'], PDO::PARAM_INT];

        $sth = $db->prepare('SELECT mtb.id, mtb.sender_role, mtb.sender_group, mtb.sender_admin, mtb.message, mtb.link, mtb.add_time, IFNULL(jtb.shown_time, 0) AS shown_time, IFNULL(jtb.viewed_time, 0) AS viewed_time, IFNULL(jtb.favorite_time, 0) AS favorite_time
            FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb
            LEFT JOIN ' . NV_INFORM_STATUS_GLOBALTABLE . ' AS jtb ON (jtb.pid = mtb.id AND jtb.userid = :jtb_userid)
            WHERE ' . $where_inform . '
            ORDER BY mtb.add_time DESC
            LIMIT :limit OFFSET :offset');
        $sth->bindValue(':limit', $per_page, PDO::PARAM_INT);
        $sth->bindValue(':offset', ($page - 1) * $per_page, PDO::PARAM_INT);
        foreach ($params as $key => $val) {
            $sth->bindValue($key, $val[0], $val[1]);
        }
        $sth->execute();

        $items = [];
        $notshown = [];
        $adminlist = admins_list();
        $grouplist = groups_list();

        while ($row = $sth->fetch()) {
            if (!empty($row['message'])) {
                $messages = json_decode($row['message'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    if (!empty($messages['contents'][NV_LANG_DATA])) {
                        $row['message'] = $messages['contents'][NV_LANG_DATA];
                    } else {
                        $row['message'] = $messages['contents'][$messages['isdef']];
                    }
                }

                if (!empty($row['message'])) {
                    $row['message'] = preg_replace('/\<\/?br\s*\/?\>/', '<br/>', $row['message']);
                    $row['message'] = text_split($row['message'], 120);
                } else {
                    $row['message'] = [];
                }
            } else {
                $row['message'] = [];
            }

            if (!empty($row['link'])) {
                $links = json_decode($row['link'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    if (!empty($links['contents'][NV_LANG_DATA])) {
                        $row['link'] = $links['contents'][NV_LANG_DATA];
                    } else {
                        $row['link'] = $links['contents'][$links['isdef']];
                    }
                }
            }

            if (!($row['sender_role'] == 'admin' and !empty($row['sender_admin'])) and !($row['sender_role'] == 'group' and !empty($row['sender_group']) and !empty($grouplist[$row['sender_group']]))) {
                $row['sender_role'] = 'system';
            }
            if (empty($row['shown_time'])) {
                $notshown[] = $row['id'];
            }

            if ($row['sender_role'] == 'group') {
                $title = $nv_Lang->getModule('from_group', $grouplist[$row['sender_group']]);
                $row['sender_avatar'] = 'group';
            } elseif ($row['sender_role'] == 'admin' and !empty($adminlist[$row['sender_admin']])) {
                $title = $nv_Lang->getModule('from_admin', $adminlist[$row['sender_admin']]);
                $row['sender_avatar'] = 'admin';
            } else {
                $title = $nv_Lang->getModule('from_system', $global_config['site_name']);
                $row['sender_avatar'] = 'system';
            }
            $row['title'] = $title;

            $items[$row['id']] = $row;
        }
        $sth->closeCursor();

        /**
         * @hook inform_get_list_after Sau khi lấy danh sách thông báo từ CSDL, trước khi đánh dấu đã hiển thị
         * @param array $items Các thông báo, key là ID
         * @param string $filter Bộ lọc: rỗng, unviewed, favorite, hidden
         * @param int $page Trang hiện tại
         * @param int $per_page Số thông báo mỗi trang
         * @return array Các thông báo sau khi xử lý
         */
        $items = nv_apply_hook($module_name, 'inform_get_list_after', [$items, $filter, $page, $per_page], $items);

        if (!empty($notshown)) {
            $sth_ins = $db->prepare('INSERT IGNORE INTO ' . NV_INFORM_STATUS_GLOBALTABLE . ' (pid, userid, shown_time) VALUES (:id, :userid, :current_time)');
            $sth_upd = $db->prepare('UPDATE ' . NV_INFORM_STATUS_GLOBALTABLE . ' SET shown_time = :current_time WHERE pid = :id AND userid = :userid');
            foreach ($notshown as $notshown_id) {
                if (empty($items[$notshown_id]['viewed_time']) and empty($items[$notshown_id]['favorite_time']) and empty($items[$notshown_id]['hidden_time'])) {
                    $sth = $sth_ins;
                } else {
                    $sth = $sth_upd;
                }
                $sth->bindValue(':id', $notshown_id, PDO::PARAM_INT);
                $sth->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
                $sth->bindValue(':current_time', NV_CURRENTTIME, PDO::PARAM_INT);
                $sth->execute();
            }

            $sth = $db->prepare('UPDATE ' . NV_USERS_GLOBALTABLE . '_info SET inform = \'\' WHERE userid = :userid');
            $sth->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
            $sth->execute();
        }

        $count = count($notshown);
    }

    $generate_page = !defined('NV_IS_AJAX') ? nv_generate_page($base_url, $num_items, $per_page, $page, true, true) : '';
    $contents = user_getlist_theme($items, $generate_page, $filter, $page_url);

    if (defined('NV_IS_AJAX')) {
        nv_jsonOutput([
            'content' => $contents,
            'count' => $count
        ]);
    }

    nv_htmlOutput($contents);
}

$page_title = $module_info['site_title'];
$key_words = $module_info['keywords'];

$contents = main_theme();

$canonicalUrl = getCanonicalUrl($base_url, true, true);

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
