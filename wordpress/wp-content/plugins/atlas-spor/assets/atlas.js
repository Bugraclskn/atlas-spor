(function () {
  'use strict';
  var A = window.ATLAS || {};
  var DAYS = ['', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
  var DAYS_LONG = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var iso = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
  function get(url) { return fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }); }

  /* ------------------------------------------------ Rezervasyon formu */
  var form = $('#atlas-booking');
  if (form) {
    var opts = JSON.parse(form.getAttribute('data-options') || '{}');
    var labels = { pt: 'Antrenör', group: 'Grup programı', hall: 'Salon' };
    var sel = $('#atlas-target', form), dateEl = $('#atlas-date', form), slotsEl = $('#atlas-slots', form), timeEl = $('#atlas-time', form);
    var resultEl = $('#atlas-result', form);
    var typeVal = function () { return $('input[name=type]:checked', form).value; };

    function fillTargets(preselect) {
      var t = typeVal();
      $('#atlas-target-label', form).textContent = labels[t];
      sel.innerHTML = '<option value="">Seçiniz</option>' + (opts[t] || []).map(function (o) { return '<option value="' + o[0] + '">' + esc(o[1]) + '</option>'; }).join('');
      if (preselect) { sel.value = String(preselect); }
    }
    function showStep(n) {
      $$('.atlas-step', form).forEach(function (s) { s.hidden = s.getAttribute('data-step') !== String(n); });
      $$('.atlas-steps li', form).forEach(function (li) { var k = +li.getAttribute('data-step'); li.classList.toggle('is-current', k === n); li.classList.toggle('is-done', k < n); });
      var f = $('.atlas-step[data-step="' + n + '"] input, .atlas-step[data-step="' + n + '"] select', form); if (f) { f.focus({ preventScroll: false }); }
    }
    function loadSlots(pre) {
      timeEl.value = ''; slotsEl.innerHTML = '';
      if (!sel.value || !dateEl.value) { return; }
      slotsEl.innerHTML = '<p>' + A.i18n.loading + '</p>';
      get(A.rest + 'slots?type=' + typeVal() + '&id=' + sel.value + '&date=' + dateEl.value).then(function (list) {
        if (!list.length) { slotsEl.innerHTML = '<p>' + A.i18n.noSlots + '</p>'; return; }
        slotsEl.innerHTML = list.map(function (s, i) {
          var extra = typeVal() === 'group' ? ' <small>(' + s.left + ' ' + A.i18n.left + ')</small>' : '';
          return '<label class="atlas-slot' + (s.available ? '' : ' is-full') + '"><input type="radio" name="slot" value="' + s.time + '"' + (s.available ? '' : ' disabled') + '><span>' + s.time + '–' + s.end + (s.available ? extra : ' <small>' + A.i18n.full + '</small>') + '</span></label>';
        }).join('');
        if (pre) { var r = $('input[name=slot][value="' + pre + '"]', slotsEl); if (r && !r.disabled) { r.checked = true; timeEl.value = pre; } }
      }).catch(function () { slotsEl.innerHTML = '<p>' + A.i18n.error + '</p>'; });
    }
    form.addEventListener('change', function (e) {
      if (e.target.name === 'type') { fillTargets(); slotsEl.innerHTML = ''; timeEl.value = ''; }
      if (e.target === sel || e.target === dateEl) { loadSlots(); }
      if (e.target.name === 'slot') { timeEl.value = e.target.value; }
    });
    form.addEventListener('click', function (e) {
      var n = e.target.getAttribute('data-next'), p = e.target.getAttribute('data-prev');
      if (p) { showStep(+p); }
      if (n) {
        n = +n; resultEl.hidden = true;
        if (n === 2 && !sel.value) { alert('Lütfen ' + labels[typeVal()].toLowerCase() + ' seçin.'); sel.focus(); return; }
        if (n === 3) {
          if (!dateEl.value) { alert('Lütfen bir tarih seçin.'); dateEl.focus(); return; }
          if (!timeEl.value) { alert(A.i18n.pickSlot); return; }
          $('#atlas-summary', form).innerHTML = '<strong>Özet:</strong> ' + esc(sel.options[sel.selectedIndex].text) + ' · ' + esc(dateEl.value) + ' · ' + esc(timeEl.value);
        }
        showStep(n);
      }
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form), body = { nonce: A.nonce };
      fd.forEach(function (v, k) { body[k] = v; });
      body.type = typeVal(); body.target = sel.value; body.time = timeEl.value;
      var btn = $('button[type=submit]', form); btn.disabled = true;
      fetch(A.rest + 'reserve', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': A.restNonce }, body: JSON.stringify(body) })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          btn.disabled = false; resultEl.hidden = false;
          resultEl.className = 'atlas-result ' + (res.ok && res.j.ok ? 'is-ok' : 'is-err');
          resultEl.innerHTML = res.ok && res.j.ok ? '<strong>Teşekkürler!</strong> ' + esc(res.j.message) + ' Referans no: <b>' + esc(res.j.ref) + '</b>' : esc(res.j.message || A.i18n.error);
          if (res.ok && res.j.ok) { $$('.atlas-step', form).forEach(function (s) { s.hidden = true; }); }
          resultEl.focus && resultEl.setAttribute('tabindex', '-1'); resultEl.focus();
        }).catch(function () { btn.disabled = false; resultEl.hidden = false; resultEl.className = 'atlas-result is-err'; resultEl.textContent = A.i18n.error; });
    });
    // Ön doldurma
    var q = new URLSearchParams(location.search);
    if (['pt', 'group', 'hall'].indexOf(q.get('type')) > -1) { var r = $('input[name=type][value="' + q.get('type') + '"]', form); if (r) { r.checked = true; } }
    fillTargets(q.get('target'));
    if (A.user) { $('#atlas-name').value = A.user.name || ''; $('#atlas-email').value = A.user.email || ''; $('#atlas-phone').value = A.user.phone || ''; }
    if (q.get('target')) { showStep(2); if (q.get('date')) { dateEl.value = q.get('date'); loadSlots(q.get('time')); } }
  }

  /* ------------------------------------------------ Online takvim */
  $$('.atlas-cal').forEach(function (cal) {
    var type = cal.getAttribute('data-type'), id = cal.getAttribute('data-id');
    var grid = $('.atlas-cal__grid', cal), range = $('.atlas-cal__range', cal);
    var today = new Date(); today.setHours(0, 0, 0, 0);
    var start = new Date(today);
    function render() {
      grid.innerHTML = '<p>' + A.i18n.loading + '</p>';
      get(A.rest + 'range?type=' + type + '&id=' + id + '&days=7&from=' + iso(start)).then(function (days) {
        var last = new Date(start); last.setDate(last.getDate() + 6);
        range.textContent = start.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long' }) + ' – ' + last.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long' });
        grid.innerHTML = days.map(function (d) {
          var dt = new Date(d.date + 'T00:00:00');
          var items = d.slots.length ? d.slots.map(function (s) {
            if (!s.available) { return '<li><span class="slot slot--full" aria-label="' + s.time + ' dolu">' + s.time + '</span></li>'; }
            var url = A.bookingUrl + (A.bookingUrl.indexOf('?') > -1 ? '&' : '?') + 'type=' + type + '&target=' + id + '&date=' + d.date + '&time=' + s.time + '#atlas-booking';
            return '<li><a class="slot slot--free" href="' + url + '" aria-label="' + dt.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long' }) + ' ' + s.time + ' rezervasyon yap">' + s.time + '</a></li>';
          }).join('') : '<li class="slot-none">Müsait değil</li>';
          return '<div class="atlas-cal__day"><h4><span>' + DAYS[d.dow] + '</span> ' + dt.getDate() + '</h4><ul>' + items + '</ul></div>';
        }).join('');
        $('[data-cal=prev]', cal).disabled = start <= today;
        $('[data-cal=next]', cal).disabled = (start - today) / 864e5 >= 49;
      }).catch(function () { grid.innerHTML = '<p>' + A.i18n.error + '</p>'; });
    }
    cal.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cal]'); if (!b) { return; }
      start.setDate(start.getDate() + (b.getAttribute('data-cal') === 'next' ? 7 : -7)); if (start < today) { start = new Date(today); } render();
    });
    render();
  });

  /* ------------------------------------------------ Antrenör seçici */
  var picker = $('#atlas-picker');
  if (picker) {
    var items = $$('.atlas-pick-item', picker), list = $('#pk-list'), count = $('.atlas-picker__count', picker);
    var f = function () {
      var g = $('#pk-goal').value, l = $('#pk-level').value, p = +$('#pk-price').value || 1e9, s = $('#pk-sort').value, n = 0;
      items.sort(function (a, b) {
        if (s === 'price') { return +a.dataset.price - +b.dataset.price; }
        if (s === 'exp') { return +b.dataset.exp - +a.dataset.exp; }
        return a.dataset.name.localeCompare(b.dataset.name, 'tr');
      }).forEach(function (it) {
        var ok = (!g || it.dataset.goals.split(' ').indexOf(g) > -1) && (!l || it.dataset.level === l || it.dataset.level === 'tum') && +it.dataset.price <= p;
        it.hidden = !ok; if (ok) { n++; } list.appendChild(it);
      });
      count.textContent = n ? n + ' antrenör listeleniyor.' : 'Seçtiğiniz kriterlere uygun antrenör bulunamadı.';
    };
    $$('select', picker).forEach(function (s) { s.addEventListener('change', f); }); f();
  }

  /* ------------------------------------------------ Akıllı eşleştirme */
  var mt = $('#atlas-matcher');
  if (mt) {
    var goalsTr = {}; $$('input[name=m_goal]', mt).forEach(function (i) { goalsTr[i.value] = i.parentNode.textContent.trim(); });
    $('form', mt).addEventListener('submit', function (e) {
      e.preventDefault();
      var v = function (n) { var x = $('input[name=' + n + ']:checked', mt); return x ? x.value : ''; };
      var a = { goal: v('m_goal'), level: v('m_level'), mode: v('m_mode'), budget: +v('m_budget') || 9999, time: v('m_time') };
      var out = $('#atlas-match-results', mt);
      if (!a.goal || !a.level || !a.mode || !a.budget || !a.time) { out.innerHTML = '<p class="atlas-alert atlas-alert--err" role="alert">Lütfen tüm soruları yanıtlayın.</p>'; out.focus(); return; }
      var res = (A.trainers || []).map(function (t) {
        var sc = 0, why = [];
        if (t.goals.indexOf(a.goal) > -1) { sc += 40; why.push('Hedefiniz (' + goalsTr[a.goal] + ') uzmanlık alanı'); }
        if (t.level === 'tum' || t.level === a.level) { sc += 15; why.push('Seviyenize uygun çalışıyor'); }
        if (t.price <= a.budget) { sc += 15; why.push('Bütçenize uygun (' + t.price + ' ₺)'); } else { sc -= 30; }
        if (t.time[a.time]) { sc += 15; why.push('Tercih ettiğiniz zaman diliminde müsait'); }
        var gp = t.programs.filter(function (p) { return p.type === 'group'; });
        if (a.mode === 'group' && gp.length) { sc += 15; why.push('Grup dersleri: ' + gp.map(function (p) { return p.name; }).join(', ')); }
        if (a.mode === 'pt') { sc += 5; }
        return { t: t, sc: sc, why: why };
      }).sort(function (x, y) { return y.sc - x.sc; }).slice(0, 3);
      var pk = a.level === 'baslangic' ? '10 seanslık başlangıç paketi' : a.level === 'orta' ? '20 seanslık gelişim paketi' : '30 seanslık performans paketi';
      out.innerHTML = '<h3>Size en uygun antrenörler</h3><div class="atlas-grid atlas-grid--3">' + res.map(function (r, i) {
        var pct = Math.max(10, Math.min(99, Math.round(r.sc / 100 * 100)));
        return '<article class="atlas-card atlas-match"><div class="atlas-card__img">' + (r.t.img ? '<img src="' + esc(r.t.img) + '" alt="" loading="lazy">' : '') + '</div><div class="atlas-card__body"><p class="atlas-eyebrow">' + (i === 0 ? 'En iyi eşleşme · ' : '') + '%' + pct + ' uyum</p><h4>' + esc(r.t.name) + '</h4><p class="atlas-meta"><span>' + esc(r.t.title) + '</span></p><div class="atlas-meter" role="img" aria-label="Uyum yüzde ' + pct + '"><span style="width:' + pct + '%"></span></div><ul class="atlas-list">' + r.why.map(function (w) { return '<li>' + esc(w) + '</li>'; }).join('') + '</ul><div class="atlas-card__actions"><a class="atlas-btn atlas-btn--sm" href="' + esc(r.t.book) + '">Randevu Al</a><a class="atlas-btn atlas-btn--ghost atlas-btn--sm" href="' + esc(r.t.url) + '">Profil</a></div></div></article>';
      }).join('') + '</div><p class="atlas-note">Önerilen paket: <a href="' + esc(A.packagesUrl) + '"><strong>' + pk + '</strong></a></p>';
      out.focus();
    });
  }

  /* ------------------------------------------------ Hesaplayıcılar */
  var tools = $('#atlas-tools');
  if (tools) {
    var num = function (id) { return parseFloat(($('#' + id, tools).value || '').replace(',', '.')); };
    var calcs = {
      bmi: function () {
        var h = num('bmi-h') / 100, w = num('bmi-w'); if (!(h > 0 && w > 0)) { return 'Lütfen boy ve kilo girin.'; }
        var b = w / (h * h), c = b < 18.5 ? 'Zayıf' : b < 25 ? 'Normal kilolu' : b < 30 ? 'Fazla kilolu' : 'Obez sınıfı';
        return 'VKİ: <strong>' + b.toFixed(1) + '</strong> — ' + c + '. Sağlıklı aralık için kilonuz ' + (18.5 * h * h).toFixed(0) + '–' + (24.9 * h * h).toFixed(0) + ' kg arasındadır.';
      },
      kcal: function () {
        var age = num('k-age'), h = num('k-h'), w = num('k-w'), act = +$('#k-act', tools).value, m = $('#k-sex', tools).value === 'm';
        if (!(age > 0 && h > 0 && w > 0)) { return 'Lütfen tüm alanları doldurun.'; }
        var bmr = 10 * w + 6.25 * h - 5 * age + (m ? 5 : -161), tdee = bmr * act;
        return 'Bazal metabolizma: <strong>' + Math.round(bmr) + ' kcal</strong>. Günlük ihtiyaç: <strong>' + Math.round(tdee) + ' kcal</strong>. Kilo vermek için yaklaşık ' + Math.round(tdee - 400) + ', kas kazanımı için ' + Math.round(tdee + 300) + ' kcal hedefleyebilirsiniz.';
      },
      rm: function () {
        var w = num('rm-w'), r = num('rm-r'); if (!(w > 0 && r > 0)) { return 'Ağırlık ve tekrar sayısını girin.'; }
        var rm = r === 1 ? w : w * (1 + r / 30);
        return 'Tahmini 1RM: <strong>' + rm.toFixed(1) + ' kg</strong>. Güç (%85): ' + (rm * 0.85).toFixed(1) + ' kg · Hipertrofi (%75): ' + (rm * 0.75).toFixed(1) + ' kg · Dayanıklılık (%60): ' + (rm * 0.6).toFixed(1) + ' kg.';
      },
      hr: function () {
        var a = num('hr-a'), rest = num('hr-r'); if (!(a > 0)) { return 'Yaşınızı girin.'; }
        var max = 220 - a, z = function (lo, hi) { return rest > 0 ? Math.round(rest + (max - rest) * lo) + '–' + Math.round(rest + (max - rest) * hi) : Math.round(max * lo) + '–' + Math.round(max * hi); };
        return 'Maksimum nabız ≈ <strong>' + max + '</strong> atım/dk. Isınma: ' + z(0.5, 0.6) + ' · Yağ yakımı: ' + z(0.6, 0.7) + ' · Aerobik: ' + z(0.7, 0.8) + ' · Anaerobik: ' + z(0.8, 0.9) + ' atım/dk.';
      }
    };
    tools.addEventListener('click', function (e) {
      var b = e.target.closest('[data-calc]'); if (!b) { return; }
      $('.atlas-tool__out', b.closest('.atlas-tool')).innerHTML = calcs[b.getAttribute('data-calc')]();
    });
  }

  /* ------------------------------------------------ Sayaçlar */
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('a11y-nomotion');
  if (!reduce && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) {
        if (!en.isIntersecting) { return; } io.unobserve(en.target);
        var el = en.target, to = +el.getAttribute('data-count'), t0 = null;
        (function step(ts) { t0 = t0 || ts; var p = Math.min(1, (ts - t0) / 1200); el.textContent = Math.round(to * p); if (p < 1) { requestAnimationFrame(step); } })(performance.now());
      });
    });
    $$('[data-count]').forEach(function (el) { io.observe(el); });
  }
})();
