<script>
document.addEventListener('change', event => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;
    if ([...input.files].some(file => file.size > 3 * 1024 * 1024)) {
        input.value = '';
        input.setCustomValidity(@json(__('لا يمكن رفع ملف أكبر من 3 ميغا.')));
        input.reportValidity();
    } else input.setCustomValidity('');
});
</script>
