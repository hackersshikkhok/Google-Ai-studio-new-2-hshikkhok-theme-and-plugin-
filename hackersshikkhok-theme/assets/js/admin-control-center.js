/* HackersShikkhok Design Studio & Notice Control Center JS */
(function () {
  'use strict';

  var root = document.getElementById('hs-ds-studio-app');
  var noticesRoot = document.getElementById('hs-notices-composer-app');
  if (!root && !noticesRoot) return;

  var cfg = window.hsAdminControl || {};
  var restBase = (cfg.rest_url || '').replace(/\/$/, '');
  var nonce = cfg.nonce || '';
  var homeUrl = cfg.home_url || '/';

  function apiFetch(path, method, body) {
    return fetch(restBase + path, {
      method: method || 'GET',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': nonce
      },
      body: body !== undefined ? JSON.stringify(body) : undefined
    }).then(function (r) {
      return r.json().then(function (d) {
        if (!r.ok) {
          throw new Error((d && d.message) || 'Request failed (' + r.status + ')');
        }
        return d;
      });
    });
  }

  function showToast(el, msg, isErr) {
    if (!el) return;
    el.textContent = msg;
    el.className = 'hs-ds-toast ' + (isErr ? 'is-err' : 'is-ok');
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(function () { el.style.display = 'none'; }, 4200);
  }

  /* ========================================================================
     1. DESIGN SYSTEM VISUAL STUDIO
     ======================================================================== */
  if (root) {
    var toastEl = document.getElementById('hs-ds-toast');
    var statusBadge = document.getElementById('hs-ds-status-badge');
    var iframeEl = document.getElementById('hs-ds-preview-iframe');
    var presetSelect = document.getElementById('ds_preset');
    var modeSwitcher = document.getElementById('hs-ds-mode-switcher');
    var sectionList = document.getElementById('hs-ds-section-order-list');
    var snapListEl = document.getElementById('hs-ds-snapshots-list');
    var presetsData = {};
    try {
      presetsData = JSON.parse(root.getAttribute('data-presets') || '{}');
    } catch (e) {}

    // Progressive Disclosure Mode Tabs (Basic | Advanced | Responsive | Snapshots)
    if (modeSwitcher) {
      modeSwitcher.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-ds-pane]');
        if (!btn) return;
        var pane = btn.getAttribute('data-ds-pane');
        modeSwitcher.querySelectorAll('[data-ds-pane]').forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
        });
        root.querySelectorAll('[data-ds-panel]').forEach(function (p) {
          var allowed = (p.getAttribute('data-ds-panel') || '').split(',');
          p.style.display = allowed.indexOf(pane) !== -1 ? '' : 'none';
        });
      });
    }

    // Preset Palette Auto-Fill
    if (presetSelect) {
      presetSelect.addEventListener('change', function () {
        var p = presetsData[presetSelect.value];
        if (!p) return;
        var map = {
          ds_color_primary: p.primary,
          ds_color_secondary: p.secondary,
          ds_color_editorial: p.editorial_accent,
          ds_color_tools: p.tools_accent,
          ds_color_academy: p.academy_accent,
          ds_color_community: p.community_accent
        };
        Object.keys(map).forEach(function (id) {
          var inp = document.getElementById(id);
          if (inp && map[id]) inp.value = map[id];
        });
      });
    }

    // Section & Sidebar Up / Down Reorder
    var sidebarList = document.getElementById('hs-ds-sidebar-order-list');
    [sectionList, sidebarList].forEach(function (listEl) {
      if (!listEl) return;
      listEl.addEventListener('click', function (e) {
        var upBtn = e.target.closest('[data-move="up"]');
        var dnBtn = e.target.closest('[data-move="down"]');
        if (!upBtn && !dnBtn) return;
        var row = (upBtn || dnBtn).closest('.hs-ds-section-row');
        if (!row) return;
        if (upBtn && row.previousElementSibling) {
          listEl.insertBefore(row, row.previousElementSibling);
        } else if (dnBtn && row.nextElementSibling) {
          listEl.insertBefore(row.nextElementSibling, row);
        }
      });
    });

    // Live Preview Viewport Switcher (Desktop 1280px | Tablet 768px | Mobile 390px)
    document.querySelectorAll('[data-viewport-w]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.querySelectorAll('[data-viewport-w]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        if (iframeEl) {
          iframeEl.style.width = btn.getAttribute('data-viewport-w');
        }
      });
    });

    function val(id) {
      var el = document.getElementById(id);
      return el ? el.value : '';
    }
    function checked(id) {
      var el = document.getElementById(id);
      return el && el.checked ? 1 : 0;
    }

    function collectPayload() {
      var order = [];
      var visibility = {};
      var hiddenMobile = [];

      if (sectionList) {
        sectionList.querySelectorAll('.hs-ds-section-row').forEach(function (row) {
          var sec = row.getAttribute('data-section-key');
          if (!sec) return;
          order.push(sec);
          var visCb = row.querySelector('[data-sec-vis]');
          visibility[sec] = visCb && visCb.checked ? 1 : 0;
          var mobCb = row.querySelector('[data-sec-mob-hide]');
          if (mobCb && mobCb.checked) hiddenMobile.push(sec);
        });
      }

      var sbOrder = [];
      var sbVisibility = {};
      if (sidebarList) {
        sidebarList.querySelectorAll('.hs-ds-section-row').forEach(function (row) {
          var wk = row.getAttribute('data-sidebar-key');
          if (!wk) return;
          sbOrder.push(wk);
          var wCb = row.querySelector('[data-sb-vis]');
          sbVisibility[wk] = wCb && wCb.checked ? 1 : 0;
        });
      }

      return {
        tokens: {
          preset: val('ds_preset'),
          color_mode: val('ds_color_mode'),
          primary: val('ds_color_primary'),
          secondary: val('ds_color_secondary'),
          editorial_accent: val('ds_color_editorial'),
          tools_accent: val('ds_color_tools'),
          academy_accent: val('ds_color_academy'),
          community_accent: val('ds_color_community'),
          radius_card: parseInt(val('ds_radius_card') || '14', 10),
          density: val('ds_density'),
          font_scale: parseInt(val('ds_font_scale') || '100', 10)
        },
        hero: {
          source: val('ds_hero_source'),
          curated_ids: val('ds_hero_curated_ids'),
          category_slug: val('ds_hero_cat_slug'),
          count: parseInt(val('ds_hero_count') || '6', 10),
          autoplay_sec: parseInt(val('ds_hero_autoplay') || '5', 10),
          show_excerpt: checked('ds_hero_show_excerpt'),
          show_metrics: checked('ds_hero_show_metrics')
        },
        cards: {
          desktop_layout: val('ds_card_desktop_layout') || 'vertical_top',
          mobile_layout: val('ds_card_mobile_layout') || 'spotlight_right',
          popular_desktop_layout: val('ds_card_popular_desktop') || 'inherit',
          popular_mobile_layout: val('ds_card_popular_mobile') || 'spotlight_right',
          latest_desktop_layout: val('ds_card_latest_desktop') || 'inherit',
          latest_mobile_layout: val('ds_card_latest_mobile') || 'spotlight_right',
          featured_desktop_layout: val('ds_card_featured_desktop') || 'inherit',
          featured_mobile_layout: val('ds_card_featured_mobile') || 'inherit',
          tutorials_desktop_layout: val('ds_card_tutorials_desktop') || 'inherit',
          tutorials_mobile_layout: val('ds_card_tutorials_mobile') || 'inherit',
          pulse_desktop_layout: val('ds_card_pulse_desktop') || 'inherit',
          pulse_mobile_layout: val('ds_card_pulse_mobile') || 'inherit',
          featured_spotlight_variant: val('ds_v_spotlight'),
          latest_feed_variant: val('ds_v_latest'),
          tools_variant: val('ds_v_tools'),
          academy_variant: val('ds_v_academy'),
          pulse_variant: val('ds_v_pulse'),
          tutorials_variant: val('ds_v_tutorials'),
          show_thumb: checked('ds_card_thumb'),
          show_excerpt: checked('ds_card_excerpt'),
          show_author: checked('ds_card_author'),
          show_metrics: checked('ds_card_metrics')
        },
        sections: {
          order: order,
          visibility: visibility,
          spotlight_ids: val('ds_spotlight_ids'),
          latest_sort: val('ds_latest_sort'),
          counts: {
            featured_spotlight: parseInt(val('ds_cnt_spotlight') || '3', 10),
            latest_feed: parseInt(val('ds_cnt_latest') || '6', 10),
            tools_showcase: parseInt(val('ds_cnt_tools') || '4', 10),
            academy_showcase: parseInt(val('ds_cnt_academy') || '4', 10),
            tech_hardware_pulse: parseInt(val('ds_cnt_pulse') || '4', 10),
            tutorials_grid: parseInt(val('ds_cnt_tutorials') || '4', 10),
            popular_sidebar: parseInt(val('ds_cnt_popular') || '4', 10),
            qa_sidebar: parseInt(val('ds_cnt_qa') || '3', 10),
            contributors: parseInt(val('ds_cnt_contrib') || '5', 10)
          }
        },
        sidebar: {
          order: sbOrder,
          visibility: sbVisibility
        },
        responsive: {
          desktop_grid_cols: parseInt(val('ds_resp_desktop') || '2', 10),
          tablet_grid_cols: parseInt(val('ds_resp_tablet') || '2', 10),
          mobile_grid_cols: parseInt(val('ds_resp_mobile') || '1', 10),
          mobile_tools_cols: parseInt(val('ds_resp_mobile_tools') || '2', 10),
          mobile_academy_cols: parseInt(val('ds_resp_mobile_academy') || '2', 10),
          mobile_compact_hero: checked('ds_resp_compact_hero'),
          sticky_sidebar: checked('ds_resp_sticky_sidebar'),
          hidden_on_mobile: hiddenMobile
        }
      };
    }

    function refreshIframe() {
      if (!iframeEl) return;
      var sep = homeUrl.indexOf('?') === -1 ? '?' : '&';
      iframeEl.src = homeUrl + sep + 'hs_preview=draft&_t=' + Date.now();
    }

    function setDraftStatus(isDraft) {
      if (!statusBadge) return;
      if (isDraft) {
        statusBadge.textContent = '● Unpublished Draft Changes';
        statusBadge.className = 'hs-ds-status-pill is-draft';
      } else {
        statusBadge.textContent = '✓ Live & Synced';
        statusBadge.className = 'hs-ds-status-pill is-live';
      }
    }

    function renderSnapshots(snaps) {
      if (!snapListEl || !Array.isArray(snaps)) return;
      if (!snaps.length) {
        snapListEl.innerHTML = '<p style="color:#64748b;font-size:13px;">No snapshots recorded yet. Publishing automatically creates a backup snapshot.</p>';
        return;
      }
      snapListEl.innerHTML = snaps.map(function (s) {
        var dt = s.created_at ? new Date(s.created_at).toLocaleString() : '';
        return '<div class="hs-ds-snap-row">' +
          '<div><strong>' + escapeHtml(s.label || 'Snapshot') + '</strong><br><small style="color:#64748b;">' + escapeHtml(dt) + ' · ' + escapeHtml(s.author || 'Admin') + '</small></div>' +
          '<div style="display:flex;gap:6px;">' +
            '<button type="button" class="button button-secondary hs-ds-restore-btn" data-snap-id="' + escapeHtml(s.id) + '" data-publish="0">Load to Draft</button>' +
            '<button type="button" class="button button-primary hs-ds-restore-btn" data-snap-id="' + escapeHtml(s.id) + '" data-publish="1">Restore Live</button>' +
          '</div>' +
        '</div>';
      }).join('');
    }

    function escapeHtml(s) {
      var d = document.createElement('div');
      d.textContent = s == null ? '' : String(s);
      return d.innerHTML;
    }

    var saveDraftBtn = document.getElementById('hs-ds-save-draft');
    var publishBtn = document.getElementById('hs-ds-publish');
    var discardBtn = document.getElementById('hs-ds-discard');
    var snapCreateBtn = document.getElementById('hs-ds-create-snap');
    var exportBtn = document.getElementById('hs-ds-export-json');
    var importBtn = document.getElementById('hs-ds-import-json');

    if (saveDraftBtn) {
      saveDraftBtn.addEventListener('click', function () {
        saveDraftBtn.disabled = true;
        apiFetch('/design-system/draft', 'POST', collectPayload())
          .then(function () {
            setDraftStatus(true);
            refreshIframe();
            showToast(toastEl, 'Draft saved & live preview updated.', false);
          })
          .catch(function (err) { showToast(toastEl, err.message, true); })
          .finally(function () { saveDraftBtn.disabled = false; });
      });
    }

    if (publishBtn) {
      publishBtn.addEventListener('click', function () {
        publishBtn.disabled = true;
        apiFetch('/design-system/publish', 'POST', collectPayload())
          .then(function (res) {
            setDraftStatus(false);
            if (res.snapshots) renderSnapshots(res.snapshots);
            refreshIframe();
            showToast(toastEl, 'Published Live across HackersShikkhok & caches purged.', false);
          })
          .catch(function (err) { showToast(toastEl, err.message, true); })
          .finally(function () { publishBtn.disabled = false; });
      });
    }

    if (discardBtn) {
      discardBtn.addEventListener('click', function () {
        discardBtn.disabled = true;
        apiFetch('/design-system/discard', 'POST', {})
          .then(function () {
            setDraftStatus(false);
            showToast(toastEl, 'Unpublished draft discarded. Reloading live configuration...', false);
            setTimeout(function () { window.location.reload(); }, 800);
          })
          .catch(function (err) { showToast(toastEl, err.message, true); })
          .finally(function () { discardBtn.disabled = false; });
      });
    }

    if (snapCreateBtn) {
      snapCreateBtn.addEventListener('click', function () {
        var lbl = (val('hs_ds_snap_label') || '').trim() || 'Manual Snapshot';
        snapCreateBtn.disabled = true;
        apiFetch('/design-system/snapshot', 'POST', { label: lbl })
          .then(function (res) {
            if (res.snapshots) renderSnapshots(res.snapshots);
            var inp = document.getElementById('hs_ds_snap_label');
            if (inp) inp.value = '';
            showToast(toastEl, 'Snapshot created successfully.', false);
          })
          .catch(function (err) { showToast(toastEl, err.message, true); })
          .finally(function () { snapCreateBtn.disabled = false; });
      });
    }

    if (snapListEl) {
      snapListEl.addEventListener('click', function (e) {
        var btn = e.target.closest('.hs-ds-restore-btn');
        if (!btn) return;
        var id = btn.getAttribute('data-snap-id');
        var pub = btn.getAttribute('data-publish') === '1';
        btn.disabled = true;
        apiFetch('/design-system/restore', 'POST', { id: id, publish: pub })
          .then(function () {
            showToast(toastEl, pub ? 'Snapshot restored LIVE! Reloading...' : 'Snapshot loaded to Draft! Reloading...', false);
            setTimeout(function () { window.location.reload(); }, 800);
          })
          .catch(function (err) {
            btn.disabled = false;
            showToast(toastEl, err.message, true);
          });
      });
    }

    if (exportBtn) {
      exportBtn.addEventListener('click', function () {
        var box = document.getElementById('hs_ds_json_box');
        if (box) {
          box.value = JSON.stringify(collectPayload(), null, 2);
          box.select();
          try { document.execCommand('copy'); } catch (e) {}
          showToast(toastEl, 'Design JSON exported into editor box.', false);
        }
      });
    }

    if (importBtn) {
      importBtn.addEventListener('click', function () {
        var box = document.getElementById('hs_ds_json_box');
        var raw = box ? box.value.trim() : '';
        if (!raw) {
          showToast(toastEl, 'Paste valid Design JSON first.', true);
          return;
        }
        importBtn.disabled = true;
        apiFetch('/design-system/import', 'POST', { json: raw })
          .then(function () {
            showToast(toastEl, 'JSON imported into Draft! Reloading studio...', false);
            setTimeout(function () { window.location.reload(); }, 800);
          })
          .catch(function (err) {
            importBtn.disabled = false;
            showToast(toastEl, err.message, true);
          });
      });
    }
  }

  /* ========================================================================
     2. PLATFORM NOTICES COMPOSER (DECOUPLED FROM BLOG CATEGORIES)
     ======================================================================== */
  if (noticesRoot) {
    var nToast = document.getElementById('hs-notices-toast');
    var nRowsEl = document.getElementById('hs-notices-rows');
    var addBtn = document.getElementById('hs-notice-add-row');
    var saveNoticesBtn = document.getElementById('hs-notices-save-all');

    function createRowHtml(item) {
      var n = item || { id: 'n_' + Date.now(), title: '', url: '', cta_label: 'Details →', urgency: 'info', placement: 'home_section', expires_at: '', pinned: 0, enabled: 1 };
      return '<div class="hs-notice-editor-row" data-notice-id="' + String(n.id).replace(/"/g, '') + '">' +
        '<div class="hs-field-grid" style="gap:10px;">' +
          '<div class="hs-field-box"><label>Notice Headline</label><input type="text" class="hs-n-title" value="' + escapeHtmlAttr(n.title) + '" placeholder="Important platform update..." /></div>' +
          '<div class="hs-field-box"><label>Target URL</label><input type="text" class="hs-n-url" value="' + escapeHtmlAttr(n.url) + '" placeholder="https://... or /tools/" /></div>' +
          '<div class="hs-field-box"><label>Urgency</label><select class="hs-n-urgency">' +
            optionHtml('info', 'Info / Update', n.urgency) +
            optionHtml('release', 'New Release', n.urgency) +
            optionHtml('warning', 'Warning / Maintenance', n.urgency) +
            optionHtml('urgent', 'Urgent Alert', n.urgency) +
          '</select></div>' +
          '<div class="hs-field-box"><label>Placement</label><select class="hs-n-placement">' +
            optionHtml('home_section', 'Homepage Notice Strip', n.placement) +
            optionHtml('top_bar', 'Global Top Bar', n.placement) +
            optionHtml('archive', 'Notices Archive Only', n.placement) +
          '</select></div>' +
          '<div class="hs-field-box"><label>CTA Label</label><input type="text" class="hs-n-cta" value="' + escapeHtmlAttr(n.cta_label || 'Details →') + '" /></div>' +
          '<div class="hs-field-box"><label>Expires At (Optional)</label><input type="date" class="hs-n-exp" value="' + escapeHtmlAttr(n.expires_at || '') + '" /></div>' +
        '</div>' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;">' +
          '<div style="display:flex;gap:16px;">' +
            '<label style="font-weight:600;font-size:12px;"><input type="checkbox" class="hs-n-enabled" ' + (n.enabled ? 'checked' : '') + '> Active</label>' +
            '<label style="font-weight:600;font-size:12px;"><input type="checkbox" class="hs-n-pinned" ' + (n.pinned ? 'checked' : '') + '> Pin to Top</label>' +
          '</div>' +
          '<button type="button" class="button button-link-delete hs-n-remove">Remove</button>' +
        '</div>' +
      '</div>';
    }

    function optionHtml(val, label, sel) {
      return '<option value="' + val + '"' + (val === sel ? ' selected' : '') + '>' + label + '</option>';
    }

    function escapeHtmlAttr(s) {
      return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    }

    if (addBtn && nRowsEl) {
      addBtn.addEventListener('click', function () {
        nRowsEl.insertAdjacentHTML('afterbegin', createRowHtml());
      });
    }

    if (nRowsEl) {
      nRowsEl.addEventListener('click', function (e) {
        var del = e.target.closest('.hs-n-remove');
        if (del) {
          var row = del.closest('.hs-notice-editor-row');
          if (row) row.remove();
        }
      });
    }

    if (saveNoticesBtn && nRowsEl) {
      saveNoticesBtn.addEventListener('click', function () {
        var items = [];
        nRowsEl.querySelectorAll('.hs-notice-editor-row').forEach(function (row) {
          var title = (row.querySelector('.hs-n-title') || {}).value || '';
          if (!title.trim()) return;
          items.push({
            id: row.getAttribute('data-notice-id') || ('n_' + Date.now()),
            title: title.trim(),
            url: (row.querySelector('.hs-n-url') || {}).value || '',
            urgency: (row.querySelector('.hs-n-urgency') || {}).value || 'info',
            placement: (row.querySelector('.hs-n-placement') || {}).value || 'home_section',
            cta_label: (row.querySelector('.hs-n-cta') || {}).value || 'Details →',
            expires_at: (row.querySelector('.hs-n-exp') || {}).value || '',
            enabled: (row.querySelector('.hs-n-enabled') || {}).checked ? 1 : 0,
            pinned: (row.querySelector('.hs-n-pinned') || {}).checked ? 1 : 0
          });
        });
        saveNoticesBtn.disabled = true;
        apiFetch('/notices/save', 'POST', { notices: items })
          .then(function () {
            showToast(nToast, 'Platform notices saved & homepage notice cache cleared.', false);
          })
          .catch(function (err) { showToast(nToast, err.message, true); })
          .finally(function () { saveNoticesBtn.disabled = false; });
      });
    }
  }
})();
