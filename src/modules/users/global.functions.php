<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_MAINFILE')) {
    exit('Stop!!!');
}

define('NV_2STEP_VERIFICATION_MODULE', 'two-step-verification');

$global_array_genders = [
    'M' => [
        'key' => 'M',
        'title' => $nv_Lang->getModule('male'),
        'selected' => ''
    ],
    'F' => [
        'key' => 'F',
        'title' => $nv_Lang->getModule('female'),
        'selected' => ''
    ],
    'N' => [
        'key' => 'N',
        'title' => $nv_Lang->getModule('na'),
        'selected' => ''
    ]
];

/**
 * nv_get_users_field_config()
 *
 * @return array
 */
function nv_get_users_field_config()
{
    global $db, $global_config;

    $array_field_config = [];
    $result_field = $db->query('SELECT * FROM ' . NV_MOD_TABLE . '_field ORDER BY weight ASC');
    while ($row_field = $result_field->fetch()) {
        $language = unserialize($row_field['language'], NV_UNSERIALIZE_SAFE);
        $row_field['title'] = isset($language[NV_LANG_DATA]) ? $language[NV_LANG_DATA][0] : $row_field['field'];
        $row_field['description'] = (isset($language[NV_LANG_DATA])) ? nv_htmlspecialchars($language[NV_LANG_DATA][1]) : '';
        if (!empty($row_field['field_choices'])) {
            $row_field['field_choices'] = unserialize($row_field['field_choices'], NV_UNSERIALIZE_SAFE);
        } elseif (!empty($row_field['sql_choices'])) {
            $row_field['sql_choices'] = explode('|', $row_field['sql_choices']);
            foreach ($row_field['sql_choices'] as $key => $val) {
                if ($key >= 0 and $key <= 3 and !preg_match($global_config['check_module_data'], $val)) {
                    $row_field['sql_choices'] = [];
                    break;
                } elseif ($key == 4 and !preg_match($global_config['check_module_data'], $val)) {
                    $row_field['sql_choices'][$key] = '';
                } elseif ($key == 5 and !in_array($val, ['ASC', 'DESC'], true)) {
                    $row_field['sql_choices'][$key] = '';
                }
            }
            $row_field['field_choices'] = [];
            if (!empty($row_field['sql_choices'])) {
                $query = 'SELECT ' . $row_field['sql_choices'][2] . ', ' . $row_field['sql_choices'][3] . ' FROM ' . $row_field['sql_choices'][1];
                if (!empty($row_field['sql_choices'][4]) and !empty($row_field['sql_choices'][5])) {
                    $query .= ' ORDER BY ' . $row_field['sql_choices'][4] . ' ' . $row_field['sql_choices'][5];
                }
                $sth = $db->query($query);
                while ($row = $sth->fetch(PDO::FETCH_NUM)) {
                    $row_field['field_choices'][$row[0]] = $row[1];
                }
                $sth->closeCursor();
            }
        }
        $row_field['system'] = $row_field['is_system'];
        $array_field_config[$row_field['field']] = $row_field;
    }
    $result_field->closeCursor();

    return $array_field_config;
}

/**
 * oldPassSave()
 *
 * @param mixed $userid
 * @param mixed $oldpass
 * @param mixed $oldpass_creation_time
 */
function oldPassSave($userid, $oldpass, $oldpass_creation_time)
{
    global $db, $global_config;

    empty($global_config['oldpass_num']) && $global_config['oldpass_num'] = 5;
    $userid = (int) $userid;
    $oldpass_creation_time = (int) $oldpass_creation_time;

    try {
        $db->query('INSERT INTO ' . NV_MOD_TABLE . '_oldpass VALUES (' . $userid . ', ' . $db->quote($oldpass) . ', ' . $oldpass_creation_time . ') ON DUPLICATE KEY UPDATE password=VALUES(password)');

        $mtime = $db->query('SELECT pass_creation_time FROM ' . NV_MOD_TABLE . '_oldpass WHERE userid=' . $userid . ' ORDER BY pass_creation_time DESC LIMIT ' . $global_config['oldpass_num'] . ', 1')->fetchColumn();
        if ($mtime !== false) {
            $mtime = (int) $mtime;
            $db->query('DELETE FROM ' . NV_MOD_TABLE . '_oldpass WHERE userid=' . $userid . ' AND pass_creation_time <= ' . $mtime);
        }
    } catch (Throwable $e) {
        trigger_error($e);
    }
}

