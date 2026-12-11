<?php
 
/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

use NukeViet\Api\DoApi;

// Khởi tạo bộ gọi
$apiurl = 'https://site.com/api.php';
$apikey = 'TAO_TRONG_ADMIN';
$apisecret = 'CUNG_TAO_TRONG_ADMIN';

// Phương thức xác thực trùng với API key: password_verify (mặc định), md5_verify, none
// Gọi một lần ở chỗ khởi tạo chung, áp dụng cho mọi đối tượng DoApi
DoApi::setDefaultAuthMethod('password_verify');

$api = new DoApi($apiurl, $apikey, $apisecret, false);

// Đối tượng nào dùng key có phương thức khác thì đặt riêng
// $api->setAuthMethod('md5_verify');

// Gọi module news, action GetList
$response = $api->setLang('vi')
                ->setModule('news')
                ->setAction('GetList')
                ->setData(['limit' => 5])
                ->execute();

if (empty($response)) {
    echo $api->getError();
} else {
    print_r($response);
}
