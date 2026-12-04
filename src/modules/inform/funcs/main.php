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

/**
 * Khu vực quản lý thông báo của trưởng nhóm
 * Truy cập từ khu vực users/groups/ID/ ngoài site
 */
if ($nv_Request->isset_request('manager', 'get')) {
    $group_id = $nv_Request->get_int('manager', 'get', 0);

    if (!in_array($group_id, $u_groups, true)) {
        exit(0);
    }

    $sth = $db->prepare('SELECT COUNT(*) FROM ' . NV_USERS_GLOBALTABLE . '_groups_users WHERE group_id = :group_id AND is_leader=1 AND userid = :userid');
    $sth->bindValue(':group_id', $group_id, PDO::PARAM_INT);
    $sth->bindValue(':userid', $user_info['userid'], PDO::PARAM_INT);
    $sth->execute();
    $count = $sth->fetchColumn();

    if (!$count) {
        exit(0);
    }

    // Lấy danh sách thành viên nhóm qua ajax
    if ($nv_Request->isset_request('get_user_json', 'post')) {
        $q = $nv_Request->get_title('q', 'post', '');

        $where = '(username LIKE :username OR email LIKE :email OR first_name like :first_name OR last_name like :last_name) AND userid IN (SELECT userid FROM ' . NV_USERS_GLOBALTABLE . '_groups_users WHERE group_id = :group_id)';

        $sth = $db->prepare('SELECT userid, username, email, first_name, last_name FROM ' . NV_USERS_GLOBALTABLE . ' WHERE ' . $where . ' ORDER BY username ASC LIMIT 20');
        $sth->bindValue(':username', '%' . $q . '%', PDO::PARAM_STR);
        $sth->bindValue(':email', '%' . $q . '%', PDO::PARAM_STR);
        $sth->bindValue(':first_name', '%' . $q . '%', PDO::PARAM_STR);
        $sth->bindValue(':last_name', '%' . $q . '%', PDO::PARAM_STR);
        $sth->bindValue(':group_id', $group_id, PDO::PARAM_INT);
        $sth->execute();

        $data = [];
        while ($row = $sth->fetch()) {
            $full_name = $global_config['name_show'] ? [$row['first_name'], $row['last_name']] : [$row['last_name'], $row['first_name']];
            $full_name = array_filter($full_name);
            $data[] = [
                'id' => $row['userid'],
                'username' => $row['username'],
                'fullname' => implode(' ', $full_name),
                'email' => $row['email']
            ];
        }
        $sth->closeCursor();

        nv_jsonOutput($data);
    }

    $checkss = csrf_create($_csrf_key);
    $where = "(mtb.sender_role='group' AND mtb.sender_group=:group_id)";
    $base_url .= '&amp;manager=' . $group_id;
    $page_url = $base_url;

    // Xóa thông báo
    if ($nv_Request->isset_request('delete,checkss', 'post')) {
        if (!csrf_check($nv_Request->get_string('checkss', 'post'), $_csrf_key)) {
            nv_jsonOutput([
                'status' => 'error',
                'mess' => 'ERROR'
            ]);
        }
        $id = $nv_Request->get_int('delete', 'post', 0);
        if ($id) {
            $sth = $db->prepare('SELECT COUNT(*) FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb WHERE ' . $where . ' AND mtb.id = :id');
            $sth->bindValue(':group_id', $group_id, PDO::PARAM_INT);
            $sth->bindValue(':id', $id, PDO::PARAM_INT);
            $sth->execute();
            $num_items = $sth->fetchColumn();

            if ($num_items) {
                $sth = $db->prepare('DELETE FROM ' . NV_INFORM_STATUS_GLOBALTABLE . ' WHERE pid = :pid');
                $sth->bindValue(':pid', $id, PDO::PARAM_INT);
                $sth->execute();

                $sth = $db->prepare('DELETE FROM ' . NV_INFORM_GLOBALTABLE . ' WHERE id = :id');
                $sth->bindValue(':id', $id, PDO::PARAM_INT);
                $sth->execute();
            }
        }
        nv_jsonOutput([
            'status' => 'OK'
        ]);
    }

    // Thêm/Sửa thông báo
    if ($nv_Request->isset_request('action', 'post')) {
        $id = $nv_Request->get_int('action', 'post', 0);

        $data = ['id' => 0, 'add_time' => NV_CURRENTTIME, 'exp_time' => NV_CURRENTTIME + $global_config['inform_default_exp']];
        if (!empty($id)) {
            $sth = $db->prepare('SELECT * FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb WHERE ' . $where . ' AND mtb.id = :id');
            $sth->bindValue(':group_id', $group_id, PDO::PARAM_INT);
            $sth->bindValue(':id', $id, PDO::PARAM_INT);
            $sth->execute();
            $data = $sth->fetch();
            $sth->closeCursor();

            if (empty($data)) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => 'ERROR'
                ]);
            }
        }

        if (csrf_check($nv_Request->get_string('checkss', 'post'), $_csrf_key)) {
            $postdata = [
                'receiver_ids' => $nv_Request->get_typed_array('receiver_ids', 'post', 'int', []),
                'message' => $nv_Request->get_typed_array('message', 'post', 'title', []),
                'isdef' => $nv_Request->get_title('isdef', 'post', ''),
                'link' => $nv_Request->get_typed_array('link', 'post', 'title', []),
                'add_time' => $nv_Request->get_title('add_time', 'post', ''),
                'add_hour' => $nv_Request->get_int('add_hour', 'post', 0),
                'add_min' => $nv_Request->get_int('add_min', 'post', 0),
                'exp_time' => $nv_Request->get_title('exp_time', 'post', ''),
                'exp_hour' => $nv_Request->get_int('exp_hour', 'post', -1),
                'exp_min' => $nv_Request->get_int('exp_min', 'post', -1)
            ];

            if (empty($postdata['isdef']) or !in_array($postdata['isdef'], $global_config['setup_langs'], true)) {
                $postdata['isdef'] = in_array('en', $global_config['setup_langs'], true) ? 'en' : $global_config['setup_langs'][0];
            }

            if (nv_strlen($postdata['message'][$postdata['isdef']]) < 3) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => $nv_Lang->getModule('please_enter_content', $language_array[$postdata['isdef']]['name'])
                ]);
            }

            $other_link = false;
            foreach ($postdata['link'] as $lang => $link) {
                if (!empty($link) and !nv_is_url($link, true)) {
                    nv_jsonOutput([
                        'status' => 'error',
                        'mess' => $nv_Lang->getModule('please_enter_valid_link')
                    ]);
                }
                if (!empty($link) and $lang != $postdata['isdef']) {
                    $other_link = true;
                }
                if (!empty($link) and !preg_match('#^https?\:\/\/#', $link)) {
                    str_starts_with($link, NV_BASE_SITEURL) && $postdata['link'][$lang] = substr($link, strlen(NV_BASE_SITEURL));
                }
            }
            if ($other_link and empty($postdata['link'][$postdata['isdef']])) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => $nv_Lang->getModule('please_enter_default_link')
                ]);
            }

            $add_time = nv_d2u_post($postdata['add_time'], $postdata['add_hour'], $postdata['add_min'], 0);
            if (empty($add_time)) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => $nv_Lang->getModule('please_enter_valid_add_time')
                ]);
            }

            $exp_time = 0;
            if (!empty($postdata['exp_time'])) {
                $postdata['exp_hour'] == -1 && $postdata['exp_hour'] = 23;
                $postdata['exp_min'] == -1 && $postdata['exp_min'] = 59;
                $exp_time = nv_d2u_post($postdata['exp_time'], $postdata['exp_hour'], $postdata['exp_min'], 0);
                if (empty($exp_time)) {
                    nv_jsonOutput([
                        'status' => 'error',
                        'mess' => $nv_Lang->getModule('please_enter_valid_exp_time')
                    ]);
                }
            }

            if (!empty($postdata['receiver_ids'])) {
                $postdata['receiver_ids'] = userlist_by_ids($postdata['receiver_ids'], $group_id);
                $postdata['receiver_ids'] = array_keys($postdata['receiver_ids']);
                $postdata['receiver_ids'] = implode(',', $postdata['receiver_ids']);
            } else {
                $postdata['receiver_ids'] = '';
            }
            $contents = [];
            foreach ($postdata['message'] as $lang => $message) {
                if (nv_strlen($message) >= 3 and in_array($lang, $global_config['setup_langs'], true)) {
                    $contents[$lang] = nv_nl2br($message, '<br />');
                }
            }
            $postdata['message'] = json_encode([
                'isdef' => $postdata['isdef'],
                'contents' => $contents
            ], NV_JSON_ENCODE);

            $postdata['link'] = json_encode([
                'isdef' => $postdata['isdef'],
                'contents' => $postdata['link']
            ], NV_JSON_ENCODE);

            $postdata['add_time'] = $add_time;
            $postdata['exp_time'] = $exp_time;

            if (!empty($id)) {
                $sth = $db->prepare('UPDATE ' . NV_INFORM_GLOBALTABLE . ' SET
                receiver_ids = :receiver_ids, message = :message, link = :link, add_time = :add_time, exp_time = :exp_time
                WHERE id = :id');
                $sth->bindValue(':id', $id, PDO::PARAM_INT);
            } else {
                $sth = $db->prepare("INSERT INTO " . NV_INFORM_GLOBALTABLE . "
                (receiver_ids, sender_role, sender_group, sender_admin, message, link, add_time, exp_time) VALUES
                (:receiver_ids, 'group', :group_id, 0, :message, :link, :add_time, :exp_time)");
                $sth->bindValue(':group_id', $group_id, PDO::PARAM_INT);
            }

            $sth->bindValue(':receiver_ids', $postdata['receiver_ids'], PDO::PARAM_STR);
            $sth->bindValue(':message', $postdata['message'], PDO::PARAM_STR);
            $sth->bindValue(':link', $postdata['link'], PDO::PARAM_STR);
            $sth->bindValue(':add_time', $postdata['add_time'], PDO::PARAM_INT);
            $sth->bindValue(':exp_time', $postdata['exp_time'], PDO::PARAM_INT);
            $sth->execute();

            // Xóa cache đếm thông báo của người nhận cụ thể để họ thấy ngay
            if (!empty($postdata['receiver_ids'])) {
                $db->query('UPDATE ' . NV_USERS_GLOBALTABLE . "_info SET inform = '' WHERE userid IN (" . $postdata['receiver_ids'] . ')');
            }

            nv_jsonOutput([
                'status' => 'OK'
            ]);
        }

        $data['receiver_ids'] = !empty($data['receiver_ids']) ? userlist_by_ids($data['receiver_ids'], $group_id) : [];
        $data['isdef'] = '';
        if (!empty($data['message'])) {
            $messages = json_decode($data['message'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data['isdef'] = $messages['isdef'];
                $data['message'] = $messages['contents'];
            } else {
                $data['isdef'] = NV_LANG_DATA;
                $data['message'] = [
                    NV_LANG_DATA => $data['message']
                ];
            }
        } else {
            $data['message'] = [];
        }
        empty($data['isdef']) && $data['isdef'] = in_array('en', $global_config['setup_langs'], true) ? 'en' : $global_config['setup_langs'][0];

        // Xử lý lại phần link
        if (!empty($data['link'])) {
            $links = json_decode($data['link'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data['link'] = $links['contents'];
            } else {
                $data['link'] = [
                    NV_LANG_DATA => $data['link']
                ];
            }
        } else {
            $data['link'] = [];
        }
        foreach ($data['link'] as $lang => $link) {
            if (!empty($link) and !preg_match('#^https?\:\/\/#', $link)) {
                $data['link'][$lang] = NV_BASE_SITEURL . $link;
            }
        }

        [$data['add_hour'], $data['add_min']] = explode('|', date('H|i', $data['add_time']));
        $data['add_time'] = nv_u2d_post($data['add_time']);
        if (!empty($data['exp_time'])) {
            [$data['exp_hour'], $data['exp_min']] = explode('|', date('H|i', $data['exp_time']));
            $data['exp_time'] = nv_u2d_post($data['exp_time']);
        } else {
            $data['exp_time'] = '';
            $data['exp_hour'] = $data['exp_min'] = -1;
        }

        $contents = notification_action_theme($data, $page_url, $checkss);
        nv_jsonOutput([
            'status' => 'OK',
            'content' => $contents
        ]);
    }

    // Danh sách thông báo của nhóm
    $per_page = 20;
    $page = $nv_Request->get_page('page', 'get', 1);
    $filter = $nv_Request->get_title('filter', 'get', '');
    !in_array($filter, ['active', 'waiting', 'expired'], true) && $filter = '';
    if (!empty($filter)) {
        $base_url .= '&amp;filter=' . $filter;
    }
    $ajax = (float) $nv_Request->get_int('ajax', 'get', 0);
    $page > 1 && $ajax = true;
    $base_url .= '&amp;ajax=' . nv_genpass(10);

    $params = [
        ':group_id' => [$group_id, PDO::PARAM_INT]
    ];
    $where_arr = [
        'mtb.sender_role = \'group\'',
        'mtb.sender_group = :group_id'
    ];

    if ($filter == 'active') {
        $where_arr[] = '(mtb.add_time <= :current_time1 AND (mtb.exp_time = 0 OR mtb.exp_time > :current_time2))';
        $params[':current_time1'] = [NV_CURRENTTIME, PDO::PARAM_INT];
        $params[':current_time2'] = [NV_CURRENTTIME, PDO::PARAM_INT];
    } elseif ($filter == 'waiting') {
        $where_arr[] = '(mtb.add_time > :current_time)';
        $params[':current_time'] = [NV_CURRENTTIME, PDO::PARAM_INT];
    } elseif ($filter == 'expired') {
        $where_arr[] = '(mtb.exp_time != 0 AND mtb.exp_time < :current_time)';
        $params[':current_time'] = [NV_CURRENTTIME, PDO::PARAM_INT];
    }

    $where_str = ' WHERE ' . implode(' AND ', $where_arr);

    $sth = $db->prepare('SELECT COUNT(*) FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb' . $where_str);
    foreach ($params as $key => $val) {
        $sth->bindValue($key, $val[0], $val[1]);
    }
    $sth->execute();
    $num_items = $sth->fetchColumn();

    $generate_page = nv_generate_page($base_url, $num_items, $per_page, $page, true, true, 'nv_urldecode_ajax', 'generate_page');

    $sth = $db->prepare('SELECT mtb.*, (SELECT COUNT(*) FROM ' . NV_INFORM_STATUS_GLOBALTABLE . ' WHERE pid = mtb.id AND viewed_time != 0) AS views
        FROM ' . NV_INFORM_GLOBALTABLE . ' AS mtb' . $where_str . '
        ORDER BY mtb.add_time DESC
        LIMIT :limit OFFSET :offset');
    foreach ($params as $key => $val) {
        $sth->bindValue($key, $val[0], $val[1]);
    }
    $sth->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $sth->bindValue(':offset', ($page - 1) * $per_page, PDO::PARAM_INT);
    $sth->execute();
    $items = [];
    $members = [];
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
                $row['message'] = preg_replace('/(\<\/?br\s*\/?\>)+/', '<br/>', $row['message']);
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

        if (!empty($row['link']) and !preg_match('#^https?\:\/\/#', $row['link'])) {
            $row['link'] = NV_BASE_SITEURL . $row['link'];
        }

        $row['receiver_ids'] = !empty($row['receiver_ids']) ? array_map('intval', explode(',', $row['receiver_ids'])) : [];
        !empty($row['receiver_ids']) && $members = array_merge($members, $row['receiver_ids']);

        $row['add_time_format'] = nv_datetime_format($row['add_time']);
        if (!empty($row['exp_time'])) {
            $row['exp_time_format'] = nv_datetime_format($row['exp_time']);
            if ($row['exp_time'] < NV_CURRENTTIME) {
                $row['exp_time_format'] .= '<br/>' . $nv_Lang->getModule('to_be_removed') . '<br/>' . (nv_datetime_format(intval($row['exp_time'] + $global_config['inform_exp_del'])));
            }
        } else {
            $row['exp_time_format'] = $nv_Lang->getModule('unlimited');
        }

        if ($row['add_time'] > NV_CURRENTTIME) {
            $row['status'] = 'waiting';
        } elseif (!empty($row['exp_time']) and $row['exp_time'] < NV_CURRENTTIME) {
            $row['status'] = 'expired';
        } else {
            $row['status'] = 'active';
        }

        $items[$row['id']] = $row;
    }
    $sth->closeCursor();

    if (!empty($members)) {
        $members = userlist_by_ids(array_unique($members), $group_id, true);
    }

    $contents = !empty($items) ? getlist_theme($items, $generate_page, $group_id, $members) : '';

    if ($ajax) {
        nv_htmlOutput($contents);
    }

    nv_htmlOutput(notifications_manager_theme($contents, nv_url_rewrite($page_url, true), $filter, $checkss));
}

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
