document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-copy-link]');
  if (!button) return;
  try {
    await navigator.clipboard.writeText(button.dataset.copyLink);
    button.textContent = 'Tautan disalin';
  } catch {
    window.prompt('Salin tautan berita', button.dataset.copyLink);
  }
});
