(function ($) {
    "use strict";

    class CalendarApp {
        constructor() {
            this.$body = $("body");
            this.$modal = $('#event-modal');
            this.$event = $('#external-events div.external-event');
            this.$calendar = $('#calendar');
            this.$saveCategoryBtn = $('.save-category');
            this.$categoryForm = $('#add-category form');
            this.$extEvents = $('#external-events');
            this.$calendarObj = null;
        }

        // Enable draggable external events
        enableDrag() {
            this.$event.each(function () {
                const eventObject = {
                    title: $.trim($(this).text())
                };
                $(this).data('eventObject', eventObject).draggable({
                    zIndex: 999,
                    revert: true,
                    revertDuration: 0
                });
            });
        }

        // Handle drop onto calendar
        onDrop(eventObj, date) {
            const originalEventObject = eventObj.data('eventObject');
            const categoryClass = eventObj.attr('data-class');

            const copiedEventObject = { ...originalEventObject, start: date };
            if (categoryClass) copiedEventObject.className = [categoryClass];

            this.$calendar.fullCalendar('renderEvent', copiedEventObject, true);

            if ($('#drop-remove').is(':checked')) {
                eventObj.remove();
            }
        }

        // Handle click on an event
        onEventClick(calEvent) {
            const form = $("<form></form>")
                .append("<label>Change event name</label>")
                .append(
                    `<div class='input-group'>
                        <input class='form-control' type='text' value='${calEvent.title}' />
                        <span class='input-group-btn'>
                            <button type='submit' class='btn btn-success waves-effect waves-light'>
                                <i class='fa fa-check'></i> Save
                            </button>
                        </span>
                    </div>`
                );

            this.$modal.modal({ backdrop: 'static' });
            this.$modal.find('.delete-event').show();
            this.$modal.find('.save-event').hide();
            this.$modal.find('.modal-body').empty().prepend(form);

            // Delete event
            this.$modal.find('.delete-event')
                .off('click')
                .on("click", () => {
                    this.$calendarObj.fullCalendar('removeEvents', ev => ev._id === calEvent._id);
                    this.$modal.modal('hide');
                });

            // Save changes
            form.on('submit', (e) => {
                e.preventDefault();
                calEvent.title = form.find("input[type=text]").val();
                this.$calendarObj.fullCalendar('updateEvent', calEvent);
                this.$modal.modal('hide');
            });
        }

        // Handle selecting a date/time range
        onSelect(start, end) {
            const form = $("<form></form>");
            form.append("<div class='row'></div>");
            form.find(".row")
                .append(`
                    <div class='col-md-6'>
                        <div class='form-group'>
                            <label class='control-label'>Event Name</label>
                            <input class='form-control' placeholder='Insert Event Name' type='text' name='title'/>
                        </div>
                    </div>
                `)
                .append(`
                    <div class='col-md-6'>
                        <div class='form-group'>
                            <label class='control-label'>Category</label>
                            <select class='form-control' name='category'>
                                <option value='bg-danger'>Danger</option>
                                <option value='bg-success'>Success</option>
                                <option value='bg-dark'>Dark</option>
                                <option value='bg-primary'>Primary</option>
                                <option value='bg-pink'>Pink</option>
                                <option value='bg-info'>Info</option>
                                <option value='bg-warning'>Warning</option>
                            </select>
                        </div>
                    </div>
                `);

            this.$modal.modal({ backdrop: 'static' });
            this.$modal.find('.delete-event').hide();
            this.$modal.find('.save-event').show();
            this.$modal.find('.modal-body').empty().prepend(form);

            // Save new event
            this.$modal.find('.save-event')
                .off('click')
                .on("click", () => form.submit());

            form.on('submit', (e) => {
                e.preventDefault();
                const title = form.find("input[name='title']").val();
                const categoryClass = form.find("select[name='category']").val();

                if (title) {
                    this.$calendarObj.fullCalendar('renderEvent', {
                        title,
                        start,
                        end,
                        allDay: false,
                        className: categoryClass
                    }, true);
                    this.$modal.modal('hide');
                } else {
                    alert('You must provide a title for the event.');
                }
            });

            this.$calendarObj.fullCalendar('unselect');
        }

        // Initialize the calendar
        init() {
            this.enableDrag();

            const today = new Date($.now());
            const defaultEvents = [
                { title: 'Hey!', start: new Date($.now() + 158000000), className: 'bg-dark' },
                { title: 'See John Deo', start: today, end: today, className: 'bg-danger' },
                { title: 'Buy a Theme', start: new Date($.now() + 338000000), className: 'bg-primary' }
            ];

            this.$calendarObj = this.$calendar.fullCalendar({
                slotDuration: '00:15:00',
                minTime: '08:00:00',
                maxTime: '19:00:00',
                defaultView: 'month',
                handleWindowResize: true,
                height: $(window).height() - 200,
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaWeek,agendaDay'
                },
                events: defaultEvents,
                editable: true,
                droppable: true,
                eventLimit: true,
                selectable: true,
                drop: (date) => this.onDrop($(event.target), date),
                select: (start, end) => this.onSelect(start, end),
                eventClick: (calEvent) => this.onEventClick(calEvent)
            });

            // Handle new category creation
            this.$saveCategoryBtn.on('click', () => {
                const categoryName = this.$categoryForm.find("input[name='category-name']").val();
                const categoryColor = this.$categoryForm.find("select[name='category-color']").val();

                if (categoryName) {
                    this.$extEvents.append(`
                        <div class="external-event bg-${categoryColor}" data-class="bg-${categoryColor}">
                            <i class="fa fa-move"></i> ${categoryName}
                        </div>
                    `);
                    this.enableDrag();
                }
            });
        }
    }

    // Init
    $.CalendarApp = new CalendarApp();
    $.CalendarApp.init();

})(window.jQuery);
