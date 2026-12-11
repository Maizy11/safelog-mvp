document.addEventListener('DOMContentLoaded', function () {
  var lang = document.documentElement.lang || 'en';
  var fallback = {
    en: {
      close: 'Close',
      filter_table: 'Filter this table...',
      rows: 'rows',
      ccp_live_pass: 'OK - {v} meets the minimum limit of {limit}. This will be saved as PASS.',
      ccp_live_fail: 'Below the critical limit of {limit}. This will be saved as FAIL - tell your supervisor and apply corrective action.',
      saving: 'Saving...'
    },
    ms: {
      close: 'Tutup',
      filter_table: 'Tapis jadual ini...',
      rows: 'baris',
      ccp_live_pass: 'OK - {v} mencapai had minimum {limit}. Akan disimpan sebagai LULUS.',
      ccp_live_fail: 'Di bawah had kritikal {limit}. Akan disimpan sebagai GAGAL - maklumkan penyelia dan ambil tindakan pembetulan.',
      saving: 'Menyimpan...'
    },
    zh: {
      close: '关闭',
      filter_table: '筛选此表格...',
      rows: '行',
      ccp_live_pass: '正常 - {v} 达到最低限值 {limit}，将保存为“通过”。',
      ccp_live_fail: '低于临界限值 {limit}，将保存为“未通过”——请通知主管并采取纠正措施。',
      saving: '保存中...'
    }
  };
  var dict = window.SAFELOG_I18N || fallback[lang] || fallback.en;
  var trJs = function (key, params) {
    var text = dict[key] || fallback.en[key] || key;
    if (params) {
      Object.keys(params).forEach(function (k) {
        text = text.split(k).join(params[k]);
      });
    }
    return text;
  };

  /* ---------- sidebar (desktop collapse + mobile slide-out) ---------- */
  var sb = document.getElementById('sidebar');
  var mc = document.querySelector('.main-content');
  var overlay = document.getElementById('sidebarOverlay');
  var isMobile = function () { return window.matchMedia('(max-width: 991px)').matches; };
  function closeMenu() { sb && sb.classList.remove('open'); overlay && overlay.classList.remove('show'); document.body.classList.remove('menu-open'); }
  function openMenu()  { sb && sb.classList.add('open'); overlay && overlay.classList.add('show'); document.body.classList.add('menu-open'); }
  try { if (!isMobile() && localStorage.getItem('sl_collapsed') === '1') { sb && sb.classList.add('collapsed'); mc && mc.classList.add('expanded'); } } catch (e) {}
  var tgl = document.getElementById('toggleSidebar');
  if (tgl && sb) tgl.addEventListener('click', function () {
    sb.classList.toggle('collapsed'); mc && mc.classList.toggle('expanded');
    try { localStorage.setItem('sl_collapsed', sb.classList.contains('collapsed') ? '1' : '0'); } catch (e) {}
  });
  var mb = document.getElementById('mobileMenuBtn');
  if (mb) mb.addEventListener('click', function () { sb && sb.classList.contains('open') ? closeMenu() : openMenu(); });
  overlay && overlay.addEventListener('click', closeMenu);
  sb && sb.querySelectorAll('.sidebar-menu a').forEach(function (a) { a.addEventListener('click', closeMenu); });
  window.addEventListener('resize', function () { if (!isMobile()) closeMenu(); });

  /* ---------- success messages become toasts ---------- */
  var stack = null;
  document.querySelectorAll('.page-content .alert-success').forEach(function (a) {
    if (!stack) { stack = document.createElement('div'); stack.className = 'toast-stack'; document.body.appendChild(stack); }
    var t = document.createElement('div'); t.className = 'sl-toast'; t.setAttribute('role', 'status');
    t.innerHTML = '<i class="bi bi-check-circle-fill"></i><span></span><button type="button">&times;</button>';
    t.querySelector('button').setAttribute('aria-label', trJs('close'));
    t.querySelector('span').textContent = a.textContent.trim();
    var kill = function () { t.remove(); };
    t.querySelector('button').addEventListener('click', kill); setTimeout(kill, 5000);
    stack.appendChild(t); a.remove();
  });

  /* ---------- table tools: search, sort, CSV export ---------- */
  function cellVal(tr, i) { var c = tr.children[i]; return c ? c.textContent.trim() : ''; }
  document.querySelectorAll('.dashboard-card table.table').forEach(function (table) {
    var tbody = table.tBodies[0]; if (!tbody) return;
    var rows = Array.prototype.filter.call(tbody.rows, function (r) { return !r.querySelector('td[colspan]'); });
    if (!rows.length) return;
    var holder = table.closest('.table-responsive') || table;

    // sorting
    var ths = table.tHead ? table.tHead.rows[0].cells : [];
    Array.prototype.forEach.call(ths, function (th, i) {
      if (!th.textContent.trim()) return;
      th.classList.add('sortable');
      th.addEventListener('click', function () {
        var asc = !th.classList.contains('sorted-asc');
        Array.prototype.forEach.call(ths, function (x) { x.classList.remove('sorted-asc', 'sorted-desc'); });
        th.classList.add(asc ? 'sorted-asc' : 'sorted-desc');
        rows.sort(function (a, b) {
          var x = cellVal(a, i), y = cellVal(b, i), nx = parseFloat(x.replace(/,/g, '')), ny = parseFloat(y.replace(/,/g, ''));
          var r = (!isNaN(nx) && !isNaN(ny) && /^[\d.,\s-]+/.test(x)) ? nx - ny : x.localeCompare(y, undefined, { numeric: true });
          return asc ? r : -r;
        });
        rows.forEach(function (r) { tbody.appendChild(r); });
      });
    });

    // toolbar (search + count + export)
    if (rows.length >= 5) {
      var tools = document.createElement('div'); tools.className = 'table-tools';
      tools.innerHTML = '<div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm"></div><span class="count"></span><button type="button" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>CSV</button>';
      tools.querySelector('input').setAttribute('placeholder', trJs('filter_table'));
      holder.parentNode.insertBefore(tools, holder);
      var input = tools.querySelector('input'), count = tools.querySelector('.count');
      var upd = function () {
        var q = input.value.toLowerCase(), n = 0;
        rows.forEach(function (r) { var show = r.textContent.toLowerCase().indexOf(q) > -1; r.style.display = show ? '' : 'none'; if (show) n++; });
        count.textContent = n + ' / ' + rows.length + ' ' + trJs('rows');
      };
      input.addEventListener('input', upd); upd();
      tools.querySelector('button').addEventListener('click', function () {
        var out = [];
        var head = Array.prototype.map.call(ths, function (h) { return '"' + h.textContent.trim().replace(/"/g, '""') + '"'; });
        out.push(head.join(','));
        rows.filter(function (r) { return r.style.display !== 'none'; }).forEach(function (r) {
          out.push(Array.prototype.map.call(r.cells, function (c) { return '"' + c.textContent.trim().replace(/\s+/g, ' ').replace(/"/g, '""') + '"'; }).join(','));
        });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['\ufeff' + out.join('\n')], { type: 'text/csv' }));
        a.download = 'safelog-export.csv'; document.body.appendChild(a); a.click(); a.remove();
      });
    }
  });

  /* ---------- live Pass/Fail check while typing a CCP reading ---------- */
  var reading = document.getElementById('measurement_value');
  if (reading && reading.dataset.limit) {
    var box = document.createElement('div');
    box.className = 'live-check'; box.setAttribute('aria-live', 'polite'); reading.parentNode.appendChild(box);
    var checkReading = function () {
      var limit = parseFloat(reading.dataset.limit);
      var mode = reading.dataset.limitMode || 'min';
      var v = parseFloat(reading.value);
      if (isNaN(v) || isNaN(limit)) { box.className = 'live-check'; return; }
      var isPass = (mode === 'max') ? (v <= limit) : (v >= limit);
      if (isPass) {
        box.className = 'live-check show pass';
        box.textContent = trJs(mode === 'max' ? 'ccp_live_pass_max' : 'ccp_live_pass', { '{v}': String(v), '{limit}': String(limit) });
      } else {
        box.className = 'live-check show fail';
        box.textContent = trJs(mode === 'max' ? 'ccp_live_fail_max' : 'ccp_live_fail', { '{limit}': String(limit) });
      }
    };
    reading.addEventListener('input', checkReading);
    reading.addEventListener('change', checkReading);
  }

  /* ---------- password show/hide on login ---------- */
  document.querySelectorAll('[data-toggle-pw]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.dataset.togglePw); if (!i) return;
      i.type = i.type === 'password' ? 'text' : 'password';
      b.querySelector('i').className = i.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    });
  });

  /* ---------- stop double submits ---------- */
  document.querySelectorAll('form[method="post" i], form[method="POST"]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type="submit"], button:not([type])'); if (!b || b.dataset.busy) return;
      b.dataset.busy = '1'; var old = b.innerHTML;
      setTimeout(function () { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + trJs('saving'); }, 0);
      setTimeout(function () { b.disabled = false; b.innerHTML = old; delete b.dataset.busy; }, 8000);
    });
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });

  /* ---------- keyboard: press "/" to search ---------- */
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName)) {
      var s = document.querySelector('.table-tools input, input[name="q"]'); if (s) { e.preventDefault(); s.focus(); }
    }
  });
});
