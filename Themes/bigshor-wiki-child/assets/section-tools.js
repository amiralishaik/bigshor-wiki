(() => {
    const status = document.getElementById('wiki-copy-status');
    for (const button of document.querySelectorAll('[data-wiki-copy]')) {
        button.hidden = false;
        button.addEventListener('click', async () => {
            const text = button.dataset.wikiCopy;
            try {
                await navigator.clipboard.writeText(text);
                if (status) status.textContent = 'Copied to clipboard.';
                button.textContent = 'Copied';
                window.setTimeout(() => { button.textContent = button.closest('#wiki-citation') ? 'Copy citation' : 'Copy article link'; }, 1800);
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
        if (!message || !/^Section:.*$/m.test(message.value)) return;
        event.preventDefault();
        message.value = message.value.replace(/^Section:.*$/m, () => 'Section: ' + link.dataset.correctionSection);
        panel.open = true;
        message.focus();
        panel.scrollIntoView({block:'center'});
    });
})();
