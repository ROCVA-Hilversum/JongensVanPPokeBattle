(() => {
  const storageKey = 'monster-battle-scroll-position';
  const saved = sessionStorage.getItem(storageKey);

  if (saved) {
    const [path, view, rawY] = saved.split('|');
    const y = Number(rawY);
    if (path === window.location.pathname && view === document.body.dataset.view && Number.isFinite(y)) {
      requestAnimationFrame(() => window.scrollTo(0, y));
    }
    sessionStorage.removeItem(storageKey);
  }

  window.addEventListener('beforeunload', () => {
    sessionStorage.setItem(storageKey, `${window.location.pathname}|${document.body.dataset.view}|${window.scrollY}`);
  });
})();
