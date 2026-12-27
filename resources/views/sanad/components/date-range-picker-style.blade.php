<link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/daterangepicker.min.css') }}">
<style>
    .daterangepicker {
        z-index: 1065;
        font-family: inherit;
    }

    .daterangepicker td.active,
    .daterangepicker td.active:hover,
    .daterangepicker .ranges li.active {
        background-color: var(--bs-primary, #2d71f0);
        border-color: transparent;
        color: #fff;
    }

    .daterangepicker .ranges li:hover {
        background-color: var(--bs-primary-light, #eaf0f9);
        color: inherit;
    }

    .crm-date-range-input {
        background-color: var(--bs-body-bg, #fff);
        cursor: pointer;
    }
    /* Phones: keep the quick ranges beside a single calendar instead of stacking
       the ranges above two full calendars (the stock file stacks below 730px). */
    @media (max-width: 729.98px) {
        .daterangepicker.show-ranges {
            width: min(348px, calc(100vw - 16px));
        }

        .daterangepicker.show-ranges .ranges {
            float: right;
            width: 96px;
            margin: 4px;
            max-height: min(360px, calc(100vh - 170px));
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .daterangepicker.show-ranges .ranges ul {
            width: 100%;
        }

        .daterangepicker.show-ranges .ranges li {
            padding: 4px 5px;
            font-size: 10px;
            line-height: 1.2;
        }

        .daterangepicker.show-ranges .drp-calendar {
            float: left;
            clear: none !important;
            width: calc(100% - 108px);
            max-width: none;
            padding: 8px 0 8px 4px;
        }

        .daterangepicker.show-ranges .drp-calendar.right {
            display: none !important;
        }

        .daterangepicker.show-ranges .drp-calendar.left .calendar-table {
            border: none;
            padding: 0;
        }

        .daterangepicker.show-ranges .calendar-table th,
        .daterangepicker.show-ranges .calendar-table td {
            min-width: 30px;
            width: 30px;
        }
    }
    /* Dark mode: the bundled picker ships light-only colours, so mirror the CRM's dark palette. */
    [data-pc-theme="dark"] .daterangepicker {
        background-color: var(--sanad-surface, #112240);
        border-color: var(--sanad-border, #1b3458);
        color: var(--sanad-ink, #dce8f8);
        box-shadow: var(--sanad-shadow-md, 0 12px 32px rgba(0, 0, 0, .44));
    }

    [data-pc-theme="dark"] .daterangepicker:before {
        border-bottom-color: var(--sanad-border, #1b3458);
    }

    [data-pc-theme="dark"] .daterangepicker:after {
        border-bottom-color: var(--sanad-surface, #112240);
    }

    [data-pc-theme="dark"] .daterangepicker.drop-up:before {
        border-top-color: var(--sanad-border, #1b3458);
        border-bottom-color: transparent;
    }

    [data-pc-theme="dark"] .daterangepicker.drop-up:after {
        border-top-color: var(--sanad-surface, #112240);
        border-bottom-color: transparent;
    }

    [data-pc-theme="dark"] .daterangepicker .calendar-table {
        background-color: transparent;
        border-color: transparent;
    }

    [data-pc-theme="dark"] .daterangepicker td.off,
    [data-pc-theme="dark"] .daterangepicker td.off.in-range,
    [data-pc-theme="dark"] .daterangepicker td.off.start-date,
    [data-pc-theme="dark"] .daterangepicker td.off.end-date,
    [data-pc-theme="dark"] .daterangepicker td.week,
    [data-pc-theme="dark"] .daterangepicker th.week {
        background-color: transparent;
        color: var(--sanad-muted, #7d9ab8);
    }

    [data-pc-theme="dark"] .daterangepicker td.in-range {
        background-color: color-mix(in srgb, var(--sanad-dark-accent, #38d39b) 18%, var(--sanad-surface, #112240));
        color: var(--sanad-ink, #dce8f8);
    }

    [data-pc-theme="dark"] .daterangepicker td.available:hover,
    [data-pc-theme="dark"] .daterangepicker th.available:hover {
        background-color: rgba(255, 255, 255, .08);
        color: var(--sanad-ink, #dce8f8);
    }

    [data-pc-theme="dark"] .daterangepicker td.active,
    [data-pc-theme="dark"] .daterangepicker td.active:hover {
        background-color: var(--sanad-dark-accent, #38d39b);
        color: #06231a;
    }

    [data-pc-theme="dark"] .daterangepicker .calendar-table .prev span,
    [data-pc-theme="dark"] .daterangepicker .calendar-table .next span {
        border-color: var(--sanad-ink, #dce8f8);
    }

    [data-pc-theme="dark"] .daterangepicker select.monthselect,
    [data-pc-theme="dark"] .daterangepicker select.yearselect {
        border: 1px solid var(--sanad-border, #1b3458);
        background-color: var(--sanad-surface-subtle, #0d1f3c);
        color: var(--sanad-ink, #dce8f8);
    }

    [data-pc-theme="dark"] .daterangepicker .ranges li {
        color: var(--sanad-ink, #dce8f8);
    }

    [data-pc-theme="dark"] .daterangepicker .ranges li:hover {
        background-color: rgba(255, 255, 255, .08);
        color: var(--sanad-ink, #dce8f8);
    }

    [data-pc-theme="dark"] .daterangepicker .ranges li.active {
        background-color: var(--sanad-dark-accent, #38d39b);
        color: #06231a;
    }

    [data-pc-theme="dark"] .daterangepicker .drp-buttons {
        border-top-color: var(--sanad-border, #1b3458);
    }

    [data-pc-theme="dark"] .daterangepicker .drp-selected {
        color: var(--sanad-muted, #7d9ab8);
    }

    [data-pc-theme="dark"] .daterangepicker .btn-default {
        border-color: var(--sanad-border, #1b3458);
        background-color: transparent;
        color: var(--sanad-ink, #dce8f8);
    }
</style>
