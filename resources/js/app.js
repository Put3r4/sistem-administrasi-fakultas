import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

// Daftarkan lokal Bahasa Indonesia sebagai bawaan flatpickr
flatpickr.localize(Indonesian);

window.Alpine = Alpine;
window.flatpickr = flatpickr;

// Utilitas global inisialisasi flatpickr untuk Alpine.js
window.initDatePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        dateFormat: 'd/m/Y',
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

window.initTimePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        enableTime: true,
        noCalendar: true,
        dateFormat: 'H:i',
        time_24hr: true,
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

window.initDateRangePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        mode: 'range',
        dateFormat: 'd/m/Y',
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

window.initDateTimePicker = (element, options = {}) => {
    return flatpickr(element, {
        locale: Indonesian,
        enableTime: true,
        dateFormat: 'd/m/Y H:i',
        time_24hr: true,
        allowInput: true,
        disableMobile: true,
        ...options,
    });
};

Alpine.start();
