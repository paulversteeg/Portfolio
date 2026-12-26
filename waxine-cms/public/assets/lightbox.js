// Larger view for talk photos and case images.
//   Click (or Enter / Space on) a photo -> it opens full size in a dialog.
//   Inside the dialog the arrow keys (and the arrow buttons) go to the previous
//   or next image of the same case or talk; keyboard.js leaves them alone then,
//   so they don't jump to another story. They only go to another story again
//   once the dialog is closed.
//   Close with the close button, Escape, or a click next to the photo.
// Works on the photos as the CMS saves them; nothing extra is needed there.
(function () {
  var photos = document.querySelectorAll('.talk img, .case-figure:not(.locked) img');
  if (!photos.length || typeof HTMLDialogElement !== 'function') return;

  var dialog = document.createElement('dialog');
  dialog.className = 'lightbox';
  dialog.setAttribute('aria-label', 'Photo');
  dialog.innerHTML =
    '<figure class="lightbox-figure">' +
      '<img class="lightbox-img" alt="">' +
      '<figcaption class="lightbox-caption"></figcaption>' +
    '</figure>' +
    '<button type="button" class="lightbox-close" aria-label="Close photo">&times;</button>' +
    '<button type="button" class="lightbox-step lightbox-prev" aria-label="Previous image">&lsaquo;</button>' +
    '<button type="button" class="lightbox-step lightbox-next" aria-label="Next image">&rsaquo;</button>';
  document.body.appendChild(dialog);

  var big = dialog.querySelector('.lightbox-img');
  var caption = dialog.querySelector('.lightbox-caption');
  var prevBtn = dialog.querySelector('.lightbox-prev');
  var nextBtn = dialog.querySelector('.lightbox-next');
  var group = [], at = 0;

  // The images you can step through: the photos of the same talk, or all
  // images of the case or story on this page.
  function groupOf(img) {
    var talk = img.closest('.talk');
    var list = talk ? talk.querySelectorAll('img.zoomable')
                    : document.querySelectorAll('.case-figure:not(.locked) img.zoomable');
    return Array.prototype.slice.call(list);
  }

  function titleOf(img) {
    var fig = img.closest('.case-figure');
    if (fig) { var fc = fig.querySelector('figcaption'); return fc ? fc.textContent.trim() : ''; }
    var talk = img.closest('.talk');
    var h2 = talk && talk.querySelector('h2');
    return h2 ? h2.textContent.trim() : '';
  }

  function show(img) {
    big.src = img.currentSrc || img.src;
    big.alt = img.alt || '';
    var title = titleOf(img);
    var subs = img.closest('.talk') ? img.closest('.talk').querySelectorAll('.subtitle') : [];
    var where = Array.prototype.map.call(subs, function (s) { return s.textContent.trim(); })
                     .filter(Boolean).join(' · ');
    caption.textContent = [title, where].filter(Boolean).join(' — ');
    prevBtn.hidden = at <= 0;
    nextBtn.hidden = at >= group.length - 1;
  }

  function open(img) {
    group = groupOf(img);
    at = Math.max(0, group.indexOf(img));
    show(img);
    if (!dialog.open) dialog.showModal();
  }

  function step(d) {
    var i = at + d;
    if (i < 0 || i >= group.length) return;
    at = i;
    show(group[at]);
  }
  prevBtn.addEventListener('click', function () { step(-1); });
  nextBtn.addEventListener('click', function () { step(1); });
  // Arrow keys step through the images while the dialog is open, and never
  // reach the story navigation underneath (see keyboard.js).
  dialog.addEventListener('keydown', function (e) {
    if (e.metaKey || e.ctrlKey || e.altKey) return;
    if (e.key === 'ArrowLeft')  { e.preventDefault(); e.stopPropagation(); step(-1); }
    if (e.key === 'ArrowRight') { e.preventDefault(); e.stopPropagation(); step(1); }
  });

  Array.prototype.forEach.call(photos, function (img) {
    var title = titleOf(img);
    img.classList.add('zoomable');
    img.setAttribute('tabindex', '0');
    img.setAttribute('role', 'button');
    img.setAttribute('aria-label', (img.closest('.case-figure') ? 'Show larger image' : 'Show larger photo') + (title ? ': ' + title : ''));
    img.addEventListener('click', function () { open(img); });
    img.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(img); }
    });
  });

  dialog.querySelector('.lightbox-close').addEventListener('click', function () { dialog.close(); });
  // A click on the dark area around the photo closes it; a click on the photo does not.
  dialog.addEventListener('click', function (e) {
    if (e.target === dialog || e.target.classList.contains('lightbox-figure')) dialog.close();
  });
  dialog.addEventListener('close', function () {
    big.removeAttribute('src');
    // Back on the image you were last looking at, so you keep your place.
    if (group[at]) group[at].focus({ preventScroll: true });
  });
})();
