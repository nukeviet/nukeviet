<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_MOD_SEARCH')) {
    exit('Stop!!!');
}

$array_cat_alias = [];
$array_cat_alias[0] = 'other';
$array_cats = [];

$sql_cat = 'SELECT catid, alias, groups_view FROM ' . NV_PREFIXLANG . '_' . $m_values['module_data'] . '_cat';
$re_cat = $db->query($sql_cat);
while ($_scratch = $re_cat->fetch()) {
    $array_cat_alias[$_scratch['catid']] = $_scratch['alias'];
    $array_cats[$_scratch['catid']] = $_scratch;
}
unset($_scratch, $re_cat, $sql_cat);

// Chỉ tìm theo nội dung chi tiết ở chuyên mục được xem, bài viết có đặt nhóm xem riêng (group_view) thì không tìm theo nội dung chi tiết
$view_catids = NukeViet\Module\news\Shared\Posts::getViewCatids($array_cats);

if ($module_config[$m_values['module_name']]['elas_use'] == 1) {
    $nukeVietElasticSearh = new NukeViet\ElasticSearch\Functions($module_config[$m_values['module_name']]['elas_host'], $module_config[$m_values['module_name']]['elas_port'], $module_config[$m_values['module_name']]['elas_index']);

    $dbkeyword = nv_EncString($dbkeyword);

    $search_elastic = [
        'should' => [
            'multi_match' => [ // dung multi_match:tim kiem theo nhieu truong
                'query' => $dbkeyword, // tim kiem theo tu khoa
                'type' => [
                    'cross_fields'
                ],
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

    $array_query_elastic = [];
    $array_query_elastic['query']['bool'] = $search_elastic;
    $array_query_elastic['size'] = $limit;
    $array_query_elastic['from'] = ($page - 1) * $limit;

    $response = $nukeVietElasticSearh->search_data(NV_PREFIXLANG . '_' . $m_values['module_data'] . '_rows', $array_query_elastic);

    $num_items = $response['hits']['total'];
    if ($num_items) {
        $link = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $m_values['module_name'] . '&amp;' . NV_OP_VARIABLE . '=';

        // Chỉ hiển thị nội dung chi tiết của bài viết người xem được xem chi tiết
        $group_views = NukeViet\Module\news\Shared\Posts::getGroupViews($m_values['module_data'], array_map(fn($hit) => $hit['_source']['id'], $response['hits']['hits']));

        foreach ($response['hits']['hits'] as $key => $value) {
            $body_allow = (isset($group_views[(int) $value['_source']['id']], $array_cats[$value['_source']['catid']]) and NukeViet\Module\news\Shared\Posts::checkPermission((string) $array_cats[$value['_source']['catid']]['groups_view'], $group_views[(int) $value['_source']['id']]));
            $content = $value['_source']['hometext'] . ($body_allow ? strip_tags($value['_source']['bodyhtml']) : '');
            $url = $link . $array_cat_alias[$value['_source']['catid']] . '/' . $value['_source']['alias'] . '-' . $value['_source']['id'] . $global_config['rewrite_exturl'];
            $result_array[] = [
                'link' => $url,
                'title' => BoldKeywordInStr($value['_source']['title'], $key, $logic),
                'content' => BoldKeywordInStr($content, $key, $logic)
            ];
        }
    }
} else {
    $db->sqlreset()
        ->select('COUNT(*)')
        ->from(NV_PREFIXLANG . '_' . $m_values['module_data'] . '_rows r')
        ->join('INNER JOIN ' . NV_PREFIXLANG . '_' . $m_values['module_data'] . '_detail c ON (r.id=c.id)')
        ->where('(' . nv_like_logic('r.title', $dbkeywordhtml, $logic) . ' OR ' . nv_like_logic('r.hometext', $dbkeyword, $logic) . ' OR (c.group_view = \'\' AND r.catid IN (' . (empty($view_catids) ? '0' : implode(',', $view_catids)) . ') AND ' . nv_like_logic('c.bodyhtml', $dbkeyword, $logic) . '))	AND r.status= 1');

    $num_items = $db->query($db->sql())
        ->fetchColumn();

    if ($num_items) {
        $link = NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $m_values['module_name'] . '&amp;' . NV_OP_VARIABLE . '=';

        $db->select('r.id, r.title, r.alias, r.catid, r.hometext, c.bodyhtml, c.group_view')
            ->order('publtime DESC')
            ->limit($limit)
            ->offset(($page - 1) * $limit);
        $result = $db->query($db->sql());
        while ($_scratch = $result->fetch(3)) {
            [$id, $tilterow, $alias, $catid, $hometext, $bodytext, $group_view] = $_scratch;
            unset($_scratch);
            $body_allow = (isset($array_cats[$catid]) and NukeViet\Module\news\Shared\Posts::checkPermission((string) $array_cats[$catid]['groups_view'], $group_view));
            $content = strip_tags($hometext, 'br') . ($body_allow ? strip_tags($bodytext) : '');
            $url = $link . $array_cat_alias[$catid] . '/' . $alias . '-' . $id . $global_config['rewrite_exturl'];
            $result_array[] = [
                'link' => $url,
                'title' => BoldKeywordInStr($tilterow, $key, $logic),
                'content' => BoldKeywordInStr($content, $key, $logic)
            ];
        }
    }
}
