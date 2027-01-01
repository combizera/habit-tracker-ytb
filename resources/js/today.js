// A tab left open since yesterday still shows yesterday: reload it when the person comes back
const $today = document.querySelector('[data-today]');

if ($today) {
  const { today, timezone } = $today.dataset;
  // The en-CA format is the same as the server's: 2026-03-10
  const currentDay = () => new Date().toLocaleDateString('en-CA', { timeZone: timezone });

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && currentDay() > today) {
      window.location.reload();
    }
  });
}
