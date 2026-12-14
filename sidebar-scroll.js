(function () {
  'use strict';
  const nav = document.querySelector('.banka-tms-nav');
  if (!nav) return;
  const key = 'archfms:sidebar-scroll:v1:' + location.pathname.split('/tms-')[0];
  let saved = null;
  try { const raw = sessionStorage.getItem(key); if (raw !== null && Number.isFinite(Number(raw))) saved = Math.max(0, Number(raw)); } catch (_) {}
  let restoring = true;
  function restore() { if (saved !== null) nav.scrollTop = saved; }
  function remember() { if (nav.clientHeight > 0) { try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (_) {} } }
  restore();
  function finish() { restore(); restoring = false; }
  if (document.readyState === 'complete') requestAnimationFrame(finish);
  else window.addEventListener('load', () => requestAnimationFrame(finish), {once:true});
  nav.addEventListener('scroll', () => { if (!restoring) remember(); }, {passive:true});
  nav.addEventListener('click', e => { if (e.target.closest('a[href]')) { restoring = false; remember(); } }, true);
  window.addEventListener('pagehide', () => { if (!restoring) remember(); });
  window.addEventListener('pageshow', e => { if (e.persisted) { try { const raw = sessionStorage.getItem(key); if (raw !== null) saved = Number(raw); } catch (_) {} restore(); } });
})();
