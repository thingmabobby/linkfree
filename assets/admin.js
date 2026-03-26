(function () {
  var form = document.getElementById('editor-form');
  if (!form || !form.dataset.previewUrl || !form.dataset.csrf) return;

  var iframe = document.getElementById('preview-frame');
  var addBtn = document.getElementById('add-link-row');
  var rowsContainer = document.getElementById('link-rows');
  var tpl = document.getElementById('link-row-template');
  var previewUrl = form.dataset.previewUrl;
  var csrf = form.dataset.csrf;
  var debounceTextMs = 320;
  var debounceColorMs = 40;
  var debounceChangeMs = 100;
  var timer = null;

  function selectVal(name) {
    var el = form.querySelector('select[name="' + name + '"]');
    return el ? el.value : '';
  }

  function readCustomColor(toggleName, inputName) {
    var t = form.querySelector('input[name="' + toggleName + '"]');
    var c = form.querySelector('input[name="' + inputName + '"]');
    if (!t || !t.checked || !c) return '';
    return c.value || '';
  }

  function gatherPayload() {
    var titleEl = form.querySelector('#title');
    var descEl = form.querySelector('#description');
    var themeEl = form.querySelector('input[name="theme"]:checked');
    var title = titleEl ? titleEl.value : '';
    var description = descEl ? descEl.value : '';
    var theme = themeEl ? themeEl.value : 'minimal';
    var links = [];
    var rowEls = rowsContainer ? rowsContainer.querySelectorAll('.admin-link-row') : [];
    rowEls.forEach(function (row) {
      var lab = row.querySelector('input[name="link_label[]"]');
      var url = row.querySelector('input[name="link_url[]"]');
      var l = lab && lab.value ? lab.value.trim() : '';
      var u = url && url.value ? url.value.trim() : '';
      if (l || u) links.push({ label: l, url: u });
    });
    var custom = {
      bg: readCustomColor('custom_use_bg', 'custom_bg'),
      heading_color: readCustomColor('custom_use_heading_color', 'custom_heading_color'),
      description_color: readCustomColor('custom_use_description_color', 'custom_description_color'),
      link_text: readCustomColor('custom_use_link_text', 'custom_link_text'),
      link_bg: readCustomColor('custom_use_link_bg', 'custom_link_bg'),
      link_border: readCustomColor('custom_use_link_border', 'custom_link_border'),
      heading_font: selectVal('custom_heading_font'),
      description_font: selectVal('custom_description_font'),
      link_font: selectVal('custom_link_font'),
      button_shape: selectVal('custom_button_shape'),
      button_depth: selectVal('custom_button_depth')
    };
    return { title: title, description: description, theme: theme, links: links, custom: custom };
  }

  function pushPreview() {
    var body = JSON.stringify(gatherPayload());
    fetch(previewUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf
      },
      body: body,
      credentials: 'same-origin'
    })
      .then(function (res) {
        if (!res.ok) return;
        if (iframe) {
          iframe.src = previewUrl + '?t=' + Date.now();
        }
      })
      .catch(function () {});
  }

  function schedulePreview(ms) {
    if (timer) clearTimeout(timer);
    timer = setTimeout(function () {
      timer = null;
      pushPreview();
    }, ms);
  }

  form.addEventListener('input', function (e) {
    var t = e.target;
    var isColor =
      t &&
      t.classList &&
      t.classList.contains('admin-color-pick');
    schedulePreview(isColor ? debounceColorMs : debounceTextMs);
  });

  form.addEventListener('change', function (e) {
    var t = e.target;
    if (t && t.type === 'color') {
      schedulePreview(debounceColorMs);
      return;
    }
    schedulePreview(debounceChangeMs);
  });

  function syncColorRow(cb) {
    var row = cb.closest('.admin-color-row');
    var pick = row && row.querySelector('.admin-color-pick');
    if (pick) pick.disabled = !cb.checked;
  }
  form.querySelectorAll('.admin-color-toggle').forEach(function (cb) {
    cb.addEventListener('change', function () {
      syncColorRow(cb);
      schedulePreview(debounceChangeMs);
    });
    syncColorRow(cb);
  });

  var statsDialog = document.getElementById('stats-dialog');
  var statsBtn = document.getElementById('btn-view-stats');
  var statsFragmentUrl =
    statsDialog && statsDialog.dataset && statsDialog.dataset.statsFragment ? statsDialog.dataset.statsFragment : '';
  var statsLoadingEl = document.getElementById('stats-dialog-loading');
  var statsPaneEl = document.getElementById('stats-dialog-pane');
  var statsLoadSeq = 0;

  var confirmDlg = document.getElementById('stats-confirm-dialog');
  var confirmText = document.getElementById('stats-confirm-text');
  var confirmAction = document.getElementById('stats-confirm-action');
  var confirmLinkIndex = document.getElementById('stats-confirm-link-index');
  var confirmCancel = document.getElementById('stats-confirm-cancel');

  function openStatsResetAllConfirm() {
    if (!confirmDlg || !confirmText || !confirmAction || !confirmLinkIndex || typeof confirmDlg.showModal !== 'function') {
      return;
    }
    confirmText.textContent =
      'This clears every visitor, every visit to your page, and every link click. You cannot undo this.';
    confirmAction.value = 'reset_all';
    confirmLinkIndex.value = '';
    confirmDlg.showModal();
  }

  function loadStatsModalContent() {
    if (!statsFragmentUrl || !statsPaneEl || !statsLoadingEl) return;
    var seq = ++statsLoadSeq;
    statsLoadingEl.hidden = false;
    statsPaneEl.hidden = true;
    statsPaneEl.setAttribute('aria-busy', 'true');
    fetch(statsFragmentUrl, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (res) {
        if (seq !== statsLoadSeq) return null;
        if (res.status === 401) throw new Error('unauthorized');
        if (!res.ok) throw new Error('bad status');
        return res.text();
      })
      .then(function (html) {
        if (html == null || seq !== statsLoadSeq) return;
        statsPaneEl.innerHTML = html;
        statsLoadingEl.hidden = true;
        statsPaneEl.hidden = false;
        statsPaneEl.setAttribute('aria-busy', 'false');
      })
      .catch(function (err) {
        if (seq !== statsLoadSeq) return;
        statsLoadingEl.hidden = true;
        statsPaneEl.hidden = false;
        statsPaneEl.setAttribute('aria-busy', 'false');
        var msg =
          err && err.message === 'unauthorized'
            ? 'Your session has expired. Reload the page and sign in again.'
            : 'Could not load stats. Try again or reload the page.';
        statsPaneEl.innerHTML = '<p class="admin-stats-error" role="alert">' + msg + '</p>';
      });
  }

  if (statsDialog && statsBtn && typeof statsDialog.showModal === 'function') {
    statsBtn.addEventListener('click', function () {
      statsDialog.showModal();
      loadStatsModalContent();
    });
    statsDialog.addEventListener('click', function (e) {
      if (e.target === statsDialog) {
        statsDialog.close();
        return;
      }
      var el = e.target;
      if (!(el instanceof Element)) return;
      if (el.id === 'btn-reset-all-stats') {
        openStatsResetAllConfirm();
        return;
      }
      var linkReset = el.closest('[data-stats-reset-link]');
      if (
        linkReset &&
        statsPaneEl &&
        statsPaneEl.contains(linkReset) &&
        confirmDlg &&
        confirmText &&
        confirmAction &&
        confirmLinkIndex &&
        typeof confirmDlg.showModal === 'function'
      ) {
        var label = linkReset.getAttribute('data-label') || 'this link';
        confirmText.textContent =
          'Reset the click count for “' + label + '” to zero? You cannot undo this.';
        confirmAction.value = 'reset_link';
        confirmLinkIndex.value = linkReset.getAttribute('data-index') || '0';
        confirmDlg.showModal();
      }
    });
    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('open_stats') === '1') {
      statsDialog.showModal();
      loadStatsModalContent();
      urlParams.delete('open_stats');
      var q = urlParams.toString();
      var cleanUrl = window.location.pathname + (q ? '?' + q : '') + window.location.hash;
      window.history.replaceState(null, '', cleanUrl);
    }
  }

  if (confirmDlg && confirmText && confirmAction && confirmLinkIndex && typeof confirmDlg.showModal === 'function') {
    if (confirmCancel) {
      confirmCancel.addEventListener('click', function () {
        confirmDlg.close();
      });
    }
    confirmDlg.addEventListener('click', function (e) {
      if (e.target === confirmDlg) {
        confirmDlg.close();
      }
    });
  }

  if (addBtn && rowsContainer && tpl && tpl.content) {
    addBtn.addEventListener('click', function () {
      rowsContainer.appendChild(tpl.content.cloneNode(true));
      schedulePreview(debounceChangeMs);
    });
  }

  var removeLinkDlg = document.getElementById('remove-link-confirm-dialog');
  var removeLinkText = document.getElementById('remove-link-confirm-text');
  var removeLinkCancel = document.getElementById('remove-link-confirm-cancel');
  var removeLinkYes = document.getElementById('remove-link-confirm-remove');
  var pendingRemoveRow = null;

  function openRemoveLinkConfirm(row) {
    if (!removeLinkDlg || !removeLinkText) return;
    var lab = row && row.querySelector('input[name="link_label[]"]');
    var raw = lab && lab.value ? lab.value.trim() : '';
    var namePart = raw !== '' ? '“' + raw + '”' : 'this row';
    var msg =
      'Remove ' +
      namePart +
      ' from your links? The public page is not updated until you save. You can still use Cancel below the form to discard all unsaved changes.';
    if (typeof removeLinkDlg.showModal !== 'function') {
      if (window.confirm(msg) && row && rowsContainer && row.parentNode === rowsContainer) {
        var allFallback = rowsContainer.querySelectorAll('.admin-link-row');
        if (allFallback.length > 1) {
          row.remove();
          schedulePreview(debounceChangeMs);
        }
      }
      return;
    }
    pendingRemoveRow = row;
    removeLinkText.textContent = msg;
    removeLinkDlg.showModal();
  }

  if (removeLinkDlg && removeLinkText) {
    removeLinkDlg.addEventListener('close', function () {
      pendingRemoveRow = null;
    });
    if (removeLinkCancel) {
      removeLinkCancel.addEventListener('click', function () {
        removeLinkDlg.close();
      });
    }
    removeLinkDlg.addEventListener('click', function (e) {
      if (e.target === removeLinkDlg) {
        removeLinkDlg.close();
      }
    });
    if (removeLinkYes) {
      removeLinkYes.addEventListener('click', function () {
        var row = pendingRemoveRow;
        removeLinkDlg.close();
        if (row && rowsContainer && row.parentNode === rowsContainer) {
          var all = rowsContainer.querySelectorAll('.admin-link-row');
          if (all.length > 1) {
            row.remove();
            schedulePreview(debounceChangeMs);
          }
        }
      });
    }
  }

  if (rowsContainer) {
    rowsContainer.addEventListener('click', function (e) {
      var t = e.target;
      if (t && t.classList && t.classList.contains('admin-remove-row')) {
        var row = t.closest('.admin-link-row');
        var all = rowsContainer.querySelectorAll('.admin-link-row');
        if (row && all.length > 1) {
          openRemoveLinkConfirm(row);
        }
      }
    });
  }
})();
