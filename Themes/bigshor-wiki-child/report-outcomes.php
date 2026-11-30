<?php
defined('ABSPATH') || exit;
function bsw_report_snapshot($id,$article) {
    return $id && bsw_revision_available(wp_get_post_revision($id),$article) && get_metadata('post',$id,'_bsw_public_reader_snapshot',true);
}
function bsw_report_revision_link($id,$article) {
    return bsw_report_snapshot($id,$article) ? '<a href="'.esc_url(add_query_arg('wiki_revision',$id,get_permalink($article))).'">Revision '.(int)$id.'</a>' : 'Unavailable';
}
function bsw_report_original($id) {
    $body=get_post_field('post_content',$id);
    return preg_match_all('/^Revision: (\d+)\b/m',$body,$matches) ? (int)end($matches[1]) : 0;
}
function bsw_report_decision($id,$outcome,$revision,$duplicate) {
    $target=(int)get_post_meta($id,'_bsw_target_post_id',true);
    $article=$target ? get_post($target) : null;
    if ($outcome==='resolved' && (!$article || !bsw_report_snapshot($revision,$article) || $revision<=bsw_report_original($id))) return false;
    if ($outcome==='duplicate' && (!$duplicate || $duplicate===$id || get_post_type($duplicate)!=='bsw_correction' || !current_user_can('edit_post',$duplicate) || get_post_meta($duplicate,'_bsw_report_status',true)==='duplicate' || (int)get_post_meta($duplicate,'_bsw_target_post_id',true)!==$target)) return false;
    if ($outcome==='duplicate' && get_posts(array('post_type'=>'bsw_correction','post_status'=>'private','meta_key'=>'_bsw_duplicate_of','meta_value'=>$id,'fields'=>'ids','numberposts'=>1))) return false;
    if (!in_array($outcome,array('resolved','duplicate','dismissed','reviewing'),true)) return false;
    update_post_meta($id,'_bsw_fix_revision',$outcome==='resolved' ? $revision : 0);
    update_post_meta($id,'_bsw_duplicate_of',$outcome==='duplicate' ? $duplicate : 0);
    update_post_meta($id,'_bsw_report_status',$outcome);
    return true;
}
add_action('add_meta_boxes_bsw_correction',static function () {
    add_meta_box('bsw_resolution','Editorial decision',static function ($post) {
        $target=get_post_meta($post->ID,'_bsw_target_post_id',true);
        $article=$target ? get_post($target) : null;
        wp_nonce_field('bsw-decision-'.$post->ID,'wiki_decision_nonce');
        echo '<p><label>Outcome <select name="wiki_outcome"><option value="">Keep current status</option><option value="reviewing">Reviewing</option><option value="resolved">Resolved by a published revision</option><option value="duplicate">Duplicate report</option><option value="dismissed">Dismissed</option></select></label></p>';
        echo '<p><label>Resulting revision <select name="wiki_fix"><option value="">Select revision</option>';
        if ($article) {
            bsw_published_revision($article);
            foreach (wp_get_post_revisions($target,array('meta_key'=>'_bsw_public_reader_snapshot','meta_value'=>'1')) as $rev)
                if (bsw_report_snapshot($rev->ID,$article) && $rev->ID!==bsw_report_original($post->ID))
                    echo '<option value="'.(int)$rev->ID.'">'.esc_html($rev->post_date.' · '.$rev->ID).'</option>';
        }
        echo '</select></label></p><p><label>Original report ID for duplicates <input type="number" min="1" name="wiki_duplicate"></label></p>';
    },'bsw_correction','normal','high');
});
add_action('save_post_bsw_correction',static function ($id) {
    if (empty($_POST['wiki_outcome']) || !current_user_can('edit_post',$id) || empty($_POST['wiki_decision_nonce']) || !wp_verify_nonce(sanitize_key($_POST['wiki_decision_nonce']),'bsw-decision-'.$id)) return;
    if (!bsw_report_decision($id,sanitize_key($_POST['wiki_outcome']),absint($_POST['wiki_fix'] ?? 0),absint($_POST['wiki_duplicate'] ?? 0)))
        add_filter('redirect_post_location',static function ($url) {return add_query_arg('wiki_decision_error',1,$url);});
});
add_action('admin_notices',static function () {
    if (isset($_GET['wiki_decision_error'])) echo '<div class="notice notice-error"><p>Decision was not saved. Choose a different public revision for this article or an original report for the same article.</p></div>';
});
add_filter('post_row_actions',static function ($actions,$post) {
    if ($post->post_type==='bsw_correction') {
        unset($actions['bsw_resolved'],$actions['bsw_reviewing'],$actions['bsw_dismissed']);
        if (current_user_can('edit_post',$post->ID)) $actions['wiki_decide']='<a href="'.esc_url(get_edit_post_link($post->ID).'#bsw_resolution').'">Record decision</a>';
    }
    return $actions;
},100,2);
add_action('admin_post_bsw_correction_status',static function () {
    $id=absint($_GET['post_id'] ?? 0);
    if ($id && get_post_type($id)==='bsw_correction' && current_user_can('edit_post',$id)) {
        wp_safe_redirect(get_edit_post_link($id,'raw').'#bsw_resolution');exit;
    }
},1);
add_filter('manage_bsw_correction_posts_columns',static function ($cols) {$cols['wiki_evidence']='Revision trail';return $cols;});
add_action('manage_bsw_correction_posts_custom_column',static function ($col,$id) {
    if ($col!=='wiki_evidence') return;
    $target=get_post_meta($id,'_bsw_target_post_id',true);$article=$target ? get_post($target) : null;
    echo 'Reported: '.bsw_report_revision_link(bsw_report_original($id),$article);
    $fix=(int)get_post_meta($id,'_bsw_fix_revision',true);
    if ($fix) echo '<br>Result: '.bsw_report_revision_link($fix,$article);
    $duplicate=(int)get_post_meta($id,'_bsw_duplicate_of',true);
    if ($duplicate && current_user_can('edit_post',$duplicate)) echo '<br><a href="'.esc_url(get_edit_post_link($duplicate)).'">Original report #'.$duplicate.'</a>';
},10,2);
