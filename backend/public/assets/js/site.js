(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const csrf = ($('meta[name=csrf]') || {}).content || '';
  const toast = (m) => { const t = $('#toast'); if (!t) return; t.textContent = m; t.style.display = 'block'; clearTimeout(t._h); t._h = setTimeout(() => t.style.display = 'none', 2600); };
  window.jtoast = toast;

  // AJAX add to cart
  $$('form.add-cart').forEach(f => f.addEventListener('submit', e => {
    if (f.querySelector('[name=buy]:focus') || f.dataset.buy) return;
    e.preventDefault();
    fetch('/cart/add', { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => r.json()).then(j => { toast(j.message); if (j.ok) { const b = $('#cartN'); b.textContent = j.count; b.style.display = ''; } });
  }));
  // wishlist
  $$('.wl').forEach(b => b.addEventListener('click', e => {
    e.preventDefault();
    fetch('/wishlist/' + b.dataset.id, { method: 'POST', credentials: 'same-origin' }).then(r => r.json()).then(j => {
      if (j.login) { location = '/login?next=' + encodeURIComponent(location.pathname); return; }
      b.classList.toggle('on', j.on); b.textContent = j.on ? '♥' : '♡';
    });
  }));
  // qty steppers
  $$('.qty').forEach(q => {
    const i = q.querySelector('input');
    q.querySelectorAll('button').forEach(b => b.addEventListener('click', e => { e.preventDefault(); i.value = Math.max(parseInt(i.min || '0', 10), (parseInt(i.value, 10) || 0) + (b.dataset.d === '+' ? 1 : -1)); i.dispatchEvent(new Event('change', { bubbles: true })); }));
  });
  // tabs
  $$('[data-tabs]').forEach(t => {
    const btns = t.querySelectorAll('.tabs button');
    btns.forEach(b => b.addEventListener('click', () => { btns.forEach(x => x.classList.toggle('on', x === b)); t.querySelectorAll('[data-pane]').forEach(p => p.style.display = p.dataset.pane === b.dataset.t ? '' : 'none'); }));
  });

  // solar calculator
  const calc = $('#calc');
  if (calc) {
    const run = () => {
      const app = $$('.appl', calc).map(a => ({ watts: +a.dataset.w, qty: +a.querySelector('input').value || 0 }));
      const total = app.reduce((s, a) => s + a.watts * a.qty, 0);
      $('#totalLoad').textContent = total.toLocaleString('en-IN') + ' W';
      fetch('/api/calculator', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ appliances: app }) })
        .then(r => r.json()).then(j => {
          const r = j.result; if (!r || !r.recommended) return;
          $('#rName').textContent = r.recommended.name; $('#rLoad').textContent = r.total_load.toLocaleString('en-IN') + ' W';
          $('#rBat').textContent = r.battery; $('#rPan').textContent = r.panels; $('#rBack').textContent = r.backup; $('#rSave').textContent = r.saving;
          $('#rCart').value = r.recommended.id; $('#rLink').href = '/product/' + r.recommended.slug; const lw = $('#loadW'); if (lw) lw.value = r.total_load;
        });
    };
    calc.addEventListener('change', run); run();
  }
  // savings
  const sv = $('#savings');
  if (sv) {
    const run = () => fetch('/api/savings', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ monthly_bill: +$('#bill').value, roof_sqft: +$('#roof').value }) })
      .then(r => r.json()).then(j => { const r = j.result; $('#sKw').textContent = r.suggested_kw + ' kW (approx.)'; $('#sSave').textContent = r.saving_month; $('#sPay').textContent = r.payback; $('#sWo').textContent = r.without_solar_year; $('#sWi').textContent = r.with_solar_year; });
    sv.addEventListener('input', run); run();
  }

  // OTP login
  const lf = $('#loginForm');
  if (lf) {
    let timer;
    const send = () => {
      const m = $('#mobile').value.replace(/\D/g, '');
      fetch('/api/auth/otp', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ mobile: m }) }).then(r => r.json()).then(j => {
        if (!j.ok) { toast(j.error); return; }
        $('#step2').style.display = ''; $('#getOtp').style.display = 'none'; $$('.otp input')[0].focus();
        $('#otpMsg').textContent = j.message + (j.dev_otp ? ' · DEV OTP: ' + j.dev_otp : '');
        let s = j.resend_in || 30; clearInterval(timer); const rs = $('#resend'); rs.disabled = true;
        timer = setInterval(() => { s--; rs.textContent = s > 0 ? rs.dataset.l + ' 0:' + String(s).padStart(2, '0') : rs.dataset.r; if (s <= 0) { clearInterval(timer); rs.disabled = false; } }, 1000);
      });
    };
    $('#getOtp').addEventListener('click', send); $('#resend').addEventListener('click', send);
    const boxes = $$('.otp input');
    boxes.forEach((b, i) => { b.addEventListener('input', () => { b.value = b.value.replace(/\D/g, '').slice(-1); if (b.value && boxes[i + 1]) boxes[i + 1].focus(); if (boxes.every(x => x.value)) verify(); }); b.addEventListener('keydown', e => { if (e.key === 'Backspace' && !b.value && boxes[i - 1]) boxes[i - 1].focus(); }); });
    const verify = () => {
      const fd = new FormData(); fd.append('_csrf', csrf); fd.append('mobile', $('#mobile').value.replace(/\D/g, '')); fd.append('otp', boxes.map(b => b.value).join(''));
      fd.append('role', (lf.querySelector('input[name=role]:checked') || {}).value || 'customer'); fd.append('next', lf.dataset.next || '');
      fetch('/login/verify', { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json()).then(j => { if (j.ok) location = j.next; else { toast(j.error); boxes.forEach(b => b.value = ''); boxes[0].focus(); } });
    };
    $('#verifyBtn').addEventListener('click', verify);
  }
  // pincode check
  const pc = $('#pinCheck');
  if (pc) pc.addEventListener('click', () => { const v = $('#pin').value.replace(/\D/g, ''); $('#pinRes').textContent = v.length === 6 ? '✓ ' + v + ' — delivery in 3–5 days · charges shown at checkout' : 'Enter a 6-digit pincode'; });
})();

