document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    const confirmation = target?.closest('[data-confirm]');

    if (confirmation && !window.confirm(confirmation.dataset.confirm)) {
        event.preventDefault();
        event.stopPropagation();
    }
}, true);

document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = form instanceof HTMLFormElement ? form.dataset.confirmOnSubmit : null;

    if (message && !window.confirm(message)) {
        event.preventDefault();
        event.stopPropagation();
    }
}, true);

document.addEventListener('change', (event) => {
    const target = event.target;
    if (target instanceof HTMLSelectElement && target.hasAttribute('data-submit-on-change')) {
        target.form?.requestSubmit();
    }
});

document.addEventListener('keydown', (event) => {
    const target = event.target;
    if (event.key === 'Enter' && target instanceof HTMLElement
        && target.tagName !== 'TEXTAREA' && target.closest('[data-prevent-enter]')) {
        event.preventDefault();
    }
});

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;

    const openButton = target.closest('[data-modal-open]');
    if (openButton) {
        document.getElementById(openButton.dataset.modalOpen)?.classList.remove('hidden');
    }

    const closeButton = target.closest('[data-modal-close]');
    if (closeButton) {
        document.getElementById(closeButton.dataset.modalClose)?.classList.add('hidden');
    }

    const submenuButton = target.closest('[data-submenu-toggle]');
    if (submenuButton) {
        event.preventDefault();
        const submenu = document.getElementById(submenuButton.dataset.submenuToggle);
        submenu?.classList.toggle('show');
        submenu?.parentElement?.classList.toggle('open');
    }

    const tabButton = target.closest('[data-switch-tab]');
    if (tabButton) {
        event.preventDefault();
        const selectedTab = tabButton.dataset.switchTab;
        document.getElementById('pdfTab')?.classList.toggle('hidden', selectedTab !== 'pdf');
        document.getElementById('excelTab')?.classList.toggle('hidden', selectedTab !== 'excel');

        for (const tab of ['pdf', 'excel']) {
            const button = document.getElementById(`tab-${tab}`);
            if (!button) continue;
            const selected = tab === selectedTab;
            button.classList.toggle('border-primary-600', selected);
            button.classList.toggle('border-transparent', !selected);
            button.classList.toggle('text-primary-600', selected);
            button.classList.toggle('text-secondary-500', !selected);
        }
    }
});
