<?php

/**
 * NukeViet Content Management System
 * @version 4.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2021 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_ADMIN') or !defined('NV_MAINFILE') or !defined('NV_IS_MODADMIN')) {
    exit('Stop!!!');
}

if (defined('NV_IS_SPADMIN')) {
    $allow_func = [
        'main',
        'reply',
        'send',
        'del',
        'department',
        'row',
        'del_department',
        'config',
        'view',
        'change_status',
        'change_weight',
        'alias',
        'change_default',
        'supporter',
        'supporter-content',
        'forward'
    ];
} else {
    $allow_func = [
        'main',
        'reply',
        'del',
        'view',
        'send',
        'forward'
    ];
}

//Tài liệu hướng dẫn
$array_url_instruction['main'] = 'https://wiki.nukeviet.vn/nukeviet4:admin:contact';
$array_url_instruction['config'] = 'https://wiki.nukeviet.vn/nukeviet4:admin:contact#cấu_hinh_module';
$array_url_instruction['supporter'] = 'https://wiki.nukeviet.vn/nukeviet4:admin:contact#hiển_thị_danh_sach_cac_nhan_vien_hỗ_trợ';
$array_url_instruction['department'] = 'https://wiki.nukeviet.vn/nukeviet4:admin:contact#quản_ly_cac_bộ_phận';
$array_url_instruction['send'] = 'https://wiki.nukeviet.vn/nukeviet4:admin:contact#gửi_phản_hồi';
$array_url_instruction['supporter-content'] = 'https://wiki.nukeviet.vn/nukeviet4:admin:contact#them_nhan_vien_hỗ_trợ';
$array_url_instruction['row'] = 'https://wiki.nukeviet.vn/nukeviet4:admin:contact#them_bộ_phận';

/**
 * nv_getAllowed()
 *
 * @return array
 */
function nv_getAllowed()
{
    global $module_data, $db, $admin_info, $lang_module;

    $contact_allowed = [
        'view' => [],
        'reply' => [],
        'obt' => []
    ];

    if (defined('NV_IS_SPADMIN')) {
        $contact_allowed['view'][0] = $lang_module['is_default'];
        $contact_allowed['reply'][0] = $lang_module['is_default'];
        $contact_allowed['obt'][0] = $lang_module['is_default'];
    }

    $sql = 'SELECT id,full_name,admins FROM ' . NV_PREFIXLANG . '_' . $module_data . '_department';
    $result = $db->query($sql);
    while ($row = $result->fetch()) {
        $id = (int) ($row['id']);

        if (defined('NV_IS_SPADMIN')) {
            $contact_allowed['view'][$id] = $row['full_name'];
            $contact_allowed['reply'][$id] = $row['full_name'];
        }

        $admins = $row['admins'];
        $admins = array_map('trim', explode(';', $admins));

        foreach ($admins as $a) {
            if (preg_match('/^([0-9]+)\/([0-1]{1})\/([0-1]{1})\/([0-1]{1})$/i', $a)) {
                $admins2 = array_map('intval', explode('/', $a));

                if ($admins2[0] == $admin_info['admin_id']) {
                    if ($admins2[1] == 1 and !isset($contact_allowed['view'][$id])) {
                        $contact_allowed['view'][$id] = $row['full_name'];
                    }
                    if ($admins2[2] == 1 and !isset($contact_allowed['reply'][$id])) {
                        $contact_allowed['reply'][$id] = $row['full_name'];
                    }
                    if ($admins2[3] == 1 and !isset($contact_allowed['obt'][$id])) {
                        $contact_allowed['obt'][$id] = $row['full_name'];
                    }
                }
            }
        }
    }

    return $contact_allowed;
}

define('NV_IS_FILE_ADMIN', true);

$g_csrf_key = [
    'del' => $admin_info['admin_id'] . '_' . $module_name . '_del'
];

/**
 * Đặt nội dung HTML do bên ngoài gửi vào iframe sandbox để hiển thị trong trang quản trị.
 * - Không có allow-scripts: mọi script trong nội dung không chạy, kể cả nội dung đã lưu từ trước
 * - allow-same-origin: để trang cha đo chiều cao, KHÔNG được dùng chung với allow-scripts
 * - CSP script-src 'none': chặn liên kết javascript: mở ra tab mới (tab mới thoát khỏi sandbox)
 *
 * @param string $html
 * @return string
 */
function nv_contact_isolate_html($html)
{
    $srcdoc = '<!DOCTYPE html><html><head><meta charset="utf-8">'
        . '<meta http-equiv="Content-Security-Policy" content="script-src \'none\'; object-src \'none\'; form-action \'none\'">'
        . '<meta name="referrer" content="no-referrer"><base target="_blank">'
        . '<style>body{margin:0;font:13px/1.5 Arial,Helvetica,sans-serif;color:#333;overflow-wrap:break-word}img,video,iframe{box-sizing:border-box;max-width:100%}</style>'
        . '</head><body>' . $html . '</body></html>';

    return '<iframe class="contact-content-isolated" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" srcdoc="' . htmlspecialchars($srcdoc, ENT_QUOTES, 'UTF-8') . '"></iframe>';
}
