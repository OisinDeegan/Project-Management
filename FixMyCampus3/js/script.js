
(() => {
    'use strict';

    // =========================================
    // PERSONAL STATUS COLOUR SETTINGS
    // =========================================

    const statusColourDefaults = {
        reviewing: '#64748b',
        working: '#d97706',
        repaired: '#15803d'
    };

    const currentUsername = document.body.dataset.username || 'student';
    const statusColourStorageKey =
        'fixMyCampus_statusColours_' + currentUsername;

    const reviewingColourInput = document.getElementById('reviewing-colour');
    const workingColourInput = document.getElementById('working-colour');
    const repairedColourInput = document.getElementById('repaired-colour');

    const statusColoursToggle = document.getElementById('status-colours-toggle');
    const statusColoursOptions = document.getElementById('status-colours-options');
    const statusColoursArrow = document.getElementById('status-colours-arrow');

    function applyStatusColours(colours) {
        document.documentElement.style.setProperty('--reviewing-colour', colours.reviewing);
        document.documentElement.style.setProperty('--working-colour', colours.working);
        document.documentElement.style.setProperty('--repaired-colour', colours.repaired);

        document.querySelectorAll('.report-status').forEach((badge) => {
            const status = badge.textContent.trim().toLowerCase();

            if (status === 'reviewing') {
                badge.style.backgroundColor = colours.reviewing;
            } else if (status === 'commencing work') {
                badge.style.backgroundColor = colours.working;
            } else if (status === 'repaired') {
                badge.style.backgroundColor = colours.repaired;
            }

            badge.style.color = '#ffffff';
        });
    }

    function loadStatusColours() {
        const colours = { ...statusColourDefaults };

        try {
            const saved = localStorage.getItem(statusColourStorageKey);

            if (saved) {
                const parsed = JSON.parse(saved);

                Object.keys(colours).forEach((key) => {
                    if (
                        parsed &&
                        typeof parsed[key] === 'string' &&
                        /^#[0-9a-f]{6}$/i.test(parsed[key])
                    ) {
                        colours[key] = parsed[key];
                    }
                });
            }
        } catch (error) {
            console.warn('Could not load saved status colours.', error);
        }

        if (reviewingColourInput) reviewingColourInput.value = colours.reviewing;
        if (workingColourInput) workingColourInput.value = colours.working;
        if (repairedColourInput) repairedColourInput.value = colours.repaired;

        applyStatusColours(colours);
    }

    function setStatusColoursDropdown(open) {
        if (!statusColoursOptions || !statusColoursToggle) return;

        statusColoursOptions.hidden = !open;
        statusColoursToggle.setAttribute('aria-expanded', String(open));

        if (statusColoursArrow) {
            statusColoursArrow.textContent = open ? '⌃' : '⌄';
        }
    }

    if (statusColoursToggle && statusColoursOptions) {
        setStatusColoursDropdown(false);

        statusColoursToggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            setStatusColoursDropdown(statusColoursOptions.hidden);
        });

        document.addEventListener('click', (event) => {
            if (
                !statusColoursOptions.contains(event.target) &&
                !statusColoursToggle.contains(event.target)
            ) {
                setStatusColoursDropdown(false);
            }
        });
    }

    function saveSelectedStatusColours() {
        const colours = {
            reviewing: reviewingColourInput
                ? reviewingColourInput.value
                : statusColourDefaults.reviewing,
            working: workingColourInput
                ? workingColourInput.value
                : statusColourDefaults.working,
            repaired: repairedColourInput
                ? repairedColourInput.value
                : statusColourDefaults.repaired
        };

        try {
            localStorage.setItem(statusColourStorageKey, JSON.stringify(colours));
        } catch (error) {
            console.warn('Could not save status colours.', error);
        }

        applyStatusColours(colours);
    }

    [
        reviewingColourInput,
        workingColourInput,
        repairedColourInput
    ].forEach((input) => {
        if (input) {
            input.addEventListener('input', saveSelectedStatusColours);
            input.addEventListener('change', saveSelectedStatusColours);
        }
    });

    loadStatusColours();


    // =========================================
    // HEADER DROPDOWN MENU
    // =========================================

    const menuToggle = document.getElementById('menu-toggle');
    const mainMenu = document.getElementById('main-menu');
    const menuWrap = document.querySelector('.menu-wrap');

    let menuBackdrop = null;

    function closeMenu() {
        if (!menuToggle || !mainMenu) return;

        mainMenu.hidden = true;
        menuToggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('menu-open');

        if (menuWrap) {
            menuWrap.classList.remove('menu-active');
        }

        if (menuBackdrop) {
            menuBackdrop.remove();
            menuBackdrop = null;
        }
    }

    function openMenu() {
        if (!menuToggle || !mainMenu) return;

        mainMenu.hidden = false;
        menuToggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('menu-open');

        if (menuWrap) {
            menuWrap.classList.add('menu-active');
        }

        if (!menuBackdrop) {
            menuBackdrop = document.createElement('div');
            menuBackdrop.className = 'ui-backdrop';
            menuBackdrop.addEventListener('click', closeMenu);
            document.body.append(menuBackdrop);
        }
    }

    if (menuToggle && mainMenu) {
        menuToggle.addEventListener('click', () => {
            if (mainMenu.hidden) {
                openMenu();
            } else {
                closeMenu();
            }
        });

        mainMenu.querySelectorAll('a, button').forEach((item) => {
            item.addEventListener('click', () => {
                if (!item.hasAttribute('data-open-modal')) {
                    closeMenu();
                }
            });
        });
    }


    // =========================================
    // MODALS
    // =========================================

    const modalLayers = Array.from(
        document.querySelectorAll('.modal-layer')
    );

    function closeAllModals() {
        modalLayers.forEach((layer) => {
            layer.hidden = true;
        });

        document.body.classList.remove('modal-open');
    }

    function openModal(id) {
        closeMenu();

        const modal = document.getElementById(id);
        if (!modal) return;

        modalLayers.forEach((layer) => {
            layer.hidden = true;
        });

        modal.hidden = false;
        document.body.classList.add('modal-open');

        const closeButton = modal.querySelector('.modal-close');

        if (closeButton) {
            closeButton.focus();
        }
    }

    document.querySelectorAll('[data-open-modal]').forEach((button) => {
        button.addEventListener('click', () => {
            openModal(button.dataset.openModal);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((control) => {
        control.addEventListener('click', closeAllModals);
    });

    document.querySelectorAll('.modal-card').forEach((card) => {
        card.addEventListener('click', (event) => {
            event.stopPropagation();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
            closeAllModals();
        }
    });


    // =========================================
    // APPEARANCE SETTINGS
    // =========================================

    const appearanceSetting = document.getElementById('appearance-setting');
    const validThemes = ['warm', 'plain', 'dark'];

    function applyAppearance(theme) {
        const selectedTheme = validThemes.includes(theme) ? theme : 'warm';
        document.body.dataset.theme = selectedTheme;
    }

    let savedTheme = 'warm';

    try {
        savedTheme = localStorage.getItem('fmc-appearance') || 'warm';
    } catch (error) {
        console.warn('Could not load appearance setting.', error);
    }

    applyAppearance(savedTheme);

    if (appearanceSetting) {
        appearanceSetting.value = validThemes.includes(savedTheme)
            ? savedTheme
            : 'warm';

        appearanceSetting.addEventListener('change', () => {
            const selectedTheme = appearanceSetting.value;
            applyAppearance(selectedTheme);

            try {
                localStorage.setItem('fmc-appearance', selectedTheme);
            } catch (error) {
                console.warn('Could not save appearance setting.', error);
            }
        });
    }


    // =========================================
    // SHARED SORTING FUNCTION
    // =========================================

    function sortElements(container, selector, sortType) {
        if (!container) return;

        const items = Array.from(container.querySelectorAll(selector));

        items.sort((a, b) => {
            if (sortType === 'date-desc') {
                return Number(b.dataset.date) - Number(a.dataset.date);
            }

            if (sortType === 'date-asc') {
                return Number(a.dataset.date) - Number(b.dataset.date);
            }

            if (sortType === 'status') {
                return (a.dataset.status || '').localeCompare(b.dataset.status || '');
            }

            if (sortType === 'location') {
                return (a.dataset.location || '').localeCompare(b.dataset.location || '');
            }

            return 0;
        });

        items.forEach((item) => container.appendChild(item));
    }


    // =========================================
    // MY REPORTS SORTING
    // =========================================

    const myReportsList = document.getElementById('my-reports-list');
    const myReportsSortToggle = document.getElementById('my-reports-sort-toggle');
    const myReportsSortMenu = document.getElementById('my-reports-sort-menu');
    const myReportStatusToggle = document.getElementById('my-report-status-toggle');
    const myReportStatusOptions = document.getElementById('my-report-status-options');
    const myReportStatusArrow = document.getElementById('my-report-status-arrow');

    function closeMyReportsSortMenu() {
        if (myReportsSortMenu) {
            myReportsSortMenu.hidden = true;
        }

        if (myReportsSortToggle) {
            myReportsSortToggle.setAttribute('aria-expanded', 'false');
        }
    }

    if (myReportsSortToggle && myReportsSortMenu && myReportsList) {

        // Open and close the sorting menu.
        myReportsSortToggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            const shouldOpen = myReportsSortMenu.hidden;

            myReportsSortMenu.hidden = !shouldOpen;

            myReportsSortToggle.setAttribute(
                'aria-expanded',
                String(shouldOpen)
            );
        });

        // Keep the menu open while clicking its options.
        myReportsSortMenu.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        // Close menu when clicking outside.
        document.addEventListener('click', (event) => {
            if (
                !myReportsSortMenu.contains(event.target) &&
                !myReportsSortToggle.contains(event.target)
            ) {
                closeMyReportsSortMenu();
            }
        });

        // Sort reports.
        myReportsSortMenu.querySelectorAll('[data-my-report-sort]')
            .forEach((button) => {

                button.addEventListener('click', () => {

                    const sortType = button.dataset.myReportSort;

                    const items = Array.from(
                        myReportsList.querySelectorAll('.report-item')
                    );

                    const statusOrder = {
                        'Reviewing': 1,
                        'Commencing Work': 2,
                        'Repaired': 3
                    };

                    items.sort((a, b) => {

                        if (sortType === 'date-desc') {
                            return Number(b.dataset.date) -
                                Number(a.dataset.date);
                        }

                        if (sortType === 'date-asc') {
                            return Number(a.dataset.date) -
                                Number(b.dataset.date);
                        }

                        if (sortType === 'status') {
                            return (statusOrder[a.dataset.status] || 99) -
                                (statusOrder[b.dataset.status] || 99);
                        }

                        if (sortType === 'location') {
                            return (a.dataset.location || '').localeCompare(
                                b.dataset.location || '',
                                undefined,
                                { sensitivity: 'base' }
                            );
                        }

                        return 0;
                    });

                    items.forEach((item) => {
                        myReportsList.appendChild(item);
                    });

                    closeMyReportsSortMenu();
                });
            });
            // Status dropdown
            if (myReportStatusToggle && myReportStatusOptions) {

                myReportStatusToggle.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();

                    const shouldOpen = myReportStatusOptions.hidden;
                    myReportStatusOptions.hidden = !shouldOpen;

                    myReportStatusToggle.setAttribute('aria-expanded', String(shouldOpen));

                    if (myReportStatusArrow) {
                        myReportStatusArrow.textContent = shouldOpen ? '⌃' : '⌄';
                    }
                });

                myReportStatusOptions.addEventListener('click', (event) => {
                    event.stopPropagation();
                });

                myReportStatusOptions.querySelectorAll('[data-my-report-status]')
                    .forEach((button) => {

                        button.addEventListener('click', () => {
                            const selectedStatus = button.dataset.myReportStatus;

                            myReportsList.querySelectorAll('.report-item').forEach((item) => {
                                item.hidden =
                                    selectedStatus !== 'all' &&
                                    item.dataset.status !== selectedStatus;
                            });

                            myReportStatusOptions.querySelectorAll('button').forEach((option) => {
                                option.classList.toggle('active', option === button);
                            });

                            myReportStatusOptions.hidden = true;
                            myReportStatusToggle.setAttribute('aria-expanded', 'false');

                            if (myReportStatusArrow) {
                                myReportStatusArrow.textContent = '⌄';
                            }

                            closeMyReportsSortMenu();
                        });
                    });
            }
    }


    // =========================================
    // STAFF REPORTS SORTING AND FILTERING
    // =========================================

    const staffGrid = document.getElementById('staff-report-grid');
    const staffSortToggle = document.getElementById('staff-sort-toggle');
    const staffSortMenu = document.getElementById('staff-sort-menu');
    const staffStatusToggle = document.getElementById('staff-status-toggle');
    const staffStatusOptions = document.getElementById('staff-status-options');

    function sortStaffReports(sortType) {
        if (!staffGrid) return;

        const cards = Array.from(
            staffGrid.querySelectorAll('.staff-report-card')
        );

        cards.sort((a, b) => {
            if (sortType === 'date-desc') {
                return Number(b.dataset.date) - Number(a.dataset.date);
            }

            if (sortType === 'date-asc') {
                return Number(a.dataset.date) - Number(b.dataset.date);
            }

            if (sortType === 'priority') {
                return Number(b.dataset.priority || 0) -
                    Number(a.dataset.priority || 0);
            }

            if (sortType === 'location') {
                return (a.dataset.location || '').localeCompare(
                    b.dataset.location || '',
                    undefined,
                    { sensitivity: 'base' }
                );
            }

            return 0;
        });

        cards.forEach((card) => staffGrid.appendChild(card));
    }

    function closeStaffStatusOptions() {
        if (staffStatusOptions) {
            staffStatusOptions.hidden = true;
        }

        if (staffStatusToggle) {
            staffStatusToggle.setAttribute('aria-expanded', 'false');
        }
    }

    function closeStaffSortMenu() {
        if (staffSortMenu) {
            staffSortMenu.hidden = true;
        }

        if (staffSortToggle) {
            staffSortToggle.setAttribute('aria-expanded', 'false');
        }

        closeStaffStatusOptions();
    }

    if (staffSortToggle && staffSortMenu) {
        staffSortToggle.addEventListener('click', (event) => {
            event.stopPropagation();

            const shouldOpen = staffSortMenu.hidden;

            staffSortMenu.hidden = !shouldOpen;
            staffSortToggle.setAttribute('aria-expanded', String(shouldOpen));

            if (!shouldOpen) {
                closeStaffStatusOptions();
            }
        });

        staffSortMenu.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        document.addEventListener('click', (event) => {
            if (
                !staffSortMenu.contains(event.target) &&
                !staffSortToggle.contains(event.target)
            ) {
                closeStaffSortMenu();
            }
        });
    }

    // Sorting buttons
    if (staffSortMenu && staffGrid) {
        staffSortMenu.querySelectorAll('[data-staff-sort]').forEach((button) => {
            button.addEventListener('click', () => {
                sortStaffReports(button.dataset.staffSort);
                closeStaffSortMenu();
            });
        });
    }

    // Expand and collapse status options
    if (staffStatusToggle && staffStatusOptions) {
        staffStatusToggle.addEventListener('click', (event) => {
            event.stopPropagation();

            const shouldOpen = staffStatusOptions.hidden;

            staffStatusOptions.hidden = !shouldOpen;
            staffStatusToggle.setAttribute('aria-expanded', String(shouldOpen));
        });
    }

    // Filter reports by status
    if (staffStatusOptions && staffGrid) {
        staffStatusOptions.querySelectorAll('[data-status-filter]').forEach((button) => {
            button.addEventListener('click', () => {
                const selectedStatus = button.dataset.statusFilter;

                staffGrid.querySelectorAll('.staff-report-card').forEach((card) => {
                    const matches =
                        selectedStatus === 'all' ||
                        card.dataset.status === selectedStatus;

                    card.hidden = !matches;
                });

                staffStatusOptions.querySelectorAll('.staff-status-option').forEach((option) => {
                    option.classList.toggle('active', option === button);
                });

                closeStaffSortMenu();
            });
        });
    }


    // =========================================
    // CALENDAR SHOW / HIDE
    // =========================================

    const calendarToggleButton = document.getElementById('calendar-toggle-button');
    const calendarToggleLabel = document.getElementById('calendar-toggle-label');
    const upcomingJobsCard = document.getElementById('upcoming-jobs-card');

    if (calendarToggleButton && upcomingJobsCard) {
        calendarToggleButton.addEventListener('click', () => {
            const shouldOpen = upcomingJobsCard.hidden;

            upcomingJobsCard.hidden = !shouldOpen;

            calendarToggleButton.setAttribute(
                'aria-expanded',
                String(shouldOpen)
            );

            if (calendarToggleLabel) {
                calendarToggleLabel.textContent = shouldOpen
                    ? 'Hide Upcoming Jobs Calendar'
                    : 'Show Upcoming Jobs Calendar';
            }
        });
    }


    // =========================================
    // UPCOMING JOBS CALENDAR
    // =========================================

    const calendarElement = document.getElementById('upcoming-calendar');
    const calendarDays = document.getElementById('calendar-days');
    const calendarMonthLabel = document.getElementById('calendar-month-label');
    const calendarEvents = document.getElementById('calendar-events');
    const calendarPrevious = document.getElementById('calendar-prev');
    const calendarNext = document.getElementById('calendar-next');

    if (
        calendarElement &&
        calendarDays &&
        calendarMonthLabel &&
        calendarEvents
    ) {
        let calendarReports = [];

        try {
            calendarReports = JSON.parse(
                calendarElement.dataset.reports || '[]'
            );

            if (!Array.isArray(calendarReports)) {
                calendarReports = [];
            }
        } catch (error) {
            console.warn('Could not read calendar reports.', error);
            calendarReports = [];
        }

        const today = new Date();
        let displayedMonth = new Date(today.getFullYear(), today.getMonth(), 1);
        let selectedDate = '';

        function dateKey(year, month, day) {
            return [
                year,
                String(month + 1).padStart(2, '0'),
                String(day).padStart(2, '0')
            ].join('-');
        }

        function getReportsForDate(date) {
            return calendarReports.filter((report) => report.date === date);
        }

        function showCalendarEvents(date) {
            selectedDate = date;

            const matchingReports = getReportsForDate(date);
            calendarEvents.replaceChildren();

            const heading = document.createElement('h3');
            heading.className = 'calendar-events-heading';

            const parsedDate = new Date(date + 'T12:00:00');

            heading.textContent = parsedDate.toLocaleDateString(undefined, {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            calendarEvents.appendChild(heading);

            if (matchingReports.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'empty-state';
                empty.textContent = 'No jobs scheduled for this date.';
                calendarEvents.appendChild(empty);
                return;
            }

            matchingReports.forEach((report) => {
                const item = document.createElement('div');
                item.className = 'calendar-event-item';

                const title = document.createElement('strong');
                title.textContent = report.title || 'Campus issue';

                const room = document.createElement('span');
                room.textContent = 'Room: ' + (report.room || 'Not specified');

                const status = document.createElement('span');
                status.className = 'calendar-event-status';
                status.textContent = 'Status: ' + (report.status || 'Reviewing');

                item.append(title, room, status);
                calendarEvents.appendChild(item);
            });
        }

        function renderCalendar() {
            const year = displayedMonth.getFullYear();
            const month = displayedMonth.getMonth();

            calendarMonthLabel.textContent = displayedMonth.toLocaleDateString(
                undefined,
                { month: 'long', year: 'numeric' }
            );

            calendarDays.replaceChildren();

            const firstDay = new Date(year, month, 1);
            const daysInMonth = new Date(year, month + 1, 0).getDate();

            // Monday-first calendar: Monday = 0, Sunday = 6.
            const mondayFirstOffset = (firstDay.getDay() + 6) % 7;

            for (let i = 0; i < mondayFirstOffset; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day calendar-day-empty';
                emptyDay.setAttribute('aria-hidden', 'true');
                calendarDays.appendChild(emptyDay);
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const date = dateKey(year, month, day);
                const jobs = getReportsForDate(date);

                const dayButton = document.createElement('button');
                dayButton.type = 'button';
                dayButton.className = 'calendar-day';

                const number = document.createElement('span');
                number.className = 'calendar-day-number';
                number.textContent = String(day);
                dayButton.appendChild(number);

                if (
                    year === today.getFullYear() &&
                    month === today.getMonth() &&
                    day === today.getDate()
                ) {
                    dayButton.classList.add('calendar-today');
                }

                if (jobs.length > 0) {
                    dayButton.classList.add('has-jobs');

                    const count = document.createElement('span');
                    count.className = 'calendar-job-count';
                    count.textContent = String(jobs.length);
                    dayButton.appendChild(count);
                    dayButton.setAttribute(
                        'aria-label',
                        `${day}, ${jobs.length} scheduled job(s)`
                    );
                } else {
                    dayButton.setAttribute('aria-label', String(day));
                }

                if (selectedDate === date) {
                    dayButton.classList.add('calendar-selected');
                }

                dayButton.addEventListener('click', () => {
                    showCalendarEvents(date);
                    renderCalendar();
                });

                calendarDays.appendChild(dayButton);
            }
        }

        if (calendarPrevious) {
            calendarPrevious.addEventListener('click', () => {
                displayedMonth = new Date(
                    displayedMonth.getFullYear(),
                    displayedMonth.getMonth() - 1,
                    1
                );

                renderCalendar();
            });
        }

        if (calendarNext) {
            calendarNext.addEventListener('click', () => {
                displayedMonth = new Date(
                    displayedMonth.getFullYear(),
                    displayedMonth.getMonth() + 1,
                    1
                );

                renderCalendar();
            });
        }

        renderCalendar();

        // Select today's date when the calendar first loads.
        showCalendarEvents(
            dateKey(today.getFullYear(), today.getMonth(), today.getDate())
        );
        renderCalendar();
    }


    // =========================================
    // MAIN STUDENT REPORT FORM
    // =========================================

    const form = document.getElementById('issue-form');

    // Staff dashboard does not contain the student submission form.
    if (!form) return;

    // =========================================
    // CASCADING ROOM SELECTION
    // =========================================

    const roomGroup = document.getElementById('room-group');
    const roomIdInput = document.getElementById('room-id');

    const mainRoomSelection =
        document.getElementById('main-room-selection');

    const prefabRoomSelection =
        document.getElementById('prefab-room-selection');

    const hundredsSelect =
        document.getElementById('room-hundreds');

    const tensSelect =
        document.getElementById('room-tens');

    const unitsSelect =
        document.getElementById('room-units');

    const thousandCheckbox =
        document.getElementById('room-1000');

    const prefabRoomSelect =
        document.getElementById('prefab-room');

    const selectedRoomPreview =
        document.getElementById('selected-room-preview');

    function updateRoomSelection() {
        if (!roomGroup || !roomIdInput) return;

        const group = roomGroup.value;

        mainRoomSelection.hidden = group !== 'main';
        prefabRoomSelection.hidden = group !== 'prefab';

        roomIdInput.value = '';

        if (group === 'main') {
            const hundreds = Number(hundredsSelect.value);
            const tens = Number(tensSelect.value);
            const units = Number(unitsSelect.value);

            const isThousand = thousandCheckbox.checked;

            hundredsSelect.disabled = false;

            const roomNumber =
                (isThousand ? 1000 : 0) +
                hundreds +
                tens +
                units;

            if (roomNumber > 0) {
                roomIdInput.value = 'main-' + roomNumber;

                selectedRoomPreview.textContent =
                    'Selected room: Room ' + roomNumber;
            } else {
                selectedRoomPreview.textContent =
                    'Please select a valid room number.';
            }
        }

        else if (group === 'prefab') {
            if (prefabRoomSelect.value) {
                roomIdInput.value =
                    'prefab-' + prefabRoomSelect.value;
            }
        }

    }

    if (roomGroup) {
        roomGroup.addEventListener('change', updateRoomSelection);
    }

    [
        hundredsSelect,
        tensSelect,
        unitsSelect,
        thousandCheckbox,
        prefabRoomSelect
    ].forEach((element) => {
        if (element) {
            element.addEventListener('change', updateRoomSelection);
        }
    });

    // Restore the selection when editing an existing draft.
    function restoreRoomSelection(savedRoom) {
        if (!savedRoom || !roomGroup) return;

        else if (savedRoom.startsWith('prefab-')) {
            roomGroup.value = 'prefab';
            prefabRoomSelect.value = savedRoom.replace('prefab-', '');
        }

        else {
            const match = savedRoom.match(
                /^(?:main-|galway-dublin-road-)(\d+)$/
            );

            if (match) {
                const number = Number(match[1]);

                roomGroup.value = 'main';

                if (number >= 1000) {
                    thousandCheckbox.checked = true;

                    const remainder = number - 1000;

                    tensSelect.value =
                        String(Math.floor(remainder / 10) * 10);

                    unitsSelect.value =
                        String(remainder % 10);
                } else {
                    hundredsSelect.value =
                        String(Math.floor(number / 100) * 100);

                    const remainder = number % 100;

                    tensSelect.value =
                        String(Math.floor(remainder / 10) * 10);

                    unitsSelect.value =
                        String(remainder % 10);
                }
            }
        }

        updateRoomSelection();
    }

    if (roomIdInput && roomIdInput.value) {
        restoreRoomSelection(roomIdInput.value);
    }

    // Prevent submitting the form without a valid room.
    form.addEventListener('submit', (event) => {
        updateRoomSelection();

        if (!roomIdInput.value) {
            event.preventDefault();

            alert('Please select a building and room.');

            roomGroup.focus();
        }
    });

    const problemSelect = document.getElementById('problemSelect');
    const otherProblem = document.getElementById('otherProblem');
    const problemDetails = document.getElementById('problemDetails');

    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    const photoData = document.getElementById('photo-data');
    const photoName = document.getElementById('photo-name');

    const emailInput = document.getElementById('student-email');


    // =========================================
    // CONDITIONAL PROBLEM DESCRIPTION
    // =========================================

    function updateConditionalFields() {
        if (!problemSelect || !otherProblem || !problemDetails) return;

        const isOther = problemSelect.value === 'Other';

        otherProblem.hidden = !isOther;
        problemDetails.required = isOther;
    }

    if (problemSelect) {
        problemSelect.addEventListener('change', updateConditionalFields);
        updateConditionalFields();
    }


    // =========================================
    // PHOTO PREVIEW
    // =========================================

    function clearPhoto() {
        if (photoInput) photoInput.value = '';
        if (photoData) photoData.value = '';
        if (photoName) photoName.value = '';

        if (photoPreview) {
            photoPreview.replaceChildren();
        }
    }

    function addPhotoPreview(dataUrl, fileName) {
        if (!photoPreview) return;

        photoPreview.replaceChildren();

        const container = document.createElement('div');
        container.className = 'preview-container';

        const fileBar = document.createElement('div');
        fileBar.className = 'preview-filebar';

        const fileLabel = document.createElement('span');
        fileLabel.className = 'preview-filename';
        fileLabel.textContent = fileName || 'Attached photo';

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'remove-photo';
        removeButton.textContent = '×';
        removeButton.setAttribute('aria-label', 'Remove photo');
        removeButton.addEventListener('click', clearPhoto);

        fileBar.append(fileLabel, removeButton);

        const imageFrame = document.createElement('div');
        imageFrame.className = 'preview-image-frame';

        const image = document.createElement('img');
        image.src = dataUrl;
        image.alt = 'Selected problem photo';

        imageFrame.append(image);
        container.append(fileBar, imageFrame);
        photoPreview.append(container);
    }

    if (photoInput) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files && photoInput.files[0];
            if (!file) return;

            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp'
            ];

            if (!allowedTypes.includes(file.type)) {
                alert('Please choose a JPG, PNG, GIF or WEBP image.');
                clearPhoto();
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('The image must be smaller than 2 MB.');
                clearPhoto();
                return;
            }

            const reader = new FileReader();

            reader.onload = () => {
                if (typeof reader.result !== 'string') {
                    alert('Could not read this image. Please try another file.');
                    clearPhoto();
                    return;
                }

                if (photoData) photoData.value = reader.result;
                if (photoName) photoName.value = file.name;

                addPhotoPreview(reader.result, file.name);
            };

            reader.onerror = () => {
                alert('Could not read this image. Please try again.');
                clearPhoto();
            };

            reader.readAsDataURL(file);
        });
    }

    // Restore image when editing a saved draft.
    if (photoData && photoData.value && photoPreview) {
        if (!photoPreview.querySelector('img')) {
            addPhotoPreview(
                photoData.value,
                photoName && photoName.value
                    ? photoName.value
                    : 'Attached photo'
            );
        } else {
            const existingRemove = document.getElementById('remove-photo');

            if (existingRemove) {
                existingRemove.addEventListener('click', clearPhoto);
            }
        }
    }


    // =========================================
    // STUDENT EMAIL VALIDATION
    // =========================================

    if (emailInput) {
        emailInput.addEventListener('input', () => {
            emailInput.setCustomValidity('');
        });

        form.addEventListener('submit', (event) => {
            const email = emailInput.value.trim();

            if (!/^[A-Z0-9._%+-]+@atu\.ie$/i.test(email)) {
                event.preventDefault();

                emailInput.setCustomValidity(
                    'Please use your ATU student email address (ID@atu.ie).'
                );

                emailInput.reportValidity();
                emailInput.focus();
                return;
            }

            emailInput.setCustomValidity('');

            const submitter = event.submitter;

            if (submitter && submitter.value === 'submit_report') {
                if (!form.reportValidity()) {
                    event.preventDefault();
                    return;
                }

                if (
                    problemSelect &&
                    problemSelect.value === 'Other' &&
                    problemDetails &&
                    !problemDetails.value.trim()
                ) {
                    event.preventDefault();
                    problemDetails.focus();
                }
            }
        });
    }


    // =========================================
    // PRIORITY SORTING (IF PRESENT)
    // =========================================

    const sortSelect = document.getElementById('sort-priority');
    const reportList = document.getElementById('report-list');

    if (sortSelect && reportList) {
        sortSelect.addEventListener('change', () => {
            const items = Array.from(
                reportList.querySelectorAll('.report-item')
            );

            const priorityRank = {
                high: 1,
                medium: 2,
                low: 3
            };

            items.sort((a, b) => {
                if (sortSelect.value === 'high-first') {
                    return (
                        (priorityRank[a.dataset.priority] || 99) -
                        (priorityRank[b.dataset.priority] || 99)
                    );
                }

                if (sortSelect.value === 'low-first') {
                    return (
                        (priorityRank[b.dataset.priority] || 99) -
                        (priorityRank[a.dataset.priority] || 99)
                    );
                }

                return Number(b.dataset.date) - Number(a.dataset.date);
            });

            items.forEach((item) => reportList.append(item));
        });
    }

})();
