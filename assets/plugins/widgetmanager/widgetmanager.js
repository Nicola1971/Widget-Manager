/* WidgetManager: arrange the widgets in the page of the dashboard */
document.addEventListener('DOMContentLoaded', function () {
    var bar = document.getElementById('wmBar'), source = document.getElementById('wmData');
    if (!bar || !source) return;
    var text = JSON.parse(bar.getAttribute('data-text')), code = source.getAttribute('data-layout').replace(/-/g, '+').replace(/_/g, '/');
    var data = JSON.parse(decodeURIComponent(Array.prototype.map.call(atob(code), function (c) { return '%' + ('0' + c.charCodeAt(0).toString(16)).slice(-2); }).join('')));
    var row = source.closest('.widgets') || source.closest('.row'), sizes = [3, 4, 6, 8, 9, 12], changed = false;
    // the widgets are in the page in the same order of the list
    var nodes = Array.prototype.filter.call(row.children, function (node) { return node.querySelector('.card'); });
    var items = Object.keys(data.widgets).map(function (id, i) { return {data: data.widgets[id], node: nodes[i]}; }).filter(function (item) { return item.node; });

    function select(label, options, value, change) {
        var el = document.createElement('select');
        el.className = 'form-control';
        el.title = label;
        el.setAttribute('aria-label', label);
        options.forEach(function (option) { el.add(new Option(option[1], option[0], false, String(option[0]) === String(value))); });
        el.addEventListener('change', function () { change(el.value); changed = true; });
        return el;
    }
    function button(sign, label, step, item) {
        var el = document.createElement('button');
        el.type = 'button';
        el.textContent = sign;
        el.title = label;
        el.setAttribute('aria-label', label);
        el.addEventListener('click', function () { move(item, step); el.focus(); });
        return el;
    }
    function move(item, step) {
        var from = items.indexOf(item), to = from + step;
        if (to < 0 || to >= items.length) return;
        items.splice(from, 1);
        items.splice(to, 0, item);
        row.insertBefore(item.node, step < 0 ? items[to + 1].node : items[to - 1].node.nextSibling);
        items.forEach(function (other) { other.node.classList.toggle('wm-moved', other === item); });
        changed = true;
        refresh();
        var box = item.node.getBoundingClientRect();
        if (box.top < bar.offsetHeight + 10 || box.bottom > window.innerHeight) item.node.scrollIntoView({block: 'center'});
    }
    function refresh() {
        items.forEach(function (item, i) {
            item.back.disabled = i === 0;
            item.next.disabled = i === items.length - 1;
            item.node.classList.toggle('wm-hidden', item.data.show === 'none');
        });
    }
    function resize(item, cols) {
        item.data.cols = parseInt(cols, 10);
        item.node.className = item.node.className.replace(/(^|\s)col(-[a-z]{2})?(-\d+)?(?=\s|$)/g, ' ').trim() + (item.data.cols === 12 ? ' col-12' : ' col-12 ' + (item.data.cols === 3 ? 'col-sm-6 col-lg-3' : 'col-md-' + item.data.cols));
    }
    items.forEach(function (item) {
        var tools = document.createElement('div'), width = item.data.width;
        // another width chosen by the widget: the nearest one is shown, it is saved only if it is changed
        width = sizes.reduce(function (best, size) { return Math.abs(size - width) < Math.abs(best - width) ? size : best; }, 12);
        tools.className = 'wm-tools';
        item.back = button('\u2190', text.before, -1, item);
        item.next = button('\u2192', text.after, 1, item);
        tools.appendChild(item.back);
        tools.appendChild(item.next);
        tools.appendChild(select(text.width, sizes.map(function (size) { return [size, text['w' + size]]; }), width, function (value) { resize(item, value); }));
        tools.appendChild(select(text.visibility, [['', text.show_all], ['admin', text.show_admin], ['none', text.show_none]], item.data.show, function (value) { item.data.show = value; refresh(); }));
        item.node.classList.add('wm-item');
        item.node.insertBefore(tools, item.node.firstChild);
    });
    refresh();

    function send(action) {
        var body = new URLSearchParams();
        body.set('wm_action', action);
        body.set('token', bar.getAttribute('data-token'));
        if (bar.getAttribute('data-csrf')) body.set('_token', bar.getAttribute('data-csrf'));
        body.set('layout', JSON.stringify({widgets: items.map(function (item) { return {key: item.data.key, cols: item.data.cols, show: item.data.show}; }), plugins: data.plugins}));
        fetch('index.php?a=2', {method: 'POST', body: body, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (answer) {
            if (!answer.ok) throw new Error();
            changed = false;
            location.href = 'index.php?a=2';
        }).catch(function () { alert(text.error); });
    }
    document.getElementById('wmSave').addEventListener('click', function () { send('save'); });
    document.getElementById('wmReset').addEventListener('click', function () { if (confirm(text.reset_ask)) send('reset'); });
    window.addEventListener('beforeunload', function (e) { if (changed && !e.defaultPrevented) { e.preventDefault(); e.returnValue = ''; } });
    bar.querySelector('a').addEventListener('click', function () { changed = false; });
});
