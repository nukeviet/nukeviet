<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_MOD_NEWS')) {
    exit('Stop!!!');
}

/**
 * GetSourceNews()
 *
 * @param int $sourceid
 * @return mixed
 */
function GetSourceNews($sourceid)
{
    global $db, $module_data;

    if ($sourceid > 0) {
        $sql = 'SELECT title FROM ' . NV_PREFIXLANG . '_' . $module_data . '_sources WHERE sourceid = ' . $sourceid;
        $re = $db->query($sql);

        if ($_scratch = $re->fetch(3)) {
            [$title] = $_scratch;
            unset($_scratch);
            return $title;
        }
    }

    return '-/-';
}

/**
 * nv_substr_clean()
 *
 * @param string $string
 * @param string $mode
 * @return string
 */
function nv_substr_clean($string, $mode = 'lr')
{
    $strlen = nv_strlen($string);
    $pos_bg = nv_strpos($string, ' ') + 1;
    $pos_en = nv_strrpos($string, ' ');
    if ($mode == 'l') {
        $string = '...' . nv_substr($string, $pos_bg, $strlen - $pos_bg);
    } elseif ($mode == 'r') {
        $string = nv_substr($string, 0, $strlen - $pos_en) . '...';
    } elseif ($mode == 'lr') {
        $string = '...' . nv_substr($string, $pos_bg, $pos_en - $pos_bg) . '...';
    }

    return $string;
}

/**
 * BoldKeywordInStr()
 *
 * @param string $str
 * @param string $keyword
 * @return string
 */
function BoldKeywordInStr($str, $keyword)
{
    $str = nv_br2nl($str);
    $str = nv_nl2br($str, ' ');
    $str = strip_tags(nv_unhtmlspecialchars(trim($str)));

    if (empty($keyword)) {
        return nv_clean60($str, 300);
    }

    $array_keyword = [
        $keyword,
        nv_EncString($keyword)
    ];
    $array_keyword = array_unique($array_keyword);

    $pos = false;
    $pattern = [];
    foreach ($array_keyword as $k) {
        $_k = function_exists('searchPatternByLang') ? searchPatternByLang(nv_preg_quote($k)) : nv_preg_quote($k);
        $pattern[] = $_k;
        if (!$pos and preg_match('/^(.*?)' . $_k . '/is', $str, $matches)) {
            $strlen = nv_strlen($str);
            $kstrlen = nv_strlen($k);
            $residual = $strlen - 300;
            if ($residual > 0) {
                $lstrlen = nv_strlen($matches[1]);
                $rstrlen = $strlen - $lstrlen - $kstrlen;

                $medium = round((300 - $kstrlen) / 2);
                if ($lstrlen <= $medium) {
                    $str = nv_clean60($str, 300);
                } elseif ($rstrlen <= $medium) {
                    $str = nv_substr($str, $residual, 300);
                    $str = nv_substr_clean($str, 'l');
                } else {
                    $str = nv_substr($str, $lstrlen - $medium, $strlen - $lstrlen + $medium);
                    $str = nv_substr($str, 0, 300);
                    $str = nv_substr_clean($str, 'lr');
                }
            }

            $pos = true;
        }
    }

    if (!$pos) {
        return nv_clean60($str, 300);
    }

    $pattern = '/(' . implode('|', $pattern) . ')/is';

    return preg_replace($pattern, '<span class="keyword">$1</span>', $str);
}

$key = nv_substr($nv_Request->get_title('q', 'get', ''), 0, NV_MAX_SEARCH_LENGTH);

$page_url = $base_url = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=' . $op;
$is_search = false;
$canonicalUrl = getCanonicalUrl($page_url);

if (!empty($key)) {
    $base_url .= '&amp;q=' . urlencode($key);
    $is_search = true;
}

$choose = $nv_Request->get_int('choose', 'get', 0);
if (!empty($choose)) {
    $base_url .= '&amp;choose=' . $choose;
    $is_search = true;
}

