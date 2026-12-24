(() => {
  const editor = document.getElementById('news-editor');
  const field = document.getElementById('content');
  if (!editor || !field) return;
  editor.hidden = false;
  field.hidden = true;
  const sync = () => { field.value = editor.innerHTML; };
  editor.addEventListener('input', sync);
  editor.addEventListener('paste', (event) => {
    event.preventDefault();
    const selection = window.getSelection();
    if (!selection || !selection.rangeCount) return;
    const range = selection.getRangeAt(0);
    const text = event.clipboardData.getData('text/plain');
    range.deleteContents();
    const fragment = document.createDocumentFragment();
    let last;
    text.split(/\r?\n/).forEach((line, index) => {
      if (index) fragment.append(document.createElement('br'));
      last = document.createTextNode(line);
      fragment.append(last);
    });
    range.insertNode(fragment);
    if (last) {
      range.setStartAfter(last);
      range.collapse(true);
      selection.removeAllRanges();
      selection.addRange(range);
    }
    sync();
  });
  field.form.addEventListener('submit', sync);
})();
