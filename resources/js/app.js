import './bootstrap';
import Alpine from 'alpinejs';
import DataTable from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import srCyrlLocale from '@fullcalendar/core/locales/sr-cyrl';

window.Alpine = Alpine;
Alpine.start();

const calendarElement = document.getElementById('calendar');
if (calendarElement) {
    const calendar = new Calendar(calendarElement, {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        initialView: 'dayGridMonth',
        locale: srCyrlLocale,
        headerToolbar: {
            left: 'dayGridDay,dayGridWeek,dayGridMonth',
            center: 'title',
            right: 'today prev,next',
        },
        editable: true,
        fixedWeekCount: false,
        height: 600,
        eventSources: [{
            url: '/kalendar/eventSource',
            color: 'blue',
            textColor: 'white',
        }],
        eventClick: ({ event }) => {
            window.location.href = `/kalendar/editRok/${encodeURIComponent(event.id)}`;
        },
    });
    calendar.render();
}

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

    input.addEventListener('input', () => {
        target.value = input.value;
    });
    target.value = input.value;
});

window.initializeDataTable = (selector) => {
    const table = document.querySelector(selector);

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
