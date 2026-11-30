const header = document.querySelector('header');
if (header) {
    const updateHeaderHeight = () => {
        document.documentElement.style.setProperty('--header-height', `${header.offsetHeight}px`);
    };
    updateHeaderHeight();
    window.addEventListener('resize', updateHeaderHeight);
}

document.querySelectorAll('input[type="email"]').forEach((input, index) => {
    const error = document.createElement('span');
    error.id = `${input.id || `email-${index + 1}`}-validation-error`;
    error.className = 'email-validation-error';
    error.setAttribute('aria-live', 'polite');
    error.hidden = true;
    input.insertAdjacentElement('afterend', error);

    const updateEmailError = () => {
        const invalidFormat = input.value !== '' && input.validity.typeMismatch;
        error.hidden = !invalidFormat;
        error.textContent = invalidFormat ? 'Enter a valid email address.' : '';

        const describedBy = new Set((input.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        if (invalidFormat) {
            input.setAttribute('aria-invalid', 'true');
            describedBy.add(error.id);
        } else {
            input.removeAttribute('aria-invalid');
            describedBy.delete(error.id);
        }

        if (describedBy.size > 0) {
            input.setAttribute('aria-describedby', Array.from(describedBy).join(' '));
        } else {
            input.removeAttribute('aria-describedby');
        }
    };

    input.addEventListener('blur', updateEmailError);
    input.addEventListener('input', () => {
        if (!error.hidden) {
            updateEmailError();
        }
    });
});

const toastRegion = document.querySelector('[data-toast-region]');
if (toastRegion) {
    document.querySelectorAll('.notice').forEach((notice) => {
        if (notice.closest('.auth-modal')) {
            return;
        }

        const isError = notice.classList.contains('notice-error');
        const toast = document.createElement('div');
        toast.className = `toast ${isError ? 'notice-error' : 'notice-success'}`;
        toast.setAttribute('role', isError ? 'alert' : 'status');
        toast.setAttribute('aria-atomic', 'true');

        const message = document.createElement('span');
        message.className = 'toast-message';
        message.textContent = notice.textContent.trim();

        const dismissButton = document.createElement('button');
        dismissButton.className = 'toast-dismiss';
        dismissButton.type = 'button';
        dismissButton.setAttribute('aria-label', 'Dismiss notification');
        dismissButton.textContent = '\u00d7';
        toast.append(message, dismissButton);
        toastRegion.append(toast);
        notice.remove();

        let timeoutId;
        let isHovered = false;
        let isFocused = false;
        const dismissToast = () => {
            if (toast.classList.contains('is-dismissing')) {
                return;
            }
            window.clearTimeout(timeoutId);
            toast.classList.add('is-dismissing');
            window.setTimeout(() => toast.remove(), 180);
        };
        const scheduleDismiss = () => {
            window.clearTimeout(timeoutId);
            if (isHovered || isFocused) {
                return;
            }
            timeoutId = window.setTimeout(dismissToast, isError ? 10000 : 6500);
        };

        dismissButton.addEventListener('click', dismissToast);
        toast.addEventListener('mouseenter', () => {
            isHovered = true;
            window.clearTimeout(timeoutId);
        });
        toast.addEventListener('mouseleave', () => {
            isHovered = false;
            scheduleDismiss();
        });
        toast.addEventListener('focusin', () => {
            isFocused = true;
            window.clearTimeout(timeoutId);
        });
        toast.addEventListener('focusout', (event) => {
            if (!toast.contains(event.relatedTarget)) {
                isFocused = false;
                scheduleDismiss();
            }
        });
        scheduleDismiss();
    });
}

const sideNav = document.querySelector('#side-navigation');
const sideNavToggle = document.querySelector('[data-side-nav-toggle]');
if (sideNav && sideNavToggle) {
    const compactLayout = window.matchMedia('(max-width: 900px)');
    const updateSideNav = (isCollapsed) => {
        document.documentElement.classList.toggle('side-nav-collapsed', isCollapsed);
        sideNavToggle.setAttribute('aria-expanded', String(!isCollapsed));
        sideNavToggle.setAttribute('aria-label', isCollapsed ? 'Show navigation' : 'Hide navigation');
        sideNavToggle.querySelector('span').textContent = isCollapsed ? '>' : '<';
    };
    sideNavToggle.addEventListener('click', () => {
        updateSideNav(!document.documentElement.classList.contains('side-nav-collapsed'));
    });
    updateSideNav(compactLayout.matches);
    compactLayout.addEventListener('change', () => updateSideNav(compactLayout.matches));
}

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('change', (event) => {
    const select = event.target.closest('select[data-submit-on-change]');
    if (select && select.form) {
        select.form.requestSubmit();
    }
});

document.querySelectorAll('button[data-reset-filters]').forEach((button) => {
    button.addEventListener('click', () => {
        const form = button.form;
        if (!form) {
            return;
        }

        Array.from(form.elements).forEach((control) => {
            if (!control.name) {
                return;
            }
            if (control instanceof HTMLSelectElement) {
                control.selectedIndex = 0;
            } else if (control.type === 'search' || control.type === 'text' || control.type === 'hidden') {
                control.value = '';
            }
        });

        form.requestSubmit();
    });
});

document.querySelectorAll('form[data-live-search]').forEach((form) => {
    let debounceTimer;
    let activeRequest;

    const syncOtherForms = (parameters) => {
        document.querySelectorAll('form[data-live-search]').forEach((otherForm) => {
            if (otherForm === form) {
                return;
            }
            otherForm.querySelectorAll('[name]').forEach((control) => {
                if (parameters.has(control.name)) {
                    control.value = parameters.get(control.name);
                }
            });
        });
    };

    const updateResults = async () => {
        const searchInput = form.querySelector('input[type="search"]');
        if (searchInput && searchInput.value.length > 0 && searchInput.value.length < searchInput.minLength) {
            return;
        }
        const url = new URL(form.action || window.location.href, window.location.href);
        const parameters = new URLSearchParams();
        Array.from(form.elements).forEach((control) => {
            if (control.name && control.value !== '' && !control.disabled) {
                parameters.append(control.name, control.value);
            }
        });
        syncOtherForms(parameters);
        url.search = parameters.toString();
        if (activeRequest) {
            activeRequest.abort();
        }
        activeRequest = new AbortController();
        const request = activeRequest;

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal
            });
            if (!response.ok) {
                throw new Error(`Live search returned HTTP ${response.status}`);
            }

            const documentFromResponse = new DOMParser().parseFromString(await response.text(), 'text/html');
            const targetId = form.dataset.liveTarget;
            const incomingResults = targetId
                ? documentFromResponse.getElementById(targetId)
                : documentFromResponse.querySelector('[data-live-results]');
            const currentResults = targetId
                ? document.getElementById(targetId)
                : document.querySelector('[data-live-results]');
            if (!incomingResults || !currentResults) {
                throw new Error('Live search results container was not found.');
            }

            currentResults.innerHTML = incomingResults.innerHTML;
            window.history.replaceState(null, '', url);
            syncOtherForms(url.searchParams);
            form.querySelectorAll('select[data-sort-prompt-target]').forEach((select) => {
                select.dataset.currentSort = select.value;
            });
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            console.error('Live search failed; loading results normally.', error);
            window.location.assign(url);
        } finally {
            if (activeRequest === request) {
                activeRequest = null;
            }
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        updateResults();
    });

    const searchInput = form.querySelector('input[type="search"]');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(updateResults, 250);
        });
    }

    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => {
            window.clearTimeout(debounceTimer);
            if (select.dataset.sortPromptTarget) {
                const selectedOption = select.selectedOptions[0];
                const filterByInput = form.querySelector('input[name="filter_by"]');
                const filterValueInput = form.querySelector('input[name="filter_value"]');
                if (selectedOption.dataset.promptLabel) {
                    const trigger = document.getElementById(select.dataset.sortPromptTarget);
                    const modal = trigger && document.getElementById(trigger.dataset.openModal);
                    if (!trigger || !modal || !filterByInput || !filterValueInput) {
                        console.error('Vehicle sort prompt is not fully configured.');
                        return;
                    }

                    const searchInput = form.querySelector('input[name="search"]');
                    const presetFilterInput = select.dataset.sortPromptPresetName
                        ? Array.from(form.elements).find(
                            (control) => control.name === select.dataset.sortPromptPresetName
                        )
                        : null;
                    const promptLabel = modal.querySelector('[data-sort-prompt-label]');
                    const promptInput = modal.querySelector('[data-modal-field="filterValue"]');
                    if (!promptLabel || !promptInput) {
                        console.error('Vehicle sort prompt fields were not found.');
                        return;
                    }
                    promptLabel.textContent = selectedOption.dataset.promptLabel;
                    promptInput.placeholder = selectedOption.dataset.promptPlaceholder || 'Enter a value';
                    trigger.dataset.filterBy = select.value;
                    trigger.dataset.filterValue = filterByInput.value === select.value
                        ? filterValueInput.value
                        : (presetFilterInput && select.value === select.dataset.sortPromptPresetName
                            ? presetFilterInput.value
                            : '');
                    if (select.dataset.sortPromptPresetName) {
                        trigger.dataset[select.dataset.sortPromptPresetName] =
                            select.value === select.dataset.sortPromptPresetName
                                ? ''
                                : (presetFilterInput ? presetFilterInput.value : '');
                    }
                    trigger.dataset.search = searchInput ? searchInput.value : '';
                    trigger.dataset.sort = select.value;
                    select.value = select.dataset.currentSort || 'newest';
                    trigger.click();
                    return;
                }

                if (filterByInput && filterValueInput) {
                    filterByInput.value = '';
                    filterValueInput.value = '';
                }
            }
            updateResults();
        });
    });
});

