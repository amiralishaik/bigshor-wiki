<?php
/** BIGSHOR Wiki encyclopedia portal. */
if (!defined('ABSPATH')) exit;
get_header();
$counts = wp_count_posts('wiki_article'); $published = $counts && isset($counts->publish) ? (int)$counts->publish : 0;
$topics = get_terms(array('taxonomy'=>'wiki_topic', 'hide_empty'=>true, 'orderby'=>'count', 'order'=>'DESC', 'number'=>0));
if (is_wp_error($topics)) $topics = array();
$featured = new WP_Query(array(
    'post_type'=>'wiki_article', 'post_status'=>'publish', 'has_password'=>false,
    'posts_per_page'=>1, 'no_found_rows'=>true,
    'meta_query'=>array(
        array('key'=>'_bsw_featured','value'=>'1'),
        array('key'=>'_bsw_v13_verification','value'=>array('reviewed','fact_checked'),'compare'=>'IN')
    ),
));
$recent = new WP_Query(array('post_type'=>'wiki_article','post_status'=>'publish','has_password'=>false,'posts_per_page'=>5,'orderby'=>'modified','order'=>'DESC','post__not_in'=>wp_list_pluck($featured->posts,'ID'),'no_found_rows'=>true));
$popular = new WP_Query(array('post_type'=>'wiki_article','post_status'=>'publish','has_password'=>false,'comment_count'=>array('value'=>0,'compare'=>'>'),'posts_per_page'=>6,'orderby'=>'comment_count','order'=>'DESC','no_found_rows'=>true));
?>
<section class="wiki-portal" aria-labelledby="portal-title">
 <div class="wiki-portal-lead">
  <h1 id="portal-title">Explore the<br><em>encyclopedia.</em></h1>
  <p>Search published articles on people, places and organisations.</p>
  <form role="search" method="get" class="wiki-portal-search" aria-label="Article search" action="<?php echo esc_url(home_url('/')); ?>">
   <label class="screen-reader-text" for="bsw-home-q">Search the encyclopedia</label>
   <input id="bsw-home-q" type="search" name="s" placeholder="Search articles" value="<?php echo esc_attr(get_search_query()); ?>">
   <input type="hidden" name="post_type" value="wiki_article"><button type="submit">Search</button>
  </form>
  <nav class="wiki-portal-shortcuts" aria-label="Article discovery"><a href="<?php echo esc_url(home_url('/a-z-index/')); ?>">A–Z index</a><a href="<?php echo esc_url(home_url('/random-article/')); ?>">Random article</a><a href="<?php echo esc_url(home_url('/wiki-search/')); ?>">Advanced search</a></nav>
 </div>
 <nav class="wiki-subjects" aria-labelledby="wiki-subject-title">
  <h2 id="wiki-subject-title">Browse topics</h2>
  <ul><?php
  $children = array('people'=>'founders','companies'=>'startups-and-scaleups','government-and-public-institutions'=>'ministries');
  $by_slug = array_column($topics,null,'slug');
  $shown = 0;
  foreach ($topics as $topic) :
      if (in_array($topic->slug,$children,true) || $shown >= 6) continue;
      ++$shown;
      $link = get_term_link($topic);
      if (is_wp_error($link)) continue; ?>
   <li><a href="<?php echo esc_url($link); ?>"><span><?php echo esc_html($topic->name); ?></span><small><?php echo esc_html(number_format_i18n(bsw_public_topic_total($topic))); ?><span class="screen-reader-text"> articles</span></small></a><?php $sub = $by_slug[$children[$topic->slug] ?? ''] ?? null;
   if ($sub && !is_wp_error($sub_url = get_term_link($sub))) : ?><a class="wiki-subtopic" href="<?php echo esc_url($sub_url); ?>"><?php echo esc_html($sub->name); ?></a><?php endif; ?></li>
  <?php endforeach; ?></ul>
  <a class="wiki-all-topics" href="<?php echo esc_url(home_url('/browse-topics/')); ?>">View all topics <span aria-hidden="true">→</span></a>
  <a class="wiki-all-topics" href="<?php echo esc_url(home_url('/knowledge-entities/')); ?>">Directory →</a>
 </nav>
