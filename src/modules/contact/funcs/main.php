<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_MOD_CONTACT')) {
    exit('Stop!!!');
}

// Danh sach cac bo phan
[$departments, $departments_by_alias] = get_department_list();
$is_specific = false; // Xem bộ phận cụ thể
$categories = []; // Danh sách các chủ đề của bộ phận
$default = 0; // ID của bộ phận mặc định
$page_keywords = []; // Từ khóa
$current_departments = []; // Các bộ phận đc hiển thị
if (!empty($departments)) {
    if (!empty($array_op[0]) and isset($departments_by_alias[$array_op[0]])) {
        $is_specific = true;
        $default = $departments_by_alias[$array_op[0]];
        $current_departments = [
            $default => $departments[$default]
        ];
        $categories = [$default => $departments[$default]['cats']];
        $page_keywords = [$departments[$default]['full_name']];
    } else {
        foreach ($departments as $k => $department) {
            if (!empty($department['cats'])) {
                $categories[$k] = $department['cats'];
            }
            if ($department['is_default']) {
                $default = $department['id'];
            }
            $page_keywords[] = $department['full_name'];
        }
        $current_departments = $departments;
    }
}

if (empty($default) and !empty($departments)) {
    $default = array_key_first($departments);
}

$feedback = [
    'sender_name' => '',
    'sender_email' => '',
    'sender_phone' => '',
    'sender_phone_required' => (int) $module_config[$module_name]['feedback_phone'] === 1 ? true : false,
    'sender_address' => '',
    'sender_address_required' => (int) $module_config[$module_name]['feedback_address'] === 1 ? true : false,
    'sendcopy' => true
];

if (!defined('NV_IS_MODADMIN') and empty($module_config[$module_name]['sendcopymode']) and (!defined('NV_IS_USER') or $user_info['email_verification_time'] == 0 or $user_info['email_verification_time'] == -1)) {
    $feedback['sendcopy'] = false;
}

if (defined('NV_IS_USER')) {
    $feedback['sender_name'] = !empty($user_info['full_name']) ? $user_info['full_name'] : $user_info['username'];
    $feedback['sender_email'] = $user_info['email'];
    $feedback['sender_phone'] = $user_info['phone'] ?? '';
    $feedback['sender_address'] = $user_info['address'] ?? '';
}

