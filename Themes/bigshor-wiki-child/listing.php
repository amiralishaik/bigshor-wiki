<?php
defined('ABSPATH') || exit;
get_header();
global $wp_query;
$directory = is_post_type_archive('bsw_knowledge_entity');
$title = $directory ? 'Directory' : 'All articles';
$label = $directory ? 'Search the directory' : 'Search articles';
$url = get_post_type_archive_link($directory ? 'bsw_knowledge_entity' : 'wiki_article');
$topics = get_terms(array('taxonomy'=>'wiki_topic','hide_empty'=>true));
if (is_wp_error($topics)) $topics = array();
?>
<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> › <?php echo esc_html($title); ?></nav>
<h1 class="page-title"><?php echo esc_html($title); ?></h1>
<?php if ($directory): ?>
<nav class="wiki-directory-groups" aria-label="Browse entities by topic">
<?php foreach (array('People'=>array('people','founders'),'Organisations'=>array('companies','business-groups','education-and-research','government-and-public-institutions'),'Places'=>array('cities','states')) as $group=>$slugs): ?>
<div><strong><?php echo esc_html($group); ?></strong><?php foreach ($topics as $topic):
if (in_array($topic->slug,$slugs,true) && !is_wp_error($link=get_term_link($topic))): ?>
<a href="<?php echo esc_url($link); ?>"><?php echo esc_html($topic->name); ?></a>
<?php endif; endforeach; ?></div><?php endforeach; ?></nav>
<?php endif; ?>
<form role="search" aria-label="<?php echo esc_attr($label); ?>" class="wiki-filter-form" action="<?php echo esc_url($url); ?>" method="get">
<label><?php echo esc_html($label); ?><input name="keywords" type="search" value="<?php echo esc_attr(bsw_filter_value('keywords')); ?>"></label>
<?php if (!$directory): ?><label>Topic<select name="subject"><option value="">All topics</option><?php foreach ($topics as $topic): ?><option value="<?php echo esc_attr($topic->slug); ?>" <?php selected(bsw_filter_value('subject'),$topic->slug); ?>><?php echo esc_html($topic->name); ?></option><?php endforeach; ?></select></label><?php endif; ?>
<label>Sort by<select name="sort"><option value="az">A–Z</option><option value="updated" <?php selected(bsw_filter_value('sort'),'updated'); ?>>Recently updated</option></select></label>
<button type="submit">Search</button><?php if (bsw_filter_value('keywords') || bsw_filter_value('subject') || bsw_filter_value('sort')==='updated'): ?><a href="<?php echo esc_url($url); ?>">Clear filters</a><?php endif; ?></form>
<?php
$page=max(1,(int)$wp_query->get('paged'));
$total=(int)$wp_query->found_posts;
if (have_posts()):
$start=($page-1)*(int)$wp_query->get('posts_per_page')+1;
$range=sprintf('Showing %s–%s of %s %s',number_format_i18n($start),number_format_i18n($start+$wp_query->post_count-1),number_format_i18n($total),$directory ? 'directory records' : 'articles'); ?>
<p class="wiki-result-range"><?php echo esc_html($range); ?></p>
<ul class="wiki-result-list"><?php while (have_posts()): the_post(); ?><li><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()),28)); ?></p></li><?php endwhile; ?></ul>
<?php if ($wp_query->max_num_pages>1): ?><nav aria-label="Results pages"><p class="wiki-result-range"><?php echo esc_html($range); ?></p><?php
$args=array_filter(array('keywords'=>bsw_filter_value('keywords'),'subject'=>bsw_filter_value('subject'),'sort'=>bsw_filter_value('sort')));
echo wp_kses_post(paginate_links(array('base'=>str_replace('987654','%#%',add_query_arg('list_page',987654,$url)),'format'=>'','current'=>$page,'total'=>$wp_query->max_num_pages,'add_args'=>$args,'type'=>'list')));
?></nav><?php endif; else: ?><p>No matching <?php echo $directory ? 'directory records' : 'articles'; ?>. Try another keyword or <a href="<?php echo esc_url($url); ?>">clear the filters</a>.</p><?php endif; get_footer(); ?>