</section>
<div class="bsw-home-main-grid">
 <?php if ($featured->have_posts()) : ?><section class="mw-panel bsw-home-featured"><div class="bsw-section-heading"><h2>Featured article</h2><a href="<?php echo esc_url(home_url('/featured-articles/')); ?>">More featured articles</a></div>
 <?php if($featured->have_posts()):while($featured->have_posts()):$featured->the_post(); ?><div class="bsw-featured-layout"><?php if(has_post_thumbnail()):?><a class="bsw-featured-image" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('large'); ?></a><?php endif; ?><div><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(wp_trim_words(get_the_excerpt()?:wp_strip_all_tags(get_the_content()),65)); ?></p><a class="bsw-read-more" href="<?php the_permalink(); ?>">Read the full article →</a></div></div><?php endwhile;else:?><p>Featured articles will appear here when selected by editors.</p><?php endif;wp_reset_postdata(); ?></section><?php endif; ?>
 <section class="mw-panel bsw-home-recent"><div class="bsw-section-heading"><h2>Recently updated</h2><a href="<?php echo esc_url(home_url('/recent-changes/')); ?>">View all recent changes</a></div><?php if($recent->have_posts()):?><ul class="bsw-home-list bsw-recent-list"><?php while($recent->have_posts()):$recent->the_post();?><li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><time datetime="<?php echo esc_attr(get_the_modified_date('c')); ?>">Updated <?php echo esc_html(get_the_modified_date()); ?></time><p><?php echo esc_html(wp_trim_words(get_the_excerpt()?:wp_strip_all_tags(get_the_content()),20));?></p></li><?php endwhile;?></ul><?php else:?><p>New articles will appear here.</p><?php endif;wp_reset_postdata();?></section>
 <?php
 $facts = new WP_Query(array(
     'post_type'=>'bsw_portal_item', 'post_status'=>'publish', 'has_password'=>false,
     'posts_per_page'=>5, 'no_found_rows'=>true,
     'meta_query'=>array(
         array('key'=>'_bsw_portal_kind','value'=>'did_you_know'),
         array('key'=>'_bsw_portal_source','value'=>'','compare'=>'!=')
     ),
 ));
 if ($facts->have_posts()) : ?>
 <section class="mw-panel bsw-home-dyk"><h2>Did you know?</h2><ul class="bsw-home-list">
 <?php foreach ($facts->posts as $fact) : ?>
 <li><a href="<?php echo esc_url(get_permalink($fact)); ?>"><?php echo esc_html(get_the_title($fact)); ?></a>
 <p><?php echo esc_html(get_the_excerpt($fact)); ?> <a href="<?php echo esc_url(get_post_meta($fact->ID,'_bsw_portal_source',true)); ?>">Source</a></p></li>
 <?php endforeach; ?></ul></section><?php endif; ?>

 <?php if ($popular->have_posts()) : ?><section class="mw-panel bsw-home-popular"><div class="bsw-section-heading"><h2>Most discussed</h2><a href="<?php echo esc_url(home_url('/wiki/')); ?>">Explore all articles</a></div><?php if($popular->have_posts()):?><ol class="bsw-home-list"><?php while($popular->have_posts()):$popular->the_post();?><li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><p><?php echo esc_html(wp_trim_words(get_the_excerpt()?:wp_strip_all_tags(get_the_content()),16));?></p></li><?php endwhile;?></ol><?php else:?><p>Popular articles will appear as the community grows.</p><?php endif;wp_reset_postdata();?></section><?php endif; ?>

 <section class="mw-panel bsw-home-community"><h2>Join the community</h2><p>BIGSHOR Wiki grows through careful research, reliable sources and collaborative editing.</p><div class="bsw-community-actions"><a href="<?php echo esc_url(home_url('/contributor-guide/')); ?>">Learn how to contribute</a><a href="<?php echo esc_url(home_url('/community-portal/')); ?>">Community portal</a><a href="<?php echo esc_url(home_url('/help-center/')); ?>">Help centre</a></div></section>
</div>
<?php get_footer(); ?>
