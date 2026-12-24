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
 * - Mỗi mục và mỗi phiên bản dùng chung cho cả site, tiêu đề và nội dung là bản dịch ở cột {lang}_title, {lang}_content của từng ngôn ngữ đã cài
 * - Lưu: ghi nội dung vào mục, mục đã phát hành thì sửa luôn tiêu đề, nội dung của phiên bản đang áp dụng (sửa lỗi nhỏ, người dùng không phải đồng ý lại)
 * - Lưu và phát hành phiên bản mới: dùng khi chính sách thay đổi, chụp bản dịch của mọi ngôn ngữ và cờ bắt buộc thành phiên bản mới, người dùng phải đồng ý lại
 * - Phiên bản đã phát hành không xóa
 */
$page_title = $nv_Lang->getModule('consent');
$base_url = NV_BASE_ADMINURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $op;

// Mục đang thao tác, dùng chung cho đổi thứ tự, xóa, lịch sử, sửa
$id = $nv_Request->get_absint('id', 'get,post', 0);
$row = [];
if ($id > 0) {
    $row = $db->query('SELECT * FROM ' . NV_MOD_TABLE . '_consent WHERE id = ' . $id)->fetch() ?: [];
    !empty($row) && $row['title'] = ($row[NV_LANG_DATA . '_title'] ?? '') ?: $row['code'];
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

    $ids = $db->query('SELECT id FROM ' . NV_MOD_TABLE . '_consent WHERE id != ' . (int) $row['id'] . " AND code NOT IN ('terms', 'privacy') ORDER BY weight ASC")->fetchAll(PDO::FETCH_COLUMN);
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
    $ids = $db->query('SELECT id FROM ' . NV_MOD_TABLE . "_consent WHERE code NOT IN ('terms', 'privacy') ORDER BY weight ASC")->fetchAll(PDO::FETCH_COLUMN);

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

// Lịch sử các phiên bản đã phát hành, nội dung theo bản dịch của ngôn ngữ đang xem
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

    $versions = $db->query('SELECT v.id, v.version_name, v.' . NV_LANG_DATA . '_title title, v.' . NV_LANG_DATA . '_content content, v.is_required, v.publish_time, u.username,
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
            'is_required' => $is_document ? 1 : (int) $nv_Request->get_bool('is_required', 'post', false),
            'status' => $is_document ? 1 : (int) $nv_Request->get_bool('status', 'post', false),
            'columns' => []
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
            $stmt = $db->prepare('SELECT COUNT(*) FROM ' . NV_MOD_TABLE . '_consent WHERE code = :code');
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

        // Bản dịch phải đủ ở mọi ngôn ngữ đã cài, thiếu thì mở tab của ngôn ngữ đó. Khóa là tên cột {lang}_title, {lang}_content
        foreach ($global_config['setup_langs'] as $lang) {
            $data['columns'][$lang . '_title'] = $nv_Request->get_title('title_' . $lang, 'post', '', 250);
            $data['columns'][$lang . '_content'] = nv_editor_nl2br($nv_Request->get_editor('content_' . $lang, '', NV_ALLOWED_HTML_TAGS));
            if (empty($data['columns'][$lang . '_title'])) {
                nv_jsonOutput([
                    'status' => 'error',
                    'tab' => 'consent-tab-' . $lang,
                    'input' => 'title_' . $lang,
                    'mess' => $nv_Lang->getGlobal('empty_data_error')
                ]);
            }
            if (empty($data['columns'][$lang . '_content'])) {
                nv_jsonOutput([
                    'status' => 'error',
                    'tab' => 'consent-tab-' . $lang,
                    'input' => 'content_' . $lang,
                    'mess' => $nv_Lang->getModule('consent_error_content')
                ]);
            }
        }

        // Tên phiên bản: phát hành phiên bản mới thì không được trùng các phiên bản trước, Lưu ở mục đã phát hành thì đổi tên phiên bản đang áp dụng
        $data['version_name'] = $nv_Request->get_title('version_name', 'post', '', 30);
        if ($publish or !empty($row['version_id'])) {
            if ($data['version_name'] === '') {
                nv_jsonOutput([
                    'status' => 'error',
                    'input' => 'version_name',
                    'mess' => $nv_Lang->getModule('consent_error_version_name')
                ]);
            }
            $stmt = $db->prepare('SELECT COUNT(*) FROM ' . NV_MOD_TABLE . '_consent_version WHERE consent_id = ' . (int) $row['id'] . ' AND version_name = :version_name' . ($publish ? '' : ' AND id != ' . (int) $row['version_id']));
            $stmt->bindValue(':version_name', $data['version_name'], PDO::PARAM_STR);
            $stmt->execute();
            if ($stmt->fetchColumn()) {
                nv_jsonOutput([
                    'status' => 'error',
                    'input' => 'version_name',
                    'mess' => $nv_Lang->getModule('consent_error_version_name_exists')
                ]);
            }
        }

        if (empty($row['id'])) {
            $weight = (int) $db->query('SELECT MAX(weight) FROM ' . NV_MOD_TABLE . "_consent WHERE code NOT IN ('terms', 'privacy')")->fetchColumn();
            $row['id'] = $db->insert_id('INSERT INTO ' . NV_MOD_TABLE . '_consent (
                code, is_required, weight, status, version_id, add_time, edit_time, ' . implode(', ', array_keys($data['columns'])) . '
            ) VALUES (
                :code, ' . $data['is_required'] . ', ' . ($weight + 1) . ', ' . $data['status'] . ', 0, ' . NV_CURRENTTIME . ', ' . NV_CURRENTTIME . ', :' . implode(', :', array_keys($data['columns'])) . '
            )', 'id', array_merge(['code' => $row['code']], $data['columns']));
            if (empty($row['id'])) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => $nv_Lang->getGlobal('error_save')
                ]);
            }
        } else {
            $stmt = $db->prepare('UPDATE ' . NV_MOD_TABLE . '_consent SET
                is_required = ' . $data['is_required'] . ', status = ' . $data['status'] . ', edit_time = ' . NV_CURRENTTIME . ',
                ' . implode(', ', array_map(fn($column) => $column . ' = :' . $column, array_keys($data['columns']))) . '
            WHERE id = ' . (int) $row['id']);
            foreach ($data['columns'] as $column => $value) {
                $stmt->bindValue(':' . $column, $value, PDO::PARAM_STR);
            }
            $stmt->execute();
        }

        // Lưu: sửa thẳng tên phiên bản và bản dịch của phiên bản đang áp dụng, giữ cờ bắt buộc
        if (!$publish and !empty($row['version_id'])) {
            $stmt = $db->prepare('UPDATE ' . NV_MOD_TABLE . '_consent_version SET
                version_name = :version_name, ' . implode(', ', array_map(fn($column) => $column . ' = :' . $column, array_keys($data['columns']))) . '
            WHERE id = ' . (int) $row['version_id']);
            $stmt->bindValue(':version_name', $data['version_name'], PDO::PARAM_STR);
            foreach ($data['columns'] as $column => $value) {
                $stmt->bindValue(':' . $column, $value, PDO::PARAM_STR);
            }
            $stmt->execute();
        }

        // Phát hành phiên bản mới cho cả site, chụp lại cột bản dịch của mọi ngôn ngữ và cờ bắt buộc
        if ($publish) {
            $version = (int) $db->query('SELECT MAX(version) FROM ' . NV_MOD_TABLE . '_consent_version WHERE consent_id = ' . (int) $row['id'])->fetchColumn() + 1;
            $version_id = $db->insert_id('INSERT INTO ' . NV_MOD_TABLE . '_consent_version (
                consent_id, code, version, version_name, is_required, publish_time, admin_id, ' . implode(', ', array_keys($data['columns'])) . '
            ) SELECT
                id, code, ' . $version . ', :version_name, is_required, ' . NV_CURRENTTIME . ', ' . (int) $admin_info['userid'] . ', ' . implode(', ', array_keys($data['columns'])) . '
            FROM ' . NV_MOD_TABLE . '_consent WHERE id = ' . (int) $row['id'], 'id', [
                'version_name' => $data['version_name']
            ]);
            if (empty($version_id)) {
                nv_jsonOutput([
                    'status' => 'error',
                    'mess' => $nv_Lang->getGlobal('error_save')
                ]);
            }
            $db->query('UPDATE ' . NV_MOD_TABLE . '_consent SET version_id = ' . (int) $version_id . ' WHERE id = ' . (int) $row['id']);
            nv_insert_logs(NV_LANG_DATA, $module_name, $nv_Lang->getModule('consent_publish'), $row['code'] . ' ' . $data['version_name'], $admin_info['userid']);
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

    // Phiên bản đang áp dụng
    $published = [];
    if (!empty($row['version_id'])) {
        $published = $db->query('SELECT version_name, is_required, publish_time FROM ' . NV_MOD_TABLE . '_consent_version WHERE id = ' . (int) $row['version_id'])->fetch() ?: [];
    }

    if (defined('NV_EDITOR')) {
        require_once NV_ROOTDIR . '/' . NV_EDITORSDIR . '/' . NV_EDITOR . '/nv.php';
    }

    // Mỗi ngôn ngữ đã cài một tab gồm tiêu đề và nội dung, ngôn ngữ đang xem mở trước
    $form_langs = [];
    foreach ($global_config['setup_langs'] as $lang) {
        $content = htmlspecialchars(nv_editor_br2nl($row[$lang . '_content'] ?? ''));
        $form_langs[] = [
            'key' => $lang,
            'name' => $language_array[$lang]['name'] ?? $lang,
            'title' => $row[$lang . '_title'] ?? '',
            'editor' => (defined('NV_EDITOR') and nv_function_exists('nv_aleditor')) ? nv_aleditor('content_' . $lang, '100%', '400px', $content) : '<textarea class="form-control" name="content_' . $lang . '" id="content_' . $lang . '" rows="15">' . $content . '</textarea>'
        ];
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
    $tpl->assign('FORM_LANGS', $form_langs);
    $tpl->assign('IS_DOCUMENT', $is_document);
    $tpl->assign('PUBLISHED', $published);
    $tpl->assign('PUBLIC_LINK', NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . ($is_document ? $module_info['alias'][$row['code']] : $module_info['alias']['privacy'] . '#purpose-' . $row['code']));

    $contents = $tpl->fetch('consent_form.tpl');

    include NV_ROOTDIR . '/includes/header.php';
    echo nv_admin_theme($contents);
    include NV_ROOTDIR . '/includes/footer.php';
}

// Danh sách kèm phiên bản đang áp dụng, tiêu đề theo cột bản dịch của ngôn ngữ đang xem
$result = $db->query('SELECT c.*, v.version_name, v.is_required v_is_required, v.publish_time
    FROM ' . NV_MOD_TABLE . '_consent c
    LEFT JOIN ' . NV_MOD_TABLE . '_consent_version v ON v.id = c.version_id
    ORDER BY c.weight ASC');

// Hai văn bản luôn đứng đầu theo thứ tự terms, privacy
$documents = [
    'terms' => [],
    'privacy' => []
];
$purposes = [];
while ($row = $result->fetch()) {
    $row['title'] = ($row[NV_LANG_DATA . '_title'] ?? '') ?: $row['code'];

    // Cờ bắt buộc đang áp dụng là của phiên bản hiện hành, đổi cờ chỉ có hiệu lực khi phát hành phiên bản mới
    !empty($row['version_id']) && $row['is_required'] = $row['v_is_required'];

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
