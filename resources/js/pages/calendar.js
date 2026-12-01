import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import srCyrlLocale from '@fullcalendar/core/locales/sr-cyrl';

const element = document.getElementById('calendar');
if (element) {
    const calendarType = element.dataset.calendarType;
    const commonOptions = {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        locale: srCyrlLocale,
    };

    const options = calendarType === 'schedule'
        ? {
            ...commonOptions,
            initialView: 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay',
            },
            firstDay: 1,
            slotMinTime: '07:00:00',
            slotMaxTime: '21:00:00',
            allDaySlot: false,
            height: 'auto',
            events: {
                url: element.dataset.eventsUrl,
                method: 'GET',
                extraParams: {
                    skolska_godina_id: element.dataset.schoolYear,
                    studijski_program_id: element.dataset.studyProgram,
                },
            },
            eventClick: ({ event }) => {
                window.alert(`Предмет: ${event.title}\nПрофесор: ${event.extendedProps.profesor}\nПросторија: ${event.extendedProps.prostorija}\nГрупа: ${event.extendedProps.grupa}`);
            },
        }
        : {
            ...commonOptions,
            initialView: 'dayGridMonth',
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
        };

    new Calendar(element, options).render();
}
