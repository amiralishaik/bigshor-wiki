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
        const wide = matchMedia('(min-width: 1120px)');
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

// Use the drawer's close action so Escape also clears its backdrop and restores focus.
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const close = document.querySelector('body.mw-sidebar-open #mw-sidebar.is-open .wiki-close-menu');
    if (close) {
        event.preventDefault();
        close.click();
    }
}, true);

(() => {
    const tools = document.querySelector('.wiki-more-tools .wiki-tools-list');
    const toc = document.querySelector('.wiki-vector-toc .wiki-contents');
    const home = toc?.parentElement;
    const phone = matchMedia('(max-width:650px)');
    function placeContents() {
        if (toc && tools) (phone.matches ? tools : home).append(toc);
    }
    placeContents();
    phone.addEventListener('change', placeContents);
    const menus = [...document.querySelectorAll('.wiki-phone-header > details')];
    menus.forEach(menu => menu.addEventListener('toggle', () => {
        if (!menu.open) return;
        menus.filter(other => other !== menu).forEach(other => other.open = false);
        menu.querySelector('input')?.focus();
    }));
    document.addEventListener('click', e => menus.forEach(menu => {
        if (!menu.contains(e.target)) menu.open = false;
    }));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') menus.filter(menu => menu.open).forEach(menu => {
            menu.open = false;
            menu.querySelector('summary').focus();
        });
    });
    document.querySelector('[data-phone-appearance]')?.addEventListener('click', e => {
        e.target.closest('details').open = false;
        document.querySelector('.mw-appearance-toggle').click();
        document.querySelector('#mw-appearance-panel button')?.focus();
    });
    const save = document.querySelector('[data-phone-save]');
    const status = document.getElementById('wiki-copy-status');
    const prefix = 'bsw-saved:';
    const key = prefix + location.pathname;
    const list = document.querySelector('[data-saved-list]');
    function renderSaved() {
        if (!list) return;
        list.replaceChildren();
        for (const item of Object.keys(localStorage).filter(k => k.startsWith(prefix + '/wiki/'))) {
            const link = document.createElement('a');
            link.href = location.origin + item.slice(prefix.length);
            link.textContent = localStorage.getItem(item);
            list.append(link);
        }
        if (!list.childElementCount) list.textContent = 'No saved articles.';
    }
    list?.parentElement.addEventListener('toggle', () => {try {renderSaved();} catch {list.textContent='Device storage unavailable.';}});

    function saved(value) {
        save.setAttribute('aria-pressed',String(value));
        save.title = save.ariaLabel = value ? 'Remove saved article' : 'Save on this device';
    }
    if (save) {
        try {saved(localStorage.getItem(key) !== null);} catch {save.hidden = true;}
        save.onclick = () => {
            const value = save.getAttribute('aria-pressed') !== 'true';
            try {
                if (value) localStorage.setItem(key,document.querySelector('#article-title').textContent.trim()); else localStorage.removeItem(key);
                saved(value);
                if (status) status.textContent = value ? 'Article saved on this device.' : 'Saved article removed.';
            } catch {if (status) status.textContent = 'Saving is unavailable on this device.';}
        };
    }
    document.querySelector('[data-phone-share]')?.addEventListener('click', async () => {
        const url = document.querySelector('link[rel=canonical]')?.href || location.href;
        if (navigator.share) {
            try {await navigator.share({title:document.title,url});return;} catch(e) {if(e.name === 'AbortError') return;}
        }
        try {await navigator.clipboard.writeText(url);if(status) status.textContent='Article link copied.';}
        catch {window.prompt('Copy article link',url);}
    });
})();

(() => {
    const root = document.querySelector('.bsw45-sections');
    if (!root) return;
    const phone = matchMedia('(max-width:650px)');
    const groups = [];
    function reveal(hash) {
        let target;
        try {target = document.getElementById(decodeURIComponent(hash.slice(1)));} catch {return;}
        for (const group of groups) {
            if (group.heading === target || group.panel.contains(target)) group.open(true);
        }
    }
    function layout() {
        if (!phone.matches) {
            for (const {heading,button,panel,edit} of groups.splice(0)) {
                edit?.remove();
                button.replaceWith(...button.childNodes);
                panel.replaceWith(...panel.childNodes);
                heading.classList.remove('wiki-fold-heading');
            }
            return;
        }
        if (groups.length) return;
        for (const heading of root.querySelectorAll(':scope > h2')) {
            const button = document.createElement('button');
            button.type = 'button';
            const panel = document.createElement('div');
            panel.className = 'wiki-fold-panel';
            panel.id = 'wiki-fold-' + groups.length;
            button.setAttribute('aria-controls',panel.id);
            button.append(...heading.childNodes);
            heading.classList.add('wiki-fold-heading');
            heading.append(button);
            heading.after(panel);
            while (panel.nextSibling && panel.nextSibling.nodeName !== 'H2') panel.append(panel.nextSibling);
            const originalEdit = panel.querySelector(':scope > .wiki-section-menu a[data-correction-section]');
            const edit = originalEdit?.cloneNode(false);
            if (edit) {
                edit.className = 'wiki-fold-edit';
                edit.setAttribute('aria-label','Suggest a correction to '+button.textContent.trim());
                edit.textContent = '✎';
                heading.append(edit);
            }
            const open = value => {
                panel.hidden = !value;
                if (edit) edit.hidden = !value;
                button.setAttribute('aria-expanded',String(value));
            };
            button.addEventListener('click',()=>open(panel.hidden));
            open(false);
            groups.push({heading,button,panel,edit,open});
        }
        reveal(location.hash);
    }
    layout();
    phone.addEventListener('change',layout);
    window.addEventListener('hashchange',()=>reveal(location.hash));
    document.addEventListener('click',e=>{
        const link=e.target.closest('a[href^="#"]');
        if(link) reveal(link.hash);
    },true);
})();

document.querySelector('[data-drawer-settings]')?.addEventListener('click',()=>{
    document.querySelector('.wiki-close-menu').click();
    const panel = document.getElementById('mw-appearance-panel');
    if(panel.hidden) document.querySelector('.mw-appearance-toggle').click();
    panel.querySelector('button')?.focus();
});
document.querySelector('[data-wiki-nearby]')?.addEventListener('click',async event=>{
    const block = event.currentTarget.parentElement;
    const status = block.querySelector('[role=status]');
    const list = block.querySelector('ul');
    try {
        const response = await fetch(list.dataset.citiesSrc);
        if(!response.ok) throw Error();
        const cities = Object.entries((await response.json()).cities);
        const render = entries => list.replaceChildren(...entries.map(([slug])=>{
            const li=document.createElement('li'),a=document.createElement('a');
            a.href=list.dataset.wikiBase+encodeURIComponent(slug)+'/';
            a.textContent=slug.split('-').map(word=>word[0].toUpperCase()+word.slice(1)).join(' ');
            li.append(a);return li;
        }));
        render(cities);
        status.textContent='City articles';
        if(navigator.geolocation) navigator.geolocation.getCurrentPosition(({coords})=>{
            const rad = Math.PI/180;
            const distance = ([lat,lon])=>Math.sin((lat-coords.latitude)*rad/2)**2+Math.cos(coords.latitude*rad)*Math.cos(lat*rad)*Math.sin((lon-coords.longitude)*rad/2)**2;
            render(cities.sort((a,b)=>distance(a[1])-distance(b[1])).slice(0,5));
            status.textContent='Closest city articles';
        },()=>{status.textContent='Location unavailable. Browse city articles below.';},{timeout:8000});
    } catch {status.textContent='City articles could not be loaded.';}
});
