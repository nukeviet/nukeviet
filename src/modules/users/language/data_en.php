<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_ADMIN')) {
    exit('Stop!!!');
}

/*
 * Dữ liệu mặc định (tiếng Anh): Điều khoản sử dụng, Chính sách bảo mật và các mục đích xử lý dữ liệu
 * Bộ cài, admin khi cài module có dữ liệu mẫu hoặc khi thêm ngôn ngữ dữ liệu sẽ nạp file này sau khi đã tạo bảng
 * - Chạy sau action_mysql.php, lúc này bảng đã có cột {lang}_title, {lang}_content của ngôn ngữ $lang
 * - Site chưa có mục nào: tạo các mục, ghi nội dung trong file vào cột của ngôn ngữ $lang và phát hành phiên bản 1
 * - Site đã có mục (cài thêm ngôn ngữ): action_mysql.php đã chép bản dịch tiếng Anh, không có thì ngôn ngữ hiện tại.
 *   Nếu file đúng ngôn ngữ $lang thì ghi nội dung trong file đè lên bản chép đó ở các mục mặc định, mục đã sửa thì giữ nguyên
 * - code: terms, privacy là hai văn bản; mã khác là mục đích xử lý dữ liệu
 * - is_required: mục đích bắt buộc nằm trong ô đồng ý chung, mục đích không bắt buộc có ô riêng
 * - Biến có sẵn: $db, $db_config, $lang, $module_data
 */
$consent_data = [];
$consent_data[] = [
    'code' => 'terms',
    'title' => 'Terms of Use',
    'is_required' => 1,
    'content' => '<p style="text-align:center;"> <strong>Website usage terms and conditions – sample template</strong></p><p> Welcome to our website. The following terms and conditions of use, together with our privacy policy, govern [business name]’s relationship with you in relation to this website.<br /> The term ‘[business name]’ or ‘us’ or ‘we’ refers to the owner of the website whose registered office is [address]. Our company registration number is [company registration number and place of registration]. The term ‘you’ refers to the user or viewer of our website.<br /> The use of this website is subject to the following terms of use:<br /> • The content of the pages of this website is for your general information and use only. It is subject to change without notice.<br /> • Neither we nor any third parties provide any warranty or guarantee as to the accuracy, timeliness, performance, completeness or suitability of the information and materials found or offered on this website for any particular purpose. You acknowledge that such information and materials may contain inaccuracies or errors and we expressly exclude liability for any such inaccuracies or errors to the fullest extent permitted by law.<br /> • Your use of any information or materials on this website is entirely at your own risk, for which we shall not be liable. It shall be your own responsibility to ensure that any products, services or information available through this website meet your specific requirements.<br /> • This website contains material which is owned by or licensed to us. This material includes, but is not limited to, the design, layout, look, appearance and graphics. Reproduction is prohibited other than in accordance with the copyright notice, which forms part of these terms and conditions.<br /> • All trademarks reproduced in this website, which are not the property of, or licensed to the operator, are acknowledged on the website.<br /> • Unauthorised use of this website may give rise to a claim for damages and/or be a criminal offence.<br /> • fr0m time to time this website may also include links to other websites. These links are provided for your convenience to provide further information. They do not signify that we endorse the website(s). We have no responsibility for the content of the linked website(s).<br /> • You may not crea-te a link to this website fr0m another website or document without [business name]’s prior written consent.<br /> • If you register an account, you are responsible for keeping your password secret. You must not post content that is fraudulent, obscene, defamatory, threatening or otherwise unlawful. We may remove such content and suspend accounts that breach these terms.<br /> • Your use of this website and any dispute arising out of such use of the website is subject to the laws of England, Scotland and Wales.<br /> • These terms may change from time to time. Each change is published as a new version with its effective date. For significant changes, we will ask you to review and accept the terms again.</p>'
];
$consent_data[] = [
    'code' => 'privacy',
    'title' => 'Privacy Policy',
    'is_required' => 1,
    'content' => '<p>This policy explains how we collect, store, protect and share your personal data. The purposes for which your data is used are listed in the Appendix at the end of this policy.</p><h2><strong>Term no</strong><strong> 1: Collect information</strong></h2><strong>1.1. Collecting information automatically.</strong><br />Like the other modern websites, Websites will collect IP address and some information of the standard website like: browser, pages that you access to websites for process using services by desktop, laptop, computer and network devices, etc. It aims to analyze information for privacy and keeping safe mode the system.<br /><strong>1.2. Collecting your information through an account.</strong><br />All information of your account (creating a new account, contacting to us, and so on) will be stored in profile for caring customer services later.<br /><strong>1.3. Collecting information through setting up cookies.</strong><br />Like the other modern websites, when you access to websites, we (or monitoring tools; or the statistics of website activities that provided by partners ) will create some profiles that named Cookies on hard-disk or memory of your computer. One of some Cookies may be exist with the long time to become convenient process using. For example, saving your email in login page to avoid login again, ect.<br /><strong>1.4. Collecting and storing information in the last.</strong><h3>You can change the private information any time, however, we will save in all information that changed to prevent the erase traces of illegal activities.</h3><h2><br /><strong>Term no</strong><strong> 2: Storing and protecting information.</strong></h2>Almost collected information will be stored in us database system.<br />We protect personal information by using some tools as password, firewall, encryption, and with some other tools that is license for accessing and suitable for data management process. For example, you and staffs must be responsibility for information processing through identifying steps in private information.<h2><br /><strong>Term no 3: Receiving information from partners</strong></h2>When using payment and transactions tools via the internet, we can receive more information about you such as your username address, email, bank account number ... We check that information with our user database to confirm whether you are the customer of us or not in order to enable the implementation of the service is convenient for you.<br />The received information will be secured as the information that we collected directly from you.<h2><br /><strong>Term no 4: Sharing information with the third party</strong></h2>We will not share your personal information, financial information... for the 3rd party, unless we have your consent or when we are forced to comply with the law or in case of having the requests from government agencies having jurisdiction.<h2><br /><strong>Term no 5: Your rights</strong></h2>You have the right to:<ul><li>View and edit your personal information on the account settings page.</li><li>Request deletion of your personal data on the Personal data deletion page.</li><li>Withdraw your consent to optional purposes, request restriction of or object to processing, and request a copy of your data by <a href="/contact/">contacting</a> us.</li></ul><h2><br /><strong>Term no 6: Changing the privacy policy</strong></h2>This Privacy Policy may change from time to time. We will not reduce your rights under this Privacy Policy without your explicit consent. We will post any changes to this Privacy Policy on this website and if the changes are significant, we will provide a more prominent notice (including information email message about the change of the Privacy Policy for certain services). Each change is published as a new version with its effective date. For significant changes, we will ask you to review and accept the policy again.<br /><br />&nbsp;<div style="text-align: right;">Referenced from <a href="http://webnhanh.vn/vi/thiet-ke-web/detail/Chinh-sach-bao-mat-Quyen-rieng-tu-Privacy-Policy-2147/">webnhanh.vn</a><br />&nbsp;</div>'
];
$consent_data[] = [
    'code' => 'service',
    'title' => 'Providing and operating the service',
    'is_required' => 1,
    'content' => '<p>The data you provide when registering and using your account is used for:</p><ul><li>Creating and managing your account, supplying support services &amp; customer care.</li><li>Transaction payment and sending notifications during transactions.</li><li>Handling complaints, charges &amp; troubleshooting.</li><li>Stopping any risky, forbidden or illegal act and ensuring compliance with the Terms of Use.</li><li>Measuring, upgrading &amp; improving services, content and form of the website.</li></ul>'
];

