document.querySelectorAll('[data-dialog-open]').forEach(($button) => {
  const $dialog = document.getElementById($button.dataset.dialogOpen);
  let startedOutside = false;

  $button.addEventListener('click', () => {
    $dialog.showModal();
    // The browser focuses the first button, which would open highlighted
    $dialog.focus();
  });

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
});
