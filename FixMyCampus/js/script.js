(() => {
    'use strict';

    // Header dropdown menu with a blurred page backdrop.
    const menuToggle = document.getElementById('menu-toggle');
    const mainMenu = document.getElementById('main-menu');
    const menuWrap = document.querySelector('.menu-wrap');
    let menuBackdrop = null;

    function closeMenu() {
        if (!menuToggle || !mainMenu) return;

        mainMenu.hidden = true;
        menuToggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('menu-open');

        if (menuWrap) menuWrap.classList.remove('menu-active');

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

        if (menuWrap) menuWrap.classList.add('menu-active');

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

        mainMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', closeMenu);
        });
    }

    // Settings and My Drafts modals.
    const modalLayers = Array.from(
        document.querySelectorAll('.modal-layer')
    );

    function closeAllModals() {
        modalLayers.forEach(layer => {
            layer.hidden = true;
        });

        document.body.classList.remove('modal-open');
    }

    function openModal(id) {
        closeMenu();

        const modal = document.getElementById(id);
        if (!modal) return;

        modalLayers.forEach(layer => {
            layer.hidden = true;
        });

        modal.hidden = false;
        document.body.classList.add('modal-open');

        const closeButton = modal.querySelector('.modal-close');
        if (closeButton) closeButton.focus();
    }

    document.querySelectorAll('[data-open-modal]').forEach(button => {
        button.addEventListener('click', () => {
            openModal(button.dataset.openModal);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(control => {
        control.addEventListener('click', closeAllModals);
    });

    document.querySelectorAll('.modal-card').forEach(card => {
        card.addEventListener('click', event => {
            event.stopPropagation();
        });
    });

    // Escape closes the menu and any open modal.
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeMenu();
            closeAllModals();
        }
    });

    // Appearance preference is non-sensitive.
    const appearanceSetting = document.getElementById('appearance-setting');

    if (appearanceSetting) {
        const savedTheme =
            localStorage.getItem('fmc-appearance') || 'warm';

        document.body.dataset.theme = savedTheme;
        appearanceSetting.value = savedTheme;

        appearanceSetting.addEventListener('change', () => {
            document.body.dataset.theme = appearanceSetting.value;
            localStorage.setItem(
                'fmc-appearance',
                appearanceSetting.value
            );
        });
    } else {
        const savedTheme = localStorage.getItem('fmc-appearance');

        if (savedTheme) {
            document.body.dataset.theme = savedTheme;
        }
    }

    // Staff reports sorting
const sortToggle = document.getElementById('sort-toggle');
const sortMenu = document.getElementById('sort-menu');
const sortGrid = document.querySelector('.staff-report-grid');

if (sortToggle && sortMenu) {

    // Open and close sorting menu
    sortToggle.addEventListener('click', function (event) {
        event.stopPropagation();

        sortMenu.hidden = !sortMenu.hidden;

        sortToggle.setAttribute(
            'aria-expanded',
            String(!sortMenu.hidden)
        );
    });

    // Close menu when clicking outside
    document.addEventListener('click', function (event) {
        if (
            !sortMenu.contains(event.target) &&
            !sortToggle.contains(event.target)
        ) {
            sortMenu.hidden = true;
            sortToggle.setAttribute('aria-expanded', 'false');
        }
    });
}

// Sort report cards
if (sortGrid && sortMenu) {

    const sortButtons = sortMenu.querySelectorAll('[data-sort]');

    sortButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            const sortType = button.dataset.sort;

            const cards = Array.from(
                sortGrid.querySelectorAll('.staff-report-card')
            );

            cards.sort(function (a, b) {

                if (sortType === 'date-desc') {
                    return Number(b.dataset.date) - Number(a.dataset.date);
                }

                if (sortType === 'date-asc') {
                    return Number(a.dataset.date) - Number(b.dataset.date);
                }

                if (sortType === 'status') {
                    return (a.dataset.status || '').localeCompare(
                        b.dataset.status || ''
                    );
                }

                if (sortType === 'location') {
                    return (a.dataset.location || '').localeCompare(
                        b.dataset.location || ''
                    );
                }

                return 0;
            });

            cards.forEach(function (card) {
                sortGrid.appendChild(card);
            });

            sortMenu.hidden = true;
            sortToggle.setAttribute('aria-expanded', 'false');
        });

    });
}

    // Main report form.
    const form = document.getElementById('issue-form');
    // My Reports sorting
        const myReportsSortToggle = document.getElementById('my-reports-sort-toggle');
        const myReportsSortMenu = document.getElementById('my-reports-sort-menu');
        const myReportsList = document.getElementById('my-reports-list');

        if (myReportsSortToggle && myReportsSortMenu) {
            myReportsSortToggle.addEventListener('click', function (event) {
                event.stopPropagation();

                myReportsSortMenu.hidden = !myReportsSortMenu.hidden;

                myReportsSortToggle.setAttribute(
                    'aria-expanded',
                    String(!myReportsSortMenu.hidden)
                );
            });

            document.addEventListener('click', function (event) {
                if (
                    !myReportsSortMenu.contains(event.target) &&
                    !myReportsSortToggle.contains(event.target)
                ) {
                    myReportsSortMenu.hidden = true;
                    myReportsSortToggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        if (myReportsList && myReportsSortMenu) {
            const myReportSortButtons =
                myReportsSortMenu.querySelectorAll('[data-my-report-sort]');

            myReportSortButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    const sortType = button.dataset.myReportSort;

                    const items = Array.from(
                        myReportsList.querySelectorAll('.report-item')
                    );

                    items.sort(function (a, b) {
                        if (sortType === 'date-desc') {
                            return Number(b.dataset.date) - Number(a.dataset.date);
                        }

                        if (sortType === 'date-asc') {
                            return Number(a.dataset.date) - Number(b.dataset.date);
                        }

                        if (sortType === 'status') {
                            return (a.dataset.status || '').localeCompare(
                                b.dataset.status || ''
                            );
                        }

                        if (sortType === 'location') {
                            return (a.dataset.location || '').localeCompare(
                                b.dataset.location || ''
                            );
                        }

                        return 0;
                    });

                    items.forEach(function (item) {
                        myReportsList.appendChild(item);
                    });

                    myReportsSortMenu.hidden = true;
                    myReportsSortToggle.setAttribute('aria-expanded', 'false');
                });
            });
        }
    if (!form) return;

    const problemSelect = document.getElementById('problemSelect');
    const otherProblem = document.getElementById('otherProblem');
    const problemDetails = document.getElementById('problemDetails');

    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    const photoData = document.getElementById('photo-data');
    const photoName = document.getElementById('photo-name');

    const emailInput = document.getElementById('student-email');

    // Show the description field only for "Other".
    function updateConditionalFields() {
        if (!problemSelect || !otherProblem || !problemDetails) return;

        const isOther = problemSelect.value === 'Other';

        otherProblem.hidden = !isOther;
        problemDetails.required = isOther;
    }

    if (problemSelect) {
        problemSelect.addEventListener(
            'change',
            updateConditionalFields
        );

        updateConditionalFields();
    }

    // Remove the selected photo and its filename.
    function clearPhoto() {
        if (photoInput) photoInput.value = '';
        if (photoData) photoData.value = '';
        if (photoName) photoName.value = '';

        if (photoPreview) {
            photoPreview.replaceChildren();
        }
    }

    // Create the filename bar and image preview.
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

    // Validate and read the selected image.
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

                photoData.value = reader.result;

                if (photoName) {
                    photoName.value = file.name;
                }

                addPhotoPreview(reader.result, file.name);
            };

            reader.onerror = () => {
                alert('Could not read this image. Please try again.');
                clearPhoto();
            };

            reader.readAsDataURL(file);
        });
    }

    // Restore an image when editing a saved draft.
    if (photoData && photoData.value && photoPreview) {
        if (!photoPreview.querySelector('img')) {
            addPhotoPreview(
                photoData.value,
                photoName && photoName.value
                    ? photoName.value
                    : 'Attached photo'
            );
        } else {
            const existingRemove =
                document.getElementById('remove-photo');

            if (existingRemove) {
                existingRemove.addEventListener('click', clearPhoto);
            }
        }
    }

    // Validate the ATU student email.
    if (emailInput) {
        emailInput.addEventListener('input', () => {
            emailInput.setCustomValidity('');
        });

        form.addEventListener('submit', event => {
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

    // Sort staff reports.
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
                        priorityRank[a.dataset.priority] -
                        priorityRank[b.dataset.priority]
                    );
                }

                if (sortSelect.value === 'low-first') {
                    return (
                        priorityRank[b.dataset.priority] -
                        priorityRank[a.dataset.priority]
                    );
                }

                return b.dataset.date.localeCompare(a.dataset.date);
            });

            items.forEach(item => {
                reportList.append(item);
            });
        });
    }
})();