<dialog class="receipt-preview-dialog" data-receipt-dialog aria-label="Bukti">
    <div class="receipt-preview-head">
        <strong>Bukti</strong>
        <button type="button" data-receipt-close aria-label="Tutup pratinjau">×</button>
    </div>
    <div class="receipt-preview-body">
        <img data-receipt-image alt="Bukti transaksi" hidden>
        <iframe data-receipt-pdf title="Bukti" hidden></iframe>
    </div>
</dialog>

<style>
    .receipt-preview-trigger{border:0;padding:0;background:transparent;color:#1769aa;font:inherit;font-weight:700;text-decoration:underline;cursor:pointer}
    .receipt-preview-dialog{width:min(92vw,720px);max-height:90vh;padding:0;border:0;border-radius:14px;background:#fff;box-shadow:0 24px 70px #102a3b40}
    .receipt-preview-dialog::backdrop{background:#102a3b99}
    .receipt-preview-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid #e6ecf2;color:#23374a}
    .receipt-preview-head button{width:38px;height:38px;border:0;border-radius:9px;background:#edf3f7;color:#344a5d;font-size:24px;line-height:1;cursor:pointer}
    .receipt-preview-body{min-height:320px;padding:16px;background:#f4f7fb}
    .receipt-preview-body img,.receipt-preview-body iframe{display:block;width:100%;max-height:70vh;border:0;border-radius:10px;background:#fff}
    .receipt-preview-body img{height:auto;object-fit:contain}
    .receipt-preview-body iframe{height:70vh}
</style>

<script>
    (() => {
        const dialog = document.querySelector('[data-receipt-dialog]');
        if (!dialog) return;

        const image = dialog.querySelector('[data-receipt-image]');
        const pdf = dialog.querySelector('[data-receipt-pdf]');
        const close = dialog.querySelector('[data-receipt-close]');

        document.querySelectorAll('[data-receipt-preview]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const url = trigger.dataset.receiptUrl;
                const kind = trigger.dataset.receiptKind;
                image.hidden = kind !== 'image';
                pdf.hidden = kind !== 'pdf';

                if (kind === 'image') {
                    image.src = url;
                    pdf.removeAttribute('src');
                } else {
                    pdf.src = url;
                    image.removeAttribute('src');
                }

                if (typeof dialog.showModal === 'function') dialog.showModal();
                else dialog.setAttribute('open', '');
            });
        });

        close?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    })();
</script>
