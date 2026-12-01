<?php
defined('ABSPATH') || exit;

$current = bsw_published_revision(get_post());
$published = wp_get_post_revisions($id,array(
    'meta_key'=>'_bsw_public_reader_snapshot','meta_value'=>'1','posts_per_page'=>-1,
    'orderby'=>array('date'=>'DESC','ID'=>'DESC'),
));
$visible = array_values(array_filter($published,static function ($r) {
    return bsw_revision_available($r,get_post());
}));
$selected = bsw_filter_value('compare_revision');
?>
<section class="wiki-history"><h2>Published revision history</h2>
<?php if ($selected !== ''):
    $found = false;
    foreach ($visible as $index=>$newer):
        if ((string)$newer->ID !== $selected || !isset($visible[$index+1])) continue;
        $found = true;
        $older = $visible[$index+1];
        $plain = static function ($r) {
            $body = preg_replace('~</(?:p|li|div|tr|h[1-6])>|<br\s*/?>~i',"$0\n",$r->post_content);
            return html_entity_decode(wp_strip_all_tags($r->post_title."\n".strip_shortcodes($body)),ENT_QUOTES | ENT_HTML5,'UTF-8');
        };
        $diff = wp_text_diff($plain($older),$plain($newer),array('show_split_view'=>false,'title'=>'Changes to article text'));
        ?>
        <section class="wiki-revision-diff"><h3>What changed</h3>
        <p>From <a href="<?php echo esc_url(add_query_arg('wiki_revision',$older->ID,$url)); ?>">revision <?php echo (int)$older->ID; ?></a> to <a href="<?php echo esc_url(add_query_arg('wiki_revision',$newer->ID,$url)); ?>">revision <?php echo (int)$newer->ID; ?></a>.</p>
        <?php if ($diff): ?><p>− Removed text · + Added text</p><?php echo $diff; else: ?><p>The article text is identical in these two revisions.</p><?php endif; ?></section>
        <?php break;
    endforeach;
    if (!$found) echo '<p>This comparison is unavailable.</p>';
endif;
if (!$visible): ?><p>No public revisions have been saved yet.</p>
<?php else: ?><ol><?php foreach ($visible as $index=>$revision): ?>
<li><a href="<?php echo esc_url(add_query_arg('wiki_revision',$revision->ID,$url)); ?>"><time datetime="<?php echo esc_attr(str_replace(' ','T',$revision->post_date_gmt).'Z'); ?>"><?php echo esc_html(get_date_from_gmt($revision->post_date_gmt,'F j, Y H:i:s T')); ?></time> · Revision <?php echo (int)$revision->ID; ?></a>
<?php if ($current === $revision->ID): ?><strong>Current revision</strong><?php endif; ?>
<?php if (isset($visible[$index+1])): ?><a href="<?php echo esc_url(add_query_arg(array('reader_view'=>'history','compare_revision'=>$revision->ID),$url)); ?>">Compare with previous revision</a><?php endif; ?></li>
<?php endforeach; ?></ol><?php endif; ?></section>
