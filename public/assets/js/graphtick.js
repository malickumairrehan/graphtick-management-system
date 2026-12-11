/* GraphTick UI interactions (vanilla JS, no framework). */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') { fn(); return; }
    document.addEventListener('DOMContentLoaded', fn);
  }

  var Graphtick = {
    toast: function (message, type) {
      type = type || 'info';
      var container = document.querySelector('.gt-toast-container');
      if (!container) {
        container = document.createElement('div');
        container.className = 'gt-toast-container';
        document.body.appendChild(container);
      }
      var icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
      var toast = document.createElement('div');
      toast.className = 'gt-toast gt-toast-' + type;
      toast.innerHTML =
        '<span class="gt-toast-icon"><i class="fas ' + (icons[type] || icons.info) + '"></i></span>' +
        '<span class="gt-toast-message"></span>' +
        '<button type="button" class="gt-toast-close" aria-label="Dismiss"><i class="fas fa-times"></i></button>';
      toast.querySelector('.gt-toast-message').textContent = message;
      container.appendChild(toast);
      var timer = setTimeout(dismiss, 5000);
      toast.querySelector('.gt-toast-close').addEventListener('click', dismiss);
      function dismiss() { clearTimeout(timer); toast.remove(); }
    },
    openModal: function (el) { if (el) el.classList.add('is-open'); },
    closeModal: function (el) { if (el) el.classList.remove('is-open'); },
    openSlideOver: function (el) { if (el) el.classList.add('is-open'); },
    closeSlideOver: function (el) { if (el) el.classList.remove('is-open'); },
    postJSON: function (route, data) {
      var token = '';
      var m = document.querySelector('meta[name="csrf-token"]');
      if (m) token = m.getAttribute('content');
      return fetch('index.php?route=' + route, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
        body: JSON.stringify(data)
      }).then(function (r) { return r.json(); });
    }
  };

  ready(function () {
    // Mobile navigation drawer
    document.querySelectorAll('[data-gt-nav-open]').forEach(function (btn) {
      btn.addEventListener('click', function () { document.body.classList.add('gt-nav-open'); });
    });
    document.querySelectorAll('[data-gt-nav-close]').forEach(function (el) {
      el.addEventListener('click', function () { document.body.classList.remove('gt-nav-open'); });
    });
    document.querySelectorAll('.gt-nav-item').forEach(function (link) {
      link.addEventListener('click', function () { document.body.classList.remove('gt-nav-open'); });
    });
    document.querySelectorAll('[data-gt-subnav-toggle]').forEach(function (toggler) {
      toggler.addEventListener('click', function (e) {
        e.preventDefault();
        var target = document.querySelector(toggler.getAttribute('href'));
        if (target) target.classList.toggle('is-open');
      });
    });

    // Theme toggle + persistence
    var stored = null;
    try { stored = localStorage.getItem('graphtick-theme'); } catch (e) {}
    if (stored === 'dark') document.body.setAttribute('data-theme', 'dark');
    document.querySelectorAll('[data-gt-theme-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var next = document.body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.body.setAttribute('data-theme', next);
        try { localStorage.setItem('graphtick-theme', next); } catch (e) {}
        var icon = btn.querySelector('i');
        if (icon) icon.className = 'fas ' + (next === 'dark' ? 'fa-sun' : 'fa-moon');
      });
    });

    // Modals
    document.querySelectorAll('[data-gt-modal-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        Graphtick.openModal(document.querySelector(btn.getAttribute('data-gt-modal-open')));
      });
    });
    document.querySelectorAll('[data-gt-modal-close]').forEach(function (btn) {
      btn.addEventListener('click', function () { Graphtick.closeModal(btn.closest('.gt-modal-backdrop')); });
    });
    document.querySelectorAll('.gt-modal-backdrop').forEach(function (backdrop) {
      backdrop.addEventListener('click', function (e) { if (e.target === backdrop) Graphtick.closeModal(backdrop); });
    });

    // Slide-over panels
    document.querySelectorAll('[data-gt-slide-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var panel = document.querySelector(btn.getAttribute('data-gt-slide-open'));
        Graphtick.openSlideOver(panel);
        var backdrop = document.getElementById((panel && panel.getAttribute('id')) + '-backdrop');
        if (backdrop) backdrop.classList.add('is-open');
      });
    });
    document.querySelectorAll('[data-gt-slide-close]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var panel = btn.closest('.gt-slide-over');
        Graphtick.closeSlideOver(panel);
        var backdrop = document.getElementById((panel && panel.getAttribute('id')) + '-backdrop');
        if (backdrop) backdrop.classList.remove('is-open');
      });
    });
    document.querySelectorAll('.gt-slide-over-backdrop').forEach(function (backdrop) {
      backdrop.addEventListener('click', function () {
        backdrop.classList.remove('is-open');
        document.querySelectorAll('.gt-slide-over.is-open').forEach(function (panel) { Graphtick.closeSlideOver(panel); });
      });
    });

    // Escape to close overlays
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      document.querySelectorAll('.gt-modal-backdrop.is-open').forEach(function (el) { Graphtick.closeModal(el); });
      document.querySelectorAll('.gt-slide-over.is-open').forEach(function (el) { Graphtick.closeSlideOver(el); });
      document.querySelectorAll('.gt-slide-over-backdrop.is-open').forEach(function (el) { el.classList.remove('is-open'); });
    });

    // Tabs
    document.querySelectorAll('.gt-tabs').forEach(function (tabs) {
      tabs.querySelectorAll('.gt-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
          tabs.querySelectorAll('.gt-tab').forEach(function (b) { b.classList.remove('active'); });
          btn.classList.add('active');
          var container = tabs.parentElement;
          if (!container) return;
          container.querySelectorAll('.gt-tab-panel').forEach(function (p) { p.classList.remove('active'); });
          var panel = document.querySelector(btn.getAttribute('data-gt-tab'));
          if (panel) panel.classList.add('active');
        });
      });
    });

    // Auto-dismiss server-rendered toasts
    document.querySelectorAll('[data-gt-toast]').forEach(function (toast) {
      var timer = setTimeout(function () { toast.remove(); }, 5000);
      var close = toast.querySelector('.gt-toast-close');
      if (close) close.addEventListener('click', function () { clearTimeout(timer); toast.remove(); });
    });
  });

  window.Graphtick = Graphtick;
})();
