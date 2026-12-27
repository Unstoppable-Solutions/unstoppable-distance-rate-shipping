/**
 * Delivery Calendar JavaScript
 *
 * Custom calendar picker for delivery date selection.
 */
(function($) {
    'use strict';

    var UDRS_Calendar = {
        currentMonth: null,
        currentYear: null,
        selectedDate: null,
        blockedDays: [],
        blockedDates: [],
        minDate: null,
        maxDate: null,

        init: function() {
            if (!$('#udrs-delivery-date-wrapper').length) {
                return;
            }

            this.blockedDays = udrs_calendar.blocked_days || [];
            this.blockedDates = udrs_calendar.blocked_dates || [];
            this.minDate = udrs_calendar.min_date ? new Date(udrs_calendar.min_date) : new Date();
            this.maxDate = udrs_calendar.max_date ? new Date(udrs_calendar.max_date) : null;
            this.selectedDate = udrs_calendar.selected_date || null;

            var today = new Date();
            this.currentMonth = today.getMonth();
            this.currentYear = today.getFullYear();

            // If we have a selected date, start on that month
            if (this.selectedDate) {
                var selected = new Date(this.selectedDate);
                this.currentMonth = selected.getMonth();
                this.currentYear = selected.getFullYear();
            }

            this.render();
            this.bindEvents();
        },

        bindEvents: function() {
            var self = this;

            $(document).on('click', '.udrs-cal-prev', function() {
                self.prevMonth();
            });

            $(document).on('click', '.udrs-cal-next', function() {
                self.nextMonth();
            });

            $(document).on('click', '.udrs-cal-day:not(.disabled):not(.empty)', function() {
                var date = $(this).data('date');
                self.selectDate(date);
            });

            // Re-init after checkout update
            $(document.body).on('updated_checkout', function() {
                self.render();
            });
        },

        render: function() {
            this.renderMonthYear();
            this.renderDays();
            this.updateNavButtons();
        },

        renderMonthYear: function() {
            var monthName = udrs_calendar.months[this.currentMonth];
            $('.udrs-cal-month-year').text(monthName + ' ' + this.currentYear);
        },

        renderDays: function() {
            var $container = $('.udrs-cal-days');
            $container.empty();

            var firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();
            var daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
            var today = new Date();
            today.setHours(0, 0, 0, 0);

            // Empty cells before first day
            for (var i = 0; i < firstDay; i++) {
                $container.append('<div class="udrs-cal-day empty"></div>');
            }

            // Days of month
            for (var day = 1; day <= daysInMonth; day++) {
                var date = new Date(this.currentYear, this.currentMonth, day);
                var dateStr = this.formatDate(date);
                var classes = ['udrs-cal-day'];

                // Check if today
                if (date.getTime() === today.getTime()) {
                    classes.push('today');
                }

                // Check if selected
                if (this.selectedDate === dateStr) {
                    classes.push('selected');
                }

                // Check if available
                if (this.isDateAvailable(date)) {
                    classes.push('available');
                } else {
                    classes.push('disabled');
                }

                var $day = $('<div>')
                    .addClass(classes.join(' '))
                    .attr('data-date', dateStr)
                    .text(day);

                $container.append($day);
            }
        },

        isDateAvailable: function(date) {
            var dateStr = this.formatDate(date);
            var dayOfWeek = date.getDay();
            var today = new Date();
            today.setHours(0, 0, 0, 0);

            // Check if in past
            if (date < today) {
                return false;
            }

            // Check min date
            if (this.minDate && date < this.minDate) {
                return false;
            }

            // Check max date
            if (this.maxDate && date > this.maxDate) {
                return false;
            }

            // Check blocked weekdays
            if (this.blockedDays.indexOf(dayOfWeek) !== -1 ||
                this.blockedDays.indexOf(String(dayOfWeek)) !== -1) {
                return false;
            }

            // Check blocked dates
            if (this.blockedDates.indexOf(dateStr) !== -1) {
                return false;
            }

            return true;
        },

        formatDate: function(date) {
            var year = date.getFullYear();
            var month = String(date.getMonth() + 1).padStart(2, '0');
            var day = String(date.getDate()).padStart(2, '0');
            return year + '-' + month + '-' + day;
        },

        prevMonth: function() {
            this.currentMonth--;
            if (this.currentMonth < 0) {
                this.currentMonth = 11;
                this.currentYear--;
            }
            this.render();
        },

        nextMonth: function() {
            this.currentMonth++;
            if (this.currentMonth > 11) {
                this.currentMonth = 0;
                this.currentYear++;
            }
            this.render();
        },

        updateNavButtons: function() {
            var today = new Date();
            var $prev = $('.udrs-cal-prev');
            var $next = $('.udrs-cal-next');

            // Disable prev if viewing current month
            if (this.currentYear === today.getFullYear() &&
                this.currentMonth === today.getMonth()) {
                $prev.prop('disabled', true);
            } else {
                $prev.prop('disabled', false);
            }

            // Disable next if beyond max date
            if (this.maxDate) {
                var nextMonth = new Date(this.currentYear, this.currentMonth + 1, 1);
                if (nextMonth > this.maxDate) {
                    $next.prop('disabled', true);
                } else {
                    $next.prop('disabled', false);
                }
            }
        },

        selectDate: function(dateStr) {
            var self = this;
            this.selectedDate = dateStr;

            // Update visual selection
            $('.udrs-cal-day').removeClass('selected');
            $('.udrs-cal-day[data-date="' + dateStr + '"]').addClass('selected');

            // Update hidden input
            $('#udrs_delivery_date').val(dateStr);

            // Update display text
            var displayDate = this.formatDisplayDate(dateStr);
            $('.udrs-selected-date').html(
                '<strong>' + udrs_calendar.i18n.selected + '</strong> ' +
                '<span class="udrs-date-display">' + displayDate + '</span>'
            );

            // Save via AJAX
            $.ajax({
                url: udrs_calendar.ajax_url,
                type: 'POST',
                data: {
                    action: 'udrs_set_delivery_date',
                    nonce: udrs_calendar.nonce,
                    date: dateStr
                },
                success: function(response) {
                    if (!response.success) {
                        console.error('UDRS: Failed to set delivery date');
                    }
                }
            });
        },

        formatDisplayDate: function(dateStr) {
            var date = new Date(dateStr + 'T00:00:00');
            var options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            return date.toLocaleDateString(undefined, options);
        }
    };

    $(document).ready(function() {
        UDRS_Calendar.init();
    });

})(jQuery);
