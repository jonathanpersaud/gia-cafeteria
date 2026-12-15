/*
 * Pop-up forms and side-panel previews, as in the prototype.
 *   <a href="/students/create" data-modal>      opens the page's form in a pop-up
 *   <a href="/students/12" data-drawer>         opens the page in a side panel
 *   <tr data-href="/students/12">               the whole row opens the side panel
 * The page is fetched normally and its <main> content is shown, so every screen
 * still works as a full page without JavaScript.
 *   <form data-confirm="Archive Arjun?" data-confirm-text="...">   asks in a pop-up before submitting
 *   <a href="/messages/3" data-drawer>                            message preview in the side panel Forms inside submit in place:
 * a validation error re-shows the pop-up with the messages, success reloads.
 */
(() => {
    let layer = null, source = null, kind = null;

    const close = () => {
        if (!layer) return;
        layer.remove(); layer = null; source = null;
        document.body.style.overflow = '';
    };

    const extract = (html) => {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const main = doc.querySelector('main#main');
        if (!main) return null;
        const head = main.querySelector(':scope > .head');
        const title = head?.querySelector('h1')?.textContent.trim() || doc.title.split(' · ')[0];
        const sub = head?.querySelector('p')?.innerHTML || '';
        const actions = head?.querySelector('.row')?.innerHTML.trim() || '';
        head?.remove();
        main.querySelectorAll('a').forEach(a => { if (/^← /.test(a.textContent.trim())) a.remove(); });
        return { title, sub, actions, body: main.innerHTML, scripts: [...doc.querySelectorAll('body script:not([src])')].map(s => s.textContent) };
    };

    const render = (page, url) => {
        const wasOpen = !!layer;
        if (!layer) {
            layer = document.createElement('div');
            document.body.appendChild(layer);
            document.body.style.overflow = 'hidden';
            layer.addEventListener('click', e => { if (e.target === layer) close(); });
        }
        if (kind === 'drawer') {
            layer.className = 'over';
            layer.innerHTML = `<aside class="drawer" role="dialog" aria-modal="true" aria-label="${page.title}">
                <div class="row" style="justify-content:space-between;margin-bottom:14px">
                    <button type="button" class="btn ghost" data-panel-close>← Close</button>
                    <div class="row">${page.actions}</div>
                </div>
                ${page.body.includes('data-own-title') ? '' : `<h2 style="font-size:24px">${page.title}</h2>${page.sub ? `<p class="muted">${page.sub}</p>` : ''}`}
                <div class="panel-body">${page.body}</div>
                <p style="text-align:center;margin-top:16px"><a class="small" href="${url}">Open full page</a></p></aside>`;
        } else {
            layer.className = 'modalw';
            layer.innerHTML = `<div class="modal wide" role="dialog" aria-modal="true" aria-label="${page.title}">
                <div class="row" style="justify-content:space-between;align-items:flex-start">
                    <h2 style="font-size:22px">${page.title}</h2>
                    <button type="button" class="btn ghost" data-panel-close aria-label="Close">✕</button>
                </div>${page.sub ? `<p class="muted small">${page.sub}</p>` : ''}
                <div class="panel-body">${page.body}</div></div>`;
        }
        // Run the page's own inline scripts (e.g. the family picker) against the new content.
        page.scripts.forEach(code => { try { new Function(code)(); } catch (e) { console.error(e); } });
        if (!wasOpen) layer.querySelector('input:not([type=hidden]),select,textarea,button')?.focus();
    };

    const open = async (url, as) => {
        kind = as; source = url;
        try {
            const res = await fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
            const page = res.ok ? extract(await res.text()) : null;
            if (!page || res.redirected && new URL(res.url).pathname !== new URL(url, location.href).pathname) {
                location.href = url; return;
            }
            render(page, url);
        } catch (e) { location.href = url; }
    };

    document.addEventListener('click', e => {
        if (e.target.closest('[data-panel-close]')) { close(); return; }
        const cancel = e.target.closest('a.btn');
        if (cancel && layer && layer.contains(cancel) && cancel.textContent.trim() === 'Cancel') { e.preventDefault(); close(); return; }
        const a = e.target.closest('a[data-modal], a[data-drawer]');
        if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
            e.preventDefault();
            open(a.href, a.hasAttribute('data-modal') ? 'modal' : 'drawer');
            return;
        }
        const row = e.target.closest('tr[data-href]');
        if (row && !e.target.closest('a,button,input,select,label,form')) open(row.dataset.href, 'drawer');
    });
    // Confirmation pop-ups (archive, withdraw, delete, hold, void request). The form's own
    // fields (e.g. a reason) move into the pop-up; the real submit happens from there.
    document.addEventListener('submit', e => {
        const form = e.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed) return;
        if (layer && layer.contains(form)) return;
        e.preventDefault();
        const danger = form.hasAttribute('data-danger');
        const clone = form.cloneNode(true);
        clone.removeAttribute('data-confirm'); clone.removeAttribute('onsubmit'); clone.removeAttribute('novalidate');
        clone.dataset.native = '1'; clone.className = 'grid'; clone.style.gap = '12px';
        const label = (e.submitter?.textContent || 'Confirm').trim();
        clone.querySelectorAll('button[type=submit], button:not([type])').forEach(b => b.remove());
        clone.querySelectorAll('input:not([type=hidden]), select, textarea').forEach(i => { i.classList.add('i'); i.style.width = '100%'; });
        const foot = document.createElement('div');
        foot.className = 'row'; foot.style.justifyContent = 'flex-end';
        foot.innerHTML = `<button type="button" class="btn" data-panel-close>Cancel</button><button type="submit" class="btn ${danger ? 'danger' : 'pri'}">${label}</button>`;
        clone.appendChild(foot);
        kind = 'confirm'; source = null;
        layer = document.createElement('div');
        layer.className = 'modalw';
        layer.innerHTML = `<div class="modal" role="dialog" aria-modal="true"><h2 style="font-size:22px">${form.dataset.confirm}</h2>${form.dataset.confirmText ? `<p class="muted">${form.dataset.confirmText}</p>` : ''}</div>`;
        layer.querySelector('.modal').appendChild(clone);
        layer.addEventListener('click', ev => { if (ev.target === layer) close(); });
        document.body.appendChild(layer); document.body.style.overflow = 'hidden';
        (clone.querySelector('input:not([type=hidden]),textarea,select') || foot.lastElementChild).focus();
    });

    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

    // Forms inside a pop-up or panel: submit in place so errors stay in the pop-up.
    document.addEventListener('submit', async e => {
        const form = e.target;
        if (!layer || !layer.contains(form) || form.target === '_blank' || e.defaultPrevented || form.dataset.native) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
        e.preventDefault();
        const btn = e.submitter; if (btn) btn.disabled = true;
        const data = new FormData(form, btn || undefined);
        try {
            const res = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'text/html' } });
            const landed = new URL(res.url);
            const html = await res.text();
            const page = extract(html);
            if (page && landed.pathname === new URL(source, location.href).pathname) {
                render(page, source);   // validation errors, or a save that stays on this record
            } else {
                location.href = res.url;   // success: show where the app sent us (e.g. the new record)
            }
        } catch (err) { form.submit(); }
    });
})();
