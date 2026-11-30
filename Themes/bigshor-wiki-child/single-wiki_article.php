<?php
defined('ABSPATH') || exit;
require_once __DIR__.'/article-reader.php';
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $url = get_permalink();
    $view = isset($_GET['reader_view']) && is_string($_GET['reader_view']) ? sanitize_key($_GET['reader_view']) : '';
    $talk = $view === 'talk';
    $history = $view === 'history' || isset($_GET['bsw_history']);
    $edit = isset($_GET['bsw_edit']);
    $snapshot = isset($_GET['wiki_revision']);
    $reader = !$talk && !$history && !$edit && !$snapshot;
    $rev_id = $reader ? bsw_published_revision(get_post()) : 0;
$parts = $reader && !post_password_required() ? bsw_reader_parts(apply_filters('the_content',get_the_content())) : array();
?>
<div class="wiki-vector-shell">
<?php if (!empty($parts['contents'])): ?><aside class="wiki-vector-toc" aria-label="Article contents"><?php echo $parts['contents']; ?></aside><?php endif; ?>
<div class="wiki-vector-paper">
<nav class="breadcrumbs screen-reader-text" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> › <a href="<?php echo esc_url(get_post_type_archive_link('wiki_article')); ?>">Articles</a> › <?php $topics = get_the_terms($id,'wiki_topic');
if ($topics && !is_wp_error($topics)) {
    usort($topics,static function($a,$b){return $a->count <=> $b->count ?: $a->term_id <=> $b->term_id;});
    $topic_url = get_term_link($topics[0]);
    if (!is_wp_error($topic_url)) echo '<a href="'.esc_url($topic_url).'">'.esc_html($topics[0]->name).'</a> › ';
} the_title(); ?></nav>
<h1 id="article-title" tabindex="-1" class="page-title"><?php the_title(); ?></h1>
<?php if (post_password_required()) { echo get_the_password_form(); echo '</div></div>'; continue; } ?>
<nav class="wiki-reading-actions <?php if ($reader) echo 'wiki-has-phone-tools'; ?>" aria-label="Article tools">
<a href="<?php echo esc_url($url); ?>" <?php if($reader) echo 'aria-current="page"'; ?>>Article</a>
<a href="<?php echo esc_url(add_query_arg('reader_view','talk',$url)); ?>" <?php if($talk) echo 'aria-current="page"'; ?>>Talk</a>
<a class="wiki-read-tab" href="<?php echo esc_url($url); ?>" <?php if($reader) echo 'aria-current="page"'; ?>>Read</a>
<?php if(current_user_can('edit_post',$id)): ?><a href="<?php echo esc_url(add_query_arg('bsw_edit',$id,$url)); ?>">Edit</a><?php endif; ?>
<a href="<?php echo esc_url(add_query_arg('reader_view','history',$url)); ?>" <?php if($history) echo 'aria-current="page"'; ?>>View history</a>
<?php if ($reader && !empty($parts['references'])): ?><a href="#<?php echo esc_attr($parts['references']); ?>">References</a><?php endif; ?>
<?php if ($reader): ?>
<div class="wiki-phone-toolbar" aria-label="Reading actions">
<a href="<?php echo esc_url(home_url('/wiki-languages/')); ?>" aria-label="Languages" title="Languages"><?php echo bsw_reader_symbol('translation'); ?></a>
<button type="button" data-bsw-print aria-label="Print or save PDF" title="Print or save PDF"><?php echo bsw_reader_symbol('download'); ?></button>
<button type="button" data-phone-save aria-label="Save on this device" aria-pressed="false" title="Save on this device"><?php echo bsw_reader_symbol('bookmark'); ?></button>
<a href="<?php echo esc_url(current_user_can('edit_post',$id) ? add_query_arg('bsw_edit',$id,$url) : (shortcode_exists('bigshor_correction_form') ? '#wiki-correction' : home_url('/contribute/'))); ?>" aria-label="Edit or suggest a correction" title="Edit or suggest a correction"><?php echo bsw_reader_symbol('edit'); ?></a>
<button type="button" data-phone-share aria-label="Share article" title="Share article"><?php echo bsw_reader_symbol('share-alt2'); ?></button>
</div>
<?php endif; ?>
<?php if ($reader): ?><details class="wiki-more-tools"><summary aria-label="Article tools">Tools</summary><div class="wiki-tools-list">
<a class="wiki-phone-extra" href="<?php echo esc_url(add_query_arg('reader_view','history',$url)); ?>">View history</a><?php if (!empty($parts['references'])): ?><a class="wiki-phone-extra" href="#<?php echo esc_attr($parts['references']); ?>">References</a><?php endif; ?><a href="#wiki-citation">Cite this page</a><button type="button" data-wiki-copy="<?php echo esc_attr($url); ?>" hidden>Copy article link</button><?php if($rev_id): ?> <a href="<?php echo esc_url(add_query_arg('wiki_revision',$rev_id,$url)); ?>">Revision link</a><?php endif; ?><button type="button" data-bsw-print>Print / Save PDF</button><a href="<?php echo esc_url(add_query_arg('reader_panel','info',$url)); ?>#wiki-page-info" data-reader-panel="wiki-page-info">Page information</a>
<?php if (shortcode_exists('bigshor_correction_form')): ?><a href="<?php echo esc_url(add_query_arg('reader_panel','correction',$url)); ?>#wiki-correction" data-reader-panel="wiki-correction">Suggest a correction</a><?php endif; ?>
</div></details><?php endif; ?></nav>
<?php if ($talk): ?><section id="comments"><?php if(shortcode_exists('bigshor_wiki_discussion')) echo do_shortcode('[bigshor_wiki_discussion]'); else comments_template(); ?></section>
<?php elseif ($snapshot):
$r = wp_get_post_revision(absint($_GET['wiki_revision']));
if (bsw_revision_available($r,get_post()) && get_metadata('post',$r->ID,'_bsw_public_reader_snapshot',true)) {
    echo '<section><h2>Saved revision</h2><p>Revision '.(int)$r->ID.' · <time datetime="'.esc_attr(str_replace(' ','T',$r->post_date_gmt).'Z').'">'.esc_html(get_date_from_gmt($r->post_date_gmt,'F j, Y, H:i T')).'</time> · <a href="'.esc_url($url).'">Read the current article</a></p><h3>'.esc_html($r->post_title).'</h3>'.wp_kses_post(wpautop(strip_shortcodes($r->post_content))).'</section>';
} else { echo '<p>This revision is unavailable.</p>'; }
elseif ($history):
    require __DIR__.'/revision-history.php';