// Nhận phản hồi
if ($nv_Request->isset_request('checkss', 'post')) {
    $checkss = $nv_Request->get_string('checkss', 'post', '');

    /**
     * Checkss là dấu hiệu cho form "để lại liên hệ". Bỏ qua các yêu cầu bắt buộc
     * do gọi cross func nên dùng key riêng
     */
    $is_reqform = csrf_check($checkss, $module_name . '_request_form');
    if (!$is_reqform and !csrf_check($checkss, $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => '',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    /*
     * Ajax
     */
    if ($nv_Request->isset_request('loadForm', 'post')) {
        $base_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name;

        $form = contact_form_theme([
            'fname' => $feedback['sender_name'],
            'femail' => $feedback['sender_email'],
            'fphone' => $feedback['sender_phone'],
            'sender_phone_required' => $feedback['sender_phone_required'],
            'faddress' => $feedback['sender_address'],
            'sender_address_required' => $feedback['sender_address_required'],
            'sendcopy' => $feedback['sendcopy'],
            'bodytext' => ''
        ], $current_departments, $categories, $base_url, csrf_create($csrf_key));

        nv_htmlOutput($form);
    }

    unset($fcaptcha);

    if ($module_captcha == 'recaptcha') {
        // Xác định giá trị của captcha nhập vào nếu sử dụng reCaptcha
        $fcaptcha = $nv_Request->get_title('g-recaptcha-response', 'post', '');
    } elseif ($module_captcha == 'turnstile') {
        // Xác định giá trị của captcha nhập vào nếu sử dụng Turnstile
        $fcaptcha = $nv_Request->get_title('cf-turnstile-response', 'post', '');
    } elseif ($module_captcha == 'captcha') {
        // Xác định giá trị của captcha nhập vào nếu sử dụng captcha hình
        $fcaptcha = $nv_Request->get_title('fcode', 'post', '');
    }

    // Kiểm tra tính hợp lệ của captcha nhập vào, nếu không hợp lệ => thông báo lỗi
    if (isset($fcaptcha) and !nv_capcha_txt($fcaptcha, $module_captcha)) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => '',
            'mess' => ($module_captcha == 'recaptcha') ? $nv_Lang->getGlobal('securitycodeincorrect1') : (($module_captcha == 'turnstile') ? $nv_Lang->getGlobal('securitycodeincorrect2') : $nv_Lang->getGlobal('securitycodeincorrect'))
        ]);
    }

    $feedback['title'] = $nv_Request->get_title('ftitle', 'post', '', 255);
    if (empty($feedback['title']) and !$is_reqform) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'ftitle',
            'mess' => $nv_Lang->getModule('error_title')
        ]);
    }
    if (empty($feedback['title'])) {
        $feedback['title'] = $nv_Lang->getModule('requestform_ftitle');
    }

    if (!defined('NV_IS_USER')) {
        $feedback['sender_name'] = $nv_Request->get_title('fname', 'post', '', 100);
        $feedback['sender_email'] = $nv_Request->get_title('femail', 'post', '', 100);
    }

    if (empty($feedback['sender_name']) or !preg_match('/^([\p{L}\p{Mn}\p{Pd}\'][\p{L}\p{Mn}\p{Pd}\',\s]*)*$/u', str_replace('&#039;', "'", $feedback['sender_name']))) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'fname',
            'mess' => $nv_Lang->getModule('error_fullname')
        ]);
    }

    $check_valid_email = nv_check_valid_email($feedback['sender_email'], true);
    $feedback['sender_email'] = $check_valid_email[1];
    if ($check_valid_email[0] != '') {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'femail',
            'mess' => $check_valid_email[0]
        ]);
    }

    $feedback['sender_phone'] = $nv_Request->get_title('fphone', 'post', '', 100);
    if ($feedback['sender_phone_required'] and empty($feedback['sender_phone']) and !$is_reqform) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'fphone',
            'mess' => $nv_Lang->getModule('phone_error')
        ]);
    }

    $feedback['sender_address'] = $nv_Request->get_title('faddress', 'post', '', 250);
    if ($feedback['sender_address_required'] and empty($feedback['sender_address']) and !$is_reqform) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'fphone',
            'mess' => $nv_Lang->getModule('address_error')
        ]);
    }

    $feedback['content'] = $nv_Request->get_editor('fcon', '', NV_ALLOWED_HTML_TAGS);
    if ((trim(strip_tags($feedback['content']))) == '' and !$is_reqform) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'fcon',
            'mess' => $nv_Lang->getModule('error_content')
        ]);
    }

    $data_permission_confirm = !empty($global_config['data_warning']) ? (int) $nv_Request->get_bool('data_permission_confirm', 'post', false) : -1;
    $antispam_confirm = !empty($global_config['antispam_warning']) ? (int) $nv_Request->get_bool('antispam_confirm', 'post', false) : -1;
    if ($data_permission_confirm === 0 and !$is_reqform) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'data_permission_confirm',
            'mess' => $nv_Lang->getGlobal('data_warning_error')
        ]);
    }

    if ($antispam_confirm === 0 and !$is_reqform) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'antispam_confirm',
            'mess' => $nv_Lang->getGlobal('antispam_warning_error')
        ]);
    }

    $feedback['department'] = $default;
    $feedback['category'] = '';
    $_fcat = $nv_Request->get_title('fcat', 'post', '');
    unset($m);
    if (preg_match('/^([0-9]+)\_([0-9]+|other)$/', $_fcat, $m)) {
        if (isset($departments[$m[1]])) {
            $feedback['department'] = $m[1];
            if (isset($departments[$m[1]]['cats'][$_fcat])) {
                $feedback['category'] = $departments[$m[1]]['cats'][$_fcat];
            }
        }
    }

    $feedback['content'] = nv_nl2br($feedback['content']);
    $fsendcopy = ($nv_Request->get_bool('sendcopy', 'post') and $feedback['sendcopy']);
    $feedback['sender_id'] = (int) (defined('NV_IS_USER') ? $user_info['userid'] : 0);

    $stmt = $db->prepare('INSERT INTO ' . NV_PREFIXLANG . '_' . $module_data . '_send
        (cid, cat, title, content, send_time, sender_id, sender_name, sender_email, sender_phone, sender_address, sender_ip, is_read, is_reply) VALUES
        (:cid, :cat, :title, :content, :send_time, :sender_id, :sender_name, :sender_email, :sender_phone, :sender_address, :sender_ip, 0, 0)');
    $stmt->bindValue(':send_time', NV_CURRENTTIME, PDO::PARAM_INT);
    $stmt->bindValue(':cid', $feedback['department'], PDO::PARAM_INT);
    $stmt->bindValue(':cat', $feedback['category'], PDO::PARAM_STR);
    $stmt->bindValue(':title', $feedback['title'], PDO::PARAM_STR);
    $stmt->bindValue(':content', $feedback['content'], PDO::PARAM_STR);
    $stmt->bindValue(':sender_id', (int) $feedback['sender_id'], PDO::PARAM_INT);
    $stmt->bindValue(':sender_name', $feedback['sender_name'], PDO::PARAM_STR);
    $stmt->bindValue(':sender_email', $feedback['sender_email'], PDO::PARAM_STR);
    $stmt->bindValue(':sender_phone', $feedback['sender_phone'], PDO::PARAM_STR);
    $stmt->bindValue(':sender_address', $feedback['sender_address'], PDO::PARAM_STR);
    $stmt->bindValue(':sender_ip', $client_info['ip'], PDO::PARAM_STR);
    $stmt->execute();
    $feedback['id'] = $db->lastInsertId();
    if ($feedback['id'] > 0) {
        $custom_headers = [
            'References' => md5('contact' . $feedback['id'] . $global_config['sitekey'])
        ];
        $feedback['filter_title'] = nv_autoLinkDisable($feedback['title']);
        $feedback['filter_content'] = nv_autoLinkDisable($feedback['content']);
        $feedback['filter_sender_phone'] = nv_autoLinkDisable($feedback['sender_phone']);

        $auto_forward = [];
        if (empty($module_config[$module_name]['silent_mode'])) {
            $mail_content = contact_sendcontact($feedback, $departments);

            $email_list = [];
            if (!empty($departments[$feedback['department']]['email'])) {
                $email_list[] = $departments[$feedback['department']]['email'][0];
                $auto_forward[] = $departments[$feedback['department']]['email'][0];
            }

            if (!empty($departments[$feedback['department']]['admins']['obt_level'])) {
                $obt_level = array_map('intval', $departments[$feedback['department']]['admins']['obt_level']);
                $placeholders = implode(',', array_fill(0, count($obt_level), '?'));
                $stmt = $db->prepare('SELECT t1.admin_id, t2.email as admin_email FROM ' . NV_AUTHORS_GLOBALTABLE . ' t1 INNER JOIN ' . NV_USERS_GLOBALTABLE . ' t2 ON t1.admin_id = t2.userid WHERE t1.lev!=0 AND t1.is_suspend=0 AND t2.active=1 AND t1.admin_id IN (' . $placeholders . ')');
                $stmt->execute($obt_level);
                while ($row = $stmt->fetch()) {
                    if (nv_check_valid_email($row['admin_email']) == '') {
                        $email_list[] = $row['admin_email'];
                        $auto_forward[] = $row['admin_id'];
                    }
                }
                $stmt->closeCursor();
            }

            if (!empty($email_list)) {
                $email_list = array_unique($email_list);
                foreach ($email_list as $to) {
                    $from = [
                        $feedback['sender_name'],
                        $feedback['sender_email']
                    ];
                    nv_sendmail_async($from, $to, $feedback['title'], $mail_content, '', false, false, [], [], true, $custom_headers);
                }

                $auto_forward = array_unique($auto_forward);
                $auto_forward = implode(',', $auto_forward);
                $stmt = $db->prepare('UPDATE ' . NV_MOD_TABLE . '_send SET auto_forward=:auto_forward WHERE id=:id');
                $stmt->bindValue(':auto_forward', $auto_forward, PDO::PARAM_STR);
                $stmt->bindValue(':id', $feedback['id'], PDO::PARAM_INT);
                $stmt->execute();
            }
        }

        // Gửi bản sao đến hộp thư người gửi
        if ($fsendcopy) {
            $from = [
                $global_config['site_name'],
                $global_config['site_email']
            ];
            $mail_content = contact_sendcontact($feedback, $departments, false);
            nv_sendmail_async($from, $feedback['sender_email'], $feedback['title'], $mail_content, '', false, false, [], [], true, $custom_headers);
        }

        nv_insert_notification($module_name, 'contact_new', [
            'title' => $feedback['title']
        ], $feedback['id'], 0, $feedback['sender_id'], 1);

        nv_jsonOutput([
            'status' => 'success',
            'input' => '',
            'refresh' => $is_reqform,
            'mess' => $nv_Lang->getModule('sendcontactok')
        ]);
    }

    nv_jsonOutput([
        'status' => 'error',
        'input' => '',
        'mess' => $nv_Lang->getModule('sendcontactfailed')
    ]);
}

