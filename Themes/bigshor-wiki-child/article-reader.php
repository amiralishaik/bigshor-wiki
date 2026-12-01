<?php
defined('ABSPATH') || exit;

/** Retain the article that Core rendered, including parsed citations and anchored sections. */
function bsw_reader_parts($rendered) {
    $parts = array('lead'=>'', 'body'=>$rendered);
    if (!class_exists('DOMDocument')) return $parts;
    $doc = new DOMDocument();
    if (!$doc->loadHTML('<?xml encoding="UTF-8"><div>'.$rendered.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) return $parts;
    $xp = new DOMXPath($doc);
    $has = static function ($class) {
        return 'contains(concat(" ",normalize-space(@class)," "), " '.$class.' ")';
    };
    $root = $xp->query('//*['.$has('bsw45-content').']')->item(0);
    if (!$root) return $parts;
    foreach (array('bsw45-lead-summary','bsw-page-tools','bsw45-section-navigation','bsw45-knowledge-navigation','bsw-google-source') as $class) {
        foreach ($xp->query('.//*['.$has($class).']',$root) as $node) $node->parentNode->removeChild($node);
    }
    $lead = $xp->query('.//*['.$has('bsw45-preamble').']/p[normalize-space(.)!="" and not('.$has('bsw-protected-notice').')]',$root)->item(0);
    if ($lead) {
        $parts['lead'] = $doc->saveHTML($lead);
        $lead->parentNode->removeChild($lead);
    }
    foreach ($xp->query('.//table[not(ancestor::table)]',$root) as $table) {
        $wrap = $doc->createElement('div');
        $wrap->setAttribute('class','wiki-table-scroll');
        $wrap->setAttribute('tabindex','0');
        $wrap->setAttribute('role','region');
        $caption = $xp->query('./caption',$table)->item(0);
        $heading = $xp->query('preceding::*[self::h2 or self::h3][1]',$table)->item(0);
        $wrap->setAttribute('aria-label',$caption ? $caption->textContent : ($heading ? trim($heading->textContent,'¶ ').' table' : 'Article table'));
        foreach ($xp->query('./thead/tr/th',$table) as $cell) if (!$cell->hasAttribute('scope')) $cell->setAttribute('scope','col');
        $table->parentNode->insertBefore($wrap,$table);
        $wrap->appendChild($table);
    }
    $facts = bsw_company_facts(get_the_ID());
    $parts['body'] = '';
    if ($facts) {
        $existing = $xp->query('.//*['.$has('wiki-infobox-body').']',$root)->item(0);
        if ($existing) {
            $fragment = $doc->createDocumentFragment();
            if ($fragment->appendXML($facts)) $existing->appendChild($fragment);
        } else {
            $parts['body'] = '<aside class="wiki-geo-panel wiki-state-facts"><strong>Company overview</strong>'.$facts.'</aside>';
        }
    }
    $box = $xp->query('.//*['.$has('wiki-infobox-body').']',$root)->item(0);
    if ($box && has_term('Companies','wiki_topic',get_the_ID())) {
        $first = $box->firstChild;
        $fields = $xp->query('./p[strong]',$box);
        foreach (array('industry','headquarters','founder') as $name) {
            foreach ($fields as $field) {
                if (stripos(trim($field->getElementsByTagName('strong')->item(0)->textContent),$name) === 0)
                    $box->insertBefore($field,$first);
            }
        }
        $registered = $xp->query('./dl[@class="wiki-exchange-facts"]/dt[text()="Registered name"]',$box)->item(0);
        if ($registered && $registered->nextSibling) {
            $legal = $doc->createElement('dl');
            $value = $registered->nextSibling;
            $legal->appendChild($registered);
            $legal->appendChild($value);
            $box->insertBefore($legal,$box->firstChild);
        }
    }
    $toc = $xp->query('.//*['.$has('bsw45-toc').']',$root)->item(0);
    if ($toc) {
        $details = $doc->createElement('details');
        $details->setAttribute('class','wiki-contents');
        $details->appendChild($doc->createElement('summary','Contents'));
        $list = $xp->query('.//ol',$toc)->item(0);
        if ($list) {
            $top = $doc->createElement('a','(Top)');
            $top->setAttribute('href','#article-title');
            $top->setAttribute('class','wiki-contents-top');
            $details->appendChild($top);
            $details->appendChild($list);
        }
        $parts['contents'] = $doc->saveHTML($details);
        $toc->parentNode->removeChild($toc);
    }
    if (shortcode_exists('bigshor_correction_form')) {
        foreach ($xp->query('.//a['.$has('bsw45-section-anchor').']',$root) as $anchor) {
            $heading = $anchor->parentNode;
            $section = trim(str_replace('¶','',$heading->textContent));
            $menu = $doc->createElement('details');
            $menu->setAttribute('class','wiki-section-menu');
            $summary = $doc->createElement('summary','Section tools');
            $summary->setAttribute('aria-label','Section tools for '.$section);
            $menu->appendChild($summary);
            $heading->parentNode->insertBefore($menu,$heading->nextSibling);
            $anchor->nodeValue = 'Link to section';
            $menu->appendChild($anchor);
            $copy = $doc->createElement('button','Copy section link');
            $copy->setAttribute('type','button');
            $copy->setAttribute('hidden','hidden');
            $copy->setAttribute('data-wiki-copy',get_permalink().'#'.rawurlencode($heading->getAttribute('id')));
            $menu->appendChild($copy);
            $correction = $doc->createElement('a','Suggest a correction');
            $correction->setAttribute('href',add_query_arg('section_note',$section,get_permalink()).'#wiki-correction');
            $correction->setAttribute('data-correction-section',$section);
            $menu->appendChild($correction);
        }
    }
    foreach ($xp->query('.//h2[@id] | .//h3[@id]',$root) as $heading) {
        if (preg_match('/^(references|sources|references and sources)$/iu',trim($heading->textContent," ¶\t\n\r"))) {
            $parts['references'] = $heading->getAttribute('id');
            for ($node = $heading->nextSibling; $node; $node = $node->nextSibling) {
                if ($node->nodeName === 'h2') break;
                if (in_array($node->nodeName,array('ol','ul'),true) && $node->getElementsByTagName('li')->length >= 4) {
                    $node->setAttribute('class',trim($node->getAttribute('class').' wiki-desktop-references'));
                }
            }
            break;
        }
    }
    $infobox = $xp->query('.//*['.$has('wiki-infobox').' or '.$has('bsw45-infobox').']',$root)->item(0);
    if ($infobox) {
        $title = $xp->query('.//*['.$has('wiki-infobox-title').']',$infobox)->item(0);
        if ($title && preg_match('/overview$/i',trim($title->textContent))) $title->textContent = get_the_title();
        foreach ($xp->query('.//*['.$has('wiki-infobox-body').']/p[strong[1]]',$infobox) as $row) {
            $label = $xp->query('./strong[1]',$row)->item(0);
            if ($xp->query('./*[1]',$row)->item(0) !== $label || !preg_match('/:\s*$/u',$label->textContent)) continue;
            $field = $doc->createElement('dl');
            $field->setAttribute('class','wiki-fact-row');
            $term = $doc->createElement('dt');
            $term->appendChild($doc->createTextNode(rtrim($label->textContent,": ")));
            $field->appendChild($term);
            $value = $doc->createElement('dd');
            $row->removeChild($label);
            while ($row->firstChild) $value->appendChild($row->firstChild);
            $field->appendChild($value);
            $row->parentNode->replaceChild($field,$row);
        }
        $media = $xp->query('.//*['.$has('bsw45-preamble').']/figure[figcaption and img]',$root)->item(0);
        if ($media && $box && has_term('Companies','wiki_topic',get_the_ID()) && preg_match('/headquarters/i',$media->textContent)) {
            $box->parentNode->insertBefore($media,$box);
        }
        $parts['infobox'] = $doc->saveHTML($infobox);
        $infobox->parentNode->removeChild($infobox);
    }
    $status = $xp->query('.//*['.$has('bsw-v13-quality').']',$root)->item(0);
    if ($status) $root->appendChild($status);
    foreach ($root->childNodes as $child) $parts['body'] .= $doc->saveHTML($child);
    return $parts;
}

function bsw_geography_panel($post,$has_box) {
    $file = __DIR__.'/assets/article-geography.json';
    $geo = json_decode(file_get_contents($file),true);
    $slug = $post->post_name;
    if (!empty($geo['cities'][$slug]) && has_term('Cities','wiki_topic',$post)) {
        list($lat,$lon,$left,$top) = $geo['cities'][$slug];
        ?>
        <figure class="wiki-geo-panel"><div class="wiki-location-map"><img width="450" height="380" loading="lazy" src="<?php echo esc_url(get_stylesheet_directory_uri().'/assets/south-asia-location.png'); ?>" alt="<?php echo esc_attr(get_the_title($post).' in South Asia, at '.$lat.' degrees north and '.$lon.' degrees east'); ?>"><span aria-hidden="true" style="left:<?php echo esc_attr($left); ?>%;top:<?php echo esc_attr($top); ?>%"></span></div>
        <figcaption><?php echo esc_html(get_the_title($post)); ?> · <?php echo esc_html($lat.'° N, '.$lon.'° E'); ?><br><a href="https://www.naturalearthdata.com/downloads/50m-cultural-vectors/50m-populated-places/">Natural Earth location data</a> · <a href="https://www.naturalearthdata.com/about/terms-of-use/">Public domain</a></figcaption></figure>
        <?php
    } elseif (!$has_box && isset($geo['states'][$slug]) && has_term('States','wiki_topic',$post)) {
        ?>
        <aside class="wiki-geo-panel wiki-state-facts"><strong>State overview</strong><dl><dt>Country</dt><dd>India</dd><dt>Capital shown in the 2023 national profile</dt><dd><?php echo esc_html($geo['states'][$slug]); ?></dd></dl><a href="https://cbhidghs.mohfw.gov.in/sites/default/files/2024-09/Final-Central-Bureau-of-Health-Intelligene-July-2024.pdf">National Health Profile 2023 · map of states and union territories</a></aside>
        <?php
    }
}

function bsw_company_facts($id) {
    if (!has_term('Companies','wiki_topic',$id)) return '';
    $entries = json_decode(file_get_contents(__DIR__.'/assets/article-companies.json'),true);
    $slug = get_post_field('post_name',$id);
    if (!isset($entries[$slug])) return '';
    list($company,$symbol,$isin,$listed) = $entries[$slug];
    $rows = array('Registered name'=>$company,'NSE symbol'=>$symbol,'ISIN'=>$isin,'NSE listing date'=>$listed);
    $out = '<dl class="wiki-exchange-facts">';
    foreach ($rows as $field=>$value) $out .= '<dt>'.esc_html($field).'</dt><dd>'.esc_html($value).'</dd>';
    return $out.'</dl><small>Source · <a href="'.esc_url('https://www.nseindia.com/get-quotes/equity?symbol='.rawurlencode($symbol)).'">NSE security profile</a> · <a href="https://nsearchives.nseindia.com/content/equities/EQUITY_L.csv">Exchange equity file</a></small>';
}

function bsw_reader_related($id,$raw) {
    if (function_exists('bsw_theme_get_settings') && (bsw_theme_get_settings()['show_related'] ?? '1') !== '1') return;
    preg_match_all('~href=["\x27]([^"\x27]+)["\x27]~i',$raw,$matches);
    $items = array();
    foreach ($matches[1] as $href) {
        $link = wp_parse_url(html_entity_decode($href));
        if (isset($link['host']) && $link['host'] !== wp_parse_url(home_url(),PHP_URL_HOST)) continue;
        if (!preg_match('~^/wiki/([^/]+)/?$~',$link['path'] ?? '',$m)) continue;
        $other = get_page_by_path(rawurldecode($m[1]),OBJECT,'wiki_article');
        if ($other && $other->ID !== $id && $other->post_status === 'publish' && !$other->post_password) $items[$other->ID] = $other;
        if (count($items)===4) break;
    }
    // Match named subjects in editorial prose, with infobox relationships first.
    $plain = wp_strip_all_tags(strip_shortcodes(preg_split('~<h[2-4][^>]*>\s*References~i',$raw,2)[0]));
    $candidates = get_transient('bsw_related_titles_v2310');
    if ($candidates === false) {
        $candidates = array();
        $records = get_posts(array('post_type'=>'wiki_article','post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','update_post_meta_cache'=>false,'update_post_term_cache'=>false));
        foreach ($records as $record) $candidates[$record->ID] = $record->post_title;
        set_transient('bsw_related_titles_v2310',$candidates,HOUR_IN_SECONDS);
    }
    preg_match_all('~<strong[^>]*>\s*(?:co-?founders?|founders?|parent company|subsidiary)[^<]*</strong>([^<]+)~iu',$raw,$relationships);
    $named = implode(' ',array_map('wp_strip_all_tags',$relationships[1]));
    $scores = array();
    foreach ($candidates as $other_id=>$name) {
        if ((int)$other_id === (int)$id || strlen($name)<4 || isset($items[$other_id])) continue;
        $pattern = '~(?<![\pL\pN])'.preg_quote($name,'~').'(?![\pL\pN])~iu';
        if (preg_match($pattern,$plain,$match,PREG_OFFSET_CAPTURE)) $scores[$other_id] = preg_match($pattern,$named) ? -1 : $match[0][1];
    }
    asort($scores);
    foreach (array_keys($scores) as $other_id) {
        if (count($items)>=4) break;
        $record = get_post($other_id);
        if ($record && $record->post_status==='publish' && !$record->post_password) $items[$other_id]=$record;
    }
    if (!$items) return;
    echo '<section class="bsw-related-section"><h2>Related articles</h2><ul>';
    foreach ($items as $other) {
        $thumb = get_the_post_thumbnail($other,'thumbnail',array('alt'=>'','loading'=>'lazy'));
        $topics = get_the_terms($other,'wiki_topic');
        $caption = $other->post_excerpt ?: (($topics && !is_wp_error($topics)) ? $topics[0]->name : '');
        echo '<li><a href="'.esc_url(get_permalink($other)).'"><span class="wiki-related-thumb">'.($thumb ?: bsw_reader_symbol('format-image')).'</span><span>'.esc_html(get_the_title($other));
        if ($caption) echo '<small>'.esc_html(wp_trim_words(wp_strip_all_tags($caption),12)).'</small>';
        echo '</span></a></li>';
    }
    echo '</ul></section>';
}
