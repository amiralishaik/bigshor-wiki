<?php
defined('ABSPATH') || exit;

function bsw_match_directory_article($id) {
    if (metadata_exists('post',$id,'_bsw_reader_article_id')) return;
    $record=get_post($id);
    if (!$record || $record->post_type!=='bsw_knowledge_entity' || $record->post_status!=='publish') return;
    $hits=get_posts(array('post_type'=>'wiki_article','post_status'=>'publish','has_password'=>false,'title'=>$record->post_title,'numberposts'=>2));
    if (count($hits)===1 && $hits[0]->post_name===$record->post_name)
        add_post_meta($id,'_bsw_reader_article_id',$hits[0]->ID,true);
}
add_action('after_switch_theme',static function () {
    $ids=get_posts(array('post_type'=>'bsw_knowledge_entity','post_status'=>'publish','fields'=>'ids','numberposts'=>-1));
    foreach ($ids as $id) bsw_match_directory_article($id);
});
add_action('save_post_bsw_knowledge_entity','bsw_match_directory_article');
add_action('add_meta_boxes_bsw_knowledge_entity',static function () {
    add_meta_box('wiki-article-match','Linked encyclopedia article',static function ($record) {
        wp_nonce_field('wiki-match-'.$record->ID,'wiki_match_nonce');
        $id=get_post_meta($record->ID,'_bsw_reader_article_id',true);
        echo '<label>Article ID <input type="number" min="1" name="wiki_match" value="'.esc_attr($id ?: '').'"></label>';
        if (!$id) echo '<p>No confirmed match. Select the article by ID after reviewing the record.</p>';
    },'bsw_knowledge_entity','side');
});
add_action('save_post_bsw_knowledge_entity',static function ($id) {
    if (!current_user_can('edit_post',$id) || !isset($_POST['wiki_match_nonce'],$_POST['wiki_match']) || !wp_verify_nonce(sanitize_key($_POST['wiki_match_nonce']),'wiki-match-'.$id)) return;
    $value=sanitize_text_field(wp_unslash($_POST['wiki_match']));
    if ($value==='') {update_post_meta($id,'_bsw_reader_article_id',0);return;}
    $article=get_post(absint($value));
    if ($article && $article->post_type==='wiki_article' && $article->post_status==='publish' && !$article->post_password)
        update_post_meta($id,'_bsw_reader_article_id',$article->ID);
},20);
add_filter('the_content',static function ($content) {
    if (!is_singular('bsw_knowledge_entity') || !in_the_loop() || !is_main_query() || post_password_required()) return $content;
    $id=(int)get_post_meta(get_the_ID(),'_bsw_reader_article_id',true);
    $article=$id ? get_post($id) : null;
    if (!$article || $article->post_type!=='wiki_article' || $article->post_status!=='publish' || $article->post_password) return $content;
    return '<p class="wiki-article-return"><a href="'.esc_url(get_permalink($article)).'">Read the encyclopedia article</a></p>'.$content;
},100);
function bsw_public_topic_total($topic) {
    $q=new WP_Query(array('post_type'=>'wiki_article','post_status'=>'publish','has_password'=>false,'posts_per_page'=>1,'fields'=>'ids','tax_query'=>array(array('taxonomy'=>'wiki_topic','field'=>'term_id','terms'=>$topic->term_id))));
    return (int)$q->found_posts;
}

add_filter('manage_bsw_knowledge_entity_posts_columns',static function ($columns) {
    $columns['wiki_match']='Article match';return $columns;
});
add_action('manage_bsw_knowledge_entity_posts_custom_column',static function ($column,$id) {
    if ($column!=='wiki_match') return;
    $linked=(int)get_post_meta($id,'_bsw_reader_article_id',true);
    if ($linked && get_post_status($linked)==='publish') echo esc_html(get_the_title($linked));
    else echo '<a href="'.esc_url(get_edit_post_link($id).'#wiki-article-match').'">Review match</a>';
},10,2);
