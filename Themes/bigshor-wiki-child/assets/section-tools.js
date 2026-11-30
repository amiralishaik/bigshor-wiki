(() => {
    const status = document.getElementById('wiki-copy-status');
    for (const button of document.querySelectorAll('[data-wiki-copy]')) {
        const label = button.textContent;
        button.hidden = false;
        button.addEventListener('click', async () => {
            const text = button.dataset.wikiCopy;
            try {
                await navigator.clipboard.writeText(text);
                if (status) status.textContent = 'Copied to clipboard.';
                button.textContent = 'Copied';
                window.setTimeout(() => { button.textContent = label; }, 1800);
            } catch {
                window.prompt('Select and copy this text', text);
            }
        });
    }
    const contents = document.querySelector('.wiki-contents');
    if (contents) {
        const wide = matchMedia('(min-width: 901px)');
        contents.open = wide.matches;
        wide.addEventListener('change', event => { contents.open = event.matches; });
    }
    document.addEventListener('click', event => {
        const panelLink = event.target.closest('a[data-reader-panel]');
        if (panelLink && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            const target = document.getElementById(panelLink.dataset.readerPanel);
            if (target) {
                event.preventDefault();
                target.open = true;
                panelLink.closest('details').open = false;
                target.querySelector('summary').focus();
                target.scrollIntoView({block:'center'});
            }
            return;
        }
        const link = event.target.closest('a[data-correction-section]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const panel = document.querySelector('#wiki-correction');
        const message = panel?.querySelector('textarea[name="correction_message"]');
        const section = panel?.querySelector('[name="wiki_section"]');
        if (!message || !section) return;
        event.preventDefault();
        section.value = link.dataset.correctionSection;
        panel.open = true;
        message.focus();
        panel.scrollIntoView({block:'center'});
    });
})();

(() => {
    const contents = document.querySelector('.wiki-contents');
    if (contents) {
        const summary = contents.querySelector('summary');
        const current = document.createElement('span');
        current.className = 'wiki-current-section';
        summary.append(current);
        const links = [...contents.querySelectorAll('a[href^="#"]')].map(link => ({
            link, heading: document.getElementById(link.hash.slice(1))
        })).filter(item => item.heading);
        let previous;
        let scheduled = false;
        function mark() {
            scheduled = false;
            const active = links.filter(item => item.heading.getBoundingClientRect().top <= 100).pop();
            if (active === previous) return;
            previous?.link.removeAttribute('aria-current');
            active?.link.setAttribute('aria-current','location');
            current.textContent = active ? ' · ' + active.link.textContent.trim() : '';
            previous = active;
        }
        function schedule() {
            if (!scheduled) { scheduled = true; requestAnimationFrame(mark); }
        }
        window.addEventListener('scroll',schedule,{passive:true});
        window.addEventListener('resize',schedule);
        mark();
    }
    const body = document.querySelector('#article-content');
    if (!body) return;
    const markers = document.querySelectorAll('.wiki-reading-lead sup a[href^="#"], #article-content sup a[href^="#"]');
    let openPreview;
    const close = () => {openPreview?.remove();openPreview = null;};
    function styleReference(note) {
        if (note.classList.contains('wiki-source-entry')) return;
        note.classList.add('wiki-source-entry');
        const source = note.querySelector('a[href^="https://"],a[href^="http://"]');
        if (source) {
            source.classList.add('wiki-source-title');
            if (source.parentNode===note) note.prepend(source,document.createTextNode(' '));
        }
        for (const back of note.querySelectorAll('a[href^="#"]')) {
            if (/↑|return|back/i.test(back.textContent+' '+(back.getAttribute('aria-label')||''))) note.append(' ',back);
        }
    }
    const references = document.querySelector('.wiki-reading-actions a[href^="#"][href*="reference"],.wiki-reading-actions a[href^="#"][href*="source"]');
    let next = references && document.getElementById(references.hash.slice(1))?.nextElementSibling;
    while (next && !/^H[12]$/.test(next.tagName)) {
        if (next.matches('ol,ul')) [...next.children].forEach(styleReference);
        next = next.nextElementSibling;
    }
    for (const marker of markers) {
        const note = document.getElementById(marker.hash.slice(1));
        if (!note || !body.contains(note)) continue;
        styleReference(note);
        marker.addEventListener('click',event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            close();
            const preview = document.createElement('div');
            preview.className='wiki-note-preview';
            preview.setAttribute('role','dialog');
            preview.setAttribute('aria-label','Source for '+marker.textContent);
            const description = document.createElement('p');
            const copy = note.cloneNode(true);
            copy.querySelectorAll('a[href^="#"]').forEach(a=>a.remove());
            description.textContent=copy.textContent.trim();
            preview.append(description);
            const source = note.querySelector('a[href^="https://"],a[href^="http://"]');
            if (source) {
                const open = document.createElement('a');
                open.href=source.href;open.textContent='Open source';
                preview.append(open,' ');
            }
            const back=document.createElement('button');
            back.type='button';back.textContent='Back to passage';
            function restore(){close();marker.focus();}
            back.addEventListener('click',restore);
            preview.addEventListener('keydown',e=>{if(e.key==='Escape') restore();});
            preview.addEventListener('focusout',e=>{if(e.relatedTarget && !preview.contains(e.relatedTarget)) close();});
            preview.append(back);
            const block=marker.closest('p,li,blockquote') || marker.parentElement;
            block.after(preview);
            openPreview=preview;back.focus();
        });
    }
})();

