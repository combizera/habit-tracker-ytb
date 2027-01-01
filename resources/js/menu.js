// The menu is a native <details>: it opens without this file, which only closes it
document.querySelectorAll('[data-menu]').forEach(($menu) => {
  const close = () => {
    $menu.open = false;
  };

  document.addEventListener('click', (event) => {
    if (!$menu.contains(event.target)) {
      close();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && $menu.open) {
      close();
      $menu.querySelector('summary').focus();
    }
  });

  // Tab went past the last item. Without a next target the focus only left the window.
  $menu.addEventListener('focusout', (event) => {
    if (event.relatedTarget && !$menu.contains(event.relatedTarget)) {
      close();
    }
  });

  // The link to the GitHub opens another tab, and the browser can bring this page back as it was left
  $menu.addEventListener('click', (event) => {
    if (event.target.closest('a')) {
      close();
    }
  });

  window.addEventListener('pageshow', close);
});
