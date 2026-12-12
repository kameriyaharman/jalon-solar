export const C = {
  g900: '#0f2a1a', g800: '#14532d', g700: '#15803d', g600: '#16a34a', g100: '#dcfce7', g50: '#f0fdf4',
  ink: '#0f172a', mut: '#64748b', line: '#e2e8f0', bg: '#f8faf9', white: '#ffffff',
  red: '#dc2626', redBg: '#fef2f2', amber: '#b45309', amberBg: '#fffbeb', blue: '#1d4ed8', blueBg: '#eff6ff', wa: '#25d366',
};
export const money = (n: number | null | undefined) => n == null ? '—' : '₹' + Math.round(n).toLocaleString('en-IN');
export const fmtDate = (s?: string | null) => {
  if (!s) return '—';
  const d = new Date(s.replace(' ', 'T'));
  return isNaN(d.getTime()) ? s : d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
};
export const dur = (sec?: number | null) => sec == null ? '—' : `${Math.floor(sec / 60)}:${String(Math.round(sec % 60)).padStart(2, '0')}`;
