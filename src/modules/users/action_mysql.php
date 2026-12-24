<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_FILE_MODULES')) {
    exit('Stop!!!');
}

if (empty($install_lang['groups'])) {
    $install_lang = [];
    $lang_data = $lang;
    if (file_exists(NV_ROOTDIR . '/install/data_' . $lang . '.php')) {
        include NV_ROOTDIR . '/install/data_' . $lang . '.php';
    } elseif (file_exists(NV_ROOTDIR . '/install/data_en.php')) {
        include NV_ROOTDIR . '/install/data_en.php';
    }
}

$sql_drop_module = [];

global $op, $db, $global_config, $db_config, $nv_Lang;

$array_lang_module_setup = []; // Những ngôn ngữ mà module này đã cài đặt vào (Bao gồm cả ngôn ngữ đang thao tác)
$num_module_exists = 0; // Số ngôn ngữ đã cài (Bao gồm cả ngôn ngữ đang thao tác)
$set_lang_data = ''; // Ngôn ngữ mặc định sẽ copy các field lang qua

// Xác định các ngôn ngữ đã cài đặt
$_sql = 'SELECT * FROM ' . $db_config['prefix'] . '_setup_language WHERE setup=1';
$_result = $db->query($_sql);
$array_lang_setup = [];
while ($_row = $_result->fetch()) {
    $array_lang_setup[$_row['lang']] = $_row['lang'];
}
$_result->closeCursor();

// Xác định các ngôn ngữ đã cài module
foreach ($array_lang_setup as $_lang) {
    $stmt = $db->prepare('SELECT COUNT(*) FROM ' . $db_config['prefix'] . '_' . $_lang . '_modules WHERE module_data = :module_data');
    $stmt->bindValue(':module_data', $module_data, PDO::PARAM_STR);
    $stmt->execute();
    if ($stmt->fetchColumn() and $op != 'setup') {
        $array_lang_module_setup[$_lang] = $_lang;
    }
}

// Xác định ngôn ngữ mặc định sẽ copy các field lang qua
if ($lang != $global_config['site_lang'] and in_array($global_config['site_lang'], $array_lang_module_setup, true)) {
    $set_lang_data = $global_config['site_lang'];
} else {
    foreach ($array_lang_module_setup as $_lang) {
        if ($lang != $_lang) {
            $set_lang_data = $_lang;
            break;
        }
    }
}

// Tính toán số module đã cài (Bao gồm cả ngôn ngữ đang thao tác)
$num_module_exists = count($array_lang_module_setup);

// Xóa các langkey của trường dữ liệu khi xóa module ở ngôn ngữ đã cài (có từ 2 module đã cài trở lên)
if (in_array($lang, $array_lang_module_setup, true) and $num_module_exists > 1) {
    // Không xóa khi cài lại module users
    if ($module_data != 'users' or $op != 'recreate_mod') {
        if (empty($global_config['idsite'])) {
            $sql = 'SELECT fid, language FROM ' . $db_config['prefix'] . '_' . $module_data . '_field';
            $_result = $db->query($sql);
            while ($_row = $_result->fetch()) {
                $_row['language'] = unserialize($_row['language'], NV_UNSERIALIZE_SAFE);
                if (isset($_row['language'][$lang])) {
                    unset($_row['language'][$lang]);
                    $_row['language'] = empty($_row['language']) ? '' : serialize($_row['language']);
                    $sql_drop_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote($_row['language']) . ' WHERE fid=' . $_row['fid'];
                }
            }
            $_result->closeCursor();
        }
        $sql_drop_module[] = 'DELETE FROM ' . $db_config['prefix'] . '_' . $module_data . "_question WHERE lang='" . $lang . "'";
        $sql_drop_module[] = 'DELETE FROM ' . $db_config['prefix'] . '_' . $module_data . "_groups_detail WHERE lang='" . $lang . "'";

        // Chỉ xóa cột bản dịch đang soạn, giữ lại cột bản dịch đã phát hành và nhật ký đồng ý
        if (isset($db->columns_array($db_config['prefix'] . '_' . $module_data . '_consent')[$lang . '_title'])) {
            $sql_drop_module[] = 'ALTER TABLE ' . $db_config['prefix'] . '_' . $module_data . '_consent DROP ' . $lang . '_title, DROP ' . $lang . '_content';
        }
    }
} elseif ($op != 'setup' and $module_data != 'users') {
    // Xóa hết bảng dữ liệu nếu không phải module users
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data;
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_backupcodes';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_config';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_consent';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_consent_version';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_consent_log';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_field';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_groups';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_groups_detail';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_groups_users';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_info';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_oldpass';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_openid';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_passkey';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_question';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_reg';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_edit';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_login';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_deleted';
    $sql_drop_module[] = 'DROP TABLE IF EXISTS ' . $db_config['prefix'] . '_' . $module_data . '_login_attempts';
}