$catid = $nv_Request->get_int('catid', 'get', 0);
if (!empty($catid)) {
    $base_url .= '&amp;catid=' . $catid;
    $is_search = true;
}
$from_date = $nv_Request->get_title('from_date', 'get', '');
$date_array['from_date'] = $from_date;
$from_date = nv_d2u_get($from_date);
if (!empty($from_date)) {
    $base_url .= '&amp;from_date=' . urlencode($date_array['from_date']);
    $is_search = true;
} else {
    $date_array['from_date'] = '';
}

$to_date = $nv_Request->get_title('to_date', 'get', '');
$date_array['to_date'] = $to_date;
$to_date = nv_d2u_get($to_date, 23, 59, 59);
if (!empty($to_date)) {
    $base_url .= '&amp;to_date=' . urlencode($date_array['to_date']);
    $is_search = true;
} else {
    $date_array['to_date'] = '';
}

$page = $nv_Request->get_page('page', 'get', 1);
if ($page > 1) {
    $is_search = true;
}
if ($is_search) {
    $nv_BotManager->setPrivate();
}

$array_cat_search = [];
$array_cat_search[0]['title'] = $nv_Lang->getModule('search_all');
foreach ($global_array_cat as $arr_cat_i) {
    $array_cat_search[$arr_cat_i['catid']] = [
        'catid' => $arr_cat_i['catid'],
        'title' => $arr_cat_i['title'],
        'lev' => (int) $arr_cat_i['lev'],
        'select' => ($arr_cat_i['catid'] == $catid) ? 'selected' : ''
    ];
}

