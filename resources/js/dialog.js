document.querySelectorAll('[data-dialog-open]').forEach(($button) => {
  $button.addEventListener('click', () => {
    const $dialog = document.getElementById($button.dataset.dialogOpen);

    $dialog.showModal();
    // O navegador foca o primeiro botão, que abriria destacado
    $dialog.focus();
  });
});