document.querySelectorAll('form[data-service-search]').forEach((form) => {
    const searchInput = form.querySelector('input[type="search"]');
    const sortInput = form.querySelector('select[name="sort"]');
    const results = document.getElementById(form.dataset.resultsId);
    const status = document.getElementById(form.dataset.statusId);
    let debounceTimer;
    let activeRequest;

    if (!searchInput || !sortInput || !results || !status || !form.dataset.apiUrl) {
        console.error('Service search is not fully configured.');
        return;
    }

    const renderServices = (services) => {
        results.replaceChildren();
        if (services.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.textContent = 'No services match that search. Please check back soon.';
            results.append(emptyMessage);
            status.textContent = 'No matching services found.';
            return;
        }

        const cards = document.createDocumentFragment();
        services.forEach((service) => {
            const card = document.createElement('article');
            card.className = 'service-card';

            const heading = document.createElement('h3');
            heading.textContent = service.name;
            card.append(heading);

            const price = document.createElement('p');
            price.textContent = `Price: RWF${new Intl.NumberFormat(undefined, {
                maximumFractionDigits: 0
            }).format(Number(service.price))}`;
            card.append(price);

            const duration = document.createElement('p');
            duration.textContent = `Duration: ${service.durationMinutes} minutes`;
            card.append(duration);

            const bookingLink = document.createElement('a');
            bookingLink.className = 'button';
            bookingLink.href = service.bookingUrl;
            bookingLink.textContent = 'Book Now';
            card.append(bookingLink);

            cards.append(card);
        });
        results.append(cards);
        status.textContent = `${services.length} service${services.length === 1 ? '' : 's'} found.`;
    };

    const updateResults = async () => {
        const query = searchInput.value.trim();
        if (query !== '' && query.length < searchInput.minLength) {
            return;
        }

        const apiUrl = new URL(form.dataset.apiUrl, window.location.href);
        apiUrl.searchParams.set('q', query);
        apiUrl.searchParams.set('sort', sortInput.value);
        if (activeRequest) {
            activeRequest.abort();
        }
        activeRequest = new AbortController();
        const request = activeRequest;

        try {
            const response = await fetch(apiUrl, {
                headers: { Accept: 'application/json' },
                signal: request.signal
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.error || `Service search returned HTTP ${response.status}`);
            }
            if (!payload || !Array.isArray(payload.services)) {
                throw new Error('Service search returned an invalid response.');
            }

            renderServices(payload.services);
            const pageUrl = new URL(window.location.href);
            if (query === '') {
                pageUrl.searchParams.delete('q');
            } else {
                pageUrl.searchParams.set('q', query);
            }
            const defaultSort = sortInput.options[0].value;
            if (sortInput.value === defaultSort) {
                pageUrl.searchParams.delete('sort');
            } else {
                pageUrl.searchParams.set('sort', sortInput.value);
            }
            window.history.replaceState(null, '', pageUrl);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            console.error('Service search failed; loading server-rendered results.', error);
            status.textContent = 'Live search is unavailable. Loading matching services instead.';
            const fallbackUrl = new URL(form.action || window.location.href, window.location.href);
            if (query === '') {
                fallbackUrl.searchParams.delete('q');
            } else {
                fallbackUrl.searchParams.set('q', query);
            }
            fallbackUrl.searchParams.set('sort', sortInput.value);
            window.location.assign(fallbackUrl);
        } finally {
            if (activeRequest === request) {
                activeRequest = null;
            }
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        updateResults();
    });

    searchInput.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(updateResults, 250);
    });

    sortInput.addEventListener('change', () => {
        window.clearTimeout(debounceTimer);
        updateResults();
    });
});

