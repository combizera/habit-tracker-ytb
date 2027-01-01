document.querySelectorAll('[data-dialog-open]').forEach(($button) => {
  const $dialog = document.getElementById($button.dataset.dialogOpen);
  let startedOutside = false;

  $button.addEventListener('click', () => {
    $dialog.showModal();
    // O navegador foca o primeiro botão, que abriria destacado
    $dialog.focus();
  });

  // O conteúdo cobre o diálogo inteiro, então só o fundo tem o próprio diálogo como alvo.
  // O clique precisa começar e terminar fora: selecionar um texto e soltar fora não fecha.
  $dialog.addEventListener('pointerdown', (event) => {
    startedOutside = event.target === $dialog;
  });

  $dialog.addEventListener('click', (event) => {
    if (startedOutside && event.target === $dialog) {
      $dialog.close();
    }
  });
});