elseif ($edit): the_content(); else: ?>
<article id="article-content" class="article-body bsw-article-content wiki-reading-body" aria-labelledby="article-title"><?php echo $parts['infobox'] ?? ''; bsw_geography_panel(get_post(),!empty($parts['infobox']) || strpos($parts['body'],'wiki-infobox')!==false || strpos($parts['body'],'bsw45-infobox')!==false); if (!empty($parts['lead'])) echo '<div class="wiki-reading-lead">'.$parts['lead'].'</div>'; echo $parts['body']; wp_link_pages(); ?></article>
<?php $terms=get_the_term_list($id,'wiki_topic','',' · '); if($terms && !is_wp_error($terms)) echo '<p class="wiki-reader-topics">Topics · '.wp_kses_post($terms).'</p>'; ?>
<?php $cite_url = $rev_id ? add_query_arg('wiki_revision',$rev_id,$url) : $url;
$citation = get_the_title().'. BIGSHOR Wiki. Updated '.get_the_modified_date().'. '.$cite_url; ?>
<section id="wiki-citation"><h2>Cite this page</h2><p><?php echo esc_html(get_the_title().'. BIGSHOR Wiki. Updated '.get_the_modified_date().'. '); ?><a href="<?php echo esc_url($cite_url); ?>"><?php echo $rev_id ? 'Saved revision '.(int)$rev_id : esc_html($url); ?></a></p><button type="button" data-wiki-copy="<?php echo esc_attr($citation); ?>" hidden>Copy citation</button></section>
<p class="screen-reader-text" role="status" id="wiki-copy-status"></p>
<?php $records=get_posts(array('post_type'=>'bsw_knowledge_entity','post_status'=>'publish','has_password'=>false,'numberposts'=>2,'meta_key'=>'_bsw_reader_article_id','meta_value'=>$id));
if (count($records)===1): $record=$records[0]; ?>
<p class="wiki-directory-record"><a href="<?php echo esc_url(get_permalink($record)); ?>">View the directory record for <?php the_title(); ?></a></p>
<?php endif; ?>
<?php bsw_reader_related($id,get_post_field('post_content',$id)); ?>
<?php if (!empty($topic_url) && !is_wp_error($topic_url)): ?><p><a href="<?php echo esc_url($topic_url); ?>">Browse all <?php echo esc_html($topics[0]->name); ?></a></p><?php endif; ?>
<details id="wiki-page-info" <?php if (bsw_filter_value('reader_panel') === 'info') echo 'open'; ?>><summary>Page information</summary><p>First published <?php echo esc_html(get_the_date()); ?> · By <?php the_author_posts_link(); ?></p></details>
<?php if (shortcode_exists('bigshor_correction_form')): ?><details id="wiki-correction" <?php if(bsw_filter_value('reader_panel') === 'correction' || isset($_GET['bsw_correction']) || bsw_filter_value('section_note')) echo 'open'; ?>><summary>Suggest a correction</summary><?php $form = do_shortcode('[bigshor_correction_form post_id="'.$id.'"]');
$context_fields = '<label for="wiki-correction-section">Article section (optional)</label><input type="text" id="wiki-correction-section" name="wiki_section" maxlength="250" value="'.esc_attr(bsw_filter_value('section_note')).'"><input type="hidden" name="wiki_report_revision" value="'.(int)$rev_id.'">';
echo str_replace('<label for="bsw-correction-message">',$context_fields.'<label for="bsw-correction-message">',$form); ?></details><?php endif; ?>
<?php if (!empty($parts['contents'])): ?><p class="wiki-top-link"><a href="#article-title">Back to top ↑</a></p><?php endif; ?>
<?php endif; ?>
<?php if (!$snapshot): ?><p class="wiki-updated"><a href="<?php echo esc_url(add_query_arg('reader_view','history',$url)); ?>">Last updated <time datetime="<?php echo esc_attr(get_the_modified_date('c')); ?>"><?php echo esc_html(get_the_modified_date()); ?></time> ›</a></p><?php endif; ?>
</div><aside class="wiki-vector-appearance" aria-label="Reading appearance"></aside></div>
<?php endwhile; get_footer(); ?>