const initializeModal = (modal, openButton, closeButtonSelector, focusContent) => {
    const closeButton = modal.querySelector(closeButtonSelector);
    if (!closeButton) {
        console.error(`Modal close button not found: ${modal.id}`);
        return;
    }
    let previousFocus = null;

    const focusableElements = () => Array.from(modal.querySelectorAll(
        'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]'
    )).filter((element) => !element.closest('[hidden]'));

    const closeModal = () => {
        modal.classList.remove('visible');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('auth-modal-open');
        if (previousFocus) {
            previousFocus.focus();
        }
    };

    const openModal = () => {
        previousFocus = document.activeElement;
        modal.classList.add('visible');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('auth-modal-open');
        focusContent();
    };

    if (openButton) {
        openButton.addEventListener('click', openModal);
    }
    closeButton.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (!modal.classList.contains('visible')) {
            return;
        }
        if (event.key === 'Escape') {
            closeModal();
            return;
        }
        if (event.key === 'Tab') {
            const focusable = focusableElements();
            if (focusable.length === 0) {
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    if (modal.classList.contains('visible')) {
        document.body.classList.add('auth-modal-open');
        focusContent();
    }
    return openModal;
};

const openModals = new Map();
document.querySelectorAll('[data-open-modal]').forEach((openButton) => {
    const modalId = openButton.dataset.openModal;
    const modal = document.getElementById(modalId);
    if (!modal) {
        console.error(`Modal not found: ${modalId}`);
        return;
    }
    if (openModals.has(modalId)) {
        return;
    }
    const openModal = initializeModal(modal, null, '[data-close-modal]', () => {
        const firstField = modal.querySelector('input:not([type="hidden"]), select, textarea');
        const closeButton = modal.querySelector('[data-close-modal]');
        (firstField || closeButton).focus();
    });
    openModals.set(modalId, openModal);
});

document.addEventListener('click', (event) => {
    const openButton = event.target.closest('[data-open-modal]');
    if (!openButton) {
        return;
    }
    const modalId = openButton.dataset.openModal;
    const modal = document.getElementById(modalId);
    const openModal = openModals.get(modalId);
    if (!modal || !openModal) {
        console.error(`Modal not initialized: ${modalId}`);
        return;
    }
    modal.querySelectorAll('[data-modal-field]').forEach((field) => {
        const value = openButton.dataset[field.dataset.modalField];
        if (value !== undefined) {
            field.value = value;
        }
    });
    openModal();
});

const authModal = document.querySelector('#auth-modal');
if (authModal) {
    const loginForm = authModal.querySelector('.login-form');
    const registerForm = authModal.querySelector('.register-form');

    const focusActiveForm = () => {
        const activeForm = loginForm.hidden ? registerForm : loginForm;
        const firstField = activeForm.querySelector('input:not([type="hidden"])');
        (firstField || authModal.querySelector('[data-close-auth]')).focus();
    };

    const setActiveForm = (formName) => {
        const showRegister = formName === 'register';
        loginForm.hidden = showRegister;
        registerForm.hidden = !showRegister;
        focusActiveForm();
    };

    const openAuthModal = initializeModal(authModal, null, '[data-close-auth]', focusActiveForm);
    document.addEventListener('click', (event) => {
        const openButton = event.target.closest('[data-open-auth]');
        if (openButton) {
            event.preventDefault();
            const bookingServiceField = loginForm.querySelector('[name="booking_service_id"]');
            const bookingServiceId = openButton.dataset.bookingServiceId || '';
            if (bookingServiceField) {
                bookingServiceField.value = bookingServiceId;
            }
            const bookingLoginMessage = loginForm.querySelector('[data-booking-login-message]');
            if (bookingLoginMessage) {
                bookingLoginMessage.hidden = bookingServiceId === '';
            }
            openAuthModal();
        }
    });
    authModal.querySelectorAll('[data-show-auth]').forEach((button) => {
        button.addEventListener('click', () => setActiveForm(button.dataset.showAuth));
    });
}