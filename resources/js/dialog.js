const open = ($dialog) => {
  $dialog.showModal();
  // The browser focuses the first field or button, which would open highlighted
  $dialog.focus();
};

document.querySelectorAll('[data-dialog-open]').forEach(($button) => {
  $button.addEventListener('click', () => open(document.getElementById($button.dataset.dialogOpen)));
});

document.querySelectorAll('[data-dialog]').forEach(($dialog) => {
  const $form = $dialog.querySelector('form');
  let startedOutside = false;
  let sent = false;

  // The content covers the whole dialog, so only the backdrop has the dialog itself as target.
  // The click must start and end outside: selecting text and releasing outside does not close.
  $dialog.addEventListener('pointerdown', (event) => {
    startedOutside = event.target === $dialog;
  });

  $dialog.addEventListener('click', (event) => {
    if (startedOutside && event.target === $dialog) {
      $dialog.close();
    }
  });

  $dialog.querySelector('[data-dialog-close]').addEventListener('click', () => $dialog.close());
  $dialog.addEventListener('close', () => $form.reset());

  // A second click would send again what the first one already deleted
  $form.addEventListener('submit', (event) => {
    if (sent) {
      event.preventDefault();
    }

    sent = true;
  });

  // The browser can bring this page back as it was left
  window.addEventListener('pageshow', () => {
    sent = false;
  });

  if ('dialogStartsOpen' in $dialog.dataset) {
    open($dialog);
  }
});
