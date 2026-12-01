<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php
if ( ! function_exists('has_site_icon') || ! has_site_icon() ) {
    $bsw_icon_uri = get_template_directory_uri() . '/assets/brand/bigshor-bs-monogram.jpg';
    echo '<link rel="icon" href="' . esc_url($bsw_icon_uri) . '" type="image/jpeg" sizes="512x512">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url($bsw_icon_uri) . '">' . "\n";
}
?>
<?php wp_head(); ?>
</head>
<body <?php body_class('wiki-universal'); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content"><?php esc_html_e('Skip to content', 'bigshor-wiki'); ?></a>
<?php $bs = bsw_theme_get_settings(); ?>
<header class="mw-header">
  <div class="mw-header-inner">
    <details class="wiki-header-menu"><summary aria-label="Main menu">☰</summary><nav aria-label="Main menu"><?php bsw_discovery_navigation(); ?></nav></details>
    <button class="mw-sidebar-toggle" type="button" aria-expanded="false" aria-controls="mw-sidebar"><span aria-hidden="true">☰</span> <span>Main menu</span></button>
    <a class="mw-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($bs['brand_name']); ?> home">
      <picture class="mw-brand-mark">
        <source type="image/avif" srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/brand/bigshor-bs-monogram.avif'); ?>">
        <source type="image/webp" srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/brand/bigshor-bs-monogram.webp'); ?>">
        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/brand/bigshor-bs-monogram.jpg'); ?>" srcset="<?php echo esc_url(get_template_directory_uri() . '/assets/brand/bigshor-bs-monogram.jpg'); ?> 2x" alt="" width="42" height="42" decoding="async">
      </picture>
      <span><strong><?php echo esc_html($bs['brand_name']); ?></strong><small>THE FREE KNOWLEDGE ENCYCLOPEDIA</small></span>
    </a>
    <div class="mw-search"><?php get_search_form(); ?></div>
    <div class="wiki-phone-header">
      <details><summary aria-label="Search BIGSHOR Wiki" title="Search"><?php echo bsw_reader_symbol('search'); ?></summary>
        <form action="<?php echo esc_url(home_url('/')); ?>" role="search"><input type="search" name="s" aria-label="Search articles" placeholder="Search BIGSHOR Wiki"><button>Search</button></form>
      </details>
      <details><summary aria-label="Account menu" title="Account"><?php echo bsw_reader_symbol('admin-users'); ?>⌄</summary><div><?php get_template_part('account-links'); ?><button type="button" data-phone-appearance>Reading appearance</button><details><summary>Saved articles</summary><div data-saved-list></div></details></div></details>
    </div>
    <div class="mw-header-actions">
      <a class="mw-header-language" href="<?php echo esc_url(home_url('/wiki-languages/')); ?>" aria-label="Browse languages">Languages</a>
      <button class="mw-appearance-toggle" aria-label="Reading appearance" type="button" aria-expanded="false" aria-controls="mw-appearance-panel">
        <span aria-hidden="true">A</span> Appearance
      </button>
      <div class="mw-personal-tools">
        <?php get_template_part('account-links'); ?>
      </div>
    </div>
  </div>
  <section id="mw-appearance-panel" class="mw-appearance-panel" hidden aria-label="Reading appearance">
    <div class="mw-appearance-inner">
      <div class="mw-appearance-group">
        <strong>Text size</strong>
        <button type="button" data-mw-text="small">Small</button>
        <button type="button" data-mw-text="standard" aria-pressed="true">Standard</button>
        <button type="button" data-mw-text="large">Large</button>
      </div>
      <div class="mw-appearance-group">
        <strong>Content width</strong>
        <button type="button" data-mw-width="standard" aria-pressed="true">Standard</button>
        <button type="button" data-mw-width="wide">Wide</button>
      </div>
      <div class="mw-appearance-group">
        <strong>Colour</strong>
        <button type="button" data-mw-colour="light" aria-pressed="true">Light</button>
        <button type="button" data-mw-colour="dark">Dark</button>
      </div>
      <button class="mw-appearance-reset" type="button" data-mw-reset>Reset appearance</button>
    </div>
  </section>
