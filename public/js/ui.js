/*
 * Small helpers used across the app:
 *  - Phone inputs: country-code dropdown + number formatted for that country.
 *  - Live search: typing in any search box (a GET form with a "q" field)
 *    updates the results as you type, no Search button needed.
 */
(() => {
    // ---------- Phone numbers ----------
    const RULES = {
        '+592': { max: 7, fmt: d => d.replace(/^(\d{3})(\d{1,4})$/, '$1 $2') },
        '+1': { max: 10, fmt: d => d.length > 6 ? `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}` : d.length > 3 ? `(${d.slice(0, 3)}) ${d.slice(3)}` : d },
        '+44': { max: 10, fmt: d => d.replace(/^(\d{4})(\d{1,6})$/, '$1 $2') },
    };
    const caribbean = { max: 7, fmt: d => d.replace(/^(\d{3})(\d{1,4})$/, '$1-$2') };
    const rule = code => RULES[code] || (/^\+1\d{3}$/.test(code) ? caribbean : { max: 12, fmt: d => d.replace(/(\d{3})(?=\d)/g, '$1 ') });
    const shownCode = code => /^\+1\d{3}$/.test(code) ? `+1 ${code.slice(2)}` : code;

    const syncPhone = box => {
        const code = box.querySelector('[data-phone-code]').value;
        const input = box.querySelector('[data-phone-number]');
        const r = rule(code);
        const digits = input.value.replace(/\D/g, '').slice(0, r.max);
        input.value = r.fmt(digits);
        input.placeholder = r.fmt('6001234567'.slice(0, r.max));
        box.querySelector('[data-phone-value]').value = digits ? `${shownCode(code)} ${input.value}` : '';
    };
    const initPhones = root => root.querySelectorAll('[data-phone]').forEach(syncPhone);
    document.addEventListener('input', e => { const b = e.target.closest('[data-phone]'); if (b) syncPhone(b); });
    document.addEventListener('change', e => { const b = e.target.closest('[data-phone]'); if (b) syncPhone(b); });
    initPhones(document);
    // Pop-ups add new phone inputs after load.
    new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => n.nodeType === 1 && initPhones(n)))).observe(document.body, { childList: true, subtree: true });

    // ---------- Live search ----------
    let timer = null, seq = 0;
    const liveForm = el => {
        const f = el.form;
        return f && (f.getAttribute('method') || 'get').toLowerCase() === 'get' && !f.target && f.closest('main#main') && !f.closest('.modalw,.over') ? f : null;
    };
    const run = async (form, focusName) => {
        const url = new URL(form.action || location.href, location.href);
        url.search = new URLSearchParams(new FormData(form)).toString();
        const mine = ++seq;
        const res = await fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
        if (mine !== seq || !res.ok) return;
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const fresh = doc.querySelector('main#main'), main = document.querySelector('main#main');
        if (!fresh || !main) return;
        const active = document.activeElement, caret = active?.selectionStart;
        main.innerHTML = fresh.innerHTML;
        history.replaceState(null, '', url);
        const again = main.querySelector(`[name="${focusName}"]`);
        if (again) { again.focus(); try { again.setSelectionRange(caret, caret); } catch (e) {} }
        doc.querySelectorAll('body script:not([src])').forEach(s => { try { new Function(s.textContent)(); } catch (e) { console.error(e); } });
        initPhones(main);
    };
    document.addEventListener('input', e => {
        const el = e.target;
        if (!el.matches('input[type=search], input[name=q]')) return;
        const form = liveForm(el); if (!form) return;
        clearTimeout(timer);
        timer = setTimeout(() => run(form, el.name), 250);
    });
    // Dropdown filters in the same forms update in place too.
    document.addEventListener('change', e => {
        const el = e.target;
        if (!el.matches('select, input[type=checkbox], input[type=date]')) return;
        const form = liveForm(el); if (!form) return;
        e.stopImmediatePropagation();
        run(form, el.name);
    }, true);
})();
