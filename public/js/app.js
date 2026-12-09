/* LoanDesk front-end: data tables, live regions, PDF modal, SweetAlert confirmations. No dependencies
   except SweetAlert2 (optional: falls back to the native confirm when it fails to load). */
(function () {
  'use strict';
  var CUR = window.APP_CURRENCY || '';
  var money = function (v, sym) {
    var s = Number(v).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
    return (sym ? CUR : '') + s;
  };
  var debounce = function (fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); }; };
  var params = new URLSearchParams(location.search);

  /* ------------------------------------------------------------------ DataTable
     <div data-dt [data-dt-size=10] [data-dt-empty="..."]>
       filters:  <input data-dt-search>   <select data-dt-filter="status">   <input type=date data-dt-filter="date" data-dt-op="gte|lte">
                 <button data-dt-reset>
       table:    <th data-sort="text|num|date">  rows: <tr data-status=".." data-date="YYYY-MM-DD" data-amount="123.45" [data-dt-nosum]>
                 cells may carry data-v (sort value). Footer: <td data-dt-sum="amount" [data-dt-money]>, <span data-dt-count>
     Filter controls with a name matching a URL query key are pre-filled from it (the URL itself is never changed). */
  function DataTable(box) {
    var table = box.querySelector('table'), tbody = table.tBodies[0];
    var rows = Array.prototype.filter.call(tbody.rows, function (r) { return !r.querySelector('td.empty'); });
    var cols = table.tHead.rows[0].cells.length;
    var empty = document.createElement('tr');
    empty.innerHTML = '<td class="empty" colspan="' + cols + '">' + (box.dataset.dtEmpty || 'No matching records.') + '</td>';
    tbody.innerHTML = '';
    rows.forEach(function (r) { r._text = (r.dataset.search || r.textContent).toLowerCase().replace(/\s+/g, ' '); });

    var st = { q: '', col: -1, dir: 1, page: 1, size: parseInt(box.dataset.dtSize || '10', 10), all: false };
    var search = box.querySelector('[data-dt-search]');
    var filters = Array.prototype.slice.call(box.querySelectorAll('[data-dt-filter]'));
    [search].concat(filters).forEach(function (el) {
      if (el && el.name && params.has(el.name)) el.value = params.get(el.name);
    });

    // Pager + length menu
    var pager = document.createElement('div');
    pager.className = 'dt-pager no-print';
    pager.innerHTML = '<span class="dt-info"></span><span class="dt-right"><label class="dt-len">Rows <select>' +
      [10, 25, 50, 100].map(function (n) { return '<option' + (n === st.size ? ' selected' : '') + '>' + n + '</option>'; }).join('') +
      '</select></label><span class="dt-pages"></span></span>';
    (box.querySelector('.table-wrap') || table).insertAdjacentElement('afterend', pager);
    pager.querySelector('select').addEventListener('change', function () { st.size = parseInt(this.value, 10); st.page = 1; draw(); });
    pager.querySelector('.dt-pages').addEventListener('click', function (e) {
      var b = e.target.closest('button[data-p]'); if (!b || b.disabled) return;
      st.page = parseInt(b.dataset.p, 10); draw(); table.scrollIntoView({block: 'nearest'});
    });

    // Sorting
    Array.prototype.forEach.call(table.tHead.rows[0].cells, function (th, i) {
      if (!th.dataset.sort) return;
      th.classList.add('sortable'); th.tabIndex = 0; th.setAttribute('aria-sort', 'none');
      var go = function () { st.dir = st.col === i ? -st.dir : 1; st.col = i; draw(); };
      th.addEventListener('click', go);
      th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
    });
    function key(r, i, type) {
      var c = r.cells[i]; if (!c) return '';
      var v = c.dataset.v != null ? c.dataset.v : c.textContent.trim();
      if (type === 'num') { var n = parseFloat(String(v).replace(/[^0-9.\-]/g, '')); return isNaN(n) ? -Infinity : n; }
      return String(v).toLowerCase();
    }

    function match(r) {
      if (st.q && r._text.indexOf(st.q) === -1) return false;
      for (var k = 0; k < filters.length; k++) {
        var f = filters[k], val = f.value; if (!val) continue;
        var have = r.dataset[f.dataset.dtFilter] || '', op = f.dataset.dtOp || 'eq';
        if (op === 'gte' && !(have && have >= val)) return false;
        if (op === 'lte' && !(have && have <= val)) return false;
        if (op === 'eq' && have.split(' ').indexOf(val) === -1) return false;
      }
      return true;
    }

    function draw() {
      var list = rows.filter(match);
      if (st.col >= 0) {
        var th = table.tHead.rows[0].cells[st.col], type = th.dataset.sort;
        list.sort(function (a, b) { var x = key(a, st.col, type), y = key(b, st.col, type); return x < y ? -st.dir : x > y ? st.dir : 0; });
        Array.prototype.forEach.call(table.tHead.rows[0].cells, function (h, i) {
          if (h.dataset.sort) h.setAttribute('aria-sort', i === st.col ? (st.dir > 0 ? 'ascending' : 'descending') : 'none');
        });
      }
      var pages = Math.max(1, Math.ceil(list.length / st.size));
      st.page = Math.min(st.page, pages);
      var start = st.all ? 0 : (st.page - 1) * st.size, view = st.all ? list : list.slice(start, start + st.size);
      var frag = document.createDocumentFragment();
      view.forEach(function (r) { frag.appendChild(r); });
      if (!view.length) frag.appendChild(empty);
      tbody.innerHTML = ''; tbody.appendChild(frag);

      pager.querySelector('.dt-info').textContent = list.length
        ? 'Showing ' + (start + 1) + '–' + (start + view.length) + ' of ' + list.length + (list.length !== rows.length ? ' (filtered from ' + rows.length + ')' : '')
        : 'No records' + (rows.length ? ' (filtered from ' + rows.length + ')' : '');
      var html = '<button type="button" class="btn btn-outline btn-sm" data-p="' + (st.page - 1) + '"' + (st.page <= 1 ? ' disabled' : '') + ' aria-label="Previous page">‹</button>';
      pageList(st.page, pages).forEach(function (p) {
        html += p === '…' ? '<span class="dt-gap">…</span>'
          : '<button type="button" class="btn btn-sm ' + (p === st.page ? 'btn-primary' : 'btn-outline') + '" data-p="' + p + '"' + (p === st.page ? ' aria-current="page"' : '') + '>' + p + '</button>';
      });
      html += '<button type="button" class="btn btn-outline btn-sm" data-p="' + (st.page + 1) + '"' + (st.page >= pages ? ' disabled' : '') + ' aria-label="Next page">›</button>';
      pager.querySelector('.dt-pages').innerHTML = pages > 1 ? html : '';

      // Footer totals cover every filtered row, not only the visible page.
      var counted = list.filter(function (r) { return !r.hasAttribute('data-dt-nosum'); });
      box.querySelectorAll('[data-dt-sum]').forEach(function (td) {
        var f = td.dataset.dtSum, s = counted.reduce(function (t, r) { return t + (parseFloat(r.dataset[f]) || 0); }, 0);
        td.textContent = money(s, td.hasAttribute('data-dt-money'));
      });
      box.querySelectorAll('[data-dt-count]').forEach(function (el) { el.textContent = el.dataset.dtCount === 'all' ? list.length : counted.length; });
      box.dispatchEvent(new CustomEvent('dt:draw', {detail: {rows: list}}));
    }
    function pageList(p, n) {
      if (n <= 7) return Array.from({length: n}, function (_, i) { return i + 1; });
      var out = [1];
      if (p > 3) out.push('…');
      for (var i = Math.max(2, p - 1); i <= Math.min(n - 1, p + 1); i++) out.push(i);
      if (p < n - 2) out.push('…');
      out.push(n); return out;
    }

    var refilter = function () { st.page = 1; draw(); };
    if (search) search.addEventListener('input', debounce(function () { st.q = search.value.trim().toLowerCase(); refilter(); }, 150));
    if (search && search.value) st.q = search.value.trim().toLowerCase();
    filters.forEach(function (f) { f.addEventListener(f.tagName === 'SELECT' || f.type === 'date' ? 'change' : 'input', refilter); });
    var reset = box.querySelector('[data-dt-reset]');
    if (reset) reset.addEventListener('click', function () {
      if (search) search.value = ''; st.q = '';
      filters.forEach(function (f) { f.value = f.dataset.dtDefault || ''; }); refilter();
    });

    // Print every filtered row, not just the current page.
    window.addEventListener('beforeprint', function () { st.all = true; draw(); });
    window.addEventListener('afterprint', function () { st.all = false; draw(); });
    draw();
  }
  function initTables(root) { (root || document).querySelectorAll('[data-dt]').forEach(function (b) { if (!b._dt) b._dt = new DataTable(b); }); }

  /* ------------------------------------------------------------------ Live regions
     <form data-live> controls refresh the page's [data-live-region] elements in the background on change.
     <a data-live-link> does the same for its href. The address bar is not changed. */
  function liveLoad(url) {
    var regions = document.querySelectorAll('[data-live-region]');
    regions.forEach(function (r) { r.classList.add('is-loading'); });
    return fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
      .then(function (res) { return res.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        regions.forEach(function (r) {
          var next = doc.getElementById(r.id);
          if (next) r.replaceWith(next);
        });
        initTables(document);
        document.dispatchEvent(new CustomEvent('live:update'));
      })
      .catch(function () { location.href = url; });
  }
  document.addEventListener('change', function (e) {
    var form = e.target.closest('form[data-live]'); if (!form) return;
    var q = new URLSearchParams(new FormData(form)).toString();
    liveLoad(form.action + (q ? '?' + q : ''));
  });
  document.addEventListener('submit', function (e) {
    if (e.target.matches('form[data-live]')) { e.preventDefault(); e.target.dispatchEvent(new Event('change', {bubbles: true})); }
  }, true);
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-live-link]'); if (!a) return;
    e.preventDefault();
    var form = a.closest('form[data-live]'); if (form && a.hasAttribute('data-live-reset')) form.reset();
    liveLoad(a.href);
  });

  /* ------------------------------------------------------------------ PDF modal
     <a href="...pdf" data-pdf="Title"> opens the document inside the page. */
  var dlg = document.getElementById('pdf-dlg');
  function openPdf(url, title) {
    if (!dlg) { window.open(url, '_blank'); return; }
    var frame = dlg.querySelector('iframe');
    dlg.querySelector('.pdf-title').textContent = title || 'Document';
    dlg.querySelector('[data-pdf-download]').href = url + (url.indexOf('?') > -1 ? '&' : '?') + 'download=1';
    dlg.querySelector('[data-pdf-newtab]').href = url;
    dlg.classList.add('is-loading');
    frame.onload = function () { dlg.classList.remove('is-loading'); };
    frame.src = url;
    dlg.showModal();
  }
  window.openPdf = openPdf;
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-pdf]'); if (!a || e.ctrlKey || e.metaKey) return;
    e.preventDefault(); openPdf(a.href, a.dataset.pdf);
  });
  if (dlg) {
    dlg.querySelector('[data-pdf-print]').addEventListener('click', function () {
      var w = dlg.querySelector('iframe').contentWindow;
      try { w.focus(); w.print(); } catch (err) { window.open(dlg.querySelector('[data-pdf-newtab]').href, '_blank'); }
    });
    dlg.addEventListener('close', function () { dlg.querySelector('iframe').src = 'about:blank'; });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  }

  /* ------------------------------------------------------------------ Confirmations & toasts */
  function swalConfirm(text, danger) {
    if (!window.Swal) return Promise.resolve(window.confirm(text));
    return Swal.fire({
      title: danger ? 'Are you sure?' : 'Please confirm', text: text, icon: danger ? 'warning' : 'question',
      showCancelButton: true, confirmButtonText: danger ? 'Yes, continue' : 'Confirm', cancelButtonText: 'Cancel',
      reverseButtons: true, focusCancel: !!danger, buttonsStyling: false,
      customClass: {popup: 'swal-ld', confirmButton: 'btn ' + (danger ? 'btn-danger' : 'btn-primary'), cancelButton: 'btn btn-outline', actions: 'swal-ld-actions'}
    }).then(function (r) { return r.isConfirmed; });
  }
  window.swalConfirm = swalConfirm;
  document.addEventListener('submit', function (e) {
    var form = e.target, msg = form.getAttribute('data-confirm');
    if (!msg || form._confirmed) return;
    e.preventDefault();
    swalConfirm(msg, form.hasAttribute('data-confirm-danger')).then(function (ok) {
      if (!ok) return;
      form._confirmed = true;
      form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; });
      HTMLFormElement.prototype.submit.call(form);
    });
  });
  // Prevent double submit on ordinary forms.
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented || e.target.matches('form[data-live]') || e.target.getAttribute('data-confirm')) return;
    e.target.querySelectorAll('button[type=submit]').forEach(function (b) { setTimeout(function () { b.disabled = true; }, 0); });
  });
  var flash = document.getElementById('flash-success');
  if (flash && window.Swal) {
    Swal.fire({toast: true, position: 'top-end', icon: 'success', title: flash.textContent.trim(), showConfirmButton: false,
      timer: 3500, timerProgressBar: true, customClass: {popup: 'swal-ld-toast'}});
    flash.hidden = true;
  }

  initTables(document);
})();
