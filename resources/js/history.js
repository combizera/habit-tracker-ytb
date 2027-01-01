// On a phone the year does not fit, so it opens on today, or on the end of a past year
document.querySelectorAll('[data-history]').forEach(($grid) => {
  const $today = $grid.querySelector('[data-history-today]');

  $grid.scrollLeft = $today
    ? $today.getBoundingClientRect().right - $grid.getBoundingClientRect().right + 24
    : $grid.scrollWidth;
});
