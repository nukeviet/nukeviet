<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_FILE_ADMIN')) {
    exit('Stop!!!');
}

/*
 * Quản lý Điều khoản sử dụng, Chính sách bảo mật và các mục đích xử lý dữ liệu
 * - Lưu chỉ cập nhật bản nháp, phát hành mới chụp nội dung thành phiên bản dùng cho trang công khai, form đăng ký và nhật ký đồng ý
 * - Phiên bản đã phát hành không sửa, không xóa
 */
$page_title = $nv_Lang->getModule('consent');
$base_url = NV_BASE_ADMINURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $op;

// Mục đang thao tác ở ngôn ngữ hiện tại, dùng chung cho đổi thứ tự, xóa, lịch sử, sửa
$id = $nv_Request->get_absint('id', 'get,post', 0);
$row = [];
if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM ' . NV_MOD_TABLE . '_consent WHERE id = :id AND lang = :lang');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->bindValue(':lang', NV_LANG_DATA, PDO::PARAM_STR);
    $stmt->execute();
    $row = $stmt->fetch() ?: [];
}

// Thay đổi thứ tự mục đích, văn bản terms, privacy không tham gia
if ($nv_Request->isset_request('changeweight', 'post')) {
    if (!csrf_check($nv_Request->get_string('checkss', 'post'), $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    if (empty($row) or $row['code'] == 'terms' or $row['code'] == 'privacy') {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_submit')
        ]);
    }

    $stmt = $db->prepare('SELECT id FROM ' . NV_MOD_TABLE . "_consent WHERE lang = :lang AND id != " . (int) $row['id'] . " AND code NOT IN ('terms', 'privacy') ORDER BY weight ASC");
    $stmt->bindValue(':lang', NV_LANG_DATA, PDO::PARAM_STR);
    $stmt->execute();
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    array_splice($ids, max(0, $nv_Request->get_absint('new_weight', 'post', 0) - 1), 0, [$row['id']]);

    $stmt = $db->prepare('UPDATE ' . NV_MOD_TABLE . '_consent SET weight = :weight WHERE id = :id');
    foreach ($ids as $weight => $_id) {
        $stmt->bindValue(':weight', $weight + 1, PDO::PARAM_INT);
        $stmt->bindValue(':id', $_id, PDO::PARAM_INT);
        $stmt->execute();
    }
    $nv_Cache->delMod($module_name);
    nv_insert_logs(NV_LANG_DATA, $module_name, $nv_Lang->getGlobal('changeweight'), 'consent: ' . $row['code'], $admin_info['userid']);

    nv_jsonOutput([
        'status' => 'success',
        'mess' => '',
        'refresh' => true
    ]);
}

// Xóa mục đích, giữ lại các phiên bản đã phát hành và nhật ký đồng ý
if ($nv_Request->isset_request('delete', 'post')) {
    if (!csrf_check($nv_Request->get_string('checkss', 'post'), $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    if (empty($row) or $row['code'] == 'terms' or $row['code'] == 'privacy') {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_delete')
        ]);
    }

    $db->query('DELETE FROM ' . NV_MOD_TABLE . '_consent WHERE id = ' . (int) $row['id']);

    // Đánh lại thứ tự các mục đích còn lại
    $stmt = $db->prepare('SELECT id FROM ' . NV_MOD_TABLE . "_consent WHERE lang = :lang AND code NOT IN ('terms', 'privacy') ORDER BY weight ASC");
    $stmt->bindValue(':lang', NV_LANG_DATA, PDO::PARAM_STR);
    $stmt->execute();
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $db->prepare('UPDATE ' . NV_MOD_TABLE . '_consent SET weight = :weight WHERE id = :id');
    foreach ($ids as $weight => $_id) {
        $stmt->bindValue(':weight', $weight + 1, PDO::PARAM_INT);
        $stmt->bindValue(':id', $_id, PDO::PARAM_INT);
        $stmt->execute();
    }
    $nv_Cache->delMod($module_name);
    nv_insert_logs(NV_LANG_DATA, $module_name, $nv_Lang->getModule('consent_delete'), $row['code'], $admin_info['userid']);

    nv_jsonOutput([
        'status' => 'success',
        'mess' => $nv_Lang->getGlobal('delete_success'),
        'refresh' => true
    ]);
}

