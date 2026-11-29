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
</style>