$sql_create_module = $sql_drop_module;

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . " (
    userid mediumint(8) unsigned NOT NULL AUTO_INCREMENT,
    group_id smallint(5) unsigned NOT NULL DEFAULT '0',
    username varchar(100) NOT NULL DEFAULT '',
    md5username char(32) NOT NULL DEFAULT '',
    password varchar(150) NOT NULL DEFAULT '',
    email varchar(100) NOT NULL DEFAULT '',
    first_name varchar(100) NOT NULL DEFAULT '',
    last_name varchar(100) NOT NULL DEFAULT '',
    gender char(1) DEFAULT '',
    photo varchar(255) DEFAULT '',
    birthday BIGINT NOT NULL DEFAULT '0',
    sig text,
    regdate int(11) NOT NULL DEFAULT '0',
    question varchar(255) NOT NULL,
    answer varchar(255) NOT NULL DEFAULT '',
    passlostkey varchar(50) DEFAULT '',
    view_mail tinyint(1) unsigned NOT NULL DEFAULT '0',
    remember tinyint(1) unsigned NOT NULL DEFAULT '0',
    in_groups varchar(255) DEFAULT '',
    active tinyint(1) unsigned NOT NULL DEFAULT '0',
    active2step tinyint(1) unsigned NOT NULL DEFAULT '0',
    secretkey varchar(20) DEFAULT '',
    pref_2fa tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Xác thực 2 bước ưu tiên: 0 chưa chọn để hệ thống tự xác định, 1 mã ứng dụng, 2 khóa truy cập',
    sec_keys smallint(4) unsigned NOT NULL DEFAULT '0' COMMENT 'Số khóa bảo mật hoặc passkey',
    checknum varchar(40) DEFAULT '',
    last_login int(11) unsigned NOT NULL DEFAULT '0',
    last_ip varchar(45) DEFAULT '',
    last_agent varchar(255) DEFAULT '',
    last_openid varchar(255) DEFAULT '',
    last_passkey varchar(100) NOT NULL DEFAULT '' COMMENT 'Nickname của passkey cuối cùng',
    last_update int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời điểm cập nhật thông tin lần cuối',
    idsite int(11) NOT NULL DEFAULT '0',
    safemode tinyint(1) unsigned NOT NULL DEFAULT '0',
    safekey varchar(40) DEFAULT '',
    pass_creation_time INT(11) NOT NULL DEFAULT '0',
    pass_reset_request TINYINT(1) UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Yêu cầu thay đổi mật khẩu: 0: không; 1: Bắt buộc; 2: Khuyến khích',
    email_creation_time INT(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Thời gian cập nhật email',
    email_reset_request TINYINT(1) UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Yêu cầu thay đổi email: 0: không; 1: Bắt buộc; 2: Khuyến khích',
    email_verification_time INT(11) NOT NULL DEFAULT '-1' COMMENT '-3: Tài khoản sys, -2: Admin kích hoạt, -1 không cần kích hoạt, 0: Chưa xác minh, > 0 thời gian xác minh',
    active_obj varchar(50) NOT NULL DEFAULT 'SYSTEM' COMMENT 'SYSTEM, EMAIL, OAUTH:xxxx, quản trị kích hoạt thì lưu userid',
    language char(2) NOT NULL DEFAULT '' COMMENT 'Ngôn ngữ giao diện',
    delete_at int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời điểm xóa tài khoản đã lên lịch',
    PRIMARY KEY (userid),
    UNIQUE KEY username (username),
    UNIQUE KEY md5username (md5username),
    UNIQUE KEY email (email),
    KEY idsite (idsite)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_config (
    config varchar(100) NOT NULL,
    content text,
    edit_time int(11) unsigned NOT NULL DEFAULT '0',
    PRIMARY KEY (config)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_question (
    qid smallint(5) unsigned NOT NULL AUTO_INCREMENT,
    title varchar(240) NOT NULL DEFAULT '',
    lang char(2) NOT NULL DEFAULT '',
    weight mediumint(8) unsigned NOT NULL DEFAULT '0',
    add_time int(11) unsigned NOT NULL DEFAULT '0',
    edit_time int(11) unsigned NOT NULL DEFAULT '0',
    PRIMARY KEY (qid),
    UNIQUE KEY title (title,lang)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_backupcodes (
    userid mediumint(8) unsigned NOT NULL,
    code varchar(64) NOT NULL,
    is_used tinyint(1) unsigned NOT NULL DEFAULT '0',
    time_used int(11) unsigned NOT NULL DEFAULT '0',
    time_creat int(11) unsigned NOT NULL DEFAULT '0',
    UNIQUE KEY userid (userid, code)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_groups (
    group_id smallint(5) unsigned NOT NULL AUTO_INCREMENT,
    alias varchar(240) NOT NULL,
    email varchar(100) DEFAULT '',
    group_type tinyint(4) unsigned NOT NULL DEFAULT '0' COMMENT '0:Sys, 1:approval, 2:public',
    group_color varchar(10) NOT NULL,
    group_avatar varchar(255) NOT NULL,
    require_2step_admin tinyint(1) unsigned NOT NULL DEFAULT '0',
    require_2step_site tinyint(1) unsigned NOT NULL DEFAULT '0',
    is_default tinyint(1) unsigned NOT NULL DEFAULT '0',
    add_time int(11) NOT NULL,
    exp_time int(11) NOT NULL,
    weight int(11) unsigned NOT NULL DEFAULT '0',
    act tinyint(1) unsigned NOT NULL,
    idsite int(11) unsigned NOT NULL DEFAULT '0',
    numbers mediumint(9) unsigned NOT NULL DEFAULT '0',
    siteus tinyint(4) unsigned NOT NULL DEFAULT '0',
    config varchar(250) DEFAULT '',
    PRIMARY KEY (group_id),
    UNIQUE KEY kalias (alias,idsite),
    KEY exp_time (exp_time)
) ENGINE=InnoDB AUTO_INCREMENT=10";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_groups_detail (
    group_id SMALLINT(5) unsigned NOT NULL DEFAULT '0',
    lang CHAR(2) NOT NULL DEFAULT '',
    title VARCHAR(240) NOT NULL,
    description VARCHAR(240) NOT NULL DEFAULT '',
    content TEXT,
    UNIQUE KEY group_id_lang (lang,group_id)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_groups_users (
    group_id smallint(5) unsigned NOT NULL DEFAULT '0',
    userid mediumint(8) unsigned NOT NULL DEFAULT '0',
    is_leader tinyint(1) unsigned NOT NULL DEFAULT '0',
    approved tinyint(1) unsigned NOT NULL DEFAULT '0',
    data text NOT NULL,
    time_requested int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời gian yêu cầu tham gia',
    time_approved int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời gian duyệt yêu cầu tham gia',
    PRIMARY KEY (group_id,userid)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_oldpass (
    userid mediumint(8) unsigned NOT NULL DEFAULT '0',
    password varchar(150) NOT NULL DEFAULT '',
    pass_creation_time INT(11) NOT NULL DEFAULT '0',
    UNIQUE KEY pass_creation_time (userid, pass_creation_time)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_reg (
    userid mediumint(8) unsigned NOT NULL AUTO_INCREMENT,
    username varchar(100) NOT NULL DEFAULT '',
    md5username char(32) NOT NULL DEFAULT '',
    password varchar(150) NOT NULL DEFAULT '',
    email varchar(100) NOT NULL DEFAULT '',
    first_name varchar(255) NOT NULL DEFAULT '',
    last_name varchar(255) NOT NULL DEFAULT '',
    gender CHAR(1) NOT NULL DEFAULT '',
    birthday INT(11) NOT NULL,
    sig TEXT NULL DEFAULT NULL,
    regdate int(11) unsigned NOT NULL DEFAULT '0',
    question varchar(255) NOT NULL,
    answer varchar(255) NOT NULL DEFAULT '',
    checknum varchar(50) NOT NULL DEFAULT '',
    users_info text,
    openid_info text,
    consent_info text NULL DEFAULT NULL COMMENT 'Các phiên bản đã đồng ý khi đăng ký, ghi vào nhật ký đồng ý khi kích hoạt',
    idsite mediumint(8) unsigned NOT NULL DEFAULT '0',
    lostactivelink int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời điểm gửi email kích hoạt lại tài khoản lần trước',
    PRIMARY KEY (userid),
    UNIQUE KEY login (username),
    UNIQUE KEY md5username (md5username),
    UNIQUE KEY email (email)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_openid (
    userid mediumint(8) unsigned NOT NULL DEFAULT '0',
    openid char(50) NOT NULL DEFAULT '',
    opid char(50) NOT NULL DEFAULT '',
    id char(50) NOT NULL DEFAULT '',
    email varchar(100) NOT NULL DEFAULT '',
    UNIQUE KEY opid (openid, opid),
    KEY userid (userid),
    KEY email (email)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_passkey (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    userid mediumint(8) unsigned NOT NULL DEFAULT '0',
    keyid varchar(180) NOT NULL DEFAULT '' COMMENT 'Key ID',
    publickey text NOT NULL COMMENT 'Public key',
    userhandle varchar(100) NOT NULL DEFAULT '' COMMENT 'User handle',
    counter int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Bộ đếm phát hiện thiết bị fake',
    aaguid varchar(50) NOT NULL DEFAULT '' COMMENT 'GUID thiết bị',
    type varchar(50) NOT NULL DEFAULT '' COMMENT 'Loại, thường chỉ là public-key',
    created_at int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Tạo',
    last_used_at int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Lần cuối sử dụng',
    clid varchar(32) NOT NULL DEFAULT '' COMMENT 'ID trình duyệt tạo ra nó',
    enable_login tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Cho phép đăng nhập hay không',
    nickname varchar(100) NOT NULL DEFAULT '' COMMENT 'Đặt tên gợi nhớ',
    PRIMARY KEY (id),
    UNIQUE KEY uid (userid, keyid),
    UNIQUE KEY ukeyid (userhandle(40), keyid(151)),
    KEY userhandle (userhandle)
) ENGINE=InnoDB COMMENT 'Passkey của thành viên để đăng nhập/xác thực 2 bước'";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_field (
    fid mediumint(8) NOT NULL AUTO_INCREMENT,
    field varchar(25) NOT NULL,
    weight int(10) unsigned NOT NULL DEFAULT '1',
    field_type enum('number','date','textbox','textarea','editor','select','radio','checkbox','multiselect', 'file') NOT NULL DEFAULT 'textbox',
    field_choices text NOT NULL,
    sql_choices text NOT NULL,
    match_type enum('none','alphanumeric','unicodename','email','url','regex','callback') NOT NULL DEFAULT 'none',
    match_regex varchar(250) NOT NULL DEFAULT '',
    func_callback varchar(75) NOT NULL DEFAULT '',
    min_length int(11) NOT NULL DEFAULT '0',
    max_length bigint(20) unsigned NOT NULL DEFAULT '0',
    limited_values TEXT NULL DEFAULT NULL,
    for_admin TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    required tinyint(3) unsigned NOT NULL DEFAULT '0',
    show_register tinyint(3) unsigned NOT NULL DEFAULT '0',
    user_editable tinyint(3) unsigned NOT NULL DEFAULT '0',
    show_profile tinyint(4) NOT NULL DEFAULT '1',
    class varchar(50) NOT NULL,
    language text NOT NULL,
    default_value varchar(255) NOT NULL DEFAULT '',
    is_system TINYINT(1) UNSIGNED NOT NULL DEFAULT '0',
    PRIMARY KEY (fid),
    UNIQUE KEY field (field)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_info (
    userid mediumint(8) unsigned NOT NULL,
    inform CHAR(30) NOT NULL DEFAULT '',
    deletion_checkcode varchar(25) NOT NULL DEFAULT '' COMMENT 'Mã xác nhận yêu cầu xóa dữ liệu cá nhân',
    PRIMARY KEY (userid)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_edit (
    userid mediumint(8) unsigned NOT NULL,
    lastedit int(11) unsigned NOT NULL DEFAULT '0',
    info_basic text NOT NULL,
    info_custom text NOT NULL,
    PRIMARY KEY (userid)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_login (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    userid mediumint(8) unsigned NOT NULL,
    clid char(32) NOT NULL,
    logtime int(11) unsigned NOT NULL,
    mode tinyint(1) unsigned NOT NULL DEFAULT '0',
    agent varchar(255) NOT NULL,
    ip char(50) NOT NULL,
    mode_extra varchar(255) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY userid (userid, clid)
) ENGINE=InnoDB";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_deleted (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    userid mediumint(8) unsigned NOT NULL,
    request_source varchar(50) NOT NULL DEFAULT '' COMMENT 'Nguồn yêu cầu ví dụ facebook, rỗng là thành viên tự yêu cầu',
    request_time int(11) unsigned NOT NULL COMMENT 'Thời điểm nhận yêu cầu',
    uniqid varchar(25) NOT NULL DEFAULT '' COMMENT 'Mã phục vụ xử lý',
    md5username varchar(32) NOT NULL DEFAULT '' COMMENT 'MD5 của username tại thời điểm xóa nếu xóa cả tài khoản',
    md5email varchar(32) NOT NULL DEFAULT '' COMMENT 'MD5 của email tại thời điểm xóa nếu xóa cả tài khoản',
    opid char(50) NOT NULL DEFAULT '' COMMENT 'ID bên nguồn yêu cầu',
    confirmation_code varchar(36) NOT NULL DEFAULT '' COMMENT 'Mã xác nhận yêu cầu xóa dữ liệu cá nhân, UUIDv4 application tự sinh',
    issued_at int(11) unsigned NOT NULL COMMENT 'Thời điểm yêu cầu bên nguồn',
    status int(11) NOT NULL DEFAULT '0' COMMENT 'Trạng thái xử lý: 0: Chưa xử lý, 1: Đang xử lý, -time: lỗi, +time: thời gian hoàn thành',
    PRIMARY KEY (id),
    KEY idx_userid_request_source (userid, request_source),
    KEY request_time (request_time),
    KEY uniqid (uniqid),
    KEY md5username (md5username)
) ENGINE=InnoDB COMMENT 'Lưu trữ thông tin thành viên đã yêu cầu xóa dữ liệu cá nhân'";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_login_attempts (
    keyname varchar(64) NOT NULL COMMENT 'Khóa đếm: u + userid hoặc n + md5 tên đăng nhập không tồn tại',
    count smallint(5) unsigned NOT NULL DEFAULT '0' COMMENT 'Số lần đăng nhập sai',
    starttime int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời điểm bắt đầu cửa sổ đếm',
    lasttime int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời điểm sai gần nhất',
    PRIMARY KEY (keyname),
    KEY lasttime (lasttime)
) ENGINE=InnoDB COMMENT 'Đếm số lần đăng nhập sai theo tài khoản, độc lập với IP'";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_consent (
    id smallint(5) unsigned NOT NULL AUTO_INCREMENT,
    code varchar(50) NOT NULL DEFAULT '' COMMENT 'terms, privacy là hai văn bản; mã khác là mục đích xử lý dữ liệu',
    is_required tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT 'Mục đích bắt buộc nằm trong ô đồng ý chung',
    weight smallint(5) unsigned NOT NULL DEFAULT '0',
    status tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '0: ẩn, 1: hiển thị',
    version_id int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'ID phiên bản hiện hành, 0 là chưa phát hành',
    add_time int(11) unsigned NOT NULL DEFAULT '0',
    edit_time int(11) unsigned NOT NULL DEFAULT '0',
    PRIMARY KEY (id),
    UNIQUE KEY code (code)
) ENGINE=InnoDB COMMENT 'Các mục xin đồng ý'";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_consent_version (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    consent_id smallint(5) unsigned NOT NULL DEFAULT '0',
    code varchar(50) NOT NULL DEFAULT '',
    version smallint(5) unsigned NOT NULL DEFAULT '0' COMMENT 'Số thứ tự phiên bản trong từng mục',
    version_name varchar(30) NOT NULL DEFAULT '' COMMENT 'Tên phiên bản do admin nhập, ví dụ v1.0',
    is_required tinyint(1) unsigned NOT NULL DEFAULT '0',
    publish_time int(11) unsigned NOT NULL DEFAULT '0',
    admin_id mediumint(8) unsigned NOT NULL DEFAULT '0',
    PRIMARY KEY (id),
    UNIQUE KEY consent_version (consent_id, version),
    UNIQUE KEY version_name (consent_id, version_name),
    KEY code (code)
) ENGINE=InnoDB COMMENT 'Phiên bản đã phát hành của các mục xin đồng ý'";

$sql_create_module[] = 'CREATE TABLE IF NOT EXISTS ' . $db_config['prefix'] . '_' . $module_data . "_consent_log (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    userid mediumint(8) unsigned NOT NULL DEFAULT '0',
    version_id int(11) unsigned NOT NULL DEFAULT '0',
    lang char(2) NOT NULL DEFAULT '' COMMENT 'Ngôn ngữ của bản dịch người dùng đã đọc',
    action tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '1: đồng ý, 0: rút lại',
    source varchar(50) NOT NULL DEFAULT '' COMMENT 'Nơi ghi nhận, ví dụ register',
    ip varchar(45) NOT NULL DEFAULT '',
    add_time int(11) unsigned NOT NULL DEFAULT '0' COMMENT 'Thời điểm người dùng thao tác',
    PRIMARY KEY (id),
    KEY userid (userid),
    KEY version_id (version_id)
) ENGINE=InnoDB COMMENT 'Nhật ký đồng ý của người dùng'";

/*
 * Cặp cột tiêu đề, nội dung theo ngôn ngữ $lang của các mục đồng ý và các phiên bản đã phát hành
 * Ngôn ngữ mới chép nội dung từ cột tiếng Anh nếu có, không thì từ ngôn ngữ hiện tại. Cài lại module ở ngôn ngữ đã có cột thì giữ nguyên
 * Bảng phiên bản giữ cột khi gỡ ngôn ngữ, cài lại ngôn ngữ đó chỉ chép vào các phiên bản còn trống bản dịch
 */
try {
    $_consent_columns = $db->columns_array($db_config['prefix'] . '_' . $module_data . '_consent');
} catch (Throwable $e) {
    $_consent_columns = [];
}
try {
    $_version_columns = $db->columns_array($db_config['prefix'] . '_' . $module_data . '_consent_version');
} catch (Throwable $e) {
    $_version_columns = [];
}
$_source_lang = isset($_consent_columns['en_title']) ? 'en' : (isset($_consent_columns[NV_LANG_DATA . '_title']) ? NV_LANG_DATA : substr((string) current(preg_grep('/^[a-z]{2}_title$/', array_keys($_consent_columns))), 0, 2));
if (!isset($_consent_columns[$lang . '_title'])) {
    $sql_create_module[] = 'ALTER TABLE ' . $db_config['prefix'] . '_' . $module_data . '_consent ADD ' . $lang . "_title varchar(250) NOT NULL DEFAULT '', ADD " . $lang . '_content mediumtext NULL DEFAULT NULL';
    if ($_source_lang != '' and $_source_lang != $lang) {
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent SET ' . $lang . '_title = ' . $_source_lang . '_title, ' . $lang . '_content = ' . $_source_lang . '_content';
    }
    if (!isset($_version_columns[$lang . '_title'])) {
        $sql_create_module[] = 'ALTER TABLE ' . $db_config['prefix'] . '_' . $module_data . '_consent_version ADD ' . $lang . "_title varchar(250) NOT NULL DEFAULT '', ADD " . $lang . '_content mediumtext NULL DEFAULT NULL';
    }
    if ($_source_lang != '' and $_source_lang != $lang and isset($_version_columns[$_source_lang . '_title'])) {
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_consent_version SET ' . $lang . '_title = ' . $_source_lang . '_title, ' . $lang . '_content = ' . $_source_lang . '_content WHERE ' . $lang . "_title = ''";
    }
}

$sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_config (config, content, edit_time) VALUES
('access_admin', 'a:8:{s:15:\"access_viewlist\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}s:12:\"access_addus\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}s:14:\"access_waiting\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}s:17:\"access_editcensor\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}s:13:\"access_editus\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}s:12:\"access_delus\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}s:13:\"access_passus\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}s:13:\"access_groups\";a:3:{i:1;b:1;i:2;b:1;i:3;b:1;}}', " . NV_CURRENTTIME . "),
('password_simple', '000000|1234|2000|12345|111111|123123|123456|11223344|654321|696969|1234567|12345678|87654321|123456789|23456789|1234567890|66666666|68686868|66668888|88888888|99999999|999999999|1234569|12345679|aaaaaa|abc123|abc123@|abc@123|admin123|admin123@|admin@123|nuke123|nuke123@|nuke@123|adobe1|adobe123|azerty|baseball|dragon|football|harley|iloveyou|jennifer|jordan|letmein|macromedia|master|michael|monkey|mustang|password|photoshop|pussy|qwerty|shadow|superman|hoilamgi|khongbiet|khongco|khongcopass', " . NV_CURRENTTIME . "),
('deny_email', 'yoursite.com|mysite.com|localhost|xxx', " . NV_CURRENTTIME . "),
('deny_name', 'anonimo|anonymous|god|linux|nobody|operator|root', " . NV_CURRENTTIME . "),
('avatar_width', 80, " . NV_CURRENTTIME . "),
('avatar_height', 80, " . NV_CURRENTTIME . "),
('active_group_newusers', '0', " . NV_CURRENTTIME . "),
('active_editinfo_censor', '0', " . NV_CURRENTTIME . "),
('active_user_logs', '1', " . NV_CURRENTTIME . "),
('min_old_user', '16', " . NV_CURRENTTIME . "),
('hold_deleted_username', '365', " . NV_CURRENTTIME . "),
('register_active_time', '86400', " . NV_CURRENTTIME . "),
('auto_assign_oauthuser', '0', " . NV_CURRENTTIME . "),
('admin_email', '0', " . NV_CURRENTTIME . ")";

$sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_field (field, weight, field_type, field_choices, sql_choices, match_type, match_regex, func_callback, min_length, max_length, limited_values, required, show_register, user_editable, show_profile, class, language, default_value, is_system) VALUES
('first_name', 1, 'textbox', '', '', 'none', '', '', 0, 100, '', 1, 1, 1, 1, 'input', '', '', 1),
('last_name', 2, 'textbox', '', '', 'none', '', '', 0, 100, '', 0, 1, 1, 1, 'input', '', '', 1),
('gender', 3, 'select', 'a:3:{s:1:\"N\";s:0:\"\";s:1:\"M\";s:0:\"\";s:1:\"F\";s:0:\"\";}', '', 'none', '', '', 0, 1, '', 0, 1, 1, 1, 'input', '', '2', 1),
('birthday', 4, 'date', 'a:1:{s:12:\"current_date\";i:0;}', '', 'none', '', '', 0, 0, '', 1, 1, 1, 1, 'input', '', '0', 1),
('sig', 5, 'textarea', '', '', 'none', '', '', 0, 1000, '', 0, 1, 1, 1, 'input', '', '', 1),
('question', 6, 'textbox', '', '', 'none', '', '', 3, 255, '', 1, 1, 1, 1, 'input', '', '', 1),
('answer', 7, 'textbox', '', '', 'none', '', '', 3, 255, '', 1, 1, 1, 1, 'input', '', '', 1)";

$a = 0;
if ($module_data == 'users') {
    $sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_groups (group_id, alias, email, group_type, group_color, group_avatar, is_default, add_time, exp_time, weight, act, idsite, numbers, siteus, config) VALUES
    (1, 'Super-Admin', '', 0, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 1, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
    (2, 'General-Admin', '', 0, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
    (3, 'Module-Admin', '', 0, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
    (4, 'Users', '', 0, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 1, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
    (7, 'New-Users', '', 0, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
    (5, 'Guest', '', 0, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
    (6, 'All', '', 0, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}')";
}

$sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_groups (group_id, alias, email, group_type, group_color, group_avatar, is_default, add_time, exp_time, weight, act, idsite, numbers, siteus, config) VALUES
(10, 'NukeViet-Fans', '', 2, '', '', 1, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
(11, 'NukeViet-Admins', '', 2, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}'),
(12, 'NukeViet-Programmers', '', 1, '', '', 0, " . NV_CURRENTTIME . ', 0, ' . ++$a . ", 1, 0, 0, 0, 'a:7:{s:17:\"access_groups_add\";i:1;s:17:\"access_groups_del\";i:1;s:12:\"access_addus\";i:0;s:14:\"access_waiting\";i:0;s:13:\"access_editus\";i:0;s:12:\"access_delus\";i:0;s:13:\"access_passus\";i:0;}')";

$sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_groups_detail (group_id, lang, title, description, content) VALUES
(1, '" . $lang . "', 'Super Admin', '', ''),
(2, '" . $lang . "', 'General Admin', '', ''),
(3, '" . $lang . "', 'Module Admin', '', ''),
(4, '" . $lang . "', 'Users', '', ''),
(7, '" . $lang . "', 'New Users', '', ''),
(5, '" . $lang . "', 'Guest', '', ''),
(6, '" . $lang . "', 'All', '', ''),
(10, '" . $lang . "', '" . $install_lang['groups']['NukeViet-Fans'] . "', '" . $install_lang['groups']['NukeViet-Fans-desc'] . "', ''),
(11, '" . $lang . "', '" . $install_lang['groups']['NukeViet-Admins'] . "', '" . $install_lang['groups']['NukeViet-Admins-desc'] . "', ''),
(12, '" . $lang . "', '" . $install_lang['groups']['NukeViet-Programmers'] . "', '" . $install_lang['groups']['NukeViet-Programmers-desc'] . "', '')";

if ($lang == 'vi') {
    $sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_question (title, lang, weight, add_time, edit_time) VALUES
    ('Bạn thích môn thể thao nào nhất', '" . $lang . "', 1, 1274840238, 1274840238),
    ('Món ăn mà bạn yêu thích', '" . $lang . "', 2, 1274840250, 1274840250),
    ('Thần tượng điện ảnh của bạn', '" . $lang . "', 3, 1274840257, 1274840257),
    ('Bạn thích nhạc sỹ nào nhất', '" . $lang . "', 4, 1274840264, 1274840264),
    ('Quê ngoại của bạn ở đâu', '" . $lang . "', 5, 1274840270, 1274840270),
    ('Tên cuốn sách &quot;gối đầu giường&quot;', '" . $lang . "', 6, 1274840278, 1274840278),
    ('Ngày lễ mà bạn luôn mong đợi', '" . $lang . "', 7, 1274840285, 1274840285)";

} elseif ($lang == 'fr') {
    $sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_question (title, lang, weight, add_time, edit_time) VALUES
    ('Votre lieu de naissance?', '" . $lang . "', 1, 1274841115, 1274841115),
    ('Votre anniversaire?', '" . $lang . "', 2, 1274841123, 1274841123),
    ('Votre livre préféré?', '" . $lang . "', 3, 1274841131, 1274841131),
    ('Votre prof préféré?', '" . $lang . "', 4, 1274841142, 1274841142),
    ('Votre chaine télé préférée?', '" . $lang . "', 5, 1274841150, 1274841150)";

} else {
    $sql_create_module[] = 'INSERT IGNORE INTO ' . $db_config['prefix'] . '_' . $module_data . "_question (title, lang, weight, add_time, edit_time) VALUES
    ('What is the first name of your favorite uncle?', '" . $lang . "', 1, 1274841115, 1274841115),
    ('whe-re did you meet your spouse', '" . $lang . "', 2, 1274841123, 1274841123),
    ('What is your oldest cousin&#039;s name?', '" . $lang . "', 3, 1274841131, 1274841131),
    ('What is your youngest child&#039;s username?', '" . $lang . "', 4, 1274841142, 1274841142),
    ('What is your oldest child&#039;s username?', '" . $lang . "', 5, 1274841150, 1274841150),
    ('What is the first name of your oldest niece?', '" . $lang . "', 6, 1274841158, 1274841158),
    ('What is the first name of your oldest nephew?', '" . $lang . "', 7, 1274841167, 1274841167),
    ('What is the first name of your favorite aunt?', '" . $lang . "', 8, 1274841175, 1274841175),
    ('whe-re did you spend your honeymoon?', '" . $lang . "', 9, 1274841183, 1274841183)";

}

// Cài lại module users thì không thao tác gì tới CSDL
if ($module_data != 'users' or $op != 'recreate_mod') {
    $nv_Lang->loadFile(NV_ROOTDIR . '/modules/' . $module_file . '/language/' . $lang . '.php', true);

    // Build lại lang bảng field
    try {
        $sql = 'SELECT fid, field, language, is_system FROM ' . $db_config['prefix'] . '_' . $module_data . '_field';
        $_result = $db->query($sql);
        while ($_row = $_result->fetch()) {
            $_row['language'] = unserialize($_row['language'], NV_UNSERIALIZE_SAFE);
            if (!isset($_row['language'][$lang])) {
                if (!empty($_row['is_system'])) {
                    $_row['language'][$lang] = [
                        0 => $nv_Lang->getModule($_row['field']),
                        1 => ''
                    ];
                } elseif (isset($_row['language'][$set_lang_data])) {
                    $_row['language'][$lang] = [
                        0 => ucfirst(nv_EncString($_row['language'][$set_lang_data][0])),
                        1 => ucfirst(nv_EncString($_row['language'][$set_lang_data][1]))
                    ];
                } else {
                    $_copy_lang = current($_row['language']);
                    $_row['language'][$lang] = [
                        0 => ucfirst(nv_EncString($_copy_lang[0])),
                        1 => ucfirst(nv_EncString($_copy_lang[1]))
                    ];
                }
                $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize($_row['language'])) . ' WHERE fid=' . $_row['fid'];
            }
        }
        $_result->closeCursor();
    } catch (Throwable $e) {
        // trigger_error($e);
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize([$lang => [0 => $nv_Lang->getModule('first_name'), 1 => '']])) . " WHERE field='first_name'";
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize([$lang => [0 => $nv_Lang->getModule('last_name'), 1 => '']])) . " WHERE field='last_name'";
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize([$lang => [0 => $nv_Lang->getModule('gender'), 1 => '']])) . " WHERE field='gender'";
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize([$lang => [0 => $nv_Lang->getModule('question'), 1 => '']])) . " WHERE field='question'";
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize([$lang => [0 => $nv_Lang->getModule('answer'), 1 => '']])) . " WHERE field='answer'";
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize([$lang => [0 => $nv_Lang->getModule('birthday'), 1 => '']])) . " WHERE field='birthday'";
        $sql_create_module[] = 'UPDATE ' . $db_config['prefix'] . '_' . $module_data . '_field SET language=' . $db->quote(serialize([$lang => [0 => $nv_Lang->getModule('sig'), 1 => '']])) . " WHERE field='sig'";
    }

    $nv_Lang->changeLang();
}