// Lịch sử các phiên bản đã phát hành
if ($nv_Request->isset_request('history', 'post')) {
    if (!csrf_check($nv_Request->get_string('checkss', 'post'), $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    if (empty($row)) {
        nv_jsonOutput([
            'status' => 'error',
            'mess' => $nv_Lang->getGlobal('error_submit')
        ]);
    }

    $versions = $db->query('SELECT v.id, v.version, v.title, v.content, v.is_required, v.publish_time, u.username,
        (SELECT COUNT(*) FROM ' . NV_MOD_TABLE . '_consent_log l WHERE l.version_id = v.id AND l.action = 1) agree_total
    FROM ' . NV_MOD_TABLE . '_consent_version v
    LEFT JOIN ' . NV_MOD_TABLE . ' u ON u.userid = v.admin_id
    WHERE v.consent_id = ' . (int) $row['id'] . ' ORDER BY v.version DESC')->fetchAll();

    $tpl = new \NukeViet\Template\NVSmarty();
    $tpl->setTemplateDir(get_module_tpl_dir('consent_history.tpl'));
    $tpl->registerPlugin('modifier', 'ddatetime', 'nv_datetime_format');
    $tpl->registerPlugin('modifier', 'dnumber', 'nv_number_format');
    $tpl->assign('LANG', $nv_Lang);
    $tpl->assign('ROW', $row);
    $tpl->assign('IS_DOCUMENT', ($row['code'] == 'terms' or $row['code'] == 'privacy'));
    $tpl->assign('VERSIONS', $versions);

    nv_jsonOutput([
        'status' => 'success',
        'title' => $nv_Lang->getModule('consent_history') . ': ' . $row['title'],
        'html' => $tpl->fetch('consent_history.tpl')
    ]);
}

// Thêm, sửa, phát hành
if ($id > 0 or $nv_Request->isset_request('add', 'get,post')) {
    if ($id > 0) {
        if (empty($row)) {
            nv_error404();
        }
    } else {
        $row = [
            'id' => 0,
            'code' => '',
            'title' => '',
            'content' => '',
            'is_required' => 0,
            'status' => 1,
            'version_id' => 0
        ];
    }
    $is_document = ($row['code'] == 'terms' or $row['code'] == 'privacy');

    if ($nv_Request->isset_request('save', 'post')) {
        if (!csrf_check($nv_Request->get_string('checkss', 'post'), $csrf_key)) {
            nv_jsonOutput([
                'status' => 'error',
                'mess' => $nv_Lang->getGlobal('error_checkss')
            ]);
        }

        $publish = $nv_Request->get_int('publish', 'post', 0) == 1;
        $data = [
            'title' => $nv_Request->get_title('title', 'post', '', 250),
            'content' => nv_editor_nl2br($nv_Request->get_editor('content', '', NV_ALLOWED_HTML_TAGS)),
            'is_required' => $is_document ? 1 : (int) $nv_Request->get_bool('is_required', 'post', false),
            'status' => $is_document ? 1 : (int) $nv_Request->get_bool('status', 'post', false)
        ];

        if (empty($row['id'])) {
            $row['code'] = nv_strtolower($nv_Request->get_title('code', 'post', ''));
            if (!preg_match('/^[a-z0-9][a-z0-9_\-]{1,49}$/', $row['code']) or $row['code'] == 'terms' or $row['code'] == 'privacy') {
                nv_jsonOutput([
                    'status' => 'error',
                    'input' => 'code',
                    'mess' => $nv_Lang->getModule('consent_error_code')
                ]);
            }
            $stmt = $db->prepare('SELECT COUNT(*) FROM ' . NV_MOD_TABLE . '_consent WHERE lang = :lang AND code = :code');
            $stmt->bindValue(':lang', NV_LANG_DATA, PDO::PARAM_STR);
            $stmt->bindValue(':code', $row['code'], PDO::PARAM_STR);
            $stmt->execute();
            if ($stmt->fetchColumn()) {
                nv_jsonOutput([
                    'status' => 'error',
                    'input' => 'code',
                    'mess' => $nv_Lang->getModule('consent_error_code_exists')
                ]);
            }
        }
        if (empty($data['title'])) {
            nv_jsonOutput([
                'status' => 'error',
                'input' => 'title',
                'mess' => $nv_Lang->getGlobal('empty_data_error')
            ]);
        }
        if (empty($data['content'])) {
            nv_jsonOutput([
                'status' => 'error',
                'input' => 'content',
                'mess' => $nv_Lang->getModule('consent_error_content')
            ]);
        }

        if (empty($row['id'])) {
            $weight = (int) $db->query('SELECT MAX(weight) FROM ' . NV_MOD_TABLE . '_consent WHERE lang = ' . $db->quote(NV_LANG_DATA) . " AND code NOT IN ('terms', 'privacy')")->fetchColumn();
            $row['id'] = $db->insert_id('INSERT INTO ' . NV_MOD_TABLE . '_consent (
                lang, code, title, content, is_required, weight, status, version_id, add_time, edit_time
            ) VALUES (
                :lang, :code, :title, :content, :is_required, ' . ($weight + 1) . ', :status, 0, ' . NV_CURRENTTIME . ', ' . NV_CURRENTTIME . '
            )', 'id', [
                'lang' => NV_LANG_DATA,
                'code' => $row['code'],
                'title' => $data['title'],
                'content' => $data['content'],
                'is_required' => $data['is_required'],
                'status' => $data['status']
            ]);
            if (empty($row['id'])) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => $nv_Lang->getGlobal('error_save')
                ]);
            }
        } else {
            $stmt = $db->prepare('UPDATE ' . NV_MOD_TABLE . '_consent SET
                title = :title, content = :content, is_required = :is_required, status = :status, edit_time = ' . NV_CURRENTTIME . '
            WHERE id = ' . (int) $row['id']);
            $stmt->bindValue(':title', $data['title'], PDO::PARAM_STR);
            $stmt->bindValue(':content', $data['content'], PDO::PARAM_STR);
            $stmt->bindValue(':is_required', $data['is_required'], PDO::PARAM_INT);
            $stmt->bindValue(':status', $data['status'], PDO::PARAM_INT);
            $stmt->execute();
        }

        if ($publish) {
            $version = (int) $db->query('SELECT MAX(version) FROM ' . NV_MOD_TABLE . '_consent_version WHERE consent_id = ' . (int) $row['id'])->fetchColumn() + 1;
            $version_id = $db->insert_id('INSERT INTO ' . NV_MOD_TABLE . '_consent_version (
                consent_id, lang, code, version, title, content, is_required, publish_time, admin_id
            ) VALUES (
                ' . (int) $row['id'] . ', :lang, :code, ' . $version . ', :title, :content, :is_required, ' . NV_CURRENTTIME . ', ' . (int) $admin_info['userid'] . '
            )', 'id', [
                'lang' => NV_LANG_DATA,
                'code' => $row['code'],
                'title' => $data['title'],
                'content' => $data['content'],
                'is_required' => $data['is_required']
            ]);
            if (empty($version_id)) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => $nv_Lang->getGlobal('error_save')
                ]);
            }
            $db->query('UPDATE ' . NV_MOD_TABLE . '_consent SET version_id = ' . (int) $version_id . ' WHERE id = ' . (int) $row['id']);
            nv_insert_logs(NV_LANG_DATA, $module_name, $nv_Lang->getModule('consent_publish'), $row['code'] . ' v' . $version, $admin_info['userid']);
        } else {
            nv_insert_logs(NV_LANG_DATA, $module_name, $nv_Lang->getModule('consent'), $row['code'], $admin_info['userid']);
        }
        $nv_Cache->delMod($module_name);

        nv_jsonOutput([
            'status' => 'success',
            'mess' => $publish ? $nv_Lang->getModule('consent_publish_ok') : $nv_Lang->getGlobal('save_success'),
            'redirect' => NV_BASE_ADMINURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&' . NV_NAME_VARIABLE . '=' . $module_name . '&' . NV_OP_VARIABLE . '=' . $op . '&id=' . $row['id']
        ]);
    }

    // Bản đã phát hành để so với bản nháp
    $published = [];
    if (!empty($row['version_id'])) {
        $published = $db->query('SELECT version, title, content, is_required, publish_time FROM ' . NV_MOD_TABLE . '_consent_version WHERE id = ' . (int) $row['version_id'])->fetch() ?: [];
    }
    $row['changed'] = (!empty($published) and ($published['title'] != $row['title'] or $published['content'] != $row['content'] or $published['is_required'] != $row['is_required']));

    if (defined('NV_EDITOR')) {
        require_once NV_ROOTDIR . '/' . NV_EDITORSDIR . '/' . NV_EDITOR . '/nv.php';
    }
    $content = htmlspecialchars(nv_editor_br2nl($row['content']));
    if (defined('NV_EDITOR') and nv_function_exists('nv_aleditor')) {
        $editor = nv_aleditor('content', '100%', '400px', $content);
    } else {
        $editor = '<textarea class="form-control" name="content" id="content" rows="15">' . $content . '</textarea>';
    }

    $page_title = empty($row['id']) ? $nv_Lang->getModule('consent_add') : $row['title'];

    $tpl = new \NukeViet\Template\NVSmarty();
    $tpl->setTemplateDir(get_module_tpl_dir('consent_form.tpl'));
    $tpl->registerPlugin('modifier', 'ddatetime', 'nv_datetime_format');
    $tpl->assign('LANG', $nv_Lang);
    $tpl->assign('FORM_ACTION', $base_url . (empty($row['id']) ? '&amp;add=1' : '&amp;id=' . $row['id']));
    $tpl->assign('BASE_URL', $base_url);
    $tpl->assign('CHECKSS', csrf_create($csrf_key));
    $tpl->assign('ROW', $row);
    $tpl->assign('IS_DOCUMENT', $is_document);
    $tpl->assign('PUBLISHED', $published);
    $tpl->assign('EDITOR', $editor);
    $tpl->assign('PUBLIC_LINK', NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . ($is_document ? $module_info['alias'][$row['code']] : $module_info['alias']['privacy'] . '#purpose-' . $row['code']));

    $contents = $tpl->fetch('consent_form.tpl');

    include NV_ROOTDIR . '/includes/header.php';
    echo nv_admin_theme($contents);
    include NV_ROOTDIR . '/includes/footer.php';
}