$page_title = $module_info['site_title'];
array_unshift($page_keywords, $module_info['keywords'], $module_info['site_title']);
$key_words = implode(', ', array_filter($page_keywords));
$description = $module_config[$module_name]['bodytext'];

$array_content = [
    'fname' => $feedback['sender_name'],
    'femail' => $feedback['sender_email'],
    'fphone' => $feedback['sender_phone'],
    'sender_phone_required' => $feedback['sender_phone_required'],
    'faddress' => $feedback['sender_address'],
    'sender_address_required' => $feedback['sender_address_required'],
    'sendcopy' => $feedback['sendcopy'],
    'bodytext' => $module_config[$module_name]['bodytext']
];

$supporters = get_supporter_list($departments);

$full_theme = true;
$page_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name;
if ($is_specific) {
    $page_url .= '&amp;' . NV_OP_VARIABLE . '=' . $array_op[0];
    if (isset($array_op[1]) and $array_op[1] === '0') {
        $page_url .= '/0';
        $full_theme = false;
    }

    $page_title = $departments[$default]['full_name'];
    if (!empty($departments[$default]['note'])) {
        $description = $departments[$default]['note'];
    }

    // Them vao tieu de
    $array_mod_title[] = [
        'catid' => 0,
        'title' => $page_title,
        'link' => $page_url
    ];

    $array_content['bodytext'] = $departments[$default]['note'];
    $current_departments[$default]['note'] = '';
    $supporters = !empty($supporters[$default]) ? $supporters[$default] : '';
} else {
    $supporters = !empty($supporters[0]) ? $supporters[0] : '';
}

$canonicalUrl = getCanonicalUrl($page_url);

$contents = contact_main_theme($array_content, $is_specific, $current_departments, $categories, $supporters, $page_url, csrf_create($csrf_key));

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents, $full_theme);
include NV_ROOTDIR . '/includes/footer.php';
