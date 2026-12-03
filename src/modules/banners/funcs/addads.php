<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_MOD_BANNERS')) {
    exit('Stop!!!');
}

$page_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $op;

if (!defined('NV_IS_BANNER_CLIENT')) {
    nv_redirect_location(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&' . NV_NAME_VARIABLE . '=' . $module_name);
}

if ($nv_Request->isset_request('confirm', 'post')) {
    if (!csrf_check($nv_Request->get_string('checkss', 'post'), $csrf_key)) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => '',
            'mess' => $nv_Lang->getGlobal('error_checkss')
        ]);
    }

    $post = [
        'title' => $nv_Request->get_title('title', 'post', ''),
        'blockid' => $nv_Request->get_title('block', 'post', ''),
        'description' => $nv_Request->get_title('description', 'post', ''),
        'url' => $nv_Request->get_title('url', 'post', '')
    ];

    if ($module_captcha == 'recaptcha') {
        // Xác định giá trị của captcha nhập vào nếu sử dụng reCaptcha
        $post['captcha'] = $nv_Request->get_title('g-recaptcha-response', 'post', '');
    } elseif ($module_captcha == 'turnstile') {
        // Xác định giá trị của captcha nhập vào nếu sử dụng Turnstile
        $post['captcha'] = $nv_Request->get_title('cf-turnstile-response', 'post', '');
    } elseif ($module_captcha == 'captcha') {
        // Xác định giá trị của captcha nhập vào nếu sử dụng captcha hình
        $post['captcha'] = $nv_Request->get_title('captcha', 'post', '');
    }

    if (!empty($post['url']) and !nv_is_url($post['url'], true)) {
        $post['url'] = '';
    }

    // Kiểm tra tính hợp lệ của captcha nhập vào, nếu không hợp lệ => thông báo lỗi
    if (isset($post['captcha']) and !nv_capcha_txt($post['captcha'], $module_captcha)) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => '',
            'mess' => ($module_captcha == 'recaptcha') ? $nv_Lang->getGlobal('securitycodeincorrect1') : (($module_captcha == 'turnstile') ? $nv_Lang->getGlobal('securitycodeincorrect2') : $nv_Lang->getGlobal('securitycodeincorrect'))
        ]);
    }

    if (empty($global_array_uplans[$post['blockid']]['uploadtype']) and !empty($global_array_uplans[$post['blockid']]['require_image'])) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => '',
            'mess' => $nv_Lang->getModule('admin_upload_blocked')
        ]);
    }

    if (empty($post['blockid'])) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'block',
            'mess' => $nv_Lang->getModule('plan_not_selected')
        ]);
    }

    if (!isset($global_array_uplans[$post['blockid']])) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'block',
            'mess' => $nv_Lang->getModule('plan_wrong_selected')
        ]);
    }

    if (empty($post['title'])) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'title',
            'mess' => $nv_Lang->getModule('title_empty')
        ]);
    }

    if (empty($global_array_uplans[$post['blockid']]['require_image']) and empty($post['url'])) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'url',
            'mess' => $nv_Lang->getModule('click_url_invalid')
        ]);
    }

    if (!empty($global_array_uplans[$post['blockid']]['require_image']) and !isset($_FILES['image'])) {
        nv_jsonOutput([
            'status' => 'error',
            'input' => 'image',
            'mess' => $nv_Lang->getModule('file_upload_empty')
        ]);
    }

    if (!empty($global_array_uplans[$post['blockid']]['require_image'])) {
        $upload = new NukeViet\Files\Upload(explode(',', $global_array_uplans[$post['blockid']]['uploadtype']), $global_config['forbid_extensions'], $global_config['forbid_mimes'], NV_UPLOAD_MAX_FILESIZE, NV_MAX_WIDTH, NV_MAX_HEIGHT);
        $upload->setLanguage(\NukeViet\Core\Language::$lang_global);
        $upload_info = $upload->save_file($_FILES['image'], NV_UPLOADS_REAL_DIR . '/' . NV_BANNER_DIR, false);

        if (is_file($_FILES['image']['tmp_name'])) {
            @unlink($_FILES['image']['tmp_name']);
        }

        if (!empty($upload_info['error'])) {
            nv_jsonOutput([
                'status' => 'error',
                'input' => 'image',
                'mess' => $upload_info['error']
            ]);
        }
    }

    if (!empty($global_array_uplans[$post['blockid']]['require_image'])) {
        $file_name = $upload_info['basename'];
        $file_ext = $upload_info['ext'];
        $file_mime = $upload_info['mime'];
        $width = $upload_info['img_info'][0];
        $height = $upload_info['img_info'][1];
    } else {
        $file_name = 'no_image';
        $file_ext = 'no_image';
        $file_mime = 'no_image';
        $width = $height = 0;
        $post['description'] = '';
    }

    // Xác định thời gian bắt đầu, kết thúc
    $begintime = NV_CURRENTTIME;
    $endtime = 0;
    if ($global_array_uplans[$post['blockid']]['exp_time'] > 0) {
        $endtime = $begintime + $global_array_uplans[$post['blockid']]['exp_time'];
    }

    $stmt = $db->prepare('INSERT INTO ' . NV_BANNERS_GLOBALTABLE . '_rows (
            title, pid, clid, file_name, file_ext, file_mime, width, height, file_alt, imageforswf, click_url, bannerhtml, add_time, publ_time, exp_time, hits_total, act, weight
        ) VALUES (
            :title, :pid, :clid, :file_name, :file_ext, :file_mime, :width, :height, :file_alt, :imageforswf, :click_url, :bannerhtml, :add_time, :publ_time, :exp_time, 0, 4, 0
        )');

    $stmt->bindValue(':title', $post['title'], PDO::PARAM_STR);
    $stmt->bindValue(':pid', $post['blockid'], PDO::PARAM_INT);
    $stmt->bindValue(':clid', $user_info['userid'], PDO::PARAM_INT);
    $stmt->bindValue(':file_name', $file_name, PDO::PARAM_STR);
    $stmt->bindValue(':file_ext', $file_ext, PDO::PARAM_STR);
    $stmt->bindValue(':file_mime', $file_mime, PDO::PARAM_STR);
    $stmt->bindValue(':width', $width, PDO::PARAM_INT);
    $stmt->bindValue(':height', $height, PDO::PARAM_INT);
    $stmt->bindValue(':file_alt', $post['description'], PDO::PARAM_STR);
    $stmt->bindValue(':imageforswf', '', PDO::PARAM_STR);
    $stmt->bindValue(':click_url', $post['url'], PDO::PARAM_STR);
    $stmt->bindValue(':bannerhtml', '', PDO::PARAM_STR);
    $stmt->bindValue(':add_time', NV_CURRENTTIME, PDO::PARAM_INT);
    $stmt->bindValue(':publ_time', $begintime, PDO::PARAM_INT);
    $stmt->bindValue(':exp_time', $endtime, PDO::PARAM_INT);
    $stmt->execute();

    $id = $db->lastInsertId();
    nv_jsonOutput([
        'status' => 'OK',
        'mess' => $nv_Lang->getModule('addads_success'),
        'redirect' => nv_url_rewrite(NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name, true)
    ]);
}

$contents = nv_banner_theme_addads($global_array_uplans, $page_url);
$page_title = $nv_Lang->getModule('client_addads');
$canonicalUrl = getCanonicalUrl($page_url);

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