// Danh sách
$stmt = $db->prepare('SELECT c.*, v.version, v.title v_title, v.content v_content, v.is_required v_is_required, v.publish_time
    FROM ' . NV_MOD_TABLE . '_consent c
    LEFT JOIN ' . NV_MOD_TABLE . '_consent_version v ON v.id = c.version_id
    WHERE c.lang = :lang ORDER BY c.weight ASC');
$stmt->bindValue(':lang', NV_LANG_DATA, PDO::PARAM_STR);
$stmt->execute();

// Hai văn bản luôn đứng đầu theo thứ tự terms, privacy
$documents = [
    'terms' => [],
    'privacy' => []
];
$purposes = [];
while ($row = $stmt->fetch()) {
    $row['changed'] = (!empty($row['version_id']) and ($row['v_title'] != $row['title'] or $row['v_content'] != $row['content'] or $row['v_is_required'] != $row['is_required']));
    unset($row['content'], $row['v_content']);

    // Liên kết xem ngoài site, chỉ có khi đã phát hành và đang hiển thị
    $row['link'] = '';
    if ($row['code'] == 'terms' or $row['code'] == 'privacy') {
        !empty($row['version_id']) && $row['link'] = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $module_info['alias'][$row['code']];
        $documents[$row['code']] = $row;
    } else {
        (!empty($row['version_id']) and !empty($row['status'])) && $row['link'] = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $module_info['alias']['privacy'] . '#purpose-' . $row['code'];
        $purposes[] = $row;
    }
}
$documents = array_filter($documents);

$tpl = new \NukeViet\Template\NVSmarty();
$tpl->setTemplateDir(get_module_tpl_dir('consent.tpl'));
$tpl->registerPlugin('modifier', 'ddatetime', 'nv_datetime_format');
$tpl->assign('LANG', $nv_Lang);
$tpl->assign('BASE_URL', $base_url);
$tpl->assign('CHECKSS', csrf_create($csrf_key));
$tpl->assign('DOCUMENTS', $documents);
$tpl->assign('PURPOSES', $purposes);

$contents = $tpl->fetch('consent.tpl');

include NV_ROOTDIR . '/includes/header.php';
echo nv_admin_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