$contents = call_user_func('search_theme', $key, $choose, $date_array, $array_cat_search);
$where = '';
$tbl_src = '';
if (empty($key) and ($catid == 0) and empty($from_date) and empty($to_date)) {
    // $contents .= '<script' . (defined('NV_SCRIPT_NONCE') ? ' nonce="' . NV_SCRIPT_NONCE . '"' : '') . '>$(function(){alert(\'' . $nv_Lang->getModule('empty_data_search') . '\')})</script>';
} elseif (!empty($key) and nv_strlen($key) < NV_MIN_SEARCH_LENGTH) {
    $contents .= '<script' . (defined('NV_SCRIPT_NONCE') ? ' nonce="' . NV_SCRIPT_NONCE . '"' : '') . '>$(function(){alert(\'' . $nv_Lang->getModule('search_word_short', NV_MIN_SEARCH_LENGTH) . '\')})</script>';
} elseif (!empty($catid) and !isset($array_cat_search[$catid])) {
    $contents .= '<script' . (defined('NV_SCRIPT_NONCE') ? ' nonce="' . NV_SCRIPT_NONCE . '"' : '') . '>$(function(){alert(\'' . $nv_Lang->getModule('search_catid_error') . '\')})</script>';
} else {
    $dbkey = $db->dblikeescape($key);
    $dbkey_elas = nv_EncString($key);
    $internal_authors = [];
    $array_content = [];
    $show_no_image = $module_config[$module_name]['show_no_image'];

    /**
     * Chỉ tìm và hiển thị nội dung chi tiết của bài viết người xem được xem chi tiết
     * Bài viết có đặt nhóm xem riêng (group_view) thì không tìm theo nội dung chi tiết
     * Đây là đánh đổi tốc độ thay cho sự phức tạp
     */
    $view_catids = NukeViet\Module\news\Shared\Posts::getViewCatids($global_array_cat);
    $sql_body_allow = "tb2.group_view = '' AND tb1.catid IN (" . (empty($view_catids) ? '0' : implode(',', $view_catids)) . ') AND ';

    if ($module_config[$module_name]['elas_use'] == 1) {
        // Kết nối đến CSDL elastic
        $nukeVietElasticSearh = new NukeViet\ElasticSearch\Functions($module_config[$module_name]['elas_host'], $module_config[$module_name]['elas_port'], $module_config[$module_name]['elas_index']);

        if ($choose == 1) {
            $search_elastic = [
                'should' => [
                    // dùng multi_match: tìm kiếm theo nhiều trường
                    'multi_match' => [
                        // tìm kiếm theo từ khóa
                        'query' => $dbkey_elas,
                        'type' => [
                            'cross_fields'
                        ],
                        // Tìm kiếm theo 3 trường mặc định
                        'fields' => [
                            'unsigned_title',
                            'unsigned_hometext',
                            'unsigned_bodyhtml'
                        ],
                        'minimum_should_match' => [
                            '50%'
                        ]
                    ]
                ]
            ];
        } elseif ($choose == 2) {
            // match: Tìm kiếm theo 1 trường
            $search_elastic = [
                'should' => [
                    'match' => [
                        'unsigned_author' => $dbkey
                    ]
                ]
            ];
            // Tìm bài viết có internal author trùng với kết quả tìm kiếm
            if ($db->dbtype == 'mysql' and function_exists('searchKeywordforSQL')) {
                $where = 'alias REGEXP :q_alias OR pseudonym REGEXP :q_pseudonym';
                $_dbkey = searchKeywordforSQL($dbkey_elas);
            } else {
                $where = 'alias LIKE :q_alias OR pseudonym LIKE :q_pseudonym';
                $_dbkey = '%' . $db->dblikeescape($key, true) . '%';
            }
            $db->sqlreset()
                ->select('id')
                ->from(NV_PREFIXLANG . '_' . $module_data . '_authorlist')
                ->where($where);
            $sth = $db->prepare($db->sql());
            $sth->bindValue(':q_alias', $_dbkey, PDO::PARAM_STR);
            $sth->bindValue(':q_pseudonym', $_dbkey, PDO::PARAM_STR);
            $sth->execute();
            $match = [];
            while ($id_search = $sth->fetch(3)) {
                $match[] = [
                    'match' => [
                        'id' => $id_search[0]
                    ]
                ];
            }
            if (empty($match)) {
                $match[] = [
                    'match' => [
                        'id' => -1
                    ]
                ];
            }
            $search_elastic_user['filter']['or'] = $match;
            $search_elastic = array_merge($search_elastic, $search_elastic_user);
        } elseif ($choose == 3) {
            $qurl = $key;
            $url_info = parse_url($qurl);
            if (isset($url_info['scheme']) and isset($url_info['host'])) {
                $qurl = $url_info['scheme'] . '://' . $url_info['host'];
            }
            $search_elastic = [
                'should' => [
                    'match' => [
                        'sourcetext' => $qurl
                    ]
                ]
            ];
        } else {
            $search_elastic = [
                'should' => [
                    // Dùng multi_match: Tìm kiếm theo nhiều trường
                    'multi_match' => [
                        // Tìm kiếm theo từ khóa
                        'query' => $dbkey_elas,
                        'type' => [
                            'cross_fields'
                        ],
                        'fields' => [
                            'unsigned_title',
                            'unsigned_hometext',
                            'unsigned_bodyhtml',
                            'sourcetext',
                            'unsigned_author'
                        ],
                        'minimum_should_match' => [
                            '50%'
                        ]
                    ]
                ]
            ];
            // Tìm bài viết có internal author trùng với kết quả tìm kiếm
            if ($db->dbtype == 'mysql' and function_exists('searchKeywordforSQL')) {
                $where = 'alias REGEXP :q_alias OR pseudonym REGEXP :q_pseudonym';
                $_dbkey = searchKeywordforSQL($dbkey_elas);
            } else {
                $where = 'alias LIKE :q_alias OR pseudonym LIKE :q_pseudonym';
                $_dbkey = '%' . $db->dblikeescape($key, true) . '%';
            }
            $db->sqlreset()
                ->select('id')
                ->from(NV_PREFIXLANG . '_' . $module_data . '_authorlist')
                ->where($where);
            $sth = $db->prepare($db->sql());
            $sth->bindValue(':q_alias', $_dbkey, PDO::PARAM_STR);
            $sth->bindValue(':q_pseudonym', $_dbkey, PDO::PARAM_STR);
            $sth->execute();
            $match = [];
            while ($id_search = $sth->fetch(3)) {
                $match[] = [
                    'match' => [
                        'id' => $id_search[0]
                    ]
                ];
            }
            if (empty($match)) {
                $match[] = [
                    'match' => [
                        'id' => -1
                    ]
                ];
            }
            $search_elastic_user['filter']['or'] = $match;
            $search_elastic = array_merge($search_elastic, $search_elastic_user);
        }
        if ($catid > 0) {
            $search_elastic_catid = [
                'filter' => [
                    'term' => [
                        'catid' => $catid
                    ]
                ]
            ];
        }

        $todate_elastic = [];
        if ($to_date > 0) {
            $todate_elastic = [
                'lte' => $to_date
            ];
        }
        $fromdate_elastic = [];
        if ($from_date > 0) {
            $fromdate_elastic = [
                'gte' => $from_date
            ];
        }

        $array_query_elastic = [];
        $array_query_elastic['query']['bool'] = $search_elastic;
        $array_query_elastic['size'] = $per_page;
        $array_query_elastic['from'] = ($page - 1) * $per_page;

        if ($date_elastic = array_merge($todate_elastic, $fromdate_elastic)) {
            $array_query_elastic['query']['bool']['must']['range']['publtime'] = $date_elastic;
            $response = $nukeVietElasticSearh->search_data(NV_PREFIXLANG . '_' . $module_data . '_rows', $array_query_elastic);
        } elseif ($todate_elastic) {
            $array_query_elastic['query']['bool']['must']['range']['publtime'] = $todate_elastic;
            $response = $nukeVietElasticSearh->search_data(NV_PREFIXLANG . '_' . $module_data . '_rows', $array_query_elastic);
        } elseif ($fromdate_elastic) {
            $array_query_elastic['query']['bool']['must']['range']['publtime'] = $fromdate_elastic;
            $response = $nukeVietElasticSearh->search_data(NV_PREFIXLANG . '_' . $module_data . '_rows', $array_query_elastic);
        } else {
            $response = $nukeVietElasticSearh->search_data(NV_PREFIXLANG . '_' . $module_data . '_rows', $array_query_elastic);
        }
        $numRecord = $response['hits']['total'];
        // Không cho tùy ý đánh số page + xác định trang trước, trang sau
        betweenURLs($page, ceil($numRecord / $per_page), $base_url, '&amp;page=', $prevPage, $nextPage);

        $group_views = NukeViet\Module\news\Shared\Posts::getGroupViews($module_data, array_map(fn($hit) => $hit['_source']['id'], $response['hits']['hits']));

        foreach ($response['hits']['hits'] as $value) {
            $body_allow = (isset($group_views[(int) $value['_source']['id']], $global_array_cat[$value['_source']['catid']]) and NukeViet\Module\news\Shared\Posts::checkPermission((string) $global_array_cat[$value['_source']['catid']]['groups_view'], $group_views[(int) $value['_source']['id']]));
            $homeimgthumb = $value['_source']['homeimgthumb'];
            if ($homeimgthumb == 1) {
                // image thumb
                $img_src = NV_BASE_SITEURL . NV_FILES_DIR . '/' . $module_upload . '/' . $value['_source']['homeimgfile'];
            } elseif ($homeimgthumb == 2) {
                // image file
                $img_src = NV_BASE_SITEURL . NV_UPLOADS_DIR . '/' . $module_upload . '/' . $value['_source']['homeimgfile'];
            } elseif ($homeimgthumb == 3) {
                // image url
                $img_src = $value['_source']['homeimgfile'];
            } elseif (!empty($show_no_image)) {
                // no image
                $img_src = NV_BASE_SITEURL . $show_no_image;
            } else {
                $img_src = '';
            }
            $array_content[] = [
                'id' => $value['_source']['id'],
                'title' => $value['_source']['title'],
                'alias' => $value['_source']['alias'],
                'catid' => $value['_source']['catid'],
                'hometext' => $value['_source']['hometext'] . ($body_allow ? strip_tags($value['_source']['bodyhtml']) : ''),
                'author' => $value['_source']['author'],
                'publtime' => $value['_source']['publtime'],
                'homeimgfile' => $img_src,
                'sourceid' => $value['_source']['sourceid'],
                'external_link' => $value['_source']['external_link']
            ];
            $internal_authors[] = $value['_source']['id'];
        }
    } else {
        $where = '';
        $tbl_src = '';
        if (!empty($key)) {
            if ($choose == 1) {
                if ($db->dbtype == 'mysql' and function_exists('searchKeywordforSQL')) {
                    $_dbkey = searchKeywordforSQL($dbkey);
                    $where .= " AND ( tb1.title REGEXP '" . $_dbkey . "' OR tb1.hometext REGEXP '" . $_dbkey . "' OR (" . $sql_body_allow . "tb2.bodyhtml REGEXP '" . $_dbkey . "') ) ";
                } else {
                    $_dbkey = '%' . $dbkey . '%';
                    $where .= " AND ( tb1.title LIKE '" . $_dbkey . "' OR tb1.hometext LIKE '" . $_dbkey . "' OR (" . $sql_body_allow . "tb2.bodyhtml LIKE '" . $_dbkey . "') ) ";
                }
            } elseif ($choose == 2) {
                if ($db->dbtype == 'mysql' and function_exists('searchKeywordforSQL')) {
                    $_dbkey = searchKeywordforSQL($dbkey);
                    $where .= " AND ( tb1.author REGEXP '" . $_dbkey . "'
                        OR a.alias REGEXP '" . $_dbkey . "'
                        OR a.pseudonym REGEXP '" . $_dbkey . "') ";
                } else {
                    $_dbkey = '%' . $dbkey . '%';
                    $where .= " AND ( tb1.author LIKE '" . $_dbkey . "'
                        OR a.alias LIKE '" . $_dbkey . "'
                        OR a.pseudonym LIKE '" . $_dbkey . "') ";
                }
                $tbl_src .= ' LEFT JOIN ' . NV_PREFIXLANG . '_' . $module_data . '_authorlist a ON (tb1.id = a.id) ';
            } elseif ($choose == 3) {
                $qurl = $key;
                $url_info = parse_url($qurl);
                if (isset($url_info['scheme']) and isset($url_info['host'])) {
                    $qurl = $url_info['scheme'] . '://' . $url_info['host'];
                }
                $where .= ' AND (tb1.sourceid IN (SELECT sourceid FROM ' . NV_PREFIXLANG . '_' . $module_data . "_sources WHERE title LIKE '%" . $dbkey . "%' OR link LIKE '%" . $db->dblikeescape($qurl) . "%'))";
            } else {
                $qurl = $key;
                $url_info = parse_url($qurl);
                if (isset($url_info['scheme']) and isset($url_info['host'])) {
                    $qurl = $url_info['scheme'] . '://' . $url_info['host'];
                }
                if ($db->dbtype == 'mysql' and function_exists('searchKeywordforSQL')) {
                    $_dbkey = searchKeywordforSQL($dbkey);
                    $where .= " AND (( tb1.title REGEXP '" . $_dbkey . "'
                        OR tb1.hometext REGEXP '" . $_dbkey . "'
                        OR tb1.author REGEXP '" . $_dbkey . "'
                        OR (" . $sql_body_allow . "tb2.bodyhtml REGEXP '" . $_dbkey . "')
                        OR a.alias REGEXP '" . $_dbkey . "'
                        OR a.pseudonym REGEXP '" . $_dbkey . "')
                        OR (tb1.sourceid IN (SELECT sourceid FROM " . NV_PREFIXLANG . '_' . $module_data . "_sources WHERE title LIKE '%" . $db->dblikeescape($dbkey) . "%' OR link LIKE '%" . $db->dblikeescape($qurl) . "%')))";
                } else {
                    $_dbkey = '%' . $dbkey . '%';
                    $where .= " AND (( tb1.title LIKE '" . $_dbkey . "'
                        OR tb1.hometext LIKE '" . $_dbkey . "'
                        OR tb1.author LIKE '" . $_dbkey . "'
                        OR (" . $sql_body_allow . "tb2.bodyhtml LIKE '" . $_dbkey . "')
                        OR a.alias LIKE '" . $_dbkey . "'
                        OR a.pseudonym LIKE '" . $_dbkey . "')
                        OR (tb1.sourceid IN (SELECT sourceid FROM " . NV_PREFIXLANG . '_' . $module_data . "_sources WHERE title LIKE '%" . $db->dblikeescape($dbkey) . "%' OR link LIKE '%" . $db->dblikeescape($qurl) . "%')))";
                }
                $tbl_src .= ' LEFT JOIN ' . NV_PREFIXLANG . '_' . $module_data . '_authorlist a ON (tb1.id = a.id)';
            }
        }

        if ($to_date > 0) {
            $where .= ' AND tb1.publtime <=' . $to_date;
        }
        if ($from_date > 0) {
            $where .= ' AND tb1.publtime >=' . $from_date;
        }
        if ($catid > 0) {
            $table_search = NV_PREFIXLANG . '_' . $module_data . '_' . $catid;
        } else {
            $table_search = NV_PREFIXLANG . '_' . $module_data . '_rows';
        }

        $db->sqlreset()
            ->select('COUNT(*)')
            ->from($table_search . ' as tb1 LEFT JOIN ' . NV_PREFIXLANG . '_' . $module_data . '_detail tb2 ON ( tb1.id = tb2.id )' . $tbl_src)
            ->where('tb1.status=1' . $where);

        $numRecord = $db->query($db->sql())
            ->fetchColumn();
        // Không cho tùy ý đánh số page + xác định trang trước, trang sau
        betweenURLs($page, ceil($numRecord / $per_page), $base_url, '&amp;page=', $prevPage, $nextPage);

        $db->select('tb1.id,tb1.title,tb1.alias,tb1.catid,tb1.hometext,tb2.bodyhtml,tb2.group_view,tb1.author,tb1.publtime,tb1.homeimgfile, tb1.homeimgthumb,tb1.sourceid,tb1.external_link')
            ->order('tb1.' . $order_articles_by . ' DESC')
            ->limit($per_page)
            ->offset(($page - 1) * $per_page);

        $result = $db->query($db->sql());

        while ($row = $result->fetch()) {
            if ($row['homeimgthumb'] == 1) {
                // image thumb
                $img_src = NV_BASE_SITEURL . NV_FILES_DIR . '/' . $module_upload . '/' . $row['homeimgfile'];
            } elseif ($row['homeimgthumb'] == 2) {
                // image file
                $img_src = NV_BASE_SITEURL . NV_UPLOADS_DIR . '/' . $module_upload . '/' . $row['homeimgfile'];
            } elseif ($row['homeimgthumb'] == 3) {
                // image url
                $img_src = $row['homeimgfile'];
            } elseif (!empty($show_no_image)) {
                // no image
                $img_src = NV_BASE_SITEURL . $show_no_image;
            } else {
                $img_src = '';
            }
            $array_content[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'alias' => $row['alias'],
                'catid' => $row['catid'],
                'hometext' => $row['hometext'] . ((isset($global_array_cat[$row['catid']]) and NukeViet\Module\news\Shared\Posts::checkPermission((string) $global_array_cat[$row['catid']]['groups_view'], $row['group_view'])) ? strip_tags($row['bodyhtml']) : ''),
                'author' => $row['author'],
                'publtime' => $row['publtime'],
                'homeimgfile' => $img_src,
                'sourceid' => $row['sourceid'],
                'external_link' => $row['external_link']
            ];
            $internal_authors[] = $row['id'];
        }
    }

    if (!empty($internal_authors)) {
        $internal_authors = implode(',', $internal_authors);
        $db->sqlreset()
            ->select('*')
            ->from(NV_PREFIXLANG . '_' . $module_data . '_authorlist')
            ->where('id IN (' . $internal_authors . ')');
        $result = $db->query($db->sql());
        $internal_authors = [];
        while ($row = $result->fetch()) {
            !isset($internal_authors[$row['id']]) && $internal_authors[$row['id']] = [];
            $internal_authors[$row['id']][] = [
                'href' => NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name . '&amp;' . NV_OP_VARIABLE . '=author/' . $row['alias'],
                'pseudonym' => $row['pseudonym']
            ];
        }
    }

    $generate_page = nv_generate_page($base_url, $numRecord, $per_page, $page);
    $contents .= search_result_theme($key, $numRecord, $array_content, $catid, $internal_authors, $generate_page);
}

$page_title = $nv_Lang->getModule('search_title');
if ($page > 1) {
    $page_title .= NV_TITLEBAR_DEFIS . $nv_Lang->getGlobal('page') . ' ' . $page;
}
$page_title .= NV_TITLEBAR_DEFIS . $module_info['custom_title'];
$key_words = $description = 'no';

include NV_ROOTDIR . '/includes/header.php';
echo nv_site_theme($contents);
include NV_ROOTDIR . '/includes/footer.php';
