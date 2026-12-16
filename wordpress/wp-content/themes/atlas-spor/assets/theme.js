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
    li.classList.toggle('is-open', open); if (b) { b.setAttribute('aria-expanded', open); }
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
      else if (k === 'reset') { state = {}; if (window.speechSynthesis) { speechSynthesis.cancel(); } setStatus(''); }
      else if (k === 'speak') { toggleSpeak(b); return; }
      else if (k === 'voice') { startVoice(b); return; }
      else { state[k] = !state[k]; if (k === 'contrast' && state.contrast) { state.dark = false; } if (k === 'dark' && state.dark) { state.contrast = false; } }
      save(); apply();
    });
    apply();
  }

  /* ---------- Sesli Okuma (TTS) & Türkçe Sesli Komut ---------- */
  var statusEl = $('#a11y-status');
  function setStatus(txt) {
    if (!statusEl) { return; }
    statusEl.hidden = !txt;
    statusEl.textContent = txt;
  }
  function say(txt) {
    if (!('speechSynthesis' in window)) { return; }
    speechSynthesis.cancel();
    var u = new SpeechSynthesisUtterance(txt);
    u.lang = 'tr-TR';
    u.rate = 1;
    speechSynthesis.speak(u);
  }
  function toggleSpeak(btn) {
    if (!('speechSynthesis' in window)) { setStatus('Tarayıcınız sesli okumayı desteklemiyor.'); return; }
    if (speechSynthesis.speaking) {
      speechSynthesis.cancel();
      btn.setAttribute('aria-pressed', 'false');
      setStatus('Sesli okuma durduruldu.');
      return;
    }
    var main = $('#main');
    var txt = (document.title + '. ' + (main ? main.innerText : '')).replace(/\s+/g, ' ').trim().slice(0, 1200);
    var u = new SpeechSynthesisUtterance(txt);
    u.lang = 'tr-TR';
    u.onend = u.onerror = function () { btn.setAttribute('aria-pressed', 'false'); };
    btn.setAttribute('aria-pressed', 'true');
    setStatus('Sayfa sesli okunuyor… Durdurmak için tekrar tıklayın.');
    speechSynthesis.speak(u);
  }
  function runVoiceCmd(raw) {
    var cmd = raw.toLowerCase();
    var nav = window.ATLAS_A11Y_NAV || {};
    var go = function (url, label) { setStatus('“' + raw + '” → ' + label); say(label + ' açılıyor'); if (url) { location.href = url; } };
    if (cmd.indexOf('randevu') > -1 || cmd.indexOf('rezervasyon') > -1) { return go(nav.booking, 'Online Randevu'); }
    if (cmd.indexOf('antrenör') > -1 || cmd.indexOf('eğitmen') > -1) { return go(nav.trainers, 'Antrenörler'); }
    if (cmd.indexOf('salon') > -1 || cmd.indexOf('kroki') > -1) { return go(nav.halls, 'Salon ve Kiralama'); }
    if (cmd.indexOf('eşleştir') > -1) { return go(nav.matcher, 'Akıllı Eşleştirme'); }
    if (cmd.indexOf('hesapla') > -1 || cmd.indexOf('planlay') > -1) { return go(nav.lab, 'Atlas Lab'); }
    if (cmd.indexOf('üye') > -1 || cmd.indexOf('panel') > -1) { return go(nav.panel, 'Üye Paneli'); }
    if (cmd.indexOf('ana sayfa') > -1) { return go(nav.home, 'Ana Sayfa'); }
    if (cmd.indexOf('koyu') > -1 || cmd.indexOf('karanlık') > -1) { state.dark = !state.dark; state.contrast = false; save(); apply(); return setStatus('“' + raw + '” → Koyu tema değiştirildi.'); }
    if (cmd.indexOf('kontrast') > -1) { state.contrast = !state.contrast; state.dark = false; save(); apply(); return setStatus('“' + raw + '” → Yüksek kontrast değiştirildi.'); }
    if (cmd.indexOf('gri') > -1) { state.gray = !state.gray; save(); apply(); return setStatus('“' + raw + '” → Gri tonlama değiştirildi.'); }
    if (cmd.indexOf('büyüt') > -1) { state.size = Math.min(4, (state.size || 0) + 1); save(); apply(); return setStatus('“' + raw + '” → Yazı büyütüldü.'); }
    if (cmd.indexOf('küçült') > -1) { state.size = Math.max(-2, (state.size || 0) - 1); save(); apply(); return setStatus('“' + raw + '” → Yazı küçültüldü.'); }
    if (cmd.indexOf('sıfırla') > -1) { state = {}; save(); apply(); return setStatus('“' + raw + '” → Ayarlar sıfırlandı.'); }
    setStatus('Duyulan: “' + raw + '”. Örn: “randevu”, “antrenör”, “salon”, “koyu tema”, “sıfırla”.');
  }
  function startVoice(btn) {
    var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) { setStatus('Bu tarayıcıda sesli komut (SpeechRecognition) desteklenmiyor.'); return; }
    var rec = new SR();
    rec.lang = 'tr-TR'; rec.interimResults = false; rec.maxAlternatives = 1;
    btn.setAttribute('aria-pressed', 'true');
    setStatus('Dinleniyor… (Örn: “randevu al”, “koyu tema”, “antrenörler”)');
    rec.onresult = function (e) {
      var transcript = e.results && e.results[0] && e.results[0][0] ? e.results[0][0].transcript : '';
      if (transcript) { runVoiceCmd(transcript); }
    };
    rec.onerror = function () { setStatus('Ses algılanamadı veya mikrofon izni verilmedi.'); };
    rec.onend = function () { btn.setAttribute('aria-pressed', 'false'); };
    rec.start();
  }
})();
