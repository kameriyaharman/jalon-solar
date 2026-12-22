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
