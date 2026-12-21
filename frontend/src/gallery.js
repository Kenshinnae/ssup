for (const grid of document.querySelectorAll('.ss-photo-grid')) {
  const photos = [...grid.querySelectorAll('a[data-photo]')];
  if (!window.HTMLDialogElement?.prototype.showModal) continue;
  grid.addEventListener('click', event => {
    const link = event.target.closest('a[data-photo]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const viewer = document.createElement('dialog');
    viewer.className = 'ss-lightbox';
    viewer.setAttribute('aria-label', 'Photo gallery');
    viewer.innerHTML = '<img alt=""><p aria-live="polite"></p><nav><button aria-label="Previous photo">←</button><button aria-label="Close gallery" autofocus>×</button><button aria-label="Next photo">→</button></nav>';
    const [prev,close,next] = viewer.querySelectorAll('button');
    const image = viewer.querySelector('img');
    let current = photos.indexOf(link);
    function show(delta) {
      current = (current + delta + photos.length) % photos.length;
      const anchor = photos[current];
      image.src = anchor.href;
      image.alt = anchor.querySelector('img').alt;
      viewer.querySelector('p').textContent = anchor.dataset.photo;
    }
    if (photos.length < 2) { prev.remove(); next.remove(); }
    prev.onclick = () => show(-1);
    next.onclick = () => show(1);
    close.onclick = () => viewer.close();
    viewer.onkeydown = e => {
      if (e.key === 'ArrowRight') show(1);
      if (e.key === 'ArrowLeft') show(-1);
    };
    viewer.onclick = e => { if (e.target === viewer) viewer.close(); };
    viewer.onclose = () => { viewer.remove(); link.focus({preventScroll:true}); };
    document.body.append(viewer);
    show(0);
    viewer.showModal();
  });
}
