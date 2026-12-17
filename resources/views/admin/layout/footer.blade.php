<script>
    document.querySelectorAll('dialog[data-confirmation-dialog]').forEach((dialog) => {
        if (typeof dialog.showModal !== 'function') {
            return;
        }

        let activeForm = null;
        let activeSubmitter = null;

        document.querySelectorAll('[data-confirmation-form]').forEach((form) => {
            if (form.dataset.confirmationForm !== dialog.dataset.confirmationDialog) {
                return;
            }

            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmationConfirmed === 'true') {
                    delete form.dataset.confirmationConfirmed;

                    return;
                }

                event.preventDefault();
                activeForm = form;
                activeSubmitter = event.submitter || form.querySelector('[type="submit"]');

                const name = dialog.querySelector('[data-confirmation-name]');
                const detail = dialog.querySelector('[data-confirmation-detail]');

                if (name) {
                    name.textContent = form.dataset.confirmationName || '';
                }

                if (detail) {
                    detail.textContent = form.dataset.confirmationDetail || '';
                }

                dialog.showModal();
            });
        });

        dialog.querySelector('[data-confirmation-cancel]').addEventListener('click', () => dialog.close());
        dialog.querySelector('[data-confirmation-submit]').addEventListener('click', () => {
            if (!activeForm) {
                return;
            }

            const form = activeForm;
            activeForm = null;
            form.dataset.confirmationConfirmed = 'true';
            form.requestSubmit();
        });
        dialog.addEventListener('close', () => {
            activeForm = null;
            activeSubmitter?.focus();
            activeSubmitter = null;
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
</script>
<script>
    document.querySelectorAll('img[data-profile-photo]').forEach((photo) => {
        const showFallback = () => {
            photo.hidden = true;
            const fallback = photo.parentElement.querySelector('[data-profile-fallback]');
            if (fallback) {
                fallback.hidden = false;
            }
        };

        photo.addEventListener('error', showFallback);
        if (photo.complete && photo.naturalWidth === 0) {
            showFallback();
        }
    });
</script>
@stack('scripts')
</body>
</html>