(() => {
    const rail = document.querySelector('.wiki-vector-appearance');
    const panel = document.getElementById('mw-appearance-panel');
    const toggle = document.querySelector('.mw-appearance-toggle');
    if (!rail || !panel || !toggle) return;
    const toggleHome = document.createComment('Appearance control');
    const panelHome = document.createComment('Appearance panel');
    toggle.before(toggleHome);
    panel.before(panelHome);
    const wide = matchMedia('(min-width: 1280px)');
    function place() {
        if (wide.matches) rail.append(toggle,panel);
        else {
            toggleHome.after(toggle);
            panelHome.after(panel);
        }
        toggle.setAttribute('aria-expanded',String(wide.matches));
        panel.hidden = !wide.matches;
    }
    place();
    wide.addEventListener('change',place);
})();

(() => {
    const small = matchMedia('(max-width: 650px)');
    const groups = [];
    const headings = document.querySelectorAll('.wiki-reading-body .bsw45-sections > h2[id]');
    for (const heading of headings) {
        const content = document.createElement('div');
        content.className = 'wiki-section-panel';
        content.id = heading.id + '-panel';
        const menu = heading.nextElementSibling;
        const start = menu?.matches('.wiki-section-menu') ? menu : heading;
        start.after(content);
        while (content.nextSibling && content.nextSibling.nodeName !== 'H2') content.append(content.nextSibling);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'wiki-heading-toggle';
        button.setAttribute('aria-controls',content.id);
        button.setAttribute('aria-label','Toggle '+heading.textContent.trim());
        heading.prepend(button);
        function expand(open) {
            button.setAttribute('aria-expanded',String(open));
            content.hidden = !open;
        }
        button.addEventListener('click',()=>expand(content.hidden));
        groups.push({heading,content,button,expand});
    }
    function reveal(hash) {
        if (!hash || !small.matches) return;
        let id;
        try { id = decodeURIComponent(hash.slice(1)); } catch { return; }
        const target = document.getElementById(id);
        for (const group of groups) if (group.heading===target || group.content.contains(target)) group.expand(true);
    }
    function sync() {
        groups.forEach(group => group.expand(!small.matches));
        reveal(location.hash);
    }
    document.addEventListener('click',event=>{
        const link=event.target.closest('a[href^="#"]');
        if (link) reveal(link.hash);
    });
    window.addEventListener('hashchange',()=>reveal(location.hash));
    small.addEventListener('change',sync);
    sync();
})();
