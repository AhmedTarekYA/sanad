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
            max-height: 300px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .daterangepicker.show-ranges .ranges ul {
            width: 100%;
        }

        .daterangepicker.show-ranges .ranges li {
            padding: 6px;
            font-size: 11px;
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
</style>
