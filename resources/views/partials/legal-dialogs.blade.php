<dialog class="legal-dialog" id="terms-dialog" aria-labelledby="terms-dialog-title">
    <div class="legal-dialog-header">
        <h2 id="terms-dialog-title">Terms of Use</h2>
        <button type="button" class="legal-dialog-icon-close" aria-label="Close Terms of Use" data-dialog-close>&times;</button>
    </div>
    <div class="legal-dialog-content">
        @include('legal.content.terms')
    </div>
    <div class="legal-dialog-actions">
        <button type="button" class="legal-button legal-button-secondary" data-dialog-close>I Understand / Close</button>
        <button type="button" class="legal-button legal-button-primary" data-dialog-accept>Accept &amp; Close</button>
    </div>
</dialog>

<dialog class="legal-dialog" id="privacy-dialog" aria-labelledby="privacy-dialog-title">
    <div class="legal-dialog-header">
        <h2 id="privacy-dialog-title">Privacy Policy</h2>
        <button type="button" class="legal-dialog-icon-close" aria-label="Close Privacy Policy" data-dialog-close>&times;</button>
    </div>
    <div class="legal-dialog-content">
        @include('legal.content.privacy')
    </div>
    <div class="legal-dialog-actions">
        <button type="button" class="legal-button legal-button-secondary" data-dialog-close>I Understand / Close</button>
        <button type="button" class="legal-button legal-button-primary" data-dialog-accept>Accept &amp; Close</button>
    </div>
</dialog>

<script>
document.addEventListener('click', event => {
    const link = event.target.closest('[data-legal-dialog]');
    if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    const dialog = document.getElementById(link.dataset.legalDialog);
    if (!dialog || typeof dialog.showModal !== 'function') return;

    event.preventDefault();
    dialog.showModal();
});

document.querySelectorAll('.legal-dialog').forEach(dialog => {
    dialog.querySelectorAll('[data-dialog-close]').forEach(button => {
        button.addEventListener('click', () => dialog.close());
    });

    dialog.querySelector('[data-dialog-accept]')?.addEventListener('click', () => {
        if (dialog.id === 'terms-dialog') {
            const terms = document.getElementById('terms');
            if (terms) terms.checked = true;
        }
        dialog.close();
    });
});
</script>
