<?php

/**
 * NukeViet Content Management System
 * @version 5.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2026 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

if (!defined('NV_IS_INFORM')) {
    exit('Stop!!!');
}

/**
 * @return string
 */
function main_theme()
{
    global $nv_Lang, $module_info, $module_name, $_csrf_key;

    $tpl = new \NukeViet\Template\NVSmarty();
    $tpl->setTemplateDir(get_module_tpl_dir('main.tpl'));
    $tpl->assign('LANG', $nv_Lang);
    $tpl->assign('MODULE_NAME', $module_name);
    $tpl->assign('PAGE_URL', NV_BASE_SITEURL . 'index.php?' . NV_LANG_VARIABLE . '=' . NV_LANG_DATA . '&amp;' . NV_NAME_VARIABLE . '=' . $module_name);
    $tpl->assign('CHECKSS', csrf_create($_csrf_key));

    $filters = [
        ['key' => 'unviewed', 'title' => $nv_Lang->getModule('filter_unviewed')],
        ['key' => 'favorite', 'title' => $nv_Lang->getModule('filter_favorite')],
        ['key' => 'hidden', 'title' => $nv_Lang->getModule('filter_hidden')]
    ];
    $tpl->assign('FILTERS', $filters);

    return $tpl->fetch('main.tpl');
}

/**
 * @param array  $items         mảng các thông báo
 * @param string $generate_page phân trang
 * @param string $filter        kiểu list: tất cả, chưa đọc, yêu thích
 * @param string $page_url      link trang
 * @return string
 */
function user_getlist_theme($items, $generate_page, $filter, $page_url)
{
    global $global_config, $nv_Lang, $module_info;

    $tpl = new \NukeViet\Template\NVSmarty();
    $tpl->setTemplateDir(get_module_tpl_dir('list.tpl'));
    $tpl->assign('LANG', $nv_Lang);

    if (!empty($items)) {
        $keys = array_keys($items);
        foreach ($keys as $key) {
            if (empty($items[$key]['message'])) {
                unset($items[$key]);
                continue;
            }
            $items[$key]['is_hidden'] = $filter == 'hidden' ? 1 : 0;
            $items[$key]['is_viewed'] = !empty($items[$key]['viewed_time']) ? 1 : 0;
            $items[$key]['is_favorite'] = !empty($items[$key]['favorite_time']) ? 1 : 0;
            $items[$key]['add_time'] = nv_datetime_format($items[$key]['add_time']);
            if (!empty($items[$key]['link']) and !preg_match('#^https?\:\/\/#', $items[$key]['link'])) {
                $items[$key]['link'] = nv_url_rewrite(NV_BASE_SITEURL . $items[$key]['link'], true);
            }
        }
    }

    $tpl->assign('PAGE_URL', nv_url_rewrite($page_url, true));
    $tpl->assign('ITEMS', $items);
    $tpl->assign('GENERATE_PAGE', $generate_page);

    return $tpl->fetch('list.tpl');
}
