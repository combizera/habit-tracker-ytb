import { showToast } from './toast.js';

const SESSION_EXPIRED = [401, 419];

document.querySelectorAll('[data-habit-check]').forEach(($form) => {
  const $checkbox = $form.querySelector('input[type=checkbox]');
  // What the server sent, even if the person clicked before this script loaded
  let saved = $checkbox.defaultChecked;
  let saving = false;

  const send = async (completed) => {
    const body = new FormData($form);
    body.set('completed', completed ? '1' : '0');

    const response = await fetch($form.action, {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body,
      // Finishes even if the person leaves the page right after the click
      keepalive: true,
    });

    if (!response.ok) {
      throw Object.assign(new Error('The habit was not saved'), { status: response.status });
    }
  };

  // One request at a time: clicks made meanwhile only change the state to send next
  const save = async () => {
    if (saving) {
      return;
    }

    saving = true;

    try {
      while ($checkbox.checked !== saved) {
        const completed = $checkbox.checked;
        await send(completed);
        saved = completed;
      }

      if (saved) {
        showToast('success', 'Hábito concluído 👏');
      } else {
        showToast('warning', 'Hábito desmarcado');
      }
    } catch (error) {
      $checkbox.checked = saved;
      showToast('error', SESSION_EXPIRED.includes(error.status)
        ? 'Sua sessão expirou. Atualize a página para continuar.'
        : 'Não foi possível salvar. Tente de novo.');
    } finally {
      saving = false;
    }
  };

  $checkbox.addEventListener('change', save);
  $form.addEventListener('submit', (event) => event.preventDefault());

  if ($checkbox.checked !== saved) {
    save();
  }
});
