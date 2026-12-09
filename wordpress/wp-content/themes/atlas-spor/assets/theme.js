(function () {
  'use strict';
  var doc = document.documentElement;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- Mobil menü ---------- */
  var navBtn = $('.nav-toggle'), nav = $('#primary-nav');
  if (navBtn && nav) {
    navBtn.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open'); navBtn.setAttribute('aria-expanded', open);
    });
  }

  /* ---------- 3 seviyeli menü: erişilebilir açılır alt menüler ---------- */
  $$('.primary-nav .menu-item-has-children').forEach(function (li, i) {
    var a = li.querySelector(':scope > a'), sub = li.querySelector(':scope > .sub-menu');
    if (!a || !sub) { return; }
    var id = 'sub-' + i; sub.id = id;
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'sub-toggle'; b.setAttribute('aria-expanded', 'false'); b.setAttribute('aria-controls', id);
    b.setAttribute('aria-label', a.textContent.trim() + ' alt menüsünü aç');
    a.after(b);
    b.addEventListener('click', function () { toggle(li, b); });
    li.addEventListener('mouseenter', function () { if (innerWidth > 1500) { b.setAttribute('aria-expanded', 'true'); } });
    li.addEventListener('mouseleave', function () { if (innerWidth > 1500) { b.setAttribute('aria-expanded', 'false'); li.classList.remove('is-open'); } });
  });
  function toggle(li, b, force) {
    var open = force === undefined ? !li.classList.contains('is-open') : force;
    li.classList.toggle('is-open', open); b.setAttribute('aria-expanded', open);
    if (!open) { $$('.is-open', li).forEach(function (x) { x.classList.remove('is-open'); var t = x.querySelector(':scope > .sub-toggle'); if (t) { t.setAttribute('aria-expanded', 'false'); } }); }
  }
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    var open = $$('.primary-nav li.is-open');
    if (open.length) {
      var last = open[open.length - 1], b = last.querySelector(':scope > .sub-toggle'); toggle(last, b, false); if (b) { b.focus(); }
    }
    var panel = $('#a11y-panel'); if (panel && !panel.hidden) { closePanel(); }
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.primary-nav')) { $$('.primary-nav li.is-open').forEach(function (li) { toggle(li, li.querySelector(':scope > .sub-toggle'), false); }); }
    if (!e.target.closest('#a11y')) { closePanel(); }
  });

  /* ---------- Erişilebilirlik araç çubuğu ---------- */
  var KEYS = ['contrast', 'gray', 'links', 'readable', 'spacing', 'nomotion', 'cursor', 'dark'];
  var state = {};
  try { state = JSON.parse(localStorage.getItem('atlasA11y') || '{}'); } catch (e) {}
  var panel = $('#a11y-panel'), toggleBtn = $('.a11y__toggle');
  function save() { try { localStorage.setItem('atlasA11y', JSON.stringify(state)); } catch (e) {} }
  function apply() {
    KEYS.forEach(function (k) {
      doc.classList.toggle('a11y-' + k, !!state[k]);
      var b = $('[data-a11y="' + k + '"]'); if (b) { b.setAttribute('aria-pressed', !!state[k]); }
    });
    doc.style.fontSize = state.size ? (100 + state.size * 12.5) + '%' : '';
  }
  function closePanel() { if (panel && !panel.hidden) { panel.hidden = true; toggleBtn.setAttribute('aria-expanded', 'false'); } }
  if (panel && toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      var open = panel.hidden; panel.hidden = !open; toggleBtn.setAttribute('aria-expanded', open);
      if (open) { var f = $('button', panel); if (f) { f.focus(); } }
    });
    panel.addEventListener('click', function (e) {
      var b = e.target.closest('[data-a11y]'); if (!b) { return; }
      var k = b.getAttribute('data-a11y');
      if (k === 'size+') { state.size = Math.min(4, (state.size || 0) + 1); }
      else if (k === 'size-') { state.size = Math.max(-2, (state.size || 0) - 1); }
      else if (k === 'reset') { state = {}; }
      else { state[k] = !state[k]; if (k === 'contrast' && state.contrast) { state.dark = false; } if (k === 'dark' && state.dark) { state.contrast = false; } }
      save(); apply();
    });
    apply();
  }
})();