/**
 * passCmp()
 *
 * @param mixed $newpass
 * @param mixed $currentpass
 * @param mixed $userid
 * @return bool
 */
function passCmp($newpass, $currentpass, $userid)
{
    global $crypt, $db;

    if (!empty($currentpass) and $crypt->validate_password($newpass, $currentpass)) {
        return false;
    }

    $sql = 'SELECT * FROM ' . NV_MOD_TABLE . '_oldpass WHERE userid=' . (int) $userid;
    $query = $db->query($sql);
    while ($row = $query->fetch()) {
        if ($crypt->validate_password($newpass, $row['password'])) {
            return false;
        }
    }

    return true;
}

/**
 * forcedrelogin()
 *
 * @param mixed $userid
 * @throws PDOException
 */
function forcedrelogin($userid)
{
    global $db;

    $checknum = md5(nv_genpass(10));
    $stmt = $db->prepare('UPDATE ' . NV_MOD_TABLE . ' SET checknum=:checknum WHERE userid=' . (int) $userid);
    $stmt->bindParam(':checknum', $checknum, PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * get_file_save_info()
 * Tạo tên file bí mật và thư mục lưu file
 *
 * @param mixed $value
 * @return string[]
 */
function get_file_save_info($value)
{
    global $global_config;

    $md5filename = md5($value . '_' . substr($global_config['sitekey'], 5, 8));

    return [
        'dir' => substr($md5filename, 0, 2),
        'basename' => $md5filename . '.' . nv_getextension($value)
    ];
}

/**
 * Loại bỏ các trường hệ thống khỏi mảng cấu hình trường, chỉ còn các trường tùy biến
 *
 * @param mixed $array_field_config
 * @return mixed
 */
function get_other_fields($array_field_config)
{
    return array_diff_key($array_field_config, [
        'first_name' => 1,
        'last_name' => 1,
        'gender' => 1,
        'birthday' => 1,
        'sig' => 1,
        'question' => 1,
        'answer' => 1
    ]);
}

/**
 * delete_userfile()
 *
 * @param mixed $file_save_info
 */
function delete_userfile($file_save_info)
{
    global $module_upload;

    $dir_path = NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/userfiles/' . $file_save_info['dir'] . '/';
    if (is_dir($dir_path)) {
        if (!empty($file_save_info['basename']) && file_exists($dir_path . $file_save_info['basename'])) {
            @unlink($dir_path . $file_save_info['basename']);
        }

        $files = @scandir($dir_path);
        if (is_array($files)) {
            $files = array_diff($files, ['.', '..', '.htaccess', 'index.html']);
            if (empty($files)) {
                nv_deletefile($dir_path);
            }
        }
    }
}

/**
 * Sinh các mệnh đề mô tả ràng buộc của một trường dữ liệu, tách riêng theo từng khóa.
 *
 * @param array $row Một phần tử cấu hình lấy từ nv_get_users_field_config()
 * @return array Mảng mệnh đề theo khóa, thứ tự phần tử chính là thứ tự hiển thị.
 */
function fieldConstraintParts(array $row): array
{
    global $nv_Lang;

    $type = $row['field_type'] ?? 'textbox';
    $min = (int) ($row['min_length'] ?? 0);
    $max = (int) ($row['max_length'] ?? 0);

    $parts = [];

    // Mệnh đề bắt buộc theo nhóm nhập, chọn, upload
    if (!empty($row['required'])) {
        if (in_array($type, ['date', 'select', 'radio', 'checkbox', 'multiselect'], true)) {
            $parts['required'] = $nv_Lang->getModule('field_error_req_choice');
        } elseif ($type == 'file') {
            $parts['required'] = $nv_Lang->getModule('field_error_req_file');
        } else {
            $parts['required'] = $nv_Lang->getModule('field_error_req_input');
        }
    }

    if ($type == 'textbox' or $type == 'textarea' or $type == 'editor') {
        // Giới hạn số ký tự, min và max có thể khai báo lệch nhau
        if ($min > 0 and $max > 0) {
            $parts['length'] = ($min == $max) ? $nv_Lang->getModule('field_error_len_exact', $min) : $nv_Lang->getModule('field_error_len_range', $min, $max);
        } elseif ($min > 0) {
            $parts['length'] = $nv_Lang->getModule('field_error_len_min', $min);
        } elseif ($max > 0) {
            $parts['length'] = $nv_Lang->getModule('field_error_len_max', $max);
        }

        // Quy tắc định dạng, riêng regex và callback không mô tả được nên dùng mệnh đề chung
        if ($row['match_type'] == 'alphanumeric') {
            $parts['rule'] = $nv_Lang->getModule('field_error_rule_alphanumeric');
        } elseif ($row['match_type'] == 'unicodename') {
            $parts['rule'] = $nv_Lang->getModule('field_error_rule_unicodename');
        } elseif ($row['match_type'] == 'email') {
            $parts['rule'] = $nv_Lang->getModule('field_error_rule_email');
        } elseif ($row['match_type'] == 'url') {
            $parts['rule'] = $nv_Lang->getModule('field_error_rule_url');
        } elseif ($row['match_type'] == 'regex' or $row['match_type'] == 'callback') {
            $parts['rule'] = $nv_Lang->getModule('field_error_rule_regex');
        }
    } elseif ($type == 'number') {
        $number_type = (int) ($row['field_choices']['number_type'] ?? 1);
        $parts['rule'] = $nv_Lang->getModule($number_type == 1 ? 'field_error_rule_integer' : 'field_error_rule_decimal');
        if ($min < $max) {
            $parts['range'] = $nv_Lang->getModule('field_error_val_range', $min, $max);
        }
    } elseif ($type == 'date') {
        // Đối với kiểu ngày mô tả khoảng ngày được phép
        if ($min > 0 and $max > $min) {
            $parts['range'] = $nv_Lang->getModule('field_error_date_range', nv_u2d_post($min), nv_u2d_post($max));
        }
    } elseif ($type == 'file') {
        // limited_values có thể còn là chuỗi JSON hoặc đã được decode trước đó
        $limited_values = $row['limited_values'] ?? [];
        if (is_string($limited_values)) {
            $limited_values = !empty($limited_values) ? json_decode($limited_values, true) : [];
        }
        $maxnum = (int) ($limited_values['maxnum'] ?? 0);
        if ($maxnum > 0) {
            $parts['file_maxnum'] = $nv_Lang->getModule('field_error_file_maxnum', $maxnum);
        }
    }

    return $parts;
}

/**
 * Sinh câu mô tả đầy đủ ràng buộc của một trường dữ liệu tùy biến,
 * dùng để hiển thị ở giao diện và làm thông báo cho validate phía trình duyệt.
 *
 * @param array $row Một phần tử cấu hình lấy từ nv_get_users_field_config()
 * @return string Rỗng khi trường không có ràng buộc nào
 */
function fieldErrorMessage(array $row): string
{
    $parts = fieldConstraintParts($row);
    if (empty($parts)) {
        return '';
    }

    $title = !empty($row['title']) ? $row['title'] : ($row['field'] ?? '');

    return $title . ' ' . implode(', ', $parts);
}

/**
 * Dựng mảng kết quả lỗi cho fieldsCheck().
 *
 * @param array  $row          Một phần tử cấu hình lấy từ nv_get_users_field_config()
 * @param string $mess         Mệnh đề ràng buộc bị vi phạm lấy từ fieldConstraintParts(),
 *                             hoặc một thông báo hoàn chỉnh khi $prefix_title = false
 * @param bool   $prefix_title Ghép tiêu đề trường vào trước $mess, mặc định bật. Tắt khi
 *                             $mess đã là câu hoàn chỉnh: lỗi email, lỗi độ tuổi, lỗi lập trình
 * @return array ['status' => 'error', 'input' => tên field bị lỗi, 'mess' => thông báo lỗi]
 */
function fieldError(array $row, string $mess, bool $prefix_title = true): array
{
    $title = !empty($row['title']) ? $row['title'] : ($row['field'] ?? '');

    return [
        'status' => 'error',
        'input' => empty($row['system']) ? 'custom_fields[' . $row['field'] . ']' : $row['field'],
        'mess' => $prefix_title ? trim($title . ' ' . $mess) : $mess
    ];
}

/**
 * Kiểm tra, chuẩn hóa và phân loại dữ liệu các trường thông tin thành viên.
 *
 * Hàm duyệt giá trị từ global $array_field_config, nếu không có thì gọi lấy
 * các trường dữ liệu tùy biến get_other_fields(nv_get_users_field_config())
 *
 * @param array $custom_fields Vào/Ra. Đầu vào: dữ liệu thô người dùng gửi từ form lên, gồm cả trường
 *                             hệ thống lẫn trường tùy biến. Đầu ra: được ghi đè bằng giá trị đã
 *                             chuẩn hóa: date thành timestamp, checkbox/multiselect/file thành
 *                             chuỗi phân tách bởi dấu phẩy, textbox qua nv_htmlspecialchars(),
 *                             textarea qua strip_tags() + nv_nl2br().
 * @param array $array_data    Ra. Nhận giá trị đã chuẩn hóa của các trường hệ thống,
 *                             tức các cột nằm trong bảng _users: first_name, last_name,
 *                             gender, birthday, sig, question, answer. Nơi gọi thường truyền vào
 *                             mảng dữ liệu chung của request ($array_register, $_user, $post);
 *                             hàm chỉ ghi đè đúng các key hệ thống, không đụng các key khác.
 * @param array $query_field   Ra. Nhận giá trị đã chuẩn hóa của các trường tùy biến, dùng để ghi
 *                             xuống bảng users_info qua userInfoTabDb(). Nơi gọi sẽ chèn
 *                             thêm key 'userid' vào mảng này (trước hoặc sau khi gọi) để dựng câu
 *                             lệnh SQL. Nếu truyền vào mảng đã có sẵn phần tử, nội dung đó được giữ.
 * @param array $valid_field   Ra. Nội dung giống hệt $query_field để json_encode() lưu vào cột info_custom
*                              của bảng users_edit khi thông tin cần chờ kiểm duyệt.
 * @return array Khi hợp lệ: ['status' => 'OK'].
 *               Khi lỗi: ['status' => 'error', 'input' => tên field bị lỗi, 'mess' => thông báo lỗi]
 *               Với trường tùy biến, 'input' có dạng 'custom_fields[ten_truong]'; với trường hệ
 *               thống, 'input' là tên trường.
 */
function fieldsCheck(&$custom_fields, &$array_data, &$query_field, &$valid_field)
{
    global $array_field_config, $nv_Lang, $global_users_config, $module_upload, $global_config;

    if (empty($array_field_config)) {
        $array_field_config = get_other_fields(nv_get_users_field_config());
    }

    if (empty($query_field)) {
        $query_field = [];
    }
    if (empty($valid_field)) {
        $valid_field = [];
    }

    foreach ($array_field_config as $row_f) {
        $value = (isset($custom_fields[$row_f['field']])) ? $custom_fields[$row_f['field']] : '';
        // Nhóm mô tả ràng buộc, dùng chung với phần mô tả hiển thị ngoài giao diện
        $parts = fieldConstraintParts($row_f);
        if (!empty($value)) {
            if ($row_f['field_type'] == 'number') {
                $pattern = ($row_f['field_choices']['number_type'] == 1) ? '/^[0-9]+$/' : '/^[0-9\.]+$/';

                if (!preg_match($pattern, $value)) {
                    return fieldError($row_f, $parts['rule']);
                }

                $value = ($row_f['field_choices']['number_type'] == 1) ? (int) $value : (float) $value;

                if ($value < $row_f['min_length'] or $value > $row_f['max_length']) {
                    // Khoảng giá trị chỉ nằm trong $parts khi min < max
                    return fieldError($row_f, $parts['range'] ?? $nv_Lang->getModule('field_error_val_range', $row_f['min_length'], $row_f['max_length']));
                }
            } elseif ($row_f['field_type'] == 'date') {
                $value = nv_d2u_post($value);
                if (empty($value)) {
                    return fieldError($row_f, $nv_Lang->getModule('field_error_rule_date'));
                }

                if ($row_f['min_length'] > 0 and ($value < $row_f['min_length'] or $value > $row_f['max_length'])) {
                    // Khoảng ngày chỉ nằm trong $parts khi min < max
                    return fieldError($row_f, $parts['range'] ?? $nv_Lang->getModule('field_error_date_range', nv_u2d_post($row_f['min_length']), nv_u2d_post($row_f['max_length'])));
                }

                $dd = intval(date('j', $value));
                $mm = intval(date('n', $value));
                $yy = intval(date('Y', $value));

                if ($row_f['field'] == 'birthday' and !empty($global_users_config['min_old_user']) and ($yy > (date('Y') - $global_users_config['min_old_user']) or ($yy == (date('Y') - $global_users_config['min_old_user']) and ($mm > date('n') or ($mm == date('n') and $dd > date('j')))))) {
                    // Luật độ tuổi đăng ký, chỉ riêng cho birthday
                    return fieldError($row_f, $nv_Lang->getModule('old_min_user_error', $global_users_config['min_old_user']), false);
                }
            } elseif ($row_f['field_type'] == 'textbox') {
                if ($row_f['match_type'] == 'alphanumeric') {
                    if (!preg_match('/^[a-zA-Z0-9\_]+$/', $value)) {
                        return fieldError($row_f, $parts['rule']);
                    }
                } elseif ($row_f['match_type'] == 'unicodename') {
                    if (!preg_match('/^([\p{L}\p{Mn}\p{Pd}\'][\p{L}\p{Mn}\p{Pd}\',\s]*)*$/u', str_replace('&#039;', "'", $value))) {
                        return fieldError($row_f, $parts['rule']);
                    }
                } elseif ($row_f['match_type'] == 'email') {
                    [$errorContent, $value] = nv_check_valid_email($value, true);
                    if (!empty($errorContent)) {
                        // Báo lỗi nguyên văn của nv_check_valid_email
                        return fieldError($row_f, $errorContent, false);
                    }
                } elseif ($row_f['match_type'] == 'url') {
                    if (!nv_is_url($value)) {
                        return fieldError($row_f, $parts['rule']);
                    }
                } elseif ($row_f['match_type'] == 'regex') {
                    $value_t = str_replace(['&#039;', '&quot;', '&lt;', '&gt;'], ["'", '"', '<', '>'], $value);
                    if (preg_match($row_f['match_regex'], '') !== false) {
                        if (!preg_match($row_f['match_regex'], $value_t)) {
                            return fieldError($row_f, $parts['rule']);
                        }
                    } else {
                        if (!preg_match('/' . $row_f['match_regex'] . '/', $value_t)) {
                            return fieldError($row_f, $parts['rule']);
                        }
                    }
                } elseif ($row_f['match_type'] == 'callback') {
                    $allowed_callbacks = (isset($global_config['user_field_callbacks']) and is_array($global_config['user_field_callbacks'])) ? $global_config['user_field_callbacks'] : [];
                    if (!in_array($row_f['func_callback'], $allowed_callbacks, true) or !function_exists($row_f['func_callback'])) {
                        // Lỗi lập trình, không phải lỗi nhập liệu nên giữ nguyên văn
                        return fieldError($row_f, 'error function not exists ' . $row_f['func_callback'], false);
                    }
                    if (!call_user_func($row_f['func_callback'], $value)) {
                        return fieldError($row_f, $parts['rule']);
                    }
                } else {
                    $value = nv_htmlspecialchars($value);
                }

                $strlen = nv_strlen($value);

                if ($strlen < $row_f['min_length'] or $strlen > $row_f['max_length']) {
                    return fieldError($row_f, $parts['length'] ?? $nv_Lang->getModule('field_error_len_range', $row_f['min_length'], $row_f['max_length']));
                }
            } elseif ($row_f['field_type'] == 'textarea' or $row_f['field_type'] == 'editor') {
                $allowed_html_tags = array_map('trim', explode(',', NV_ALLOWED_HTML_TAGS));
                $allowed_html_tags = '<' . implode('><', $allowed_html_tags) . '>';
                $value = strip_tags($value, $allowed_html_tags);
                if ($row_f['match_type'] == 'regex') {
                    if (!preg_match('/' . $row_f['match_regex'] . '/', $value)) {
                        return fieldError($row_f, $parts['rule']);
                    }
                } elseif ($row_f['match_type'] == 'callback') {
                    $allowed_callbacks = (isset($global_config['user_field_callbacks']) and is_array($global_config['user_field_callbacks'])) ? $global_config['user_field_callbacks'] : [];
                    if (!in_array($row_f['func_callback'], $allowed_callbacks, true) or !function_exists($row_f['func_callback'])) {
                        // Lỗi lập trình, không phải lỗi nhập liệu nên giữ nguyên văn
                        return fieldError($row_f, 'error function not exists ' . $row_f['func_callback'], false);
                    }
                    if (!call_user_func($row_f['func_callback'], $value)) {
                        return fieldError($row_f, $parts['rule']);
                    }
                }

                $value = ($row_f['field_type'] == 'textarea') ? nv_nl2br($value, '<br />') : $value;
                $strlen = nv_strlen($value);

                if ($strlen < $row_f['min_length'] or $strlen > $row_f['max_length']) {
                    return fieldError($row_f, $parts['length'] ?? $nv_Lang->getModule('field_error_len_range', $row_f['min_length'], $row_f['max_length']));
                }
            } elseif ($row_f['field_type'] == 'checkbox' or $row_f['field_type'] == 'multiselect') {
                $temp_value = [];
                foreach ($value as $value_i) {
                    if (isset($row_f['field_choices'][$value_i])) {
                        $temp_value[] = $value_i;
                    }
                }

                $value = implode(',', $temp_value);
            } elseif ($row_f['field_type'] == 'select' or $row_f['field_type'] == 'radio') {
                if (!isset($row_f['field_choices'][$value])) {
                    // Mệnh đề này chỉ dùng khi báo lỗi, không đưa vào phần mô tả ở giao diện
                    return fieldError($row_f, $nv_Lang->getModule('field_error_rule_choice'));
                }
            } elseif ($row_f['field_type'] == 'file') {
                $temp_value = [];
                if (!empty($value)) {
                    $value = array_values(array_unique($value));
                    foreach ($value as $i => $value_i) {
                        $file_save_info = get_file_save_info($value_i);
                        if (!empty($row_f['limited_values']['maxnum']) and $i >= $row_f['limited_values']['maxnum']) {
                            if (file_exists(NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/userfiles/' . $file_save_info['dir'] . '/' . $file_save_info['basename'])) {
                                delete_userfile($file_save_info);
                            } elseif (file_exists(NV_ROOTDIR . '/' . NV_TEMP_DIR . '/' . $file_save_info['basename'])) {
                                @unlink(NV_ROOTDIR . '/' . NV_TEMP_DIR . '/' . $file_save_info['basename']);
                            }
                        } else {
                            if (file_exists(NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/userfiles/' . $file_save_info['dir'] . '/' . $file_save_info['basename'])) {
                                $temp_value[] = $value_i;
                            } elseif (file_exists(NV_ROOTDIR . '/' . NV_TEMP_DIR . '/' . $file_save_info['basename'])) {
                                if (!is_dir(NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/userfiles/' . $file_save_info['dir'])) {
                                    nv_mkdir(NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/userfiles/', $file_save_info['dir']);
                                }
                                if (nv_copyfile(NV_ROOTDIR . '/' . NV_TEMP_DIR . '/' . $file_save_info['basename'], NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/userfiles/' . $file_save_info['dir'] . '/' . $file_save_info['basename'])) {
                                    $temp_value[] = $value_i;
                                }
                                @unlink(NV_ROOTDIR . '/' . NV_TEMP_DIR . '/' . $file_save_info['basename']);
                            }
                        }
                    }
                }
                $value = !empty($temp_value) ? implode(',', $temp_value) : '';
            }

            $custom_fields[$row_f['field']] = $value;
        }

        if (empty($value) and $row_f['required']) {
            return fieldError($row_f, $parts['required']);
        }

        if ($row_f['field_type'] == 'number' or $row_f['field_type'] == 'date') {
            $value = (float) $value;
        }

        if (empty($row_f['system'])) {
            $valid_field[$row_f['field']] = $value;
            $query_field[$row_f['field']] = $value;
        } else {
            $array_data[$row_f['field']] = $value;
        }
    }

    return [
        'status' => 'OK'
    ];
}

/**
 * userInfoTabDb()
 * Lưu/cập nhật bảng nv4_users_info
 *
 * @param mixed $data
 * @param int   $userid
 * @return false|PDOStatement
 */
function userInfoTabDb($data, $userid = 0)
{
    global $db, $array_field_config, $module_upload;

    $userid = (int) $userid;
    // Lọc an toàn các keys của mảng $data
    $safe_data = [];
    foreach ($data as $k => $v) {
        if (preg_match('/^[a-zA-Z0-9_]+$/', $k)) {
            $safe_data[$k] = $v;
        }
    }
    $data = $safe_data;

    if (empty($data)) return false;

    if ($userid > 0) {
        if (empty($array_field_config)) {
            $array_field_config = get_other_fields(nv_get_users_field_config());
        }
        foreach ($array_field_config as $row_f) {
            if ($row_f['field_type'] == 'file') {
                $old_values = $db->query('SELECT ' . $row_f['field'] . ' FROM ' . NV_MOD_TABLE . '_info WHERE userid = ' . $userid)->fetchColumn();
                $old_values = !empty($old_values) ? array_map('trim', explode(',', $old_values)) : [];
                if (!empty($old_values)) {
                    $temp_value = $data[$row_f['field']];
                    !empty($temp_value) && $temp_value = array_map('trim', explode(',', $temp_value));
                    foreach ($old_values as $old_value) {
                        if (empty($temp_value) or !in_array($old_value, $temp_value, true)) {
                            $file_save_info = get_file_save_info($old_value);
                            if (file_exists(NV_UPLOADS_REAL_DIR . '/' . $module_upload . '/userfiles/' . $file_save_info['dir'] . '/' . $file_save_info['basename'])) {
                                delete_userfile($file_save_info);
                            }
                        }
                    }
                }
            }
        }

        $upd = [];
        foreach ($data as $key => $value) {
            $upd[] = $key . '=' . $db->quote($value);
        }
        $upd = implode(', ', $upd);

        return $db->query('UPDATE ' . NV_MOD_TABLE . '_info SET ' . $upd . ' WHERE userid=' . $userid);
    }
    $keys = implode(', ', array_keys($data));
    $values = implode(', ', array_map(function ($val) {
        global $db;

        return $db->quote($val);
    }, array_values($data)));

    return $db->query('INSERT INTO ' . NV_MOD_TABLE . '_info (' . $keys . ') VALUES (' . $values . ')');
}

/**
 * image_size_info()
 *
 * @param mixed $size
 * @param mixed $coor
 * @return string
 */
function image_size_info($size, $coor)
{
    global $nv_Lang;

    $limit = [];
    if (!empty($size['equal'])) {
        $limit[] = $nv_Lang->getModule('equal') . ' ' . $size['equal'] . ' px';
    } else {
        if (!empty($size['greater'])) {
            $limit[] = $nv_Lang->getModule('greater') . ' ' . $size['greater'] . ' px';
        }
        if (!empty($size['less'])) {
            $limit[] = $nv_Lang->getModule('less') . ' ' . $size['less'] . ' px';
        }
    }
    $limit = !empty($limit) ? $nv_Lang->getModule('file_image_' . $coor) . ' ' . implode(', ', $limit) : '';

    return $limit;
}

/**
 * shorten_name()
 *
 * @param mixed $filename
 * @param mixed $extension
 * @return string
 */
function shorten_name($filename, $extension)
{
    return (strlen($filename) > 11 ? substr($filename, 0, 4) . '...' . substr($filename, -4, 4) : $filename) . '.' . $extension;
}

/**
 * file_type()
 *
 * @param mixed $ext
 * @return string
 */
function file_type($ext)
{
    return in_array($ext, ['gif', 'jpg', 'jpeg', 'png', 'webp'], true) ? 'image' : (in_array($ext, ['doc', 'docx'], true) ? 'doc' : ($ext == 'pdf' ? 'pdf' : 'file'));
}

/**
 * file_type_name()
 *
 * @param mixed $file
 * @return array
 */
function file_type_name($file)
{
    $pathinfo = pathinfo($file);

    return [
        'type' => file_type($pathinfo['extension']),
        'key' => $file,
        'value' => shorten_name($pathinfo['filename'], $pathinfo['extension'])
    ];
}

/**
 * delOldRegAccount()
 * Xóa các tài khoản chờ kích hoạt quá hạn
 */
function delOldRegAccount()
{
    global $global_users_config, $db;

    $register_active_time = isset($global_users_config['register_active_time']) ? (int) $global_users_config['register_active_time'] : 86400;
    if ($register_active_time) {
        $del = NV_CURRENTTIME - $register_active_time;
        $db->query('DELETE FROM ' . NV_MOD_TABLE . '_reg WHERE regdate < ' . $del);
    }
}

/**
 * get_value_by_lang()
 *
 * @param mixed $value
 * @return mixed
 */
function get_value_by_lang($value)
{
    $value_decode = json_decode($value, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $value = !empty($value_decode[NV_LANG_DATA]) ? $value_decode[NV_LANG_DATA] : '';
    }

    return $value;
}

/**
 * get_value_by_lang2()
 *
 * @param mixed $key
 * @param mixed $value
 * @return mixed
 */
function get_value_by_lang2($key, $value)
{
    if (is_array($value)) {
        if (!empty($value[NV_LANG_DATA])) {
            $return = $value[NV_LANG_DATA];
        } else {
            $return = '';
        }
    } else {
        $return = $value;
    }
    empty($return) && $return = $key;

    return $return;
}

/**
 * Lấy nhãn hiển thị của một lựa chọn thuộc trường dữ liệu tùy biến.
 * Hỗ trợ dạng cũ (chuỗi) và dạng mới (mảng theo ngôn ngữ).
 *
 * @param array|string $choice_config
 * @param string       $default
 * @return string
 */
function nv_users_field_choice($choice_config, $default)
{
    if (is_string($choice_config) and $choice_config !== '') {
        return $choice_config;
    }
    if (is_array($choice_config) and isset($choice_config[NV_LANG_DATA])) {
        return $choice_config[NV_LANG_DATA];
    }

    return $default;
}

/**
 * Lấy bản đã phát hành của các mục đồng ý, tiêu đề và nội dung lấy ở cột {lang}_title, {lang}_content của ngôn ngữ hiện tại
 * Phiên bản dùng chung mọi ngôn ngữ nên version_id giống nhau ở mọi ngôn ngữ
 * Gồm hai văn bản terms, privacy đứng đầu, sau đó các mục đích đang hiển thị theo thứ tự admin sắp
 * Weight của mục đích đánh số riêng, trùng với weight của hai văn bản nên phải xếp văn bản lên trước
 *
 * @return array Mảng theo code, mỗi phần tử gồm version_id, version, title, content, is_required, publish_time
 */
function nv_users_consent_published()
{
    global $nv_Cache, $module_name;

    return $nv_Cache->db('SELECT c.code, c.weight, v.id version_id, v.version, v.' . NV_LANG_DATA . '_title title, v.' . NV_LANG_DATA . '_content content, v.is_required, v.publish_time
        FROM ' . NV_MOD_TABLE . '_consent c
        INNER JOIN ' . NV_MOD_TABLE . "_consent_version v ON v.id = c.version_id
        WHERE c.status = 1
        ORDER BY CASE c.code WHEN 'terms' THEN 0 WHEN 'privacy' THEN 1 ELSE 2 END ASC, c.weight ASC", 'code', $module_name);
}

/**
 * Ghi nhật ký đồng ý của tài khoản
 *
 * @param int          $userid
 * @param array|string $consent Mảng gồm versions, lang, time, ip hoặc chuỗi JSON lưu ở bảng _reg. Thiếu lang thì lấy ngôn ngữ hiện tại
 * @param string       $source  Nơi ghi nhận
 * @param int          $action  1: đồng ý, 0: rút lại
 */
function nv_users_consent_save($userid, $consent, $source = 'register', $action = 1)
{
    global $db;

    if (is_string($consent)) {
        $consent = json_decode($consent, true);
    }
    if (empty($userid) or empty($consent['versions']) or !is_array($consent['versions'])) {
        return;
    }

    $sth = $db->prepare('INSERT INTO ' . NV_MOD_TABLE . '_consent_log (
        userid, version_id, lang, action, source, ip, add_time
    ) VALUES (
        ' . (int) $userid . ', :version_id, :lang, ' . ($action ? 1 : 0) . ', :source, :ip, :add_time
    )');
    foreach ($consent['versions'] as $version_id) {
        $sth->bindValue(':version_id', (int) $version_id, PDO::PARAM_INT);
        $sth->bindValue(':lang', (string) ($consent['lang'] ?? NV_LANG_DATA), PDO::PARAM_STR);
        $sth->bindValue(':source', $source, PDO::PARAM_STR);
        $sth->bindValue(':ip', (string) ($consent['ip'] ?? ''), PDO::PARAM_STR);
        $sth->bindValue(':add_time', (int) ($consent['time'] ?? NV_CURRENTTIME), PDO::PARAM_INT);
        $sth->execute();
    }
}

// Xác định cấu hình module
$global_users_config = [];
$cacheFile = 'config_' . NV_CACHE_PREFIX . '.cache';
$cacheTTL = 3600;
if (($cache = $nv_Cache->getItem($module_name, $cacheFile, ttl: $cacheTTL)) != false) {
    $global_users_config = unserialize($cache, NV_UNSERIALIZE_SAFE);
} else {
    $sql = 'SELECT config, content FROM ' . NV_MOD_TABLE . '_config';
    $result = $db->query($sql);
    while ($row = $result->fetch()) {
        $global_users_config[$row['config']] = $row['content'];
    }
    $cache = serialize($global_users_config);
    $nv_Cache->setItem($module_name, $cacheFile, $cache, ttl: $cacheTTL);
}

$g_csrf_key = [
    'avatar' => ((defined('NV_ADMIN') ? ($admin_info['admin_id'] . '_') : (defined('NV_IS_USER') ? ($user_info['userid'] . '_') : '')) . $module_name . '_avatar'),
    'groups' => ((defined('NV_ADMIN') ? ($admin_info['admin_id'] . '_') : (defined('NV_IS_USER') ? ($user_info['userid'] . '_') : '')) . $module_name . '_groups'),
];