</header>
<nav class="mw-primary-navigation" aria-label="Primary navigation">
  <div class="mw-primary-navigation-inner">
    <?php bsw_discovery_navigation(); ?>
  </div>
</nav>
<div class="mw-site-layout">
  <aside id="mw-sidebar" class="mw-sidebar" aria-label="Main navigation">
    <button class="wiki-close-menu" type="button">Close menu</button>
    <div class="wiki-drawer-links">
      <a href="<?php echo esc_url(home_url('/')); ?>"><?php echo bsw_reader_symbol('home'); ?> Main Page</a>
      <a href="<?php echo esc_url(home_url('/random-article/')); ?>"><?php echo bsw_reader_symbol('random'); ?> Random</a>
      <details><summary><?php echo bsw_reader_symbol('pin'); ?> Nearby</summary>
        <button type="button" data-wiki-nearby>Find nearby city articles</button><p role="status" data-nearby-status></p>
        <ul data-cities-src="<?php echo esc_url(get_stylesheet_directory_uri().'/assets/article-geography.json'); ?>" data-wiki-base="<?php echo esc_url(home_url('/wiki/')); ?>"></ul>
      </details>
    </div>
    <div class="mw-sidebar-section wiki-mobile-account"><?php get_template_part('account-links'); ?></div>
    <div class="wiki-drawer-links"><button type="button" data-drawer-settings><?php echo bsw_reader_symbol('settings'); ?> Settings</button></div>
    <div class="mw-sidebar-section"><h2>Navigation</h2><?php bsw_discovery_navigation(); ?></div>
    <div class="mw-sidebar-section"><h2>Participation</h2><ul>
      <li><a href="<?php echo esc_url(home_url('/contributor-guide/')); ?>">Contribute</a></li>
      <li><a href="<?php echo esc_url(home_url('/recent-changes/')); ?>">Recent changes</a></li>
      <li><a href="<?php echo esc_url(home_url('/help-center/')); ?>">Help</a></li>
      <?php if (is_singular('wiki_article')): ?><li><a href="<?php echo esc_url(home_url('/wiki-languages/')); ?>">Languages</a></li><?php endif; ?>
    </ul></div>
    <div class="wiki-drawer-foot">
      <?php $donate=get_page_by_path('donate'); if ($donate && $donate->post_status==='publish'): ?><a href="<?php echo esc_url(get_permalink($donate)); ?>">Donate now</a><?php endif; ?>
      <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy</a>
      <a href="<?php echo esc_url(home_url('/terms/')); ?>">Terms of use</a>
    </div>
  </aside>
  <div class="mw-main-column">
    <?php if (!is_singular('wiki_article') && !is_front_page() && !is_post_type_archive(array('wiki_article','bsw_knowledge_entity'))) : ?>
    <div class="mw-page-tabs">
      <div class="mw-tabs-left"><a class="<?php echo is_front_page() ? 'is-active' : ''; ?>" href="<?php echo esc_url(home_url('/')); ?>">Main page</a><a href="<?php echo esc_url(is_singular('wiki_article') ? get_comments_link() : home_url('/community-portal/')); ?>"><?php echo is_singular('wiki_article') ? 'Talk' : 'Community'; ?></a></div>
      <div class="mw-tabs-right">
        <a class="is-active" href="<?php echo esc_url(is_singular() ? get_permalink() : home_url('/')); ?>">Read</a>
        <?php if (is_singular() && current_user_can('edit_post', get_queried_object_id())) : ?>
          <a href="<?php echo esc_url(get_edit_post_link()); ?>">Edit</a>
        <?php elseif (is_singular() && get_post_type() === 'wiki_article') : ?>
          <a href="<?php echo esc_url(home_url('/contribute/')); ?>">Suggest an edit</a>
        <?php endif; ?>
        <?php if (is_singular('wiki_article')) : ?>
          <a href="<?php echo esc_url(add_query_arg('bsw_history',1,get_permalink())); ?>">View history</a>
          <a href="#article-tools">Tools</a>
        <?php endif; ?>
        <a href="<?php echo esc_url(home_url('/recent-changes/')); ?>">Recent changes</a>
      </div>
    </div>
    <?php endif; ?>
    <main id="main-content" class="mw-content" tabindex="-1">
