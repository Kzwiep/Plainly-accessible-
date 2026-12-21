/* Plainly Plugins: tap or click any screenshot to see it full size. */
(function () {
  if (typeof HTMLDialogElement !== 'function') {
    return;
  }
  var shots = document.querySelectorAll('main img[alt]:not([alt=""]):not([src*="icon"])');
  if (!shots.length) {
    return;
  }

  var dialog = document.createElement('dialog');
  dialog.className = 'zoom-dialog';
  dialog.setAttribute('aria-label', 'Screenshot, full size');
  dialog.innerHTML =
    '<button type="button" class="zoom-close">Close<span aria-hidden="true"> \u00d7</span></button>' +
    '<figure><img alt=""><figcaption></figcaption></figure>';
  document.body.appendChild(dialog);
  var big = dialog.querySelector('img');
  var caption = dialog.querySelector('figcaption');

  dialog.querySelector('.zoom-close').addEventListener('click', function () {
    dialog.close();
  });
  // A click on the dark area around the picture closes it too.
  dialog.addEventListener('click', function (event) {
    if (event.target === dialog) {
      dialog.close();
    }
  });
  dialog.addEventListener('close', function () {
    document.documentElement.classList.remove('zoom-open');
  });

  Array.prototype.forEach.call(shots, function (img) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'zoom-btn';
    button.setAttribute('aria-haspopup', 'dialog');
    img.parentNode.insertBefore(button, img);
    button.appendChild(img);
    var hint = document.createElement('span');
    hint.className = 'zoom-hint';
    hint.innerHTML = '<span aria-hidden="true">\u2922 </span>Enlarge<span class="sr"> screenshot</span>';
    button.appendChild(hint);

    button.addEventListener('click', function () {
      big.src = img.currentSrc || img.src;
      caption.textContent = img.alt;
      document.documentElement.classList.add('zoom-open');
      dialog.showModal();
      dialog.querySelector('.zoom-close').focus();
    });
  });
}());
