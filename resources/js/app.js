import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const pageLoader = document.querySelector('[data-page-loader]');

    if (pageLoader) {
        document.documentElement.classList.add('has-page-loader');
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const minimumDisplayDuration = prefersReducedMotion
            ? 0
            : Number(pageLoader.dataset.minimumDuration);
        const finishDuration = prefersReducedMotion
            ? 0
            : Number(pageLoader.dataset.finishDuration);
        const transitionDuration = prefersReducedMotion
            ? 0
            : Number(pageLoader.dataset.transitionDuration);
        const pageWrapper = document.querySelector('.page-wrapper');
        const loaderShownAt = performance.now();
        let isDismissalScheduled = false;

        const startPageTransition = () => {
            pageLoader.classList.add('is-finishing');
            window.setTimeout(() => {
                if (transitionDuration > 0) {
                    pageWrapper?.classList.add('is-entering');
                }

                pageLoader.classList.add('is-dismissed');
                window.setTimeout(() => {
                    pageLoader.remove();
                    pageWrapper?.classList.remove('is-entering');
                }, transitionDuration);
            }, finishDuration);
        };

        const dismissPageLoader = () => {
            if (isDismissalScheduled) {
                return;
            }

            isDismissalScheduled = true;
            const remainingDuration = Math.max(
                0,
                minimumDisplayDuration - (performance.now() - loaderShownAt),
            );

            window.setTimeout(startPageTransition, remainingDuration);
        };

        if (document.readyState === 'complete') {
            dismissPageLoader();
        } else {
            const fallbackTimer = window.setTimeout(dismissPageLoader, 4000);
            window.addEventListener('load', () => {
                window.clearTimeout(fallbackTimer);
                dismissPageLoader();
            }, { once: true });
        }
    }

    const navigationEntry = performance.getEntriesByType('navigation')[0];
    const scrollPositionKey = () => `mctbs-scroll:${window.location.pathname}${window.location.search}`;

    if (navigationEntry?.type === 'reload' && !window.location.hash) {
        const restoreScrollPosition = () => {
            const savedPosition = sessionStorage.getItem(scrollPositionKey());
            if (!savedPosition) {
                return;
            }

            const [x, y] = savedPosition.split(',').map(Number);
            window.requestAnimationFrame(() => {
                window.requestAnimationFrame(() => window.scrollTo(x, y));
            });
        };

        if (document.readyState === 'complete') {
            restoreScrollPosition();
        } else {
            window.addEventListener('load', restoreScrollPosition, { once: true });
        }
    }

    window.addEventListener('pagehide', () => {
        sessionStorage.setItem(scrollPositionKey(), `${window.scrollX},${window.scrollY}`);
    });

    document.querySelectorAll('[data-auth-back]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (document.referrer && new URL(document.referrer).origin === window.location.origin) {
                event.preventDefault();
                window.history.back();
            }
        });
    });

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('[data-typewriter]').forEach((element) => {
            const text = element.textContent.trim();
            let position = 0;

            element.setAttribute('aria-label', text);
            element.textContent = '';
            element.classList.add('is-typing');

            const typeNextCharacter = () => {
                if (position >= text.length) {
                    element.classList.remove('is-typing');
                    return;
                }

                element.textContent += text.charAt(position);
                position += 1;
                window.setTimeout(typeNextCharacter, 28);
            };

            typeNextCharacter();
        });
    }

    document.querySelectorAll('[data-register-form]').forEach((form) => {
        const stages = [...form.querySelectorAll('[data-register-stage]')];
        const progress = form.querySelector('[data-register-progress]');
        const progressBar = form.querySelector('[data-register-progress-bar]');
        const stepStatus = form.querySelector('[data-register-step-status]');
        const initialStep = Number(form.dataset.registerInitialStep) === 2 ? 2 : 1;
        const termsCheckbox = form.querySelector('#terms_accepted');
        const termsFeedback = form.querySelector('[data-terms-feedback]');

        const showStep = (step, focusFirstField = false) => {
            form.classList.add('is-enhanced');
            form.noValidate = true;

            stages.forEach((stage) => {
                stage.hidden = Number(stage.dataset.registerStage) !== step;
            });

            form.querySelectorAll('[data-register-progress-step]').forEach((item) => {
                const itemStep = Number(item.dataset.registerProgressStep);
                item.classList.toggle('is-current', itemStep === step);
                item.classList.toggle('is-complete', itemStep < step);

                if (itemStep === step) {
                    item.setAttribute('aria-current', 'step');
                } else {
                    item.removeAttribute('aria-current');
                }
            });

            progress?.querySelector('[role="progressbar"]')?.setAttribute('aria-valuenow', String(step));

            if (progressBar) {
                progressBar.style.width = `${step * 50}%`;
            }

            if (stepStatus) {
                stepStatus.textContent = step === 1
                    ? 'Step 1 of 2: Personal details'
                    : 'Step 2 of 2: Secure account';
            }

            if (focusFirstField) {
                stages.find((stage) => Number(stage.dataset.registerStage) === step)
                    ?.querySelector('input:not([type="hidden"])')
                    ?.focus();
            }
        };

        const findInvalidField = (stage) => [...stage.querySelectorAll('input, select, textarea')]
            .find((field) => !field.checkValidity());

        form.querySelector('[data-register-next]')?.addEventListener('click', () => {
            const firstStage = stages.find((stage) => Number(stage.dataset.registerStage) === 1);
            const invalidField = firstStage && findInvalidField(firstStage);

            if (invalidField) {
                invalidField.reportValidity();
                return;
            }

            if (termsCheckbox && !termsCheckbox.checked) {
                termsFeedback.hidden = false;
                termsFeedback.textContent = termsCheckbox.disabled
                    ? 'To continue, open the Terms and Conditions, scroll to the end, and select the acceptance checkbox.'
                    : 'To continue, select the checkbox to accept the Terms and Conditions.';
                termsFeedback.focus();
                return;
            }

            showStep(2, true);
        });

        form.querySelector('[data-register-back]')?.addEventListener('click', () => {
            showStep(1, true);
        });

        form.addEventListener('submit', (event) => {
            if (termsCheckbox && !termsCheckbox.checked) {
                event.preventDefault();
                showStep(1);
                termsFeedback.hidden = false;
                termsFeedback.textContent = termsCheckbox.disabled
                    ? 'To create your account, open the Terms and Conditions, scroll to the end, and select the acceptance checkbox.'
                    : 'To create your account, select the checkbox to accept the Terms and Conditions.';
                termsFeedback.focus();
                return;
            }

            const invalidStage = stages.find((stage) => findInvalidField(stage));

            if (!invalidStage) {
                return;
            }

            event.preventDefault();
            const invalidField = findInvalidField(invalidStage);
            showStep(Number(invalidStage.dataset.registerStage));
            invalidField?.reportValidity();
        });

        showStep(initialStep);
    });

    document.querySelectorAll('[data-password-requirements]').forEach((requirements) => {
        const passwordInput = requirements.closest('form')?.querySelector('[data-password-input]');
        if (!passwordInput) {
            return;
        }

        const updateRequirements = () => {
            const password = passwordInput.value;
            const satisfiedRules = {
                length: password.length >= 8 && password.length <= 15,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password),
                symbol: /[^A-Za-z0-9]/.test(password),
            };

            requirements.querySelectorAll('[data-password-rule]').forEach((item) => {
                const isSatisfied = satisfiedRules[item.dataset.passwordRule];
                item.dataset.valid = String(isSatisfied);
                item.querySelector('i').className = `fa ${isSatisfied ? 'fa-circle-check' : 'fa-circle'}`;
                item.querySelector('[data-password-rule-status]').textContent = isSatisfied ? 'Met' : 'Not met';
            });
        };

        passwordInput.addEventListener('input', updateRequirements);
        updateRequirements();
    });

    const noticeSelector = '.system-message-toast, .system-message-modal, .alert';

    const dismissNotice = (notice) => {
        if (notice.matches('dialog') && notice.open) {
            notice.close();
            return;
        }

        notice.remove();
    };

    const initializeNotice = (notice) => {
        if (notice.dataset.autoDismissInitialized) {
            return;
        }

        notice.dataset.autoDismissInitialized = 'true';

        let dismissButton = notice.querySelector('[data-dismiss-notice]');
        if (!dismissButton) {
            dismissButton = document.createElement('button');
            dismissButton.type = 'button';
            dismissButton.className = 'system-alert-dismiss';
            dismissButton.setAttribute('data-dismiss-notice', '');
            dismissButton.setAttribute('aria-label', 'Dismiss notification');
            dismissButton.textContent = '×';
            notice.append(dismissButton);
        }

        const messageLength = notice.textContent.replace('×', '').trim().length;
        const isError = notice.classList.contains('is-error')
            || notice.classList.contains('alert-danger')
            || notice.getAttribute('role') === 'alert';
        let remaining = Math.min(8000, 3000 + messageLength * 50) + (isError ? 2000 : 0);
        let startedAt;
        let timer;

        const pause = () => {
            if (timer) {
                window.clearTimeout(timer);
                timer = undefined;
                remaining -= performance.now() - startedAt;
            }
        };

        const resume = () => {
            if (timer || notice.matches(':hover')) {
                return;
            }

            startedAt = performance.now();
            timer = window.setTimeout(() => dismissNotice(notice), Math.max(0, remaining));
        };

        notice.addEventListener('mouseenter', pause);
        notice.addEventListener('mouseleave', resume);
        dismissButton.addEventListener('click', () => dismissNotice(notice));
        resume();
    };

    const initializeNotices = (root = document) => {
        if (root.matches?.(noticeSelector)) {
            initializeNotice(root);
        }

        root.querySelectorAll?.(noticeSelector).forEach(initializeNotice);
    };

    initializeNotices();
    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element) {
                    initializeNotices(node);
                }
            });
        });
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('click', (event) => {
        const clickedElement = event.target instanceof Element ? event.target : null;
        if (!clickedElement) {
            return;
        }

        const openButton = clickedElement.closest('[data-open-arrival-review]');
        if (openButton) {
            const dialog = document.getElementById(`arrival-review-${openButton.dataset.openArrivalReview}`);
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }

            return;
        }

        if (clickedElement.closest('[data-close-arrival-review]')) {
            clickedElement.closest('dialog')?.close();
            return;
        }

        if (clickedElement.closest('[data-close-arrival-reject]')) {
            const rejectPanel = clickedElement.closest('details');
            rejectPanel?.removeAttribute('open');
            const rejectionNote = rejectPanel?.querySelector('textarea');
            if (rejectionNote) {
                rejectionNote.value = '';
            }

            return;
        }

        const clickedDialog = clickedElement.closest('dialog');
        if (clickedElement === clickedDialog && clickedDialog?.open) {
            clickedDialog.close();
            return;
        }

        if (clickedElement.matches('.modal-overlay.open')) {
            clickedElement.classList.remove('open');
            clickedElement.setAttribute('aria-hidden', 'true');
        }
    });

    document.querySelectorAll('[data-auto-open-dialog]').forEach((dialog) => {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    });
    document.querySelectorAll('[data-auto-open-arrival-review="true"]').forEach((dialog) => {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    });

    document.querySelectorAll('[data-calendar-unit-list-toggle]').forEach((button) => {
        const unitList = button.previousElementSibling;
        const units = [...(unitList?.querySelectorAll('.calendar-unit-option') ?? [])];

        button.addEventListener('click', () => {
            const isExpanded = button.getAttribute('aria-expanded') !== 'true';
            units.forEach((unit, index) => {
                unit.hidden = !isExpanded && index >= 5 && !unit.classList.contains('active');
            });
            button.setAttribute('aria-expanded', String(isExpanded));
            button.textContent = isExpanded
                ? 'Show fewer units'
                : `View all ${units.length} units`;
        });
    });

    const scrollSections = [...document.querySelectorAll('[data-scroll-section]')];
    const scrollNavLinks = [...document.querySelectorAll('[data-scroll-nav]')];

    if (scrollSections.length && scrollNavLinks.length) {
        let scrollFramePending = false;
        const updateScrollNavigation = () => {
            scrollFramePending = false;
            const activeSection = [...scrollSections]
                .filter((section) => section.getBoundingClientRect().top <= window.innerHeight * 0.35)
                .at(-1) ?? scrollSections[0];

            scrollNavLinks.forEach((link) => {
                link.classList.toggle('active', link.dataset.scrollNav === activeSection.dataset.scrollSection);
            });
        };

        window.addEventListener('scroll', () => {
            if (!scrollFramePending) {
                scrollFramePending = true;
                window.requestAnimationFrame(updateScrollNavigation);
            }
        }, { passive: true });
        updateScrollNavigation();
    }

    const handleDropdownToggle = (toggle, dropdown) => {
        if (!dropdown) {
            return;
        }

        const isOpen = dropdown.classList.contains('open');

        document.querySelectorAll('.nav-dropdown.open, .notif-dropdown.open').forEach((openDropdown) => {
            if (openDropdown !== dropdown) {
                openDropdown.classList.remove('open');
                const openToggle = openDropdown.matches('.nav-dropdown')
                    ? openDropdown.querySelector('[data-dropdown-toggle]')
                    : openDropdown.previousElementSibling;
                if (openToggle) {
                    openToggle.setAttribute('aria-expanded', 'false');
                }
            }
        });

        dropdown.classList.toggle('open', !isOpen);
        toggle.setAttribute('aria-expanded', String(!isOpen));
    };

    document.querySelectorAll('[data-dropdown-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            const dropdown = toggle.closest('.nav-dropdown');
            handleDropdownToggle(toggle, dropdown);
        });
    });

    document.querySelectorAll('[data-notification-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            const dropdown = toggle.nextElementSibling;
            handleDropdownToggle(toggle, dropdown);
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.nav-dropdown') && !event.target.closest('.notif-wrapper')) {
            document.querySelectorAll('.nav-dropdown.open, .notif-dropdown.open').forEach((dropdown) => {
                dropdown.classList.remove('open');
                const toggle = dropdown.matches('.nav-dropdown')
                    ? dropdown.querySelector('[data-dropdown-toggle]')
                    : dropdown.previousElementSibling;
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });

    document.addEventListener('click', (event) => {
        document.querySelectorAll('.chat-message-menu[open], .chat-actions-menu[open], .chat-folder-menu[open]')
            .forEach((menu) => {
                if (!menu.contains(event.target)) {
                    menu.removeAttribute('open');
                }
            });
    });

    document.querySelectorAll('[data-booking-filters]').forEach((filters) => {
        const root = filters.closest('[data-booking-filter-root]') ?? document;
        const searchInput = filters.querySelector('[data-booking-search]');
        const fromDateInput = filters.querySelector('[data-booking-from]');
        const toDateInput = filters.querySelector('[data-booking-to]');
        const sortButton = filters.querySelector('[data-booking-sort]');
        const panels = root.querySelectorAll('[data-booking-filter-panel]');
        const storageKey = `mctbs-booking-filters:${window.location.pathname}`;
        const savedFilters = JSON.parse(sessionStorage.getItem(storageKey) || '{}');

        if (searchInput && typeof savedFilters.search === 'string') {
            searchInput.value = savedFilters.search;
        }
        if (fromDateInput && typeof savedFilters.fromDate === 'string') {
            fromDateInput.value = savedFilters.fromDate;
        }
        if (toDateInput && typeof savedFilters.toDate === 'string') {
            toDateInput.value = savedFilters.toDate;
        }
        if (sortButton && ['newest', 'oldest'].includes(savedFilters.direction)) {
            sortButton.dataset.direction = savedFilters.direction;
        }

        const persistFilters = () => {
            sessionStorage.setItem(storageKey, JSON.stringify({
                search: searchInput?.value ?? '',
                fromDate: fromDateInput?.value ?? '',
                toDate: toDateInput?.value ?? '',
                direction: sortButton?.dataset.direction ?? 'newest',
            }));
        };

        const updateSortButton = () => {
            if (!sortButton) {
                return;
            }

            const newestFirst = sortButton.dataset.direction !== 'oldest';
            const icon = sortButton.querySelector('[data-booking-sort-icon]');
            const label = sortButton.querySelector('[data-booking-sort-label]');
            if (icon) {
                icon.className = `fa ${newestFirst ? 'fa-arrow-down' : 'fa-arrow-up'}`;
            }
            if (label) {
                label.textContent = newestFirst ? 'Newest first' : 'Oldest first';
            }
            sortButton.setAttribute(
                'aria-label',
                `Sorted ${newestFirst ? 'newest' : 'oldest'} first. Click to sort ${newestFirst ? 'oldest' : 'newest'} first.`,
            );
        };

        const applyFilters = () => {
            const searchTerm = searchInput?.value.trim().toLocaleLowerCase() ?? '';
            const fromDate = fromDateInput?.value ?? '';
            const toDate = toDateInput?.value ?? '';
            const newestFirst = sortButton?.dataset.direction !== 'oldest';

            panels.forEach((panel) => {
                const list = panel.querySelector('[data-booking-list]');
                const itemsContainer = panel.querySelector('[data-booking-items]');
                const items = [...panel.querySelectorAll('[data-booking-item]')];

                if (itemsContainer) {
                    items.sort((first, second) => {
                        const difference = Number(first.dataset.createdAt ?? 0) - Number(second.dataset.createdAt ?? 0);

                        return newestFirst ? -difference : difference;
                    });
                    items.forEach((item) => itemsContainer.append(item));
                }

                if (items.length === 0) {
                    return;
                }

                let visibleCount = 0;
                items.forEach((item) => {
                    const itemSearch = (item.dataset.search ?? item.textContent).toLocaleLowerCase();
                    const checkIn = item.dataset.checkIn ?? '';
                    const checkOut = item.dataset.checkOut ?? '';
                    const dateRangeValid = !fromDate || !toDate || fromDate <= toDate;
                    const dateMatches = dateRangeValid
                        && (!fromDate || checkOut > fromDate)
                        && (!toDate || checkIn <= toDate);
                    const matches = itemSearch.includes(searchTerm) && dateMatches;

                    item.hidden = !matches;
                    if (matches) {
                        visibleCount += 1;
                    }
                });

                if (list) {
                    list.hidden = visibleCount === 0;
                }
                const emptyState = panel.querySelector('[data-filter-empty]');
                if (emptyState) {
                    emptyState.hidden = visibleCount !== 0;
                }
            });
        };

        filters.addEventListener('submit', (event) => event.preventDefault());
        searchInput?.addEventListener('input', () => {
            applyFilters();
            persistFilters();
        });
        fromDateInput?.addEventListener('input', () => {
            applyFilters();
            persistFilters();
        });
        fromDateInput?.addEventListener('change', () => {
            applyFilters();
            persistFilters();
        });
        toDateInput?.addEventListener('input', () => {
            applyFilters();
            persistFilters();
        });
        toDateInput?.addEventListener('change', () => {
            applyFilters();
            persistFilters();
        });
        sortButton?.addEventListener('click', () => {
            sortButton.dataset.direction = sortButton.dataset.direction === 'oldest' ? 'newest' : 'oldest';
            updateSortButton();
            applyFilters();
            persistFilters();
        });
        filters.addEventListener('reset', () => {
            window.setTimeout(() => {
                if (sortButton) {
                    sortButton.dataset.direction = 'newest';
                    updateSortButton();
                }
                applyFilters();
                persistFilters();
            }, 0);
        });

        updateSortButton();
        applyFilters();
    });

    document.querySelectorAll('[data-history-archive-form]').forEach((form) => {
        const selectAll = form.querySelector('[data-archive-select-all]');
        const checkboxes = [...form.querySelectorAll('[data-archive-booking]')];
        const submitButton = form.querySelector('[data-archive-submit]');
        const selectionCount = form.querySelector('[data-archive-count]');

        const updateSelection = () => {
            const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
            if (submitButton) {
                submitButton.disabled = selectedCount === 0;
            }
            if (selectionCount) {
                selectionCount.textContent = `${selectedCount} selected`;
            }
            if (selectAll) {
                selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
                selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
            }
        };

        selectAll?.addEventListener('change', () => {
            checkboxes.forEach((checkbox) => {
                checkbox.checked = selectAll.checked;
            });
            updateSelection();
        });
        checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
        form.addEventListener('submit', (event) => {
            if (!checkboxes.some((checkbox) => checkbox.checked)) {
                event.preventDefault();
            }
        });
        updateSelection();
    });

    const statusTooltip = document.createElement('div');
    statusTooltip.id = 'booking-status-tooltip';
    statusTooltip.className = 'booking-status-tooltip';
    statusTooltip.setAttribute('role', 'tooltip');
    statusTooltip.hidden = true;
    document.body.append(statusTooltip);

    let activeStatusIndicator = null;
    let statusTooltipTimer;
    let statusTooltipHideTimer;

    const positionStatusTooltip = () => {
        if (!activeStatusIndicator) {
            return;
        }

        statusTooltip.textContent = activeStatusIndicator.dataset.statusTooltip;
        statusTooltip.hidden = false;
        const indicatorRect = activeStatusIndicator.getBoundingClientRect();
        const tooltipRect = statusTooltip.getBoundingClientRect();
        const viewportPadding = 12;
        const left = Math.max(
            viewportPadding,
            Math.min(
                indicatorRect.left + (indicatorRect.width - tooltipRect.width) / 2,
                window.innerWidth - tooltipRect.width - viewportPadding,
            ),
        );
        const above = indicatorRect.top - tooltipRect.height - 8;
        const top = above >= viewportPadding
            ? above
            : Math.min(indicatorRect.bottom + 8, window.innerHeight - tooltipRect.height - viewportPadding);

        statusTooltip.style.left = `${left}px`;
        statusTooltip.style.top = `${Math.max(viewportPadding, top)}px`;
        window.requestAnimationFrame(() => statusTooltip.classList.add('is-visible'));
    };

    const showStatusTooltip = (indicator) => {
        window.clearTimeout(statusTooltipTimer);
        window.clearTimeout(statusTooltipHideTimer);
        activeStatusIndicator = indicator;
        statusTooltipTimer = window.setTimeout(positionStatusTooltip, 500);
    };

    const hideStatusTooltip = (indicator) => {
        if (indicator !== activeStatusIndicator) {
            return;
        }

        window.clearTimeout(statusTooltipTimer);
        activeStatusIndicator = null;
        statusTooltip.classList.remove('is-visible');
        statusTooltipHideTimer = window.setTimeout(() => {
            if (!activeStatusIndicator) {
                statusTooltip.hidden = true;
            }
        }, 120);
    };

    document.querySelectorAll('[data-status-tooltip]').forEach((indicator) => {
        indicator.addEventListener('mouseenter', () => showStatusTooltip(indicator));
        indicator.addEventListener('mouseleave', () => hideStatusTooltip(indicator));
        indicator.addEventListener('focus', () => showStatusTooltip(indicator));
        indicator.addEventListener('blur', () => hideStatusTooltip(indicator));
    });

    document.querySelectorAll('[data-ajax-search]').forEach((form) => {
        const input = form.querySelector('input[name="q"]');
        const results = document.querySelector(form.dataset.results);
        const loadingIndicator = form.dataset.loading
            ? document.querySelector(form.dataset.loading)
            : null;
        const status = form.querySelector('[data-search-status]');
        const error = form.querySelector('[data-search-error]');
        let timer;
        let controller;

        if (!input || !results) {
            return;
        }

        const search = async () => {
            controller?.abort();
            const requestController = new AbortController();
            controller = requestController;
            form.setAttribute('aria-busy', 'true');
            results.setAttribute('aria-busy', 'true');
            if (loadingIndicator) {
                loadingIndicator.hidden = false;
            }
            if (error) {
                error.hidden = true;
                error.textContent = '';
            }
            if (status) {
                status.textContent = 'Searching…';
            }

            const url = new URL(form.action, window.location.href);
            new URLSearchParams(window.location.search).forEach((value, key) => {
                if (key !== input.name) {
                    url.searchParams.set(key, value);
                }
            });
            if (input.value.trim()) {
                url.searchParams.set(input.name, input.value.trim());
            } else {
                url.searchParams.delete(input.name);
            }

            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: requestController.signal,
                });
                if (!response.ok) {
                    throw new Error(`Search failed with status ${response.status}.`);
                }

                const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
                const replacement = responseDocument.querySelector(form.dataset.results);
                if (!replacement) {
                    throw new Error('Search response did not contain a results section.');
                }
                results.innerHTML = replacement.innerHTML;
                window.history.replaceState({}, '', url);
                if (status) {
                    status.textContent = 'Search results updated.';
                }
            } catch (searchError) {
                if (searchError.name === 'AbortError') {
                    return;
                }
                if (error) {
                    error.textContent = 'Search could not be completed. Please try again.';
                    error.hidden = false;
                }
                if (status) {
                    status.textContent = 'Search failed.';
                }
                console.error(searchError);
            } finally {
                if (controller === requestController) {
                    form.removeAttribute('aria-busy');
                    results.removeAttribute('aria-busy');
                    if (loadingIndicator) {
                        loadingIndicator.hidden = true;
                    }
                }
            }
        };

        form.addEventListener('submit', (event) => event.preventDefault());
        input.addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(search, 300);
        });
    });

    document.addEventListener('click', (event) => {
        const addPolicyButton = event.target.closest('[data-add-house-policy]');
        if (addPolicyButton) {
            const fieldGroup = addPolicyButton.closest('.house-policy-fields');
            const rows = fieldGroup.querySelector('[data-house-policies]');
            const template = fieldGroup.querySelector('[data-house-policy-template]');
            const existingRows = [...rows.querySelectorAll('[data-house-policy-row]')];
            const nextIndex = existingRows.reduce((highestIndex, row) => {
                const input = row.querySelector('[name^="policies["]');
                const index = Number(input?.name.match(/\[(\d+)\]/)?.[1] ?? -1);

                return Math.max(highestIndex, index);
            }, -1) + 1;
            const policyRow = template.content.cloneNode(true);

            policyRow.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace('__INDEX__', String(nextIndex));
            });
            rows.append(policyRow);
            rows.querySelector('[data-house-policy-row]:last-child input')?.focus();

            return;
        }

        const removePolicyButton = event.target.closest('[data-remove-house-policy]');
        if (removePolicyButton) {
            removePolicyButton.closest('[data-house-policy-row]')?.remove();

            return;
        }

        const addButton = event.target.closest('[data-add-social-link]');
        if (addButton) {
            const fieldGroup = addButton.closest('.form-group');
            const rows = fieldGroup.querySelector('[data-social-links]');
            const template = fieldGroup.querySelector('[data-social-link-template]');
            const existingRows = [...rows.querySelectorAll('[data-social-link-row]')];
            if (existingRows.length >= 10) {
                addButton.disabled = true;
                return;
            }

            const nextIndex = existingRows.reduce((highestIndex, row) => {
                const input = row.querySelector('[name^="social_links["]');
                const index = Number(input?.name.match(/\[(\d+)\]/)?.[1] ?? -1);

                return Math.max(highestIndex, index);
            }, -1) + 1;
            const row = template.content.cloneNode(true);

            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace('__INDEX__', String(nextIndex));
            });
            rows.append(row);
            addButton.disabled = existingRows.length + 1 >= 10;

            return;
        }

        const removeButton = event.target.closest('[data-remove-social-link]');
        if (removeButton) {
            const rows = removeButton.closest('[data-social-links]');
            const row = removeButton.closest('[data-social-link-row]');
            if (rows.querySelectorAll('[data-social-link-row]').length > 1) {
                row.remove();
            } else {
                row.querySelectorAll('input').forEach((input) => {
                    input.value = '';
                });
            }

            rows.parentElement.querySelector('[data-add-social-link]').disabled = false;
        }
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('.tabs .tab-btn');
        if (button) {
            const tabs = button.closest('.tabs');
            const panes = tabs.parentElement.querySelectorAll('.tab-pane');
            tabs.querySelectorAll('.tab-btn').forEach((tab) => tab.classList.remove('active'));
            panes.forEach((pane) => pane.classList.remove('active'));
            button.classList.add('active');
            document.getElementById(button.dataset.tab)?.classList.add('active');

            if (tabs.closest('[data-booking-filter-root]')) {
                const selectedTab = button.dataset.tab.replace('-bookings', '');
                const url = new URL(window.location.href);

                if (selectedTab === 'pending') {
                    url.searchParams.delete('tab');
                } else {
                    url.searchParams.set('tab', selectedTab);
                }

                window.history.replaceState({}, '', url);
            }
        }
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const filterToggle = document.querySelector('.analytics-filter-toggle');
    const filterPanel = document.getElementById('analytics-filter-panel');
    filterToggle?.addEventListener('click', () => {
        const opening = filterPanel.hidden;
        filterPanel.hidden = !opening;
        filterToggle.setAttribute('aria-expanded', String(opening));
    });

    const setReportTab = (tabName) => {
        document.querySelectorAll('[data-report-tab]').forEach((tab) => {
            const active = tab.dataset.reportTab === tabName;
            tab.classList.toggle('active', active);
            tab.setAttribute('aria-selected', String(active));
        });
        document.querySelectorAll('[data-report-panel]').forEach((panel) => {
            panel.classList.toggle('active', panel.dataset.reportPanel === tabName);
        });
        const hiddenTab = filterPanel?.querySelector('input[name="report_tab"]');
        if (hiddenTab) {
            hiddenTab.value = tabName;
        }
    };
    document.querySelectorAll('[data-report-tab]').forEach((tab) => {
        tab.addEventListener('click', () => setReportTab(tab.dataset.reportTab));
    });
    document.querySelectorAll('[data-switch-report-tab]').forEach((button) => {
        button.addEventListener('click', () => setReportTab(button.dataset.switchReportTab));
    });

    document.querySelectorAll('[data-breakdown-section]').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('[data-breakdown-section]').forEach((item) => item.classList.toggle('active', item === tab));
            document.querySelectorAll('[data-breakdown-panel]').forEach((panel) => {
                panel.classList.toggle('active', panel.dataset.breakdownPanel === tab.dataset.breakdownSection);
            });
        });
    });

    const chartContainer = document.getElementById('analytics-line-chart');
    const chartTitle = document.getElementById('analytics-chart-title');
    const chartHeadline = document.getElementById('analytics-chart-headline');
    const formatCurrency = (value) => new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 2,
    }).format(value);

    const drawChart = (metric) => {
        if (!chartContainer || !window.analyticsDatasets) {
            return;
        }
        const rows = window.analyticsDatasets[metric] ?? [];
        const width = 900;
        const height = 320;
        const padding = { top: 24, right: 18, bottom: 48, left: 86 };
        const values = rows.map((row) => Number(row.value) || 0);
        const maximum = Math.max(...values, 1);
        const plotWidth = width - padding.left - padding.right;
        const plotHeight = height - padding.top - padding.bottom;
        const points = rows.map((row, index) => {
            const x = rows.length === 1
                ? padding.left + plotWidth / 2
                : padding.left + (index / (rows.length - 1)) * plotWidth;
            const y = padding.top + plotHeight - (Number(row.value) / maximum) * plotHeight;
            return { x, y, ...row };
        });

        if (rows.length === 0) {
            chartContainer.innerHTML = '<div class="analytics-empty analytics-chart-empty">No data available for this reporting period.</div>';
            return;
        }

        const grid = Array.from({ length: 5 }, (_, index) => {
            const y = padding.top + (index / 4) * plotHeight;
            const value = maximum - (index / 4) * maximum;
            const label = metric === 'revenue' || metric === 'payments'
                ? new Intl.NumberFormat('en-PH', {
                    style: 'currency',
                    currency: 'PHP',
                    notation: 'compact',
                    maximumFractionDigits: 1,
                }).format(value)
                : String(Math.round(value));
            return `<line x1="${padding.left}" y1="${y}" x2="${width - padding.right}" y2="${y}" class="analytics-chart-grid"/>
                <text x="${padding.left - 12}" y="${y + 4}" text-anchor="end" class="analytics-chart-axis">${label}</text>`;
        }).join('');
        const polyline = points.map((point) => `${point.x},${point.y}`).join(' ');
        const area = points.length
            ? `M ${points[0].x} ${padding.top + plotHeight} L ${points.map((point) => `${point.x} ${point.y}`).join(' L')} L ${points.at(-1).x} ${padding.top + plotHeight} Z`
            : '';
        const dots = points.map((point) => `
            <circle cx="${point.x}" cy="${point.y}" r="4" class="analytics-chart-dot">
                <title>${point.label}: ${metric === 'revenue' || metric === 'payments' ? formatCurrency(point.value) : point.value}</title>
            </circle>`).join('');
        const labelStep = Math.max(1, Math.ceil(rows.length / 6));
        const labels = points.map((point, index) => {
            if (index % labelStep !== 0 && index !== points.length - 1) {
                return '';
            }

            const axisLabel = point.label.replace(/^(week|month)\s+of\s+/i, '');
            const displayLabel = axisLabel.length > 12 ? `${axisLabel.slice(0, 11)}…` : axisLabel;

            return `<text x="${point.x}" y="${height - 12}" text-anchor="middle" class="analytics-chart-axis"><title>${point.label}</title>${displayLabel}</text>`;
        }).join('');

        chartContainer.innerHTML = `<svg viewBox="0 0 ${width} ${height}" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
            ${grid}
            <path d="${area}" class="analytics-chart-area"></path>
            <polyline points="${polyline}" class="analytics-chart-line"></polyline>
            ${dots}${labels}
        </svg>`;
    };

    document.querySelectorAll('[data-chart-metric]').forEach((button) => {
        button.addEventListener('click', () => {
            const metric = button.dataset.chartMetric;
            document.querySelectorAll('[data-chart-metric]').forEach((item) => {
                const active = item === button;
                item.classList.toggle('active', active);
                item.setAttribute('aria-selected', String(active));
            });
            chartTitle.textContent = {
                revenue: 'Net Revenue',
                bookings: 'Booking Count',
                payments: 'Verified Payments',
            }[metric];
            chartHeadline.textContent = metric === 'revenue'
                ? formatCurrency(window.analyticsTotalRevenue)
                : (metric === 'payments' ? formatCurrency(window.analyticsTotalPayments) : String(window.analyticsTotalBookings));
            drawChart(metric);
        });
    });
    drawChart('revenue');

    const reportYear = document.getElementById('report-year');
    const reportQuarter = document.getElementById('report-quarter');
    const reportFrom = document.getElementById('report-from-date');
    const reportTo = document.getElementById('report-to-date');
    const fillQuarterRange = () => {
        if (!reportYear || !reportQuarter || !reportFrom || !reportTo) {
            return;
        }
        const year = Number(reportYear.value);
        const quarter = reportQuarter.value;
        if (quarter === 'Custom') {
            return;
        }
        const startMonth = quarter === 'All' ? 1 : (Number(quarter.slice(1)) - 1) * 3 + 1;
        const endMonth = quarter === 'All' ? 12 : startMonth + 2;
        reportFrom.value = `${year}-${String(startMonth).padStart(2, '0')}-01`;
        const end = new Date(year, endMonth, 0);
        reportTo.value = `${year}-${String(endMonth).padStart(2, '0')}-${String(end.getDate()).padStart(2, '0')}`;
    };
    reportQuarter?.addEventListener('change', fillQuarterRange);
    reportYear?.addEventListener('change', () => {
        if (reportQuarter?.value !== 'Custom') {
            fillQuarterRange();
        }
    });
    [reportFrom, reportTo].forEach((field) => field?.addEventListener('input', () => {
        if (reportQuarter) {
            reportQuarter.value = 'Custom';
        }
    }));
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-chat-details-toggle]').forEach((button) => {
        const workspace = button.closest('.chat-workspace');
        const panel = workspace?.querySelector('[data-chat-details-panel]');

        if (!workspace || !panel) {
            return;
        }

        button.addEventListener('click', () => {
            const isOpen = workspace.classList.toggle('chat-workspace--details-open');
            button.setAttribute('aria-expanded', String(isOpen));
            button.setAttribute('aria-label', isOpen ? 'Hide conversation information' : 'Show conversation information');
            button.title = isOpen ? 'Hide conversation information' : 'Show conversation information';
            panel.setAttribute('aria-hidden', String(!isOpen));
        });
    });

    document.querySelectorAll('[data-chat-poll-url]').forEach((messageList) => {
        const syncStatus = document.querySelector('[data-chat-sync-status]');
        const viewerType = messageList.dataset.viewerType ?? '';
        const viewerId = messageList.dataset.viewerId ?? '';
        const guestId = messageList.dataset.guestId ?? '';
        const conversationId = messageList.dataset.conversationId ?? '';
        const pinUrlTemplate = messageList.dataset.pinUrlTemplate ?? '';
        const unsendUrlTemplate = messageList.dataset.unsendUrlTemplate ?? '';
        const thread = messageList.closest('.chat-thread');
        const csrfToken = messageList.dataset.csrfToken ?? '';
        let lastMessageId = Number(messageList.dataset.lastMessageId ?? 0);
        let timer;
        let isPolling = false;

        const urlForMessage = (template, messageId) => template.replace(
            '__message_id__',
            encodeURIComponent(String(messageId))
        );
        const composer = thread?.querySelector('[data-message-composer]');
        const composerForm = composer?.closest('form');
        const resizeComposer = () => {
            if (!composer) {
                return;
            }

            composer.style.height = 'auto';
            composer.style.height = `${Math.min(composer.scrollHeight, 120)}px`;
            composer.style.overflowY = composer.scrollHeight > 120 ? 'auto' : 'hidden';
        };

        composer?.addEventListener('input', resizeComposer);
        composer?.addEventListener('focus', resizeComposer);
        composer?.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing) {
                return;
            }

            event.preventDefault();
            composerForm?.requestSubmit();
        });
        resizeComposer();

        const showInteractionError = (error) => {
            if (syncStatus) {
                syncStatus.textContent = 'Could not update this message. Please try again.';
                syncStatus.hidden = false;
            }
            console.error('Unable to update conversation interaction.', error);
        };

        const postAction = async (url, payload = {}) => {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'no-store',
                body: JSON.stringify(payload),
            });
            if (!response.ok) {
                throw new Error(`Conversation action returned HTTP ${response.status}.`);
            }

            return response.json();
        };

        const createMessageRow = (message) => {
            const isSystemMessage = message.senderType === 'system';
            const isOutgoing = !isSystemMessage && (viewerType === 'team'
                ? ['user', 'assistant'].includes(message.senderType)
                    && String(message.senderId ?? '') !== guestId
                : (message.senderId !== null && String(message.senderId) === viewerId)
                    || (message.senderType === 'visitor' && viewerType === 'visitor'));
            const row = document.createElement('article');
            row.className = `chat-message-row${isSystemMessage ? ' chat-message-row--system' : (isOutgoing ? ' chat-message-row--outgoing' : ' chat-message-row--incoming')}`;
            row.dataset.messageId = String(message.id);
            row.dataset.senderType = message.senderType;
            row.dataset.isPinned = 'false';

            const meta = document.createElement('div');
            meta.className = 'chat-message-meta';
            const sender = document.createElement('span');
            sender.textContent = message.senderName;
            const time = document.createElement('time');
            time.dateTime = message.sentAt;
            time.textContent = message.timeLabel;
            meta.append(sender, time);

            const pinIndicator = document.createElement('span');
            pinIndicator.className = 'chat-message-pin-indicator';
            pinIndicator.dataset.messagePinIndicator = 'true';
            pinIndicator.hidden = true;
            const pinIcon = document.createElement('i');
            pinIcon.className = 'fa fa-thumbtack';
            pinIcon.setAttribute('aria-hidden', 'true');
            pinIndicator.append(pinIcon, document.createTextNode(' Pinned for you'));

            row.append(meta, pinIndicator);
            if (message.replyTo) {
                const quote = document.createElement('button');
                quote.className = 'chat-message-reply-quote';
                quote.type = 'button';
                quote.dataset.chatJumpToMessage = 'true';
                quote.dataset.messageId = String(message.replyTo.id);
                const quoteSender = document.createElement('strong');
                quoteSender.textContent = `Replying to ${message.replyTo.senderName}`;
                const quoteText = document.createElement('span');
                quoteText.textContent = message.replyTo.text.length > 120
                    ? `${message.replyTo.text.slice(0, 117)}...`
                    : message.replyTo.text;
                quote.append(quoteSender, quoteText);
                row.append(quote);
            }

            const bubble = document.createElement('div');
            bubble.className = 'chat-message-bubble';
            bubble.textContent = message.text;
            row.append(bubble);
            if (Array.isArray(message.attachments) && message.attachments.length > 0) {
                const attachments = document.createElement('div');
                attachments.className = 'chat-message-attachments';
                message.attachments.forEach((attachment) => {
                    const link = document.createElement('a');
                    link.href = attachment.url;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.setAttribute('aria-label', `View attached photo: ${attachment.name}`);
                    const image = document.createElement('img');
                    image.src = attachment.url;
                    image.alt = attachment.name;
                    image.loading = 'lazy';
                    link.append(image);
                    attachments.append(link);
                });
                row.append(attachments);
            }

            const actions = document.createElement('details');
            actions.className = 'chat-message-menu';
            const menuSummary = document.createElement('summary');
            menuSummary.className = 'chat-message-menu-trigger';
            menuSummary.setAttribute('aria-label', 'Message options');
            menuSummary.title = 'Message options';
            const menuIcon = document.createElement('i');
            menuIcon.className = 'fa fa-ellipsis';
            menuIcon.setAttribute('aria-hidden', 'true');
            menuSummary.append(menuIcon);
            const menuPanel = document.createElement('div');
            menuPanel.className = 'chat-message-menu-panel';
            const replyButton = document.createElement('button');
            replyButton.className = 'chat-message-action';
            replyButton.type = 'button';
            replyButton.dataset.chatReplyMessage = 'true';
            replyButton.dataset.messageId = String(message.id);
            const replyIcon = document.createElement('i');
            replyIcon.className = 'fa fa-reply';
            replyIcon.setAttribute('aria-hidden', 'true');
            replyButton.append(replyIcon, document.createTextNode(' Reply'));
            menuPanel.append(replyButton);

            if (pinUrlTemplate !== '' && !isOutgoing) {
                const pinButton = document.createElement('button');
                pinButton.className = 'chat-message-action';
                pinButton.type = 'button';
                pinButton.dataset.chatPinToggle = 'true';
                pinButton.dataset.messageId = String(message.id);
                pinButton.dataset.isPinned = 'false';
                pinButton.dataset.pinUrl = urlForMessage(pinUrlTemplate, message.id);
                const pinIcon = document.createElement('i');
                pinIcon.className = 'fa fa-thumbtack';
                pinIcon.setAttribute('aria-hidden', 'true');
                pinButton.append(pinIcon, document.createTextNode(' Pin'));
                menuPanel.append(pinButton);
            }

            if (isOutgoing && unsendUrlTemplate !== '') {
                const unsendButton = document.createElement('button');
                unsendButton.className = 'chat-message-action is-danger';
                unsendButton.type = 'button';
                unsendButton.dataset.chatUnsend = 'true';
                unsendButton.dataset.messageId = String(message.id);
                unsendButton.dataset.unsendUrl = urlForMessage(unsendUrlTemplate, message.id);
                const unsendIcon = document.createElement('i');
                unsendIcon.className = 'fa fa-trash';
                unsendIcon.setAttribute('aria-hidden', 'true');
                unsendButton.append(unsendIcon, document.createTextNode(' Unsend'));
                menuPanel.append(unsendButton);
            }

            actions.append(menuSummary, menuPanel);
            row.append(actions);
            messageList.append(row);
        };

        const updatePinnedMessages = (pins, pinnedMessageIds) => {
            if (!pinUrlTemplate || !thread || !Array.isArray(pins) || !Array.isArray(pinnedMessageIds)) {
                return;
            }

            const pinnedIds = new Set(pinnedMessageIds.map((id) => String(id)));
            messageList.querySelectorAll('[data-message-id]').forEach((row) => {
                const isPinned = pinnedIds.has(row.dataset.messageId);
                row.dataset.isPinned = String(isPinned);
                const indicator = row.querySelector('[data-message-pin-indicator]');
                if (indicator) {
                    indicator.hidden = !isPinned;
                }

                const button = row.querySelector('[data-chat-pin-toggle]');
                if (button) {
                    button.dataset.isPinned = String(isPinned);
                    if (!button.closest('[data-pinned-message-id]')) {
                        const icon = button.querySelector('i');
                        button.replaceChildren(icon, document.createTextNode(isPinned ? ' Unpin' : ' Pin'));
                    }
                }
            });

            thread.querySelectorAll('[data-chat-pin-count]').forEach((count) => {
                count.textContent = String(pins.length);
            });

            const list = thread.querySelector('[data-chat-pinned-list]');
            if (!list) {
                return;
            }
            list.replaceChildren();
            if (pins.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'chat-pinned-empty';
                empty.dataset.chatPinsEmpty = 'true';
                empty.textContent = 'No messages pinned yet.';
                list.append(empty);
                return;
            }

            pins.forEach((pin) => {
                const item = document.createElement('article');
                item.className = 'chat-pinned-item';
                item.dataset.pinnedMessageId = String(pin.id);
                const avatar = document.createElement('span');
                avatar.className = 'chat-pinned-avatar';
                avatar.setAttribute('aria-hidden', 'true');
                avatar.textContent = pin.senderName.trim().slice(0, 1).toUpperCase();
                const link = document.createElement('button');
                link.className = 'chat-pinned-message-link';
                link.type = 'button';
                link.dataset.chatJumpToMessage = 'true';
                link.dataset.messageId = String(pin.id);
                const meta = document.createElement('div');
                meta.className = 'chat-pinned-meta';
                const author = document.createElement('strong');
                author.textContent = pin.senderName;
                const time = document.createElement('time');
                time.dateTime = pin.sentAt;
                time.textContent = pin.timeLabel;
                meta.append(author, time);
                const text = document.createElement('p');
                text.className = 'chat-pinned-bubble';
                text.textContent = pin.text;
                link.append(meta, text);

                const unpin = document.createElement('button');
                unpin.className = 'chat-message-action chat-pinned-unpin';
                unpin.type = 'button';
                unpin.setAttribute('aria-label', 'Unpin message');
                unpin.dataset.chatPinToggle = 'true';
                unpin.dataset.messageId = String(pin.id);
                unpin.dataset.isPinned = 'true';
                unpin.dataset.pinUrl = urlForMessage(pinUrlTemplate, pin.id);
                const icon = document.createElement('i');
                icon.className = 'fa fa-thumbtack';
                icon.setAttribute('aria-hidden', 'true');
                unpin.append(icon);
                item.append(avatar, link, unpin);
                list.append(item);
            });
        };

        const setReplyTarget = (row) => {
            const replyId = thread?.querySelector('[data-chat-reply-id]');
            const preview = thread?.querySelector('[data-chat-reply-preview]');
            const sender = row?.querySelector('.chat-message-meta span')?.textContent ?? '';
            const text = row?.querySelector('.chat-message-bubble')?.textContent ?? '';
            if (!replyId || !preview || !row) {
                return;
            }

            replyId.value = row.dataset.messageId ?? '';
            const senderLabel = preview.querySelector('[data-chat-reply-sender]');
            const textLabel = preview.querySelector('[data-chat-reply-text]');
            if (senderLabel) {
                senderLabel.textContent = `Replying to ${sender}`;
            }
            if (textLabel) {
                textLabel.textContent = text.length > 120 ? `${text.slice(0, 117)}...` : text;
            }
            preview.hidden = false;
            thread.querySelector('[data-message-composer]')?.focus();
        };

        const clearReplyTarget = () => {
            const replyId = thread?.querySelector('[data-chat-reply-id]');
            const preview = thread?.querySelector('[data-chat-reply-preview]');
            if (replyId) {
                replyId.value = '';
            }
            if (preview) {
                preview.hidden = true;
            }
        };

        const pinnedDialog = thread?.querySelector('[data-chat-pinned-modal]');
        pinnedDialog?.addEventListener('click', (event) => {
            if (event.target === pinnedDialog) {
                pinnedDialog.close();
            }
        });

        const removeUnsentMessages = (messageIds) => {
            if (!Array.isArray(messageIds)) {
                return;
            }

            const unsentIds = new Set(messageIds.map((id) => String(id)));
            messageList.querySelectorAll('[data-message-id]').forEach((row) => {
                if (unsentIds.has(row.dataset.messageId)) {
                    row.remove();
                }
            });

            if (messageList.querySelector('[data-message-id]')) {
                return;
            }

            const empty = document.createElement('div');
            empty.className = 'chat-list-empty';
            const title = document.createElement('strong');
            title.textContent = 'No messages yet';
            const detail = document.createElement('span');
            detail.textContent = 'Send a message to continue the conversation.';
            empty.append(title, detail);
            messageList.replaceChildren(empty);
        };

        thread?.addEventListener('click', async (event) => {
            const target = event.target;
            const pinnedToggle = target.closest('[data-chat-pinned-toggle]');
            if (pinnedToggle) {
                if (pinnedDialog && !pinnedDialog.open) {
                    pinnedDialog.showModal();
                }
                pinnedToggle.closest('details')?.removeAttribute('open');
                return;
            }

            if (target.closest('[data-chat-pinned-close]')) {
                pinnedDialog?.close();
                return;
            }

            const jumpButton = target.closest('[data-chat-jump-to-message]');
            if (jumpButton) {
                const row = [...messageList.querySelectorAll('[data-message-id]')]
                    .find((item) => item.dataset.messageId === jumpButton.dataset.messageId);
                pinnedDialog?.close();
                row?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                row?.classList.add('is-highlighted');
                window.setTimeout(() => row?.classList.remove('is-highlighted'), 1400);
                return;
            }

            const replyButton = target.closest('[data-chat-reply-message]');
            if (replyButton) {
                const row = [...messageList.querySelectorAll('[data-message-id]')]
                    .find((item) => item.dataset.messageId === replyButton.dataset.messageId);
                setReplyTarget(row);
                replyButton.closest('details')?.removeAttribute('open');
                return;
            }

            const pinButton = target.closest('[data-chat-pin-toggle]');
            if (pinButton) {
                pinButton.disabled = true;
                try {
                    const payload = await postAction(pinButton.dataset.pinUrl);
                    if (!Array.isArray(payload.pins) || !Array.isArray(payload.pinnedMessageIds)) {
                        throw new Error('Pin response was invalid.');
                    }
                    updatePinnedMessages(payload.pins, payload.pinnedMessageIds);
                    pinButton.closest('details')?.removeAttribute('open');
                    if (syncStatus) {
                        syncStatus.hidden = true;
                    }
                } catch (error) {
                    showInteractionError(error);
                } finally {
                    pinButton.disabled = false;
                }
                return;
            }

            const unsendButton = target.closest('[data-chat-unsend]');
            if (unsendButton) {
                if (!window.confirm('Unsend this message for everyone? This cannot be undone.')) {
                    return;
                }
                unsendButton.disabled = true;
                try {
                    const payload = await postAction(unsendButton.dataset.unsendUrl);
                    if (!Array.isArray(payload.pins) || !Array.isArray(payload.pinnedMessageIds)) {
                        throw new Error('Unsend response was invalid.');
                    }
                    const row = unsendButton.closest('[data-message-id]');
                    row?.remove();
                    updatePinnedMessages(payload.pins, payload.pinnedMessageIds);
                    removeUnsentMessages([payload.messageId]);
                    unsendButton.closest('details')?.removeAttribute('open');
                    if (syncStatus) {
                        syncStatus.hidden = true;
                    }
                } catch (error) {
                    showInteractionError(error);
                } finally {
                    unsendButton.disabled = false;
                }
            }
        });

        thread?.querySelector('[data-chat-reply-cancel]')?.addEventListener('click', clearReplyTarget);

        const previousReplyId = thread?.querySelector('[data-chat-reply-id]')?.value;
        if (previousReplyId) {
            const previousReplyRow = [...messageList.querySelectorAll('[data-message-id]')]
                .find((row) => row.dataset.messageId === previousReplyId);
            if (previousReplyRow) {
                setReplyTarget(previousReplyRow);
            } else {
                clearReplyTarget();
            }
        }

        const appendMessage = (message) => {
            createMessageRow(message);
        };

        const updateRecentConversation = (message) => {
            if (viewerType === 'team' && message.senderType === 'system') {
                return;
            }

            const inboxItem = [...document.querySelectorAll('[data-chat-inbox-item]')]
                .find((item) => item.dataset.chatConversationId === conversationId);
            if (!inboxItem) {
                return;
            }

            const preview = inboxItem.querySelector('[data-chat-preview]');
            const time = inboxItem.querySelector('[data-chat-time]');
            const unreadCount = inboxItem.querySelector('.chat-unread-count');
            if (preview) {
                const isViewerMessage = (message.senderId !== null && String(message.senderId) === viewerId)
                    || (viewerType === 'visitor' && message.senderType === 'visitor');
                const previewText = `${isViewerMessage ? 'You' : message.senderName}: ${message.text}`;
                preview.textContent = previewText.length > 76 ? `${previewText.slice(0, 73)}...` : previewText;
            }
            if (time) {
                time.dateTime = message.sentAt;
                time.textContent = 'Just now';
            }
            unreadCount?.remove();
            inboxItem.dataset.chatUnread = 'false';
            inboxItem.parentElement?.insertBefore(inboxItem, inboxItem.parentElement.firstElementChild);
        };

        const poll = async () => {
            if (isPolling || document.visibilityState === 'hidden') {
                return;
            }

            isPolling = true;
            try {
                const url = new URL(messageList.dataset.chatPollUrl, window.location.origin);
                url.searchParams.set('after', String(lastMessageId));
                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!response.ok) {
                    throw new Error(`Conversation sync returned HTTP ${response.status}.`);
                }

                const payload = await response.json();
                if (!Array.isArray(payload.messages) || !Number.isInteger(Number(payload.lastMessageId))) {
                    throw new Error('Conversation sync returned an invalid response.');
                }

                if (payload.messages.length > 0) {
                    messageList.querySelector('.chat-list-empty')?.remove();
                    const shouldScroll = messageList.scrollHeight - messageList.scrollTop - messageList.clientHeight < 80;
                    payload.messages.forEach((message) => {
                        lastMessageId = Math.max(lastMessageId, Number(message.id));
                        if (viewerType !== 'team' || message.senderType !== 'system') {
                            appendMessage(message);
                            updateRecentConversation(message);
                        }
                    });
                    if (shouldScroll) {
                        messageList.scrollTop = messageList.scrollHeight;
                    }
                }

                removeUnsentMessages(payload.unsentMessageIds);
                updatePinnedMessages(payload.pins, payload.pinnedMessageIds);
                lastMessageId = Math.max(lastMessageId, Number(payload.lastMessageId));
                messageList.dataset.lastMessageId = String(lastMessageId);
                if (syncStatus) {
                    syncStatus.hidden = true;
                    syncStatus.textContent = '';
                }
            } catch (error) {
                if (syncStatus) {
                    syncStatus.textContent = 'Connection interrupted. New messages will retry automatically.';
                    syncStatus.hidden = false;
                }
                console.error('Unable to sync conversation messages.', error);
            } finally {
                isPolling = false;
                timer = window.setTimeout(poll, 5000);
            }
        };

        timer = window.setTimeout(poll, 5000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                window.clearTimeout(timer);
                poll();
            }
        });
    });

    document.querySelectorAll('[data-chat-search-form]').forEach((form) => {
        const input = form.querySelector('[data-chat-search-input]');
        const clearButton = form.querySelector('[data-chat-search-clear]');
        const sidebar = form.closest('.chat-sidebar');
        const list = sidebar?.querySelector('[data-chat-inbox-list]');
        const emptyState = sidebar?.querySelector('[data-chat-search-empty]');

        if (!input || !list) {
            return;
        }

        const items = [...list.querySelectorAll('[data-chat-inbox-item]')];
        const storageKey = `mctbs-chat-search:${window.location.pathname}${window.location.search}`;
        input.value = sessionStorage.getItem(storageKey) ?? '';
        const applySearch = () => {
            const searchTerm = input.value.trim().toLocaleLowerCase();
            let visibleCount = 0;

            items.forEach((item) => {
                const matches = (item.dataset.chatGuestName ?? '').includes(searchTerm);
                item.hidden = !matches;
                if (matches) {
                    visibleCount += 1;
                }
            });

            if (clearButton) {
                clearButton.hidden = searchTerm.length === 0;
            }
            if (emptyState) {
                emptyState.hidden = searchTerm.length === 0 || visibleCount > 0;
            }
        };

        form.addEventListener('submit', (event) => event.preventDefault());
        input.addEventListener('input', () => {
            sessionStorage.setItem(storageKey, input.value);
            applySearch();
        });
        clearButton?.addEventListener('click', () => {
            input.value = '';
            sessionStorage.removeItem(storageKey);
            applySearch();
            input.focus();
        });
        applySearch();
    });

    document.querySelectorAll('[data-guest-chat-launcher]').forEach((launcher) => {
        const closeButton = launcher.querySelector('[data-close-guest-chat]');
        const trigger = launcher.querySelector('.guest-chat-trigger');
        const widget = launcher.querySelector('[data-public-chat-widget]');

        closeButton?.addEventListener('click', () => {
            launcher.open = false;
            trigger?.focus();
        });

        if (!widget) {
            return;
        }

        const houseSelect = widget.querySelector('[data-chat-house-select]');
        const unitSelect = widget.querySelector('[data-chat-unit-select]');
        const unitPicker = widget.querySelector('[data-chat-unit-picker]');
        const transcript = widget.querySelector('[data-chat-transcript]');
        const faqList = widget.querySelector('[data-chat-faqs]');
        const questionForm = widget.querySelector('[data-chat-question-form]');
        const questionInput = widget.querySelector('[data-chat-question-input]');
        const contactForm = widget.querySelector('[data-chat-contact-form]');
        const contactPrompt = widget.querySelector('[data-chat-contact-prompt]');
        const contactMessage = widget.querySelector('[data-chat-contact-message]');
        const contactHouse = widget.querySelector('[data-chat-contact-house]');
        const contactUnit = widget.querySelector('[data-chat-contact-unit]');
        const contactSubject = widget.querySelector('[data-chat-contact-subject]');
        const fixedHouseId = widget.dataset.fixedHouseId;
        const fixedUnitId = widget.dataset.fixedUnitId;
        let contextController;
        let contextKey = '';
        let isSubmitting = false;

        const selectedHouseId = () => fixedHouseId || houseSelect?.value || '';
        const selectedUnitId = () => fixedUnitId || unitSelect?.value || '';
        const scrollTranscript = () => {
            if (transcript) {
                transcript.scrollTop = transcript.scrollHeight;
            }
        };
        const appendChatMessage = (text, sender, link = null) => {
            const message = document.createElement('article');
            message.className = `guest-chat-message guest-chat-message--${sender}`;
            const label = document.createElement('span');
            label.textContent = sender === 'guest' ? 'You' : 'Property team';
            const content = document.createElement('p');
            content.textContent = text;
            message.append(label, content);

            if (link) {
                const anchor = document.createElement('a');
                anchor.href = link.url;
                anchor.textContent = link.label;
                if (link.external) {
                    anchor.target = '_blank';
                    anchor.rel = 'noopener noreferrer';
                }
                message.append(anchor);
            }

            transcript?.append(message);
            scrollTranscript();
            return message;
        };
        const populateQuestions = (questions) => {
            if (!faqList) {
                return;
            }

            const heading = document.createElement('span');
            heading.className = 'guest-chat-section-label';
            heading.textContent = 'Quick questions';
            faqList.replaceChildren(heading);
            [...new Set(questions)].forEach((question) => {
                const button = document.createElement('button');
                button.className = 'guest-chat-question';
                button.type = 'button';
                button.dataset.chatQuestion = question;

                const questionIcon = document.createElement('i');
                questionIcon.className = 'fa fa-circle-question';
                questionIcon.setAttribute('aria-hidden', 'true');
                const label = document.createElement('span');
                label.textContent = question;
                const arrowIcon = document.createElement('i');
                arrowIcon.className = 'fa fa-arrow-right';
                arrowIcon.setAttribute('aria-hidden', 'true');
                button.append(questionIcon, label, arrowIcon);
                faqList.append(button);
            });
            faqList.hidden = questions.length === 0;
        };
        const setQuickQuestionsDisabled = (disabled) => {
            faqList?.querySelectorAll('[data-chat-question]').forEach((button) => {
                button.disabled = disabled;
            });
        };
        const setContactDetails = (question) => {
            if (!contactForm || !contactMessage || !contactPrompt) {
                return;
            }

            contactMessage.value = question;
            contactHouse.value = selectedHouseId();
            contactUnit.value = selectedUnitId();
            contactSubject.value = `Question about ${unitSelect?.selectedOptions?.[0]?.textContent || 'this property'}`;
            contactPrompt.textContent = 'I could not find an approved answer. Share your name and email so the property team can follow up with you here.';
            contactForm.hidden = false;
            contactForm.querySelector('[name="name"]')?.focus();
            scrollTranscript();
        };
        const updateContext = async () => {
            const houseId = selectedHouseId();
            if (!houseId) {
                contextKey = '';
                if (faqList) {
                    faqList.hidden = true;
                }
                if (unitPicker) {
                    unitPicker.hidden = true;
                }
                questionForm?.querySelector('button[type="submit"]')?.setAttribute('disabled', '');
                return;
            }

            const unitId = selectedUnitId();
            const nextContextKey = `${houseId}:${unitId}`;
            if (contextKey === nextContextKey) {
                return;
            }
            contextController?.abort();
            const requestController = new AbortController();
            contextController = requestController;
            contextKey = nextContextKey;

            const contextUrl = new URL(widget.dataset.contextUrl, window.location.origin);
            contextUrl.searchParams.set('house_id', houseId);
            if (unitId) {
                contextUrl.searchParams.set('unit_id', unitId);
            }

            try {
                const response = await fetch(contextUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: requestController.signal,
                });
                if (!response.ok) {
                    throw new Error(`Chat context request failed with status ${response.status}`);
                }
                const context = await response.json();
                if (contextController !== requestController) {
                    return;
                }

                if (!fixedUnitId && unitSelect) {
                    const selectedId = unitId;
                    unitSelect.replaceChildren(new Option('General property question', ''));
                    context.units.forEach((unit) => unitSelect.add(new Option(unit.name, unit.id)));
                    unitSelect.value = selectedId;
                    if (unitPicker) {
                        unitPicker.hidden = context.units.length === 0;
                    }
                }

                if (faqList) {
                    populateQuestions([...context.quickQuestions, ...context.faqQuestions]);
                }
                questionForm?.querySelector('button[type="submit"]')?.removeAttribute('disabled');
                contactHouse.value = houseId;
                contactUnit.value = unitId;
            } catch (chatError) {
                if (chatError.name === 'AbortError') {
                    return;
                }
                contextKey = '';
                console.error(chatError);
                appendChatMessage('Quick questions could not be loaded. Please try again in a moment.', 'assistant');
            }
        };
        const askQuestion = async (question) => {
            const houseId = selectedHouseId();
            const unitId = selectedUnitId();
            if (!houseId || isSubmitting) {
                return;
            }

            isSubmitting = true;
            questionForm?.querySelector('button[type="submit"]')?.setAttribute('disabled', '');
            setQuickQuestionsDisabled(true);
            appendChatMessage(question, 'guest');
            if (questionInput) {
                questionInput.value = '';
            }

            const formData = new FormData(questionForm);
            formData.set('house_id', houseId);
            formData.set('unit_id', unitId);
            formData.set('question', question);

            try {
                const response = await fetch(widget.dataset.answerUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    body: formData,
                });
                if (response.status === 429) {
                    appendChatMessage('Too many questions were sent in a short time. Please wait a moment and try again.', 'assistant');
                    return;
                }
                if (!response.ok) {
                    throw new Error(`Chat answer request failed with status ${response.status}`);
                }

                const result = await response.json();
                if (result.requiresSignIn) {
                    appendChatMessage(
                        'That request needs a signed-in guest account. Sign in to continue securely.',
                        'assistant',
                        { url: result.signInUrl, label: 'Sign in as a guest' }
                    );
                } else if (result.answered) {
                    appendChatMessage(result.answer, 'assistant');
                    if (result.relatedUrl) {
                        try {
                            const relatedUrl = new URL(result.relatedUrl, window.location.origin);
                            if (['http:', 'https:'].includes(relatedUrl.protocol)) {
                                appendChatMessage('More information is available at the approved link.', 'assistant', {
                                    url: relatedUrl.href,
                                    label: 'More information',
                                    external: relatedUrl.origin !== window.location.origin,
                                });
                            }
                        } catch (urlError) {
                            console.error(urlError);
                        }
                    }
                } else {
                    appendChatMessage('I could not find an approved answer for that question.', 'assistant');
                    setContactDetails(question);
                }
            } catch (chatError) {
                console.error(chatError);
                appendChatMessage('I could not load an answer right now. Please try again or send your question to the property team.', 'assistant');
            } finally {
                isSubmitting = false;
                setQuickQuestionsDisabled(false);
                if (selectedHouseId()) {
                    questionForm?.querySelector('button[type="submit"]')?.removeAttribute('disabled');
                }
            }
        };

        houseSelect?.addEventListener('change', () => {
            if (unitSelect) {
                unitSelect.value = '';
            }
            contextKey = '';
            updateContext();
        });
        unitSelect?.addEventListener('change', () => {
            contextKey = '';
            updateContext();
        });
        questionForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            const question = questionInput?.value.trim();
            if (question) {
                askQuestion(question);
            }
        });
        faqList?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-chat-question]');
            if (button) {
                askQuestion(button.dataset.chatQuestion);
            }
        });
        launcher.addEventListener('toggle', () => {
            if (launcher.open) {
                updateContext();
            }
        });
    });
});
