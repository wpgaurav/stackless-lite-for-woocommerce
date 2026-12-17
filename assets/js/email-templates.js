/* Stackless → Emails: live preview, placeholder chips, test email, layout controls, logo picker. */
(function () {
  'use strict';
  var config = window.stacklessEmailTemplates || {};
  var i18n = config.i18n || {};
  var editor = document.querySelector('.stackless-et-editor');
  if (!editor) { return; }
  var form = editor.querySelector('#stackless-et-form');
  var frame = editor.querySelector('[data-preview-frame]');
  var iframe = editor.querySelector('[data-preview-html]');
  var pre = editor.querySelector('[data-preview-text]');
  var status = editor.querySelector('[data-preview-status]');
  var subject = editor.querySelector('[data-preview-subject]');
  var preheader = editor.querySelector('[data-preview-preheader]');
  var template = editor.getAttribute('data-template') || '';
  var dirty = false;
  var state = editor.querySelector('[data-save-state]');
  var picker = editor.querySelector('[data-preview-template]');
  function markDirty() {
    if (dirty) { return; }
    dirty = true;
    if (state) {
      state.textContent = i18n.unsaved;
      state.classList.add('is-dirty');
    }
  }
  if (picker) {
    picker.addEventListener('change', function () {
      template = picker.value;
      editor.setAttribute('data-template', template);
      refresh();
    });
  }
  var timer = 0;
  var request = 0;
  var lastField = null;
  if (!form) { return; }

  function payload(action) {
    var data = new FormData(form);
    data.delete('action');
    data.delete('do');
    data.delete('_wpnonce');
    data.delete('_wp_http_referer');
    data.set('action', action);
    data.set('nonce', config.nonce || '');
    data.set('template', template);
    return data;
  }

  function post(action) {
    return fetch(config.ajax, { method: 'POST', credentials: 'same-origin', body: payload(action) })
      .then(function (response) { return response.json(); });
  }

  function setStatus(text, error) {
    if (!status) { return; }
    status.textContent = text || '';
    status.classList.toggle('is-error', !!error);
  }

  function refresh() {
    if (!iframe) { return; }
    var mine = ++request;
    setStatus(i18n.loading || '…');
    post(config.preview).then(function (json) {
      if (mine !== request) { return; }
      if (!json || !json.success) { throw new Error((json && json.data && json.data.message) || ''); }
      var email = json.data;
      // Links in the preview open in a new tab instead of inside the frame.
      iframe.srcdoc = String(email.html || '').replace(/<head([^>]*)>/i, '<head$1><base target="_blank">');
      pre.textContent = email.text || '';
      subject.textContent = email.subject || '';
      preheader.textContent = email.preheader || '';
      if (!editor.hasAttribute('data-view-picked')) { show(email.format === 'plain' ? 'text' : 'html', false); }
      setStatus('');
    }).catch(function (error) {
      if (mine !== request) { return; }
      setStatus((error && error.message) || i18n.failed || 'Error', true);
    });
  }

  function fit() {
    if (!iframe || iframe.hidden) { return; }
    try {
      var doc = iframe.contentDocument;
      if (doc && doc.body) {
        // Shrink first: scrollHeight never reports less than the frame's current height.
        iframe.style.height = '200px';
        iframe.style.height = Math.max(320, doc.documentElement.scrollHeight) + 'px';
      }
    } catch (e) { /* cross-origin: keep the CSS height */ }
  }
  if (iframe) { iframe.addEventListener('load', fit); window.addEventListener('resize', fit); }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(refresh, 350);
  }

  function press(group, button) {
    group.querySelectorAll('button').forEach(function (b) {
      var on = b === button;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }

  function show(view, picked) {
    var button = editor.querySelector('[data-view="' + view + '"]');
    if (!button) { return; }
    press(button.parentNode, button);
    iframe.hidden = view !== 'html';
    pre.hidden = view !== 'text';
    fit();
    if (picked) { editor.setAttribute('data-view-picked', ''); }
  }

  editor.querySelectorAll('[data-view]').forEach(function (button) {
    button.addEventListener('click', function () { show(button.getAttribute('data-view'), true); });
  });
  editor.querySelectorAll('[data-width]').forEach(function (button) {
    button.addEventListener('click', function () {
      press(button.parentNode, button);
      frame.classList.toggle('is-phone', button.getAttribute('data-width') === 'phone');
      setTimeout(fit, 260);
    });
  });

  // Placeholder chips insert at the cursor of the last field you were in (the message by default).
  form.querySelectorAll('[data-placeholders]').forEach(function (field) {
    field.addEventListener('focus', function () { lastField = field; });
  });
  editor.querySelectorAll('[data-insert]').forEach(function (chip) {
    chip.addEventListener('mousedown', function (event) { event.preventDefault(); });
    chip.addEventListener('click', function () {
      var field = lastField || form.querySelector('textarea[data-placeholders]') || form.querySelector('[data-placeholders]');
      if (!field) { return; }
      var text = chip.getAttribute('data-insert');
      var start = field.selectionStart == null ? field.value.length : field.selectionStart;
      var end = field.selectionEnd == null ? start : field.selectionEnd;
      field.value = field.value.slice(0, start) + text + field.value.slice(end);
      field.focus();
      field.setSelectionRange(start + text.length, start + text.length);
      field.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });

  var fill = form.querySelector('[data-fill-defaults]');
  if (fill) {
    fill.addEventListener('click', function () {
      form.querySelectorAll('[data-default]').forEach(function (field) { field.value = field.getAttribute('data-default'); });
      markDirty();
      refresh();
    });
  }

  var reset = editor.querySelector('[data-confirm-reset]');
  if (reset) {
    reset.addEventListener('submit', function (event) {
      if (!window.confirm(i18n.reset || 'Reset?')) { event.preventDefault(); } else { dirty = false; }
    });
  }

  // Layout: what applies to the chosen style and format.
  var color = form.querySelector('input[type=color]');
  var hex = form.querySelector('[data-color-value]');
  if (color && hex) { color.addEventListener('input', function () { hex.textContent = color.value; }); }
  var customAccent = form.querySelector('[data-custom-accent]');
  var accentRow = form.querySelector('[data-accent-row]');
  function layoutState() {
    var plain = form.querySelector('input[name="layout[format]"][value=plain]');
    var store = form.querySelector('input[name="layout[style]"][value=store]');
    form.querySelectorAll('[data-html-only]').forEach(function (el) {
      el.setAttribute('aria-disabled', plain && plain.checked ? 'true' : 'false');
    });
    if (store) {
      form.querySelectorAll('[data-stackless-only]').forEach(function (el) { el.hidden = store.checked; });
      form.querySelectorAll('[data-store-only]').forEach(function (el) { el.hidden = !store.checked; });
    }
    if (customAccent && accentRow) { accentRow.hidden = !customAccent.checked; }
  }
  layoutState();

  var pick = form.querySelector('[data-pick-logo]');
  var clear = form.querySelector('[data-clear-logo]');
  var logoId = form.querySelector('[data-logo-id]');
  var logoPreview = form.querySelector('[data-logo-preview]');
  if (pick && window.wp && window.wp.media) {
    var media;
    pick.addEventListener('click', function () {
      if (!media) {
        media = window.wp.media({ title: i18n.pickLogo, button: { text: i18n.useLogo }, library: { type: 'image' }, multiple: false });
        media.on('select', function () {
          var file = media.state().get('selection').first().toJSON();
          var url = (file.sizes && file.sizes.medium && file.sizes.medium.url) || file.url;
          logoId.value = String(file.id);
          logoPreview.innerHTML = '';
          logoPreview.classList.remove('is-store');
          var img = document.createElement('img');
          img.src = url;
          img.alt = '';
          logoPreview.appendChild(img);
          if (clear) { clear.hidden = false; }
          markDirty();
          refresh();
        });
      }
      media.open();
    });
  } else if (pick) {
    pick.hidden = true;
  }
  if (clear) {
    clear.addEventListener('click', function () {
      logoId.value = '0';
      clear.hidden = true;
      logoPreview.textContent = i18n.storeLogo || '';
      logoPreview.classList.add('is-store');
      markDirty();
      refresh();
      if (pick) { pick.focus(); }
    });
  }

  var send = editor.querySelector('[data-send-test]');
  var result = editor.querySelector('[data-test-result]');
  if (send) {
    send.addEventListener('click', function () {
      send.disabled = true;
      send.setAttribute('aria-busy', 'true');
      result.className = 'stackless-et-test__result';
      result.textContent = i18n.sending || '…';
      post(config.test).then(function (json) {
        var ok = json && json.success;
        var message = (json && json.data && json.data.message) || i18n.failed;
        result.classList.add(ok ? 'is-success' : 'is-error');
        result.textContent = message;
        if (ok && window.StacklessToast && window.StacklessToast.success) { window.StacklessToast.success(message); }
      }).catch(function () {
        result.classList.add('is-error');
        result.textContent = i18n.failed;
      }).then(function () {
        send.disabled = false;
        send.removeAttribute('aria-busy');
      });
    });
  }

  form.addEventListener('input', function () { markDirty(); schedule(); });
  form.addEventListener('change', function (event) {
    markDirty();
    layoutState();
    if (event.target.name === 'layout[format]') {
      editor.removeAttribute('data-view-picked');
      show(event.target.value === 'plain' ? 'text' : 'html', false);
      clearTimeout(timer);
      refresh();
    } else {
      schedule();
    }
  });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (event) {
    if (dirty) { event.preventDefault(); event.returnValue = i18n.unsaved || ''; }
  });

  refresh();
})();
