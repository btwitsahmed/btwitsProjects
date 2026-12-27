// Saves each tick right away. Without JavaScript the Save button does the same.
const form = document.getElementById('checklist');
const saved = document.getElementById('saved');
let last = Promise.resolve();

form.classList.add('saves-itself');
form.addEventListener('change', (event) => {
    if (event.target.tagName === 'SELECT') {
        // Another answer means another list. Wait for ticks that are still being saved.
        last.finally(() => form.submit());
        return;
    }
    document.getElementById('ready').textContent = form.querySelectorAll('input[type=checkbox]:checked').length;
    saved.textContent = 'Saving';
    const data = new FormData(form);
    data.append('quiet', '1');
    // One after the other, or an older request could arrive last and undo a tick.
    last = last.then(() => fetch(form.action, { method: 'POST', body: data })).then((answer) => {
        saved.textContent = answer.ok ? 'Saved' : 'Not saved. Reload the page and try again.';
    }).catch(() => {
        saved.textContent = 'Not saved. Check your connection.';
    });
});
