import './bootstrap';
import Alpine from 'alpinejs';
import DataTable from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';
import { initializeDateMasks } from './modules/date-mask.js';
import './modules/ajax-loader.js';
import './modules/ui-actions.js';
import { initializePageInteractions } from './pages/forms.js';

window.Alpine = Alpine;
Alpine.start();

window.toIsoDate = (displayDate) => {
    const value = displayDate.trim();
    const isoDate = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    let day;
    let month;
    let year;

    if (isoDate) {
        [, year, month, day] = isoDate;
    } else {
        const parts = value.replace(/\.$/, '').split('.');
        if (parts.length !== 3 || parts.some((part) => !/^\d+$/.test(part))) {
            return '';
        }

        [day, month, year] = parts;
    }

    day = Number(day);
    month = Number(month);
    year = Number(year);
    const date = new Date(Date.UTC(year, month - 1, day));
    if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
        return '';
    }

    return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
};

document.querySelectorAll('[data-date-target]').forEach((input) => {
    const target = document.getElementById(input.dataset.dateTarget);
    if (!target) {
        return;
    }

    const updateTarget = () => {
        target.value = input.type === 'date' ? input.value : window.toIsoDate(input.value);
    };

    input.addEventListener('input', updateTarget);
    updateTarget();
});

window.initializeDataTable = (selector) => {
    const table = typeof selector === 'string' ? document.querySelector(selector) : selector;

    if (table && !DataTable.isDataTable(table)) {
        new DataTable(table, {
            order: [],
            language: {
                processing: 'Процесирање у току...',
                lengthMenu: 'Прикажи _MENU_ елемената',
                zeroRecords: 'Није пронађен ниједан резултат',
                info: 'Приказ _START_ до _END_ од укупно _TOTAL_ елемената',
                infoEmpty: 'Приказ 0 до 0 од укупно 0 елемената',
                infoFiltered: '(филтрирано од укупно _MAX_ елемената)',
                search: 'Претрага:',
                paginate: {
                    first: 'Почетна',
                    previous: 'Претходна',
                    next: 'Следећа',
                    last: 'Последња',
                },
            },
        });
    }
};

document.querySelectorAll('[data-datatable]').forEach((table) => {
    window.initializeDataTable(table);
});

window.request = async (url, { method = 'GET', data = {}, responseType = 'json' } = {}) => {
    const requestUrl = new URL(url, window.location.origin);
    const options = {
        method,
        headers: {
            Accept: responseType === 'json' ? 'application/json' : 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
    };

    if (method.toUpperCase() === 'GET') {
        for (const [key, value] of Object.entries(data)) {
            requestUrl.searchParams.set(key, value);
        }
    } else {
        const body = new URLSearchParams();
        for (const [key, value] of Object.entries(data)) {
            body.set(key, value);
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            ?? document.querySelector('input[name="_token"]')?.value;
        if (csrfToken && !body.has('_token')) {
            body.set('_token', csrfToken);
        }
        options.body = body;
    }

    document.dispatchEvent(new Event('fzs:request-start'));
    try {
        const response = await fetch(requestUrl, options);
        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`);
        }

        return await (responseType === 'json' ? response.json() : response.text());
    } finally {
        document.dispatchEvent(new Event('fzs:request-end'));
    }
};

initializeDateMasks();
initializePageInteractions();

const themeToggle = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
if (themeToggle && themeIcon) {
    const updateThemeIcon = (theme) => {
        themeIcon.classList.toggle('fa-moon', theme !== 'dark');
        themeIcon.classList.toggle('fa-sun', theme === 'dark');
    };

    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
        updateThemeIcon('dark');
    }

    themeToggle.addEventListener('click', () => {
        const theme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        updateThemeIcon(theme);
    });
}

const sidebarToggle = document.getElementById('sidebarToggle');
if (sidebarToggle && !sidebarToggle.hasAttribute('@click')) {
    sidebarToggle.addEventListener('click', () => {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;
        sidebar.classList.toggle('hidden');
        sidebar.classList.toggle('block');
        sidebar.classList.toggle('fixed');
        sidebar.classList.toggle('z-50');
    });
}

if (document.getElementById('calendar')) {
    import('./pages/calendar.js');
}

if (document.getElementById('prediction-statistics-data')) {
    import('./pages/prediction-statistics.js');
}

if (document.getElementById('chatForm')) {
    import('./pages/chatbot.js');
}
