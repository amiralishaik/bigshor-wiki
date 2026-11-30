<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()): the_post(); ?>
<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> › <a href="<?php echo esc_url(get_post_type_archive_link('bsw_knowledge_entity')); ?>">Directory</a> › <?php the_title(); ?></nav>
<h1 class="page-title"><?php the_title(); ?></h1>
<?php if (post_password_required() || get_the_content()!==''): the_content(); else: echo apply_filters('the_content',esc_html(get_the_excerpt())); endif; ?>
<?php endwhile; get_footer(); ?>
