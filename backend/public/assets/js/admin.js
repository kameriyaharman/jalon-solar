(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const csrf = ($('meta[name=csrf]') || {}).content || '';

  // modals
  $$('[data-open]').forEach(b => b.addEventListener('click', () => { const m = document.getElementById(b.dataset.open); if (m) { m.classList.add('on'); render(); } }));
  $$('[data-close]').forEach(b => b.addEventListener('click', () => b.closest('.modal').classList.remove('on')));
  $$('.modal').forEach(m => m.addEventListener('click', e => { if (e.target === m) m.classList.remove('on'); }));
  $$('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  const V = window.VERIFY;
  function fill(tpl, vars) { return (tpl || '').replace(/\{\{\s*(\w+)\s*\}\}/g, (_, k) => vars[k] != null ? vars[k] : ''); }
  function fmt(d) { return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); }
  function render() {
    if (!V) return;
    const vars = Object.assign({}, V.vars);
    const ws = $('#wStart'), we = $('#wEnd');
    if (ws && we && ws.value) {
      const s = new Date(ws.value + 'T00:00:00'); const e = new Date(s); e.setMonth(e.getMonth() + parseInt(we.dataset.months || '12', 10));
      we.value = fmt(e); vars.till = fmt(e); vars.from = fmt(s);
    }
    const set = (id, t) => { const el = document.getElementById(id); if (el) el.textContent = t; };
    set('pvOkHi', fill(V.tpl.verified.hi, vars)); set('pvOkEn', fill(V.tpl.verified.en, vars));
    const r = $('input[name=reason]:checked');
    if (r) {
      const other = $('#otherTxt'); const isOther = r.value === 'other'; other.style.display = isOther ? 'block' : 'none';
      set('pvNoHi', fill(V.tpl.invalid.hi, Object.assign({}, vars, { reason: isOther ? other.value : r.dataset.hi })));
      set('pvNoEn', fill(V.tpl.invalid.en, Object.assign({}, vars, { reason: isOther ? other.value : r.dataset.en })));
    }
  }
  if (V) {
    $$('input[name=reason]').forEach(i => i.addEventListener('change', render));
    const o = $('#otherTxt'); if (o) o.addEventListener('input', render);
    const ws = $('#wStart'); if (ws) ws.addEventListener('change', render);

    // full-watch tracking: count seconds actually played (seeking ahead does not count)
    const vid = $('#vid');
    let watched = new Set(); let lastT = 0;
    const unlock = () => { ['#btnOk', '#btnNo'].forEach(s => { const b = $(s); if (b) b.disabled = false; }); const h = $('#decHint'); if (h) h.textContent = 'Video poora dekh liya ✓'; const w = $('#watchTxt'); if (w) w.textContent = 'Video poora dekh liya ✓'; };
    if (vid) {
      vid.addEventListener('timeupdate', () => {
        const t = vid.currentTime;
        if (!vid.seeking && t - lastT >= 0 && t - lastT < 1.5) { for (let s = Math.floor(lastT); s <= Math.floor(t); s++) watched.add(s); }
        lastT = t;
        const dur = Math.floor(vid.duration || 0);
        if (dur > 0) {
          const pct = Math.min(100, Math.round(watched.size / (dur + 1) * 100));
          $('#watchBar').style.width = pct + '%';
          if (V.needWatch && pct < 95) $('#watchTxt').textContent = 'Dekha gaya: ' + pct + '% — video poora dekhein';
          if (V.needWatch && pct >= 95) unlock();
        }
      });
      vid.addEventListener('seeked', () => { lastT = vid.currentTime; });
      vid.addEventListener('ended', () => { if (watched.size > 0) { $('#watchBar').style.width = '100%'; } });
      // keyboard speed shortcuts
      document.addEventListener('keydown', e => { if (e.target.tagName === 'INPUT') return; if (e.key === ' ') { e.preventDefault(); vid.paused ? vid.play() : vid.pause(); } });
    }
    // timestamp marks
    let marks = V.marks || [];
    const drawMarks = () => {
      const box = $('#marks'); if (!box) return;
      box.innerHTML = '';
      marks.forEach((m, i) => {
        const d = document.createElement('span'); d.className = 'm';
        const mm = Math.floor(m.t / 60), ss = String(Math.floor(m.t % 60)).padStart(2, '0');
        d.innerHTML = '<b>' + mm + ':' + ss + '</b> ' + m.label.replace(/</g, '&lt;') + ' <span title="remove" style="color:#d63a3a;margin-left:4px">×</span>';
        d.addEventListener('click', ev => { if (ev.target.title === 'remove') { marks.splice(i, 1); save(); } else if (vid) { vid.currentTime = m.t; vid.play(); } });
        box.appendChild(d);
      });
    };
    const save = () => {
      drawMarks();
      const fd = new FormData(); fd.append('_csrf', csrf); fd.append('marks', JSON.stringify(marks));
      fetch('/admin/verify/' + V.id + '/timestamps', { method: 'POST', body: fd, credentials: 'same-origin' });
    };
    $$('[data-mark]').forEach(b => b.addEventListener('click', () => { if (!vid) return; marks.push({ t: Math.round(vid.currentTime * 10) / 10, label: b.dataset.mark }); marks.sort((a, b) => a.t - b.t); save(); }));
    drawMarks();
    render();
  }
})();