// home banner: product photo changes like the reference site —
// the current photo slides out to the left while the next slides in from the right (0.6 s, ease-out), then waits 2 s.
(function () {
  const box = document.getElementById('heroProducts');
  if (!box) return;
  const items = Array.from(box.children);
  if (items.length < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const INTERVAL = 2000, ANIM = 600;
  let i = 0, timer = null, paused = false;
  const next = () => {
    const cur = items[i];
    i = (i + 1) % items.length;
    const nxt = items[i];
    cur.classList.remove('on', 'in'); cur.classList.add('out');
    nxt.classList.remove('out'); nxt.classList.add('in', 'on');
    setTimeout(() => cur.classList.remove('out'), ANIM);
    schedule();
  };
  const schedule = () => { clearTimeout(timer); if (!paused) timer = setTimeout(next, ANIM + INTERVAL); };
  document.addEventListener('visibilitychange', () => { paused = document.hidden; schedule(); });
  schedule();
})();

// product page photo gallery: thumbnails, arrows, swipe
(function () {
  const g = document.getElementById('pgal');
  if (!g) return;
  const imgs = Array.from(g.querySelectorAll('.pgal-main img'));
  const thumbs = Array.from(g.querySelectorAll('.pgal-thumbs button'));
  const cnt = g.querySelector('.pg-count b');
  if (imgs.length < 2) return;
  let i = 0;
  const show = (k) => {
    i = (k + imgs.length) % imgs.length;
    imgs.forEach((x, j) => x.classList.toggle('on', j === i));
    thumbs.forEach((x, j) => x.classList.toggle('on', j === i));
    if (cnt) cnt.textContent = i + 1;
    if (thumbs[i]) thumbs[i].scrollIntoView({ block: 'nearest', inline: 'nearest' });
  };
  thumbs.forEach((t, k) => t.addEventListener('click', () => show(k)));
  g.querySelector('.pg-nav.prev').addEventListener('click', () => show(i - 1));
  g.querySelector('.pg-nav.next').addEventListener('click', () => show(i + 1));
  const main = g.querySelector('.pgal-main');
  let x0 = null;
  main.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
  main.addEventListener('touchend', e => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) show(i + (dx < 0 ? 1 : -1)); x0 = null; });
  // photos change by themselves every 3 s; pause while the mouse is over the gallery or the tab is hidden
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let hold = false;
  g.addEventListener('mouseenter', () => { hold = true; });
  g.addEventListener('mouseleave', () => { hold = false; });
  let last = Date.now();
  g.addEventListener('click', () => { last = Date.now(); });
  main.addEventListener('touchstart', () => { last = Date.now(); }, { passive: true });
  setInterval(() => { if (!hold && !document.hidden && Date.now() - last > 2900) { show(i + 1); last = Date.now(); } }, 3000);
})();
