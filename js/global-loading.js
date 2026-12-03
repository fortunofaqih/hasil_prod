/* MCP: navigation / normal form submissions only. No changes to existing handlers. */
(function () {
  'use strict';
  var overlay = document.getElementById('mcp-global-loading');
  var message = document.getElementById('mcp-loading-message');
  if (!overlay || !message) return;
  var timeout;
  function hide() {
    clearTimeout(timeout);
    overlay.hidden = true;
  }
  function show(text) {
    clearTimeout(timeout);
    message.textContent = text;
    overlay.hidden = false;
    // Escape hatch for aborted navigation / unmarked download. Not a request timeout.
    timeout = setTimeout(hide, 45000);
  }
  function skip(el) {
    return !!el && !!el.closest('[data-no-loading], [data-bs-toggle], [data-bs-dismiss]');
  }
  function sameWindow(target) { return !target || target.toLowerCase() === '_self'; }
  function navigable(raw) {
    try {
      var u = new URL(raw, document.baseURI);
      if (!/^https?:$/.test(u.protocol) || u.origin !== location.origin) return false;
      if (u.searchParams.has('export') || u.searchParams.has('download')) return false;
      if (/\/(uploads?|downloads?)\//i.test(u.pathname)) return false;
      if (/\.(pdf|xlsx?|csv|zip|docx?|pptx?|png|jpe?g|gif|webp|txt)$/i.test(u.pathname)) return false;
      return true;
    } catch (_) { return false; }
  }
  // Bubble to window so existing click/confirmation handlers run first.
  window.addEventListener('click', function (event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    var el = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!el || skip(el) || el.hasAttribute('download') || !sameWindow(el.target) || el.getAttribute('aria-disabled') === 'true') return;
    var raw = el.getAttribute('href').trim();
    if (!raw || raw.charAt(0) === '#' || !navigable(el.href)) return;
    var u = new URL(el.href);
    if (u.hash && u.pathname === location.pathname && u.search === location.search) return;
    show('Memuat data...');
  });
  // Native submit fires after HTML validation. Cancelled confirms never reach here.
  window.addEventListener('submit', function (event) {
    var form = event.target;
    var button = event.submitter;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || skip(form) || skip(button) || form.hasAttribute('data-readonly')) return;
    var target = button && button.hasAttribute('formtarget') ? button.formTarget : form.target;
    var action = button && button.hasAttribute('formaction') ? button.formAction : form.action;
    var method = (button && button.hasAttribute('formmethod') ? button.formMethod : form.method || 'get').toLowerCase();
    if (!sameWindow(target) || method === 'dialog' || !navigable(action)) return;
    if (form.querySelector('[name="export"]:not([disabled]), [name="download"]:not([disabled])') || (button && /^(export|download)$/i.test(button.name))) return;
    show(method === 'post' ? 'Memproses data...' : 'Memuat data...');
  });
  // Back/forward cache can restore the old overlay; always reset it.
  window.addEventListener('pageshow', hide);
  window.addEventListener('beforeprint', hide);
  // Optional escape from a stalled overlay; does not cancel the HTTP request.
  window.addEventListener('keydown', function (event) { if (event.key === 'Escape') hide(); });
})();
