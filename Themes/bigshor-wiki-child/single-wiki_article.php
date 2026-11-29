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
?>
<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> › <a href="<?php echo esc_url(get_post_type_archive_link('wiki_article')); ?>">Articles</a> › <?php $topics = get_the_terms($id,'wiki_topic');
if ($topics && !is_wp_error($topics)) {
    usort($topics,static function($a,$b){return $a->count <=> $b->count ?: $a->term_id <=> $b->term_id;});
    $topic_url = get_term_link($topics[0]);
    if (!is_wp_error($topic_url)) echo '<a href="'.esc_url($topic_url).'">'.esc_html($topics[0]->name).'</a> › ';
} the_title(); ?></nav>
<h1 id="article-title" tabindex="-1" class="page-title"><?php the_title(); ?></h1>
<?php if (post_password_required()) { echo get_the_password_form(); continue; }
$parts = $reader ? bsw_reader_parts(apply_filters('the_content',get_the_content())) : array('lead'=>'','body'=>'');
if ($parts['lead']) echo '<div class="wiki-reading-lead">'.$parts['lead'].'</div>';
?>
<?php if (!$snapshot): ?><p class="wiki-updated">Last updated <time datetime="<?php echo esc_attr(get_the_modified_date('c')); ?>"><?php echo esc_html(get_the_modified_date()); ?></time></p><?php endif; ?>
<nav class="wiki-reading-actions" aria-label="Article tools">
<a href="<?php echo esc_url($url); ?>" <?php if($reader) echo 'aria-current="page"'; ?>>Read</a>
<a href="<?php echo esc_url(add_query_arg('reader_view','talk',$url)); ?>" <?php if($talk) echo 'aria-current="page"'; ?>>Discussion</a>
<a href="<?php echo esc_url(add_query_arg('reader_view','history',$url)); ?>" <?php if($history) echo 'aria-current="page"'; ?>>View history</a>
<?php if(current_user_can('edit_post',$id)): ?><a href="<?php echo esc_url(add_query_arg('bsw_edit',$id,$url)); ?>">Edit</a><?php endif; ?>
<?php if ($reader && !empty($parts['references'])): ?><a href="#<?php echo esc_attr($parts['references']); ?>">References</a><?php endif; ?>
<?php if ($reader): ?><details><summary>Tools</summary><div class="wiki-tools-list">
<a href="#wiki-citation">Cite this page</a><button type="button" data-wiki-copy="<?php echo esc_attr($url); ?>" hidden>Copy article link</button><?php if($rev_id): ?> <a href="<?php echo esc_url(add_query_arg('wiki_revision',$rev_id,$url)); ?>">Revision link</a><?php endif; ?><button type="button" data-bsw-print>Print / Save PDF</button><a href="#wiki-page-info">Page information</a>
<?php if (shortcode_exists('bigshor_correction_form')): ?><a href="#wiki-correction">Suggest a correction</a><?php endif; ?>
</div></details><?php endif; ?></nav>
<?php if ($talk): ?><section id="comments"><?php if(shortcode_exists('bigshor_wiki_discussion')) echo do_shortcode('[bigshor_wiki_discussion]'); else comments_template(); ?></section>
<?php elseif ($snapshot):
$r = wp_get_post_revision(absint($_GET['wiki_revision']));
if (bsw_revision_available($r,get_post()) && get_metadata('post',$r->ID,'_bsw_public_reader_snapshot',true)) {
    echo '<section><h2>Saved revision</h2><p>Revision '.(int)$r->ID.' · <time datetime="'.esc_attr(str_replace(' ','T',$r->post_date_gmt).'Z').'">'.esc_html(get_date_from_gmt($r->post_date_gmt,'F j, Y, H:i T')).'</time> · <a href="'.esc_url($url).'">Read the current article</a></p><h3>'.esc_html($r->post_title).'</h3>'.wp_kses_post(wpautop(strip_shortcodes($r->post_content))).'</section>';
} else { echo '<p>This revision is unavailable.</p>'; }
elseif ($history):
    bsw_published_revision(get_post());
    $revisions = wp_get_post_revisions($id,array('meta_key'=>'_bsw_public_reader_snapshot','meta_value'=>'1','posts_per_page'=>-1));
    echo '<section><h2>Published revision history</h2>';
    $items = array();
    foreach ($revisions as $revision) {
        if (!bsw_revision_available($revision,get_post())) continue;
        $revision_url = add_query_arg('wiki_revision',$revision->ID,$url);
        $label = get_date_from_gmt($revision->post_date_gmt,'F j, Y H:i:s').' · Revision '.$revision->ID;
        $items[] = '<li><a href="'.esc_url($revision_url).'">'.esc_html($label).'</a></li>';
    }
    echo $items ? '<ol>'.implode('',$items).'</ol>' : '<p>No public revisions have been saved yet.</p>';
    echo '</section>';
elseif ($edit): the_content(); else: ?>
<article id="article-content" class="article-body bsw-article-content wiki-reading-body" aria-labelledby="article-title"><?php echo $parts['contents'] ?? ''; bsw_geography_panel(get_post(),strpos($parts['body'],'wiki-infobox')!==false || strpos($parts['body'],'bsw45-infobox')!==false); echo $parts['body']; wp_link_pages(); ?></article>
<?php $terms=get_the_term_list($id,'wiki_topic','',' · '); if($terms && !is_wp_error($terms)) echo '<p class="wiki-reader-topics">Topics · '.wp_kses_post($terms).'</p>'; ?>
<?php $cite_url = $rev_id ? add_query_arg('wiki_revision',$rev_id,$url) : $url;
$citation = get_the_title().'. BIGSHOR Wiki. Updated '.get_the_modified_date().'. '.$cite_url; ?>
<section id="wiki-citation"><h2>Cite this page</h2><p><?php echo esc_html(get_the_title().'. BIGSHOR Wiki. Updated '.get_the_modified_date().'. '); ?><a href="<?php echo esc_url($cite_url); ?>"><?php echo $rev_id ? 'Saved revision '.(int)$rev_id : esc_html($url); ?></a></p><button type="button" data-wiki-copy="<?php echo esc_attr($citation); ?>" hidden>Copy citation</button></section>
<p class="screen-reader-text" role="status" id="wiki-copy-status"></p>
<?php bsw_reader_related($id,get_post_field('post_content',$id)); ?>
<details id="wiki-page-info"><summary>Page information</summary><p>First published <?php echo esc_html(get_the_date()); ?> · By <?php the_author_posts_link(); ?></p></details>
<?php if (shortcode_exists('bigshor_correction_form')): ?><details id="wiki-correction" <?php if(isset($_GET['bsw_correction']) || bsw_filter_value('section_note')) echo 'open'; ?>><summary>Suggest a correction</summary><?php $form = do_shortcode('[bigshor_correction_form post_id="'.$id.'"]');
$context = 'Article: '.get_the_title().' · '.$url."\n".($rev_id ? 'Revision: '.$rev_id : 'Last updated: '.get_the_modified_date('c'))."\nSection: ".bsw_filter_value('section_note')."\nCorrection: ";
echo preg_replace_callback('~(<textarea[^>]+name="correction_message"[^>]*>)(</textarea>)~', static function ($m) use ($context) { return $m[1].esc_textarea($context).$m[2]; }, $form); ?></details><?php endif; ?>
<?php if (!empty($parts['contents'])): ?><p class="wiki-top-link"><a href="#article-title">Back to top ↑</a></p><?php endif; ?>
<?php endif; endwhile; get_footer(); ?>
