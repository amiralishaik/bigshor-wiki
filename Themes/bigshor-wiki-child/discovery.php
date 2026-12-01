<?php
defined('ABSPATH') || exit;

function bsw_filter_value($key) {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}

add_action('pre_get_posts', static function ($query) {
    if (is_admin() || !$query->is_main_query()) return;
    if ($query->is_search() && !isset($_GET['post_type'])) {
        $types = (array)$query->get('post_type');
        if ($types && post_type_exists('bsw_knowledge_entity')) {
            $query->set('post_type',array_unique(array_merge($types,array('bsw_knowledge_entity'))));
        }
    }
    if (!$query->is_post_type_archive(array('wiki_article','bsw_knowledge_entity'))) return;
    $query->set('s',bsw_filter_value('keywords'));
    $query->set('has_password',false);
    $query->set('posts_per_page',10);
    $recent = bsw_filter_value('sort') === 'updated';
    $query->set('orderby',$recent ? array('modified'=>'DESC','ID'=>'DESC') : array('title'=>'ASC','ID'=>'ASC'));
    if ($query->is_post_type_archive('wiki_article') && ($topic = bsw_filter_value('subject'))) {
        $query->set('tax_query',array(array('taxonomy'=>'wiki_topic','field'=>'slug','terms'=>sanitize_title($topic))));
    }
    if (bsw_filter_value('list_page')) $query->set('paged',max(1,absint(bsw_filter_value('list_page'))));
},30);

add_action('wp_enqueue_scripts',static function () {
    wp_enqueue_script('bsw-section-tools',get_stylesheet_directory_uri().'/assets/section-tools.js',array(),'23.19.0',true);
});

// Fixed reader interface symbols, independent of icon fonts and remote assets.
function bsw_reader_symbol($name) {
    $paths = array(
        'home' => '<path d="m2 11 10-9 10 9M5 9v12h5v-7h4v7h5V9"/>',
        'random' => '<rect x="3" y="3" width="18" height="18"/><path d="M7 7h1m8 0h1m-6 5h1m-5 5h1m8 0h1"/>',
        'pin' => '<path d="M20 9c0 5-8 13-8 13S4 14 4 9a8 8 0 1 1 16 0z"/><circle cx="12" cy="9" r="2"/>',
        'settings' => '<circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/>',
        'search' => '<circle cx="10" cy="10" r="6.5"/><path d="m15 15 6 6"/>',
        'admin-users' => '<circle cx="12" cy="7" r="3.5"/><path d="M4 21v-2a8 6 0 0 1 16 0v2z"/>',
        'translation' => '<path d="M2 5h12M8 2v3m3 0c-1 6-4 9-9 12m2-9c2 3 4 5 8 7m1 6 4-11 5 11m-7-4h5"/>',
        'download' => '<path d="M12 2v13m-5-5 5 5 5-5M3 19v2h18v-2"/>',
        'bookmark' => '<path d="M5 3h14v18l-7-5-7 5z"/>',
        'edit' => '<path d="m4 15-1 6 6-1L21 8l-5-5zM13 6l5 5"/>',
        'share-alt2' => '<path d="m14 3 7 7-7 7v-4c-5 0-9 2-12 7 1-8 4-12 12-13z"/>',
        'format-image' => '<rect x="2" y="3" width="20" height="18" rx="1"/><circle cx="8" cy="8" r="1"/><path d="m3 18 5-5 3 3 5-7 5 7"/>'
    );
    return '<svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$paths[$name].'</svg>';
}