// Site chưa có mục nào thì tạo các mục mặc định và phát hành phiên bản 1 cho cả site
if (!$db->query('SELECT COUNT(*) FROM ' . $db_config['prefix'] . '_' . $module_data . '_consent')->fetchColumn()) {
    $consent_weight = 0;
    foreach ($consent_data as $consent_item) {
        $consent_is_doc = ($consent_item['code'] == 'terms' or $consent_item['code'] == 'privacy');
        $consent_id = $db->insert_id('INSERT INTO ' . $db_config['prefix'] . '_' . $module_data . '_consent (
            code, is_required, weight, status, version_id, add_time, edit_time, ' . $lang . '_title, ' . $lang . '_content
        ) VALUES (
            :code, ' . (int) $consent_item['is_required'] . ', ' . ($consent_is_doc ? 0 : ++$consent_weight) . ', 1, 0, ' . NV_CURRENTTIME . ', ' . NV_CURRENTTIME . ', :title, :content
        )', 'id', [
            'code' => $consent_item['code'],
            'title' => $consent_item['title'],
            'content' => $consent_item['content']
        ]);
        $consent_version_id = $db->insert_id('INSERT INTO ' . $db_config['prefix'] . '_' . $module_data . '_consent_version (
            consent_id, code, version, version_name, is_required, publish_time, admin_id, ' . $lang . '_title, ' . $lang . '_content
        ) SELECT
            id, code, 1, \'v1.0\', is_required, ' . NV_CURRENTTIME . ', 0, ' . $lang . '_title, ' . $lang . '_content
        FROM ' . $db_config['prefix'] . '_' . $module_data . '_consent WHERE id = ' . (int) $consent_id, 'id');
        $db->query('UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent SET version_id = ' . (int) $consent_version_id . ' WHERE id = ' . (int) $consent_id);
    }
} elseif (basename(__FILE__) == 'data_' . $lang . '.php') {
    // Ngôn ngữ nguồn action_mysql.php đã chép sang, cách chọn giống action_mysql.php
    $consent_columns = $db->columns_array($db_config['prefix'] . '_' . $module_data . '_consent');
    unset($consent_columns[$lang . '_title']);
    $consent_source = isset($consent_columns['en_title']) ? 'en' : (isset($consent_columns[NV_LANG_DATA . '_title']) ? NV_LANG_DATA : substr((string) current(preg_grep('/^[a-z]{2}_title$/', array_keys($consent_columns))), 0, 2));

    // Chỉ ghi đè bản nháp và phiên bản đang áp dụng còn giống hệt bản chép từ ngôn ngữ nguồn
    if ($consent_source != '') {
        $sth_consent = $db->prepare('UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent SET
            ' . $lang . '_title = :title, ' . $lang . '_content = :content
        WHERE code = :code AND ' . $lang . '_title = ' . $consent_source . '_title AND ' . $lang . '_content = ' . $consent_source . '_content');
        $sth_version = $db->prepare('UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent_version v
            INNER JOIN ' . $db_config['prefix'] . '_' . $module_data . '_consent c ON c.version_id = v.id
        SET v.' . $lang . '_title = :title, v.' . $lang . '_content = :content
        WHERE c.code = :code AND v.' . $lang . '_title = v.' . $consent_source . '_title AND v.' . $lang . '_content = v.' . $consent_source . '_content');
        foreach ($consent_data as $consent_item) {
            foreach ([$sth_consent, $sth_version] as $sth) {
                $sth->bindValue(':title', $consent_item['title'], PDO::PARAM_STR);
                $sth->bindValue(':content', $consent_item['content'], PDO::PARAM_STR);
                $sth->bindValue(':code', $consent_item['code'], PDO::PARAM_STR);
                $sth->execute();
            }
        }
    }
}
