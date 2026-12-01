let activeRequests = 0;
let loader;

function showLoader() {
    if (!loader) {
        loader = document.createElement('div');
        loader.id = 'ajax-loader';
        loader.className = 'fixed inset-0 flex items-center justify-center bg-black/10';
        loader.style.zIndex = '9999';
        loader.setAttribute('role', 'status');
        loader.setAttribute('aria-live', 'polite');

        const panel = document.createElement('div');
        panel.className = 'bg-white/90 backdrop-blur-sm rounded-xl shadow-xl px-8 py-6 text-center border border-secondary-200';
        const icon = document.createElement('i');
        icon.className = 'fas fa-spinner fa-spin fa-3x text-primary-600';
        icon.setAttribute('aria-hidden', 'true');
        const message = document.createElement('div');
        message.className = 'mt-3 text-sm text-secondary-500';
        message.textContent = 'Учитавање...';

        panel.append(icon, message);
        loader.append(panel);
        document.body.append(loader);
    }

    loader.hidden = false;
}

document.addEventListener('fzs:request-start', () => {
    activeRequests += 1;
    showLoader();
});

document.addEventListener('fzs:request-end', () => {
    activeRequests = Math.max(0, activeRequests - 1);
    if (activeRequests === 0 && loader) {
        loader.hidden = true;
    }
});
