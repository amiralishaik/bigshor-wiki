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
    if (is_singular('wiki_article')) wp_enqueue_script('bsw-section-tools',get_stylesheet_directory_uri().'/assets/section-tools.js',array(),'23.11.0',true);
});
