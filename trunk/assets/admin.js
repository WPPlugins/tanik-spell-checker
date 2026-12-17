/* Admin UI. All dynamic text is inserted as text, never HTML. */
(() => {
    'use strict';
    const $ = id => document.getElementById('tanik-spell-checker-' + id), el = (tag, text, cls) => {
        const x = document.createElement(tag);
        if (text !== undefined)
            x.textContent = text;
        if (cls)
            x.className = cls;
        return x;
    };
    let posts = new Map(), selected = new Set(), busy = false, stop = false, language = '', failures = 0, resultPage = 0;
    const pageSize = 100;
    const status = t => {
        $('status').textContent = t;
    };
    async function api(op, params = {}) {
        const body = new URLSearchParams({ action: 'tanik_spell_checker_request', nonce: tanik_spell_checker_admin.nonce, op, lang: language, ...params });
        const res = await fetch(tanik_spell_checker_admin.url, { method: 'POST', credentials: 'same-origin', body });
        let j;
        try {
            j = await res.json();
        }
        catch (e) {
            throw Error('Server returned an invalid response (' + res.status + ').');
        }
        if (!j.success)
            throw Error(typeof j.data === 'string' ? j.data : 'Request failed');
        return j.data;
    }
    function visible() {
        const filter = $('filter').value, q = $('search').value.toLowerCase();
        return [...posts.values()].map(p => ({ ...p, rows: p.rows.filter(r => (filter === 'All' || r.priority === filter) && (!q || [p.title, r.word, r.suggestion].join(' ').toLowerCase().includes(q))) })).filter(p => p.rows.length);
    }
    const key = (p, r) => p.id + '/' + r.key;
    function button(text, fn) {
        const b = el('button', text, 'button');
        b.disabled = busy;
        b.onclick = fn;
        return b;
    }
    function link(text, url) {
        const a = el('a', text);
        try {
            const u = new URL(url, location.href);
            if (['http:', 'https:'].includes(u.protocol)) {
                a.href = u.href;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            }
        }
        catch (e) { }
        return a;
    }
    const eligible = r => !!r.suggestion && r.priority !== 'Low';
    function filteredKeys() {
        return visible().flatMap(p => p.rows.filter(eligible).map(r => key(p, r)));
    }
    function syncSelection() {
        const keys = filteredKeys(), n = keys.filter(k => selected.has(k)).length, master = $('select-all');
        master.checked = keys.length > 0 && n === keys.length;
        master.indeterminate = n > 0 && n < keys.length;
        master.disabled = busy || !keys.length;
        $('selected-count').textContent = `${n} of ${keys.length} eligible filtered suggestions selected`;
        $('bulk').disabled = busy || !n;
        $('all').disabled = busy || !keys.length;
    }
    function render() {
        const root = $('results');
        root.replaceChildren();
        let totals = { High: 0, Medium: 0, Low: 0 };
        for (const p of posts.values())
            for (const r of p.rows)
                totals[r.priority]++;
        const shown = visible();
        $('summary').textContent = `${posts.size} posts scanned | High: ${totals.High} | Medium: ${totals.Medium} | Low: ${totals.Low} | ${shown.reduce((a, p) => a + p.rows.length, 0)} shown`;
        const count = shown.reduce((n, p) => n + p.rows.length, 0), pageCount = Math.max(1, Math.ceil(count / pageSize));
        resultPage = Math.min(resultPage, pageCount - 1);
        const nav = $('pagination');
        nav.replaceChildren(button('Previous', () => {
            resultPage--;
            render();
        }), el('span', `Page ${resultPage + 1} of ${pageCount}`), button('Next', () => {
            resultPage++;
            render();
        }));
        nav.children[0].disabled = resultPage === 0;
        nav.children[2].disabled = resultPage >= pageCount - 1;
        let offset = 0;
        const pageRows = [];
        for (const p of shown) {
            const a = Math.max(0, resultPage * pageSize - offset), b = Math.min(p.rows.length, (resultPage + 1) * pageSize - offset);
            if (a < b)
                pageRows.push({ ...p, rows: p.rows.slice(a, b), allVisible: p.rows });
            offset += p.rows.length;
            if (offset >= (resultPage + 1) * pageSize)
                break;
        }
        for (const p of pageRows) {
            const box = el('section', undefined, 'tanik-spell-checker-post');
            const header = el('div', undefined, 'tanik-spell-checker-head');
            header.append(el('h3', p.title || '(Untitled)'), link('View page', p.url), link('Edit page', p.edit), button('Fix visible on page', () => apply([{ ...p, rows: p.allVisible }], false)));
            box.append(header);
            for (const r of p.rows) {
                const row = el('div', undefined, 'tanik-spell-checker-row'), check = el('input');
                check.type = 'checkbox';
                check.disabled = busy || !r.suggestion || r.priority === 'Low';
                check.checked = selected.has(key(p, r));
                check.onchange = () => {
                    if (check.checked)
                        selected.add(key(p, r));
                    else
                        selected.delete(key(p, r));
                    syncSelection();
                };
                const priority = el('span', r.priority, 'tanik-spell-checker-badge ' + r.priority.toLowerCase());
                const context = el('div');
                context.append(document.createTextNode(r.before), el('mark', r.word, r.priority.toLowerCase()), document.createTextNode(r.after));
                const field = el('small', r.field + ' | Source line ' + r.line);
                const body = el('div');
                body.append(context, field, el('div', 'Suggestion: ' + (r.suggestion || 'Manual review')));
                row.append(check, priority, body, button('Fix', () => apply([{ ...p, rows: [r] }], false)), button('Ignore', async () => {
                    try {
                        const a = $('ignore');
                        a.value += '\n' + r.word.toLowerCase();
                        a.value = (await api('ignore', { words: a.value })).join('\n');
                        for (const x of posts.values())
                            x.rows = x.rows.filter(y => y.word.toLowerCase() !== r.word.toLowerCase());
                        render();
                    }
                    catch (e) {
                        status(e.message);
                    }
                }));
                row.children[3].disabled = busy || !r.suggestion || r.priority === 'Low';
                box.append(row);
            }
            root.append(box);
        }
        syncSelection();
    }
    function lock(x) {
        busy = x;
        $('start').disabled = x;
        $('stop').disabled = !x;
        $('language').disabled = x;
        $('all').disabled = x;
        $('bulk').disabled = x;
        $('save-ignore').disabled = x;
        const undo = $('undo-all');
        if (undo)
            undo.disabled = x;
        render();
    }
    async function history() {
        try {
            const list = await api('history'), root = $('history');
            root.replaceChildren();
            if (!list.length) {
                root.append(el('p', 'No retained corrections.'));
                return;
            }
            const legacy = list.filter(p => p.legacy).length;
            root.append(el('p', `${list.length} content items with retained backups.`));
            if (legacy)
                root.append(el('p', `${legacy} legacy backups may only restore the last correction from an older version. Earlier overwritten backups cannot be recovered.`));
            const undo = button('Undo All Changes', () => undoAll(list));
            undo.id = 'tanik-spell-checker-undo-all';
            root.append(undo);
        }
        catch (e) {
            status(e.message);
        }
    }
    async function undoAll(list) {
        if (busy || !list.length)
            return;
        if (!confirm(`Restore all retained corrections across ${list.length} items? Later manual edits will be skipped. Legacy backups may only restore the latest older correction.`))
            return;
        lock(true);
        stop = false;
        let restored = 0, errors = [];
        try {
            for (let i = 0; i < list.length && !stop;) {
                const batch = list.slice(i, i + 20);
                const rows = await api('undo_all', { ids: batch.map(p => p.id).join(',') });
                if (!Array.isArray(rows) || !rows.length || rows.length > batch.length || rows.some((r, j) => Number(r.id) !== Number(batch[j].id)))
                    throw Error('Invalid undo response; check history before retrying.');
                for (const row of rows) {
                    if (row.ok) {
                        restored++;
                        posts.delete(Number(row.id));
                    }
                    else
                        errors.push('#' + row.id + ': ' + row.message);
                }
                i += rows.length;
                status(`Undo: ${i}/${list.length} processed; ${restored} restored.`);
            }
        }
        catch (e) {
            errors.push(e.message);
        }
        finally {
            selected.clear();
            posts.clear();
            resultPage = 0;
            lock(false);
            await history();
            status(`Restored ${restored}/${list.length} items. ${errors.join(' | ')} ${stop ? 'Stopped. ' : ''}Run a new scan to refresh results.`);
        }
    }
    async function apply(groups, onlySelected) {
        if (busy)
            return;
        const work = groups.map(p => ({ ...p, rows: p.rows.filter(r => r.suggestion && r.priority !== 'Low' && (!onlySelected || selected.has(key(p, r)))) })).filter(p => p.rows.length);
        if (!work.length) {
            status('No eligible suggestions selected.');
            return;
        }
        const n = work.reduce((a, p) => a + p.rows.length, 0);
        if (!confirm(`Apply ${n} suggested corrections across ${work.length} posts? Review first.`))
            return;
        lock(true);
        stop = false;
        let ok = 0, errors = [];
        for (const p of work) {
            if (stop)
                break;
            try {
                posts.set(p.id, await api('fix', { id: p.id, hash: p.hash, keys: p.rows.map(r => r.key).join(',') }));
                for (const k of [...selected])
                    if (k.startsWith(p.id + '/'))
                        selected.delete(k);
                ok++;
            }
            catch (e) {
                errors.push(p.title + ': ' + e.message);
            }
        }
        lock(false);
        status(`Updated ${ok}/${work.length} posts. ${errors.join(' | ')} ${stop ? 'Stopped.' : ''}`);
        await history();
    }
    $('start').onclick = async () => {
        if (busy)
            return;
        language = $('language').value;
        if (!language) {
            status('Select UK or US English.');
            return;
        }
        posts.clear();
        selected.clear();
        resultPage = 0;
        stop = false;
        failures = 0;
        lock(true);
        const ids = [];
        let errors = [];
        try {
            let page = 1, pages = 1;
            do {
                const d = await api('list', { page });
                ids.push(...d.ids);
                pages = d.pages;
                page++;
            } while (!stop && page <= pages);
            $('progress').max = Math.max(1, ids.length);
            $('progress').value = 0;
            let lastRender = 0;
            for (let i = 0; i < ids.length && !stop;) {
                const batch = ids.slice(i, i + 25);
                try {
                    const d = await api('scan_batch', { ids: batch.join(',') });
                    if (!Number.isInteger(d.processed) || d.processed < 1 || d.processed > batch.length)
                        throw Error('Invalid batch response');
                    for (const p of d.posts)
                        posts.set(p.id, p);
                    for (const id of d.failed) {
                        failures++;
                        errors.push('#' + id + ': unavailable');
                    }
                    i += d.processed;
                }
                catch (e) {
                    if (stop)
                        break;
                    try {
                        const p = await api('scan', { id: ids[i] });
                        posts.set(p.id, p);
                    }
                    catch (singleError) {
                        failures++;
                        errors.push('#' + ids[i] + ': ' + singleError.message);
                    }
                    i++;
                }
                $('progress').value = i;
                status(`Processed ${i}/${ids.length}; ${failures} failed.`);
                if (Date.now() - lastRender > 700) {
                    render();
                    lastRender = Date.now();
                }
            }
            status(`${stop ? 'Stopped' : 'Scan finished'}: ${posts.size}/${ids.length} posts scanned, ${failures} failed. ${errors.join(' | ')}`);
        }
        catch (e) {
            status('Scan interrupted: ' + e.message);
        }
        finally {
            lock(false);
            await history();
        }
    };
    $('select-all').onchange = () => {
        if (busy)
            return;
        const keys = filteredKeys();
        for (const k of keys) {
            if ($('select-all').checked)
                selected.add(k);
            else
                selected.delete(k);
        }
        render();
    };
    $('stop').onclick = () => {
        stop = true;
        status('Stopping after current request…');
    };
    $('filter').onchange = () => {
        resultPage = 0;
        render();
    };
    $('search').oninput = () => {
        resultPage = 0;
        render();
    };
    $('bulk').onclick = () => apply(visible(), true);
    $('all').onclick = () => apply(visible(), false);
    $('save-ignore').onclick = async () => {
        try {
            $('ignore').value = (await api('ignore', { words: $('ignore').value })).join('\n');
            status('Dictionary saved. Run a new scan to refresh results.');
        }
        catch (e) {
            status(e.message);
        }
    };
    api('settings').then(x => {
        $('ignore').value = x.join('\n');
    }).catch(e => status(e.message));
    history();
    render();
})();
