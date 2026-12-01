<?php
/** BIGSHOR Wiki child theme v23.6.0: brand-only layer. */
if (!defined('ABSPATH')) { exit; }
if (!function_exists('bigshor_wiki_child_enqueue_styles')) {
function bigshor_wiki_child_enqueue_styles() {
    $parent = wp_get_theme(get_template());
    $parent_version = $parent->get('Version') ?: '23.5.0';
    $child_file = get_stylesheet_directory() . '/style.css';
    $child_version = file_exists($child_file) ? (string) filemtime($child_file) : (wp_get_theme()->get('Version') ?: '23.5.0');
    wp_enqueue_style('bigshor-wiki-child-style', get_stylesheet_uri(), array('bigshor-wiki-core'), $child_version ?: $parent_version);
}
}
add_action('wp_enqueue_scripts', 'bigshor_wiki_child_enqueue_styles', 20);

require_once __DIR__ . '/article-reader.php';

add_action('wp', static function () {
    if (!is_singular('wiki_article')) return;
    remove_action('wp_head','bsw_theme_social_metadata',8);
    remove_action('wp_head',array('BSW_Phases_11_15_Platform','seo_meta'),2);
});

// Keep legacy links working while preserving the original records and their histories.
function bsw_article_redirects() {
    return array(3083=>1312,3089=>1294,3101=>1330,3107=>1324,3113=>1318,3179=>1571,3221=>1583,3377=>2117);
}
add_action('template_redirect', static function () {
    if (!is_singular('wiki_article') || is_preview() || isset($_GET['bsw_edit']) || isset($_GET['bsw_history']) || isset($_GET['wiki_talk'])) return;
    $old = get_queried_object(); $map = bsw_article_redirects();
    if (!isset($map[$old->ID])) return;
    $new = get_post($map[$old->ID]);
    if ($new && $new->post_type === $old->post_type && $new->post_title === $old->post_title && $new->post_status === 'publish' && !$new->post_password) {
        wp_safe_redirect(get_permalink($new),301); exit;
    }
});

function bsw_revision_available($revision,$article) {
    return $revision && $article && $revision->post_type === 'revision' && (int)$revision->post_parent === (int)$article->ID
        && $article->post_status === 'publish' && !$article->post_password && !wp_is_post_autosave($revision)
        && !get_post_meta($revision->ID,'_bsw51_suppressed',true) && !get_post_meta($revision->ID,'_bsw55_suppressed',true);
}
function bsw_published_revision($article) {
    $list = wp_get_post_revisions($article->ID,array('posts_per_page'=>1));
    $r = reset($list);
    if (!bsw_revision_available($r,$article) || $r->post_title !== $article->post_title || $r->post_content !== $article->post_content) return 0;
    if (!get_metadata('post',$r->ID,'_bsw_public_reader_snapshot',true))
        add_metadata('post',$r->ID,'_bsw_public_reader_snapshot',1,true);
    return $r->ID;
}

// Exclude confirmed aliases from reader-facing lists; retain both records in administration.
add_action('pre_get_posts', static function ($query) {
    if (is_admin() || $query->is_singular() || (defined('REST_REQUEST') && REST_REQUEST)) return;
    $type = $query->get('post_type');
    if ($type !== 'wiki_article' && !$query->is_tax('wiki_topic') && !$query->is_search()) return;
    static $aliases = null;
    if ($aliases === null) {
        $aliases = array();
        foreach (bsw_article_redirects() as $old_id=>$new_id) {
            $old = get_post($old_id); $new = get_post($new_id);
            if ($old && $new && $old->post_type === 'wiki_article' && $new->post_type === 'wiki_article' && $old->post_title === $new->post_title && $new->post_status === 'publish' && !$new->post_password) $aliases[] = $old_id;
        }
    }
    $include = $query->get('post__in');
    if ($include) {
        $remaining = array_diff((array)$include,$aliases);
        $query->set('post__in', $remaining ? array_values($remaining) : array(0));
    } else {
        $query->set('post__not_in', array_unique(array_merge((array)$query->get('post__not_in'),$aliases)));
    }
});

add_action('post_updated', static function ($id,$after,$before) {
    if ($after->post_type !== 'wiki_article' || ($after->post_title === $before->post_title && $after->post_content === $before->post_content)) return;
    if (in_array(get_post_meta($id,'_bsw_v13_verification',true),array('reviewed','fact_checked'),true)) {
        update_post_meta($id,'_bsw_v13_verification','in_review');
    }
},20,3);

function bsw_discovery_navigation() {
    $destinations = array(
        array('Home', '/', is_front_page()),
        array('All articles', '/wiki/', is_post_type_archive('wiki_article') || is_singular('wiki_article')),
        array('Browse topics', '/browse-topics/', is_page('browse-topics') || is_tax('wiki_topic')),
        array('Directory', '/knowledge-entities/', is_post_type_archive('bsw_knowledge_entity') || is_singular('bsw_knowledge_entity') || is_page('knowledge-entities')),
        array('Community', '/community-portal/', is_page('community-portal')),
    );
    echo '<ul class="mw-primary-menu wiki-reader-menu">';
    foreach ($destinations as $destination) {
        list($label, $path, $active) = $destination;
        printf('<li><a href="%s"%s>%s</a></li>', esc_url(home_url($path)), $active ? ' aria-current="location"' : '', esc_html($label));
    }
    echo '</ul>';
}

require_once __DIR__.'/discovery.php';

// Core validates the reader's own message before inserting the private report.
add_filter('wp_insert_post_data', static function ($data,$postarr) {
    if ($data['post_type'] !== 'bsw_correction' || $data['post_status'] !== 'private'
        || !(doing_action('admin_post_nopriv_bsw_submit_correction') || doing_action('admin_post_bsw_submit_correction'))
        || !isset($_POST['wiki_report_revision'])) return $data;
    $article_id = absint($postarr['meta_input']['_bsw_target_post_id'] ?? 0);
    $article = get_post($article_id);
    if (!$article || $article->post_type !== 'wiki_article') return $data;
    $context = "Article: ".get_permalink($article);
    $revision_id = is_scalar($_POST['wiki_report_revision']) ? absint($_POST['wiki_report_revision']) : 0;
    $revision = $revision_id ? wp_get_post_revision($revision_id) : false;
    if (bsw_revision_available($revision,$article) && get_metadata('post',$revision_id,'_bsw_public_reader_snapshot',true)) {
        $context .= "\nRevision: ".$revision_id." · ".add_query_arg('wiki_revision',$revision_id,get_permalink($article));
    }
    if (isset($_POST['wiki_section']) && is_string($_POST['wiki_section'])) {
        $section = wp_html_excerpt(sanitize_text_field(wp_unslash($_POST['wiki_section'])),250);
        if ($section !== '') $context .= "\nSection: ".$section;
    }
    $data['post_content'] .= wp_slash("\n\n".$context);
    return $data;
},10,2);

require_once __DIR__.'/article-links.php';
require_once __DIR__.'/report-outcomes.php';
