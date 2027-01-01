const DURATION = 3500;

const removeLater = ($toast) => setTimeout(() => $toast.remove(), DURATION);

export const showError = (message) => {
  document.querySelectorAll('[data-toast]').forEach(($toast) => $toast.remove());

  const $toast = document.getElementById('toast-error').content.firstElementChild.cloneNode(true);
  document.body.append($toast);
  // Written after it is on the page, so screen readers announce it
  $toast.querySelector('[data-toast-message]').textContent = message;

  removeLater($toast);
};

document.querySelectorAll('[data-toast]').forEach(removeLater);
