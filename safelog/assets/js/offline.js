(function () {
  var QUEUE_KEY = 'safelog_offline_queue_v1';
  var cfg = window.SAFELOG_OFFLINE || {};
  var i18n = window.SAFELOG_I18N || {};

  function getQueue() {
    try {
      var raw = localStorage.getItem(QUEUE_KEY);
      var parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  function saveQueue(items) {
    try {
      localStorage.setItem(QUEUE_KEY, JSON.stringify(items));
    } catch (e) {}
    renderStatus();
  }

  function genUuid() {
    return 'OFF-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 8).toUpperCase();
  }

  function showBanner(type, text) {
    var container = document.querySelector('.page-content');
    if (!container) return;
    var existing = document.getElementById('slOfflineNotice');
    if (existing) existing.remove();
    var div = document.createElement('div');
    div.id = 'slOfflineNotice';
    div.className = 'alert alert-' + type + ' mt-2 mb-3';
    div.setAttribute('role', 'status');
    div.textContent = text;
    var topbar = container.querySelector('.topbar');
    if (topbar && topbar.nextSibling) {
      container.insertBefore(div, topbar.nextSibling);
    } else {
      container.prepend(div);
    }
  }

  function renderStatus() {
    var q = getQueue();
    var online = navigator.onLine !== false;
    var badge = document.getElementById('slNetBadge');
    var syncBtn = document.getElementById('slSyncBtn');
    var qLabel = document.getElementById('slQueueCount');

    if (badge) {
      badge.className = 'sl-net-pill ' + (online ? 'online' : 'offline');
      badge.innerHTML = '<span class="sl-net-dot"></span><span>' + (online ? (i18n.offline_status_online || 'Online') : (i18n.offline_status_offline || 'Offline mode')) + '</span>';
    }

    if (qLabel && syncBtn) {
      if (q.length > 0) {
        var tpl = i18n.offline_queued_count || '{n} pending sync';
        qLabel.textContent = tpl.replace('{n}', String(q.length));
        qLabel.style.display = 'inline-block';
        syncBtn.style.display = online ? 'inline-block' : 'none';
      } else {
        qLabel.style.display = 'none';
        syncBtn.style.display = 'none';
      }
    }
  }

  var syncing = false;
  function syncQueue(manual) {
    if (syncing || navigator.onLine === false) return;
    var q = getQueue();
    if (!q.length || !cfg.syncUrl || !cfg.csrf) return;
    syncing = true;

    fetch(cfg.syncUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ csrf_token: cfg.csrf, items: q })
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        syncing = false;
        if (!data || !Array.isArray(data.synced)) return;
        var syncedSet = {};
        data.synced.forEach(function (id) { syncedSet[id] = true; });
        var remaining = getQueue().filter(function (item) { return !syncedSet[item.client_uuid]; });
        saveQueue(remaining);

        if (data.synced.length > 0) {
          var msg = (i18n.offline_synced_msg || '{n} offline record(s) synced to the server.').replace('{n}', String(data.synced.length));
          showBanner('success', msg);
          if (manual || document.querySelector('form[data-offline-sync]')) {
            setTimeout(function () { window.location.reload(); }, 1100);
          }
        } else if (manual && remaining.length > 0) {
          showBanner('warning', i18n.offline_sync_failed || 'Some offline records could not be synced yet.');
        }
      })
      .catch(function () {
        syncing = false;
        if (manual) {
          showBanner('warning', i18n.offline_sync_failed || 'Some offline records could not be synced yet.');
        }
      });
  }

  function serializeForm(form) {
    var obj = {};
    var fd = new FormData(form);
    fd.forEach(function (val, key) {
      if (key === 'csrf_token') return;
      if (Object.prototype.hasOwnProperty.call(obj, key)) {
        if (!Array.isArray(obj[key])) obj[key] = [obj[key]];
        obj[key].push(val);
      } else {
        obj[key] = val;
      }
    });
    return obj;
  }

  function queueForm(form) {
    var payload = serializeForm(form);
    var item = {
      client_uuid: genUuid(),
      kind: form.dataset.offlineSync,
      captured_at: new Date().toISOString(),
      data: payload
    };
    var q = getQueue();
    q.push(item);
    saveQueue(q);
    showBanner('warning', i18n.offline_saved_msg || 'Saved offline on this device. Will auto-sync when online.');
    form.reset();
    // Reset busy state if script.js disabled button
    var btn = form.querySelector('button[type="submit"]');
    if (btn) {
      btn.disabled = false;
      delete btn.dataset.busy;
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    renderStatus();

    var syncBtn = document.getElementById('slSyncBtn');
    if (syncBtn) {
      syncBtn.addEventListener('click', function () { syncQueue(true); });
    }

    document.querySelectorAll('form[data-offline-sync]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (navigator.onLine === false) {
          e.preventDefault();
          e.stopImmediatePropagation();
          queueForm(form);
          return;
        }
        // Online: submit via fetch first; if network drops mid-submit, fall back to offline queue
        if (window.fetch && form.dataset.offlineFallback !== '0') {
          e.preventDefault();
          e.stopImmediatePropagation();
          var fd = new FormData(form);
          fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
          })
            .then(function (res) {
              if (res.redirected) {
                window.location.href = res.url;
              } else if (res.ok) {
                window.location.reload();
              } else {
                queueForm(form);
              }
            })
            .catch(function () {
              queueForm(form);
            });
        }
      }, true);
    });

    if (navigator.onLine !== false && getQueue().length > 0) {
      syncQueue(false);
    }
  });

  window.addEventListener('online', function () {
    renderStatus();
    syncQueue(false);
  });
  window.addEventListener('offline', renderStatus);
})();
