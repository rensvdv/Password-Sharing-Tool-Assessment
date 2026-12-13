// Kopieerknoppen
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const input = document.getElementById(button.dataset.copy);
        input.select();

        let copied = false;
        try {
            await navigator.clipboard.writeText(input.value);
            copied = true;
        } catch {
            // Zonder HTTPS bestaat de clipboard-API niet.
            copied = document.execCommand('copy');
        }

        button.textContent = copied ? 'Gekopieerd' : 'Druk op Ctrl+C';
    });
});

// Aantal keer uitschakelen bij "onbeperkt" en waarschuwen bij "nooit" + "onbeperkt"
const unlimited = document.getElementById('unlimited');

if (unlimited) {
    const views = document.getElementById('max_views');
    const lifetime = document.getElementById('expires_in');
    const warning = document.getElementById('forever-warning');

    const update = () => {
        views.disabled = unlimited.checked;
        warning.hidden = !(unlimited.checked && lifetime.value === 'never');
    };

    unlimited.addEventListener('change', update);
    lifetime.addEventListener('change', update);
    update();
}
