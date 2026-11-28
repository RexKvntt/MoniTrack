document.addEventListener('DOMContentLoaded', () => {
    const themeButtons = [...document.querySelectorAll('[data-theme-toggle]')];
    let savedTheme = 'light';
    try { savedTheme = localStorage.getItem('monitrack-theme') || 'light'; } catch (error) { /* Storage may be disabled. */ }
    const applyTheme = (theme) => {
        const isDark = theme === 'dark';
        document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
        themeButtons.forEach((button) => {
            const label = isDark ? 'Switch to light mode' : 'Switch to dark mode';
            button.setAttribute('aria-label', label);
            button.setAttribute('aria-pressed', String(isDark));
            button.title = label;
            const icon = button.querySelector('[aria-hidden="true"]');
            if (icon) icon.textContent = isDark ? '☀' : '☾';
        });
    };
    applyTheme(savedTheme === 'dark' ? 'dark' : 'light');
    themeButtons.forEach((button) => button.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme);
        try { localStorage.setItem('monitrack-theme', nextTheme); } catch (error) { /* Theme still works for this page. */ }
    }));

    const type = document.querySelector('#type');
    const category = document.querySelector('#category_id');
    if (type && category) {
        const filterCategories = () => {
            for (const option of category.options) {
                if (!option.value) continue;
                const visible = !type.value || option.dataset.type === type.value;
                option.hidden = !visible;
                if (!visible && option.selected) category.value = '';
            }
        };
        type.addEventListener('change', filterCategories);
        filterCategories();
    }

    const recurringToggle = document.querySelector('#recurring_enabled');
    const recurringToggleGroup = document.querySelector('#recurring-toggle-group');
    const recurrenceSettings = document.querySelector('#recurrence-settings');
    if (recurringToggle && recurringToggleGroup && recurrenceSettings && type) {
        const hasSchedule = recurringToggle.dataset.hasSchedule === '1';
        const updateRecurrenceVisibility = () => {
            const isExpense = type.value === 'Expense';
            const showToggle = isExpense || hasSchedule || recurringToggle.checked;
            recurringToggleGroup.classList.toggle('d-none', !showToggle);
            if (!showToggle) recurringToggle.checked = false;

            const isEnabled = showToggle && recurringToggle.checked;
            recurrenceSettings.hidden = !isEnabled;
            recurrenceSettings.querySelectorAll('input, select').forEach((field) => {
                field.disabled = !isEnabled;
                field.required = isEnabled && field.hasAttribute('data-recurrence-required');
            });
        };

        type.addEventListener('change', updateRecurrenceVisibility);
        recurringToggle.addEventListener('change', updateRecurrenceVisibility);
        updateRecurrenceVisibility();
    }

    document.querySelectorAll('form[data-client-validation]').forEach((form) => {
        const moneyInputs = [...form.querySelectorAll('[data-positive-money]')];
        const passwordPolicy = form.querySelector('[data-password-policy]');
        const passwordConfirmation = form.querySelector('[data-confirm-password]');
        const passwordSource = passwordConfirmation
            ? form.querySelector(`#${CSS.escape(passwordConfirmation.dataset.confirmPassword)}`)
            : null;
        const dateStart = form.querySelector('[data-range-start]');
        const dateEnd = form.querySelector('[data-range-end]');

        const validateCustomFields = () => {
            for (const input of moneyInputs) {
                const value = input.value.trim();
                const validMoney = /^\d{1,10}(?:\.\d{1,2})?$/.test(value) && Number(value) > 0;
                input.setCustomValidity(value !== '' && !validMoney
                    ? 'Enter an amount greater than zero with up to two decimal places.'
                    : '');
            }

            if (passwordPolicy) {
                const value = passwordPolicy.value;
                let message = '';
                if (Array.from(value).length < 8) message = 'Use at least 8 characters.';
                else if (Array.from(value).length > 128) message = 'Use no more than 128 characters.';
                else if (!/\p{L}/u.test(value) || !/\p{N}/u.test(value) || !/[\p{P}\p{S}]/u.test(value)) {
                    message = 'Include at least one letter, one number, and one special character.';
                }
                passwordPolicy.setCustomValidity(message);
            }

            if (passwordConfirmation) {
                passwordConfirmation.setCustomValidity(
                    passwordConfirmation.value !== '' && passwordSource && passwordConfirmation.value !== passwordSource.value
                        ? 'The password confirmation does not match.'
                        : ''
                );
            }

            if (dateStart && dateEnd) {
                dateEnd.setCustomValidity(
                    dateStart.value && dateEnd.value && dateEnd.value < dateStart.value
                        ? 'The end date must be on or after the start date.'
                        : ''
                );
            }
        };

        form.addEventListener('input', (event) => {
            if (event.target.matches('[data-positive-money], [data-password-policy], [data-confirm-password], [data-range-start], [data-range-end]')
                || event.target === passwordSource) {
                validateCustomFields();
            }
        });
        form.addEventListener('change', validateCustomFields);
        form.addEventListener('submit', (event) => {
            validateCustomFields();
            form.classList.add('was-validated');
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                form.reportValidity();
            }
        });
    });

    document.querySelectorAll('[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirmMessage || 'Delete this transaction? This action cannot be undone.';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    const calendar = document.querySelector('#financial-calendar');
    if (calendar) {
        const grid = calendar.querySelector('#calendar-grid');
        const monthHeading = calendar.querySelector('#calendar-month-heading');
        const selectedHeading = calendar.querySelector('#selected-date-heading');
        const selectedCount = calendar.querySelector('#selected-event-count');
        const selectedEvents = calendar.querySelector('#selected-date-events');
        const errorBox = calendar.querySelector('#calendar-error');
        const categoryFilters = [...calendar.querySelectorAll('[data-calendar-filter]')];
        const allFilter = calendar.querySelector('[data-calendar-filter-all]');
        const [todayYear, todayMonth, todayDay] = calendar.dataset.today.split('-').map(Number);
        const today = new Date(todayYear, todayMonth - 1, todayDay, 12);
        const [initialYear, initialMonth] = calendar.dataset.initialMonth.split('-').map(Number);
        const state = {
            month: new Date(initialYear, initialMonth - 1, 1, 12),
            selectedDate: '',
            focusedEventId: null,
            events: [],
        };
        const categoryLabels = {
            transactions: 'Transactions',
            'savings-goals': 'Savings Goals',
            'savings-contributions': 'Savings Contributions',
            budgets: 'Budgets',
            'recurring-expenses': 'Recurring Expenses',
            'personal-reminders': 'Personal Reminders',
        };
        const categoryClasses = {
            transactions: 'transactions',
            'savings-goals': 'goals',
            'savings-contributions': 'contributions',
            budgets: 'budgets',
            'recurring-expenses': 'recurring',
            'personal-reminders': 'reminders',
        };

        const localDate = (date) => {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };
        const dateFromValue = (value) => {
            const [year, month, day] = value.split('-').map(Number);
            return new Date(year, month - 1, day, 12);
        };
        const addDays = (date, days) => new Date(date.getFullYear(), date.getMonth(), date.getDate() + days, 12);
        const appPath = (path) => `${calendar.dataset.baseUrl.replace(/\/+$/, '')}/${path.replace(/^\/+/, '')}`;
        const isCategoryVisible = (category) => categoryFilters.find((filter) => filter.dataset.calendarFilter === category)?.checked ?? true;
        const visibleEventsForDate = (date) => state.events.filter((event) => event.date === date && isCategoryVisible(event.category));

        const makeElement = (tag, className, text) => {
            const element = document.createElement(tag);
            if (className) element.className = className;
            if (text !== undefined) element.textContent = text;
            return element;
        };

        const updateAllFilter = () => {
            allFilter.checked = categoryFilters.every((filter) => filter.checked);
            allFilter.indeterminate = !allFilter.checked && categoryFilters.some((filter) => filter.checked);
        };

        const renderSelectedDate = () => {
            const selectedDate = dateFromValue(state.selectedDate);
            selectedHeading.textContent = selectedDate.toLocaleDateString('en-PH', {
                weekday: 'long', month: 'long', day: 'numeric', year: 'numeric',
            });
            const events = visibleEventsForDate(state.selectedDate);
            selectedCount.textContent = String(events.length);
            selectedEvents.replaceChildren();

            if (events.length === 0) {
                selectedEvents.append(makeElement('p', 'muted calendar-empty-events', 'No visible events for this date.'));
                return;
            }

            for (const event of events) {
                const card = makeElement('article', `calendar-event-card event-category-${categoryClasses[event.category] || 'other'}${state.focusedEventId === event.id ? ' focused' : ''}`);
                const top = makeElement('div', 'calendar-event-card-top');
                top.append(makeElement('span', 'calendar-event-category', categoryLabels[event.category] || event.category));
                top.append(makeElement('span', 'calendar-event-type', event.event_type));
                card.append(top);
                card.append(makeElement('h3', '', event.title));
                if (event.description) card.append(makeElement('p', 'calendar-event-description', event.description));
                if (event.amount !== null && event.amount !== undefined) {
                    const formattedAmount = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(event.amount));
                    card.append(makeElement('p', 'calendar-event-amount', `${event.category === 'transactions' && event.event_type === 'Expense' ? 'Expense amount' : event.category === 'transactions' ? 'Income amount' : 'Amount'}: ${formattedAmount}`));
                }

                const actions = makeElement('div', 'calendar-event-actions');
                if (event.url_path) {
                    const openLink = makeElement('a', 'calendar-event-link', 'Open in MoniTrack');
                    openLink.href = appPath(event.url_path);
                    actions.append(openLink);
                }
                if (event.category === 'personal-reminders') {
                    const editLink = makeElement('a', 'btn btn-sm btn-outline-secondary', 'Edit');
                    editLink.href = appPath(event.edit_path);
                    actions.append(editLink);

                    const deleteForm = document.createElement('form');
                    deleteForm.method = 'post';
                    deleteForm.action = appPath(event.delete_path);
                    deleteForm.dataset.confirmDelete = '';
                    deleteForm.dataset.confirmMessage = 'Delete this calendar reminder? This cannot be undone.';
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden'; csrf.name = '_csrf_token'; csrf.value = calendar.dataset.csrfToken;
                    const eventId = document.createElement('input');
                    eventId.type = 'hidden'; eventId.name = 'calendar_event_id'; eventId.value = String(event.reminder_id);
                    const deleteButton = makeElement('button', 'btn btn-sm btn-outline-danger', 'Delete');
                    deleteButton.type = 'submit';
                    deleteForm.append(csrf, eventId, deleteButton);
                    deleteForm.addEventListener('submit', (submitEvent) => {
                        if (!window.confirm(deleteForm.dataset.confirmMessage)) submitEvent.preventDefault();
                    });
                    actions.append(deleteForm);
                }
                if (actions.childElementCount > 0) card.append(actions);
                selectedEvents.append(card);
            }
        };

        const renderGrid = (gridStart) => {
            grid.replaceChildren();
            const todayValue = localDate(today);
            const monthTitle = state.month.toLocaleDateString('en-PH', { month: 'long', year: 'numeric' });
            monthHeading.textContent = monthTitle;

            for (let offset = 0; offset < 42; offset++) {
                const date = addDays(gridStart, offset);
                const dateValue = localDate(date);
                const cell = makeElement('div', 'calendar-day-cell');
                cell.setAttribute('role', 'gridcell');
                if (date.getMonth() !== state.month.getMonth()) cell.classList.add('outside-month');
                if (dateValue === todayValue) cell.classList.add('is-today');
                if (dateValue === state.selectedDate) cell.classList.add('is-selected');

                const dayButton = makeElement('button', 'calendar-date-button', String(date.getDate()));
                dayButton.type = 'button';
                dayButton.setAttribute('aria-label', date.toLocaleDateString('en-PH', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }));
                dayButton.setAttribute('aria-pressed', dateValue === state.selectedDate ? 'true' : 'false');
                dayButton.addEventListener('click', () => {
                    state.selectedDate = dateValue;
                    state.focusedEventId = null;
                    if (date.getMonth() !== state.month.getMonth()) {
                        state.month = new Date(date.getFullYear(), date.getMonth(), 1, 12);
                        loadMonth();
                        return;
                    }
                    renderSelectedDate();
                    renderGrid(gridStart);
                });
                cell.append(dayButton);

                const dayEvents = visibleEventsForDate(dateValue);
                const indicators = makeElement('div', 'calendar-day-indicators');
                for (const event of dayEvents.slice(0, 3)) {
                    const eventButton = makeElement('button', `calendar-event-indicator indicator-${categoryClasses[event.category] || 'other'}`, event.title);
                    eventButton.type = 'button';
                    eventButton.title = `${categoryLabels[event.category] || event.category}: ${event.title}`;
                    eventButton.addEventListener('click', () => {
                        state.selectedDate = dateValue;
                        state.focusedEventId = event.id;
                        if (date.getMonth() !== state.month.getMonth()) {
                            state.month = new Date(date.getFullYear(), date.getMonth(), 1, 12);
                            loadMonth();
                            return;
                        }
                        renderSelectedDate();
                        renderGrid(gridStart);
                    });
                    indicators.append(eventButton);
                }
                if (dayEvents.length > 3) {
                    const moreButton = makeElement('button', 'calendar-more-events', `+${dayEvents.length - 3} more`);
                    moreButton.type = 'button';
                    moreButton.addEventListener('click', () => {
                        state.selectedDate = dateValue;
                        state.focusedEventId = null;
                        if (date.getMonth() !== state.month.getMonth()) {
                            state.month = new Date(date.getFullYear(), date.getMonth(), 1, 12);
                            loadMonth();
                            return;
                        }
                        renderSelectedDate();
                        renderGrid(gridStart);
                    });
                    indicators.append(moreButton);
                }
                cell.append(indicators);
                grid.append(cell);
            }
        };

        const loadMonth = async () => {
            errorBox.hidden = true;
            grid.replaceChildren(makeElement('p', 'calendar-loading', 'Loading calendar events…'));
            const firstOfMonth = new Date(state.month.getFullYear(), state.month.getMonth(), 1, 12);
            const gridStart = addDays(firstOfMonth, -firstOfMonth.getDay());
            const rangeEnd = addDays(gridStart, 42);
            try {
                const url = new URL(calendar.dataset.eventsUrl, window.location.origin);
                url.searchParams.set('start', localDate(gridStart));
                url.searchParams.set('end', localDate(rangeEnd));
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.error || 'Calendar events could not be loaded.');
                state.events = Array.isArray(payload.events) ? payload.events : [];
                renderGrid(gridStart);
                renderSelectedDate();
            } catch (error) {
                grid.replaceChildren(makeElement('p', 'calendar-loading', 'Calendar events are unavailable.'));
                errorBox.textContent = error.message || 'Calendar events could not be loaded. Please try again.';
                errorBox.hidden = false;
            }
        };

        state.selectedDate = state.month.getFullYear() === today.getFullYear() && state.month.getMonth() === today.getMonth()
            ? localDate(today)
            : localDate(state.month);
        calendar.querySelector('#calendar-previous').addEventListener('click', () => {
            state.month = new Date(state.month.getFullYear(), state.month.getMonth() - 1, 1, 12);
            state.selectedDate = localDate(state.month);
            state.focusedEventId = null;
            loadMonth();
        });
        calendar.querySelector('#calendar-next').addEventListener('click', () => {
            state.month = new Date(state.month.getFullYear(), state.month.getMonth() + 1, 1, 12);
            state.selectedDate = localDate(state.month);
            state.focusedEventId = null;
            loadMonth();
        });
        calendar.querySelector('#calendar-today').addEventListener('click', () => {
            state.month = new Date(today.getFullYear(), today.getMonth(), 1, 12);
            state.selectedDate = localDate(today);
            state.focusedEventId = null;
            loadMonth();
        });
        categoryFilters.forEach((filter) => filter.addEventListener('change', () => {
            updateAllFilter();
            const firstOfMonth = new Date(state.month.getFullYear(), state.month.getMonth(), 1, 12);
            renderGrid(addDays(firstOfMonth, -firstOfMonth.getDay()));
            renderSelectedDate();
        }));
        allFilter.addEventListener('change', () => {
            categoryFilters.forEach((filter) => { filter.checked = allFilter.checked; });
            updateAllFilter();
            const firstOfMonth = new Date(state.month.getFullYear(), state.month.getMonth(), 1, 12);
            renderGrid(addDays(firstOfMonth, -firstOfMonth.getDay()));
            renderSelectedDate();
        });
        updateAllFilter();
        loadMonth();
    }
});
