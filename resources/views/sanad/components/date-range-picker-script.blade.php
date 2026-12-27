<script src="{{ asset('admin/assets/js/bundle/daterangepicker.bundle.js') }}"></script>
<script>
    (function ($, moment) {
        const isArabic = @json(str_starts_with(app()->getLocale(), 'ar'));
        const labels = {
            custom: @json(__('date_range_custom')),
            today: @json(__('date_range_today')),
            yesterday: @json(__('date_range_yesterday')),
            last7Days: @json(__('date_range_last_7_days')),
            last30Days: @json(__('date_range_last_30_days')),
            last90Days: @json(__('date_range_last_90_days')),
            lastMonth: @json(__('date_range_last_month')),
            allTime: @json(__('date_range_all_time')),
            apply: @json(__('date_range_apply')),
            cancel: @json(__('date_range_cancel')),
            placeholder: @json(__('date_range_placeholder'))
        };
        const arabicMonths = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        const arabicWeekdays = ['ح', 'ن', 'ث', 'ر', 'خ', 'ج', 'س'];

        window.initSanadDateRangePicker = function (selector) {
            const $input = $(selector);
            const today = moment().startOf('day');
            const ranges = {};

            ranges[labels.today] = [today.clone(), today.clone()];
            ranges[labels.yesterday] = [today.clone().subtract(1, 'day'), today.clone().subtract(1, 'day')];
            ranges[labels.last7Days] = [today.clone().subtract(6, 'days'), today.clone()];
            ranges[labels.last30Days] = [today.clone().subtract(29, 'days'), today.clone()];
            ranges[labels.last90Days] = [today.clone().subtract(89, 'days'), today.clone()];
            ranges[labels.lastMonth] = [today.clone().subtract(1, 'month').startOf('month'), today.clone().subtract(1, 'month').endOf('month')];
            ranges[labels.allTime] = [moment('1900-01-01'), today.clone()];

            $input.daterangepicker({
                alwaysShowCalendars: true,
                autoUpdateInput: false,
                linkedCalendars: false,
                showDropdowns: true,
                showCustomRangeLabel: true,
                opens: isArabic ? 'left' : 'right',
                ranges: ranges,
                locale: {
                    direction: isArabic ? 'rtl' : 'ltr',
                    format: 'DD/MM/YYYY',
                    separator: ' – ',
                    applyLabel: labels.apply,
                    cancelLabel: labels.cancel,
                    customRangeLabel: labels.custom,
                    daysOfWeek: isArabic ? arabicWeekdays : moment.weekdaysMin(),
                    monthNames: isArabic ? arabicMonths : moment.months(),
                    firstDay: 0
                }
            }, function (start, end, label) {
                const allTime = label === labels.allTime;
                const startField = $($input.attr('data-start-field'));
                const endField = $($input.attr('data-end-field'));

                startField.val(allTime ? '' : start.format('YYYY-MM-DD'));
                endField.val(allTime ? '' : end.format('YYYY-MM-DD'));
                $input.val(allTime ? labels.allTime : start.format('DD/MM/YYYY') + ' – ' + end.format('DD/MM/YYYY'));
            });

            $input.attr('placeholder', labels.placeholder);
            // The field only displays the picked range, so keep the phone keyboard
            // from opening over the picker.
            $input.attr('readonly', true);
        };
    })(jQuery, window.moment);
</script>
