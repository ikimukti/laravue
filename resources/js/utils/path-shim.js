// Pengganti minimal modul Node 'path' (dulu di-polyfill webpack) untuk
// path.resolve() atas path URL router, mis. resolve('/admin', 'users').
// Bukan implementasi path filesystem umum.
function normalize(p) {
  const isAbsolute = p.startsWith('/');
  const parts = [];
  for (const seg of p.split('/')) {
    if (!seg || seg === '.') continue;
    if (seg === '..') parts.pop();
    else parts.push(seg);
  }
  const joined = (isAbsolute ? '/' : '') + parts.join('/');
  return joined || (isAbsolute ? '/' : '.');
}

export function resolve(...segments) {
  let resolved = '';
  for (let i = segments.length - 1; i >= 0; i--) {
    const seg = String(segments[i] || '');
    if (!seg) continue;
    resolved = resolved ? seg.replace(/\/+$/, '') + '/' + resolved : seg;
    if (seg.startsWith('/')) break;
  }
  return normalize(resolved.startsWith('/') ? resolved : '/' + resolved);
}

export default { resolve };
