// Loading overlay + button disabling for slow requests, including chat

(function () {
  // styles for overlay
  function ensureOverlayStyles() {
    if (document.getElementById('global-loading-styles')) return;
    const css = `
      #globalLoadingOverlay { position: fixed; inset: 0; background: rgba(255,255,255,.8); display: none; align-items: center; justify-content: center; z-index: 9999; }
      #globalLoadingOverlay.show { display: flex; }
      .glo-card { background: #fff; padding: 14px 18px; border-radius: 10px; box-shadow: 0 6px 22px rgba(0,0,0,.12); font: 14px/1.4 system-ui, Arial; color: #333; display: flex; align-items: center; gap: 10px; }
      .glo-spinner { width: 18px; height: 18px; border-radius: 50%; border: 3px solid #1f7aec33; border-top-color: #1f7aec; animation: glo-spin 0.8s linear infinite; }
      @keyframes glo-spin { to { transform: rotate(360deg); } }
      .btn-disabled { opacity: .6; pointer-events: none; }
    `;
    const style = document.createElement('style');
    style.id = 'global-loading-styles';
    style.textContent = css;
    document.head.appendChild(style);
  }

  // overlay element
  function ensureOverlay() {
    if (document.getElementById('globalLoadingOverlay')) return;
    const el = document.createElement('div');
    el.id = 'globalLoadingOverlay';
    el.innerHTML = `
      <div class="glo-card">
        <div class="glo-spinner"></div>
        <div id="glo-text">Loading...</div>
      </div>
    `;
    document.body.appendChild(el);
  }

  function showOverlay(text) {
    ensureOverlayStyles();
    ensureOverlay();
    const t = document.getElementById('glo-text');
    if (t && text) t.textContent = text;
    document.getElementById('globalLoadingOverlay').classList.add('show');
  }

  // disable submit button immediately on submit
  function disableSubmitter(e) {
    const form = e.target;
    let btn = e.submitter || form.querySelector('[type="submit"], button, input[type="submit"]');
    if (btn) {
      btn.classList.add('btn-disabled');
      if (btn.tagName === 'BUTTON') {
        btn.dataset.old = btn.innerHTML;
        btn.innerHTML = 'Loading...';
      } else if (btn.type === 'submit') {
        btn.dataset.old = btn.value || '';
        btn.value = 'Loading...';
      }
      btn.disabled = true;
    }
    showOverlay('Working...');
  }

  // Attach globally
  document.addEventListener('submit', disableSubmitter, true);

  // Chat send immediate feedback
  document.addEventListener('click', function (e) {
    try {
      const params = new URLSearchParams(location.search);
      if ((params.get('route') || '') !== 'chat') return;
      const btn = e.target.closest('#sendBtn, #chatSendBtn, button[name="send"], button[data-chat-send]');
      if (!btn) return;
      btn.disabled = true;
      btn.classList.add('btn-disabled');
      if (btn.tagName === 'BUTTON') {
        btn.dataset.old = btn.innerHTML;
        btn.innerHTML = 'Sending...';
      }
      showOverlay('Sending to AI...');
    } catch (_) {}
  }, true);

  // fallback: attach to any explicit forms marked with the class
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form.js-loading-on-submit').forEach(function (f) {
      f.addEventListener('submit', disableSubmitter, true);
    });
  });
})();
