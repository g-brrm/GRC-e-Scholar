const closeAllTableActionMenus = () => {
    document.querySelectorAll('.table-action-dropdown[open]').forEach((dropdown) => {
        dropdown.removeAttribute('open');
    });
};

const tableSystemSelector = '.admin-table-panel table, [data-responsive-table] table';
let responsiveTableLabelsStarted = false;

const getTableColumnType = (label) => {
    if (/\b(actions?|menu)\b/i.test(label)) {
        return 'actions';
    }

    if (/\bacademic year\b/i.test(label)) {
        return null;
    }

    if (/\b(?:student|employee)\s+(?:number|id|code)\b/i.test(label)) {
        return null;
    }

    if (/\b(amount|count|credits?|duration|gwa|hours?|number|percent(?:age)?|quantity|rank|score|total|users?|year)\b/i.test(label)) {
        return 'numeric';
    }

    return null;
};

const getTableCellEmptyState = (cell) => {
    if (cell.querySelector('a, button, input, select, textarea, [role="button"], [data-flux-dropdown]')) {
        return null;
    }

    const value = cell.textContent.replace(/\s+/g, ' ').trim();

    if (value === '') {
        return 'blank';
    }

    return /^(?:[-—]+|n\/a|not available)$/i.test(value) ? 'placeholder' : null;
};

const hydrateResponsiveTableLabels = (root = document) => {
    const tables = [];

    if (root instanceof Element && root.matches(tableSystemSelector)) {
        tables.push(root);
    }

    tables.push(...root.querySelectorAll(tableSystemSelector));

    [...new Set(tables)].forEach((table) => {
        const headers = Array.from(table.querySelectorAll(':scope > thead > tr > th'));

        if (headers.length === 0) {
            return;
        }

        const columnTypes = headers.map((header) => {
            const label = header.textContent.replace(/\s+/g, ' ').trim();
            const type = getTableColumnType(label);

            header.toggleAttribute('data-table-actions', type === 'actions');
            header.toggleAttribute('data-table-column-type', type === 'numeric');

            if (type === 'numeric') {
                header.setAttribute('data-table-column-type', type);
            }

            return { label, type };
        });

        table.querySelectorAll(':scope > tbody > tr').forEach((row) => {
            let headerIndex = 0;

            Array.from(row.children)
                .filter((cell) => cell.matches('[data-flux-cell], td'))
                .forEach((cell) => {
                    const columnSpan = Number(cell.getAttribute('colspan') || 1);
                    const column = columnTypes[headerIndex];

                    if (columnSpan !== 1 || !column) {
                        cell.removeAttribute('data-column-label');
                        cell.removeAttribute('data-table-column-type');
                        cell.removeAttribute('data-table-actions');
                        cell.removeAttribute('data-table-empty');
                        headerIndex += columnSpan;

                        return;
                    }

                    if (column.label !== '') {
                        cell.setAttribute('data-column-label', column.label);
                    }

                    cell.toggleAttribute('data-table-actions', column.type === 'actions');
                    cell.toggleAttribute('data-table-column-type', column.type === 'numeric');

                    if (column.type === 'numeric') {
                        cell.setAttribute('data-table-column-type', column.type);
                    }

                    const emptyState = getTableCellEmptyState(cell);

                    if (emptyState) {
                        cell.setAttribute('data-table-empty', emptyState);

                        if (!cell.hasAttribute('aria-label')) {
                            cell.setAttribute('aria-label', `${column.label || 'Value'}: Not available`);
                        }
                    } else {
                        cell.removeAttribute('data-table-empty');

                        if (cell.getAttribute('aria-label') === `${column.label || 'Value'}: Not available`) {
                            cell.removeAttribute('aria-label');
                        }
                    }

                    headerIndex += columnSpan;
                });
        });
    });
};

const startResponsiveTableLabels = () => {
    if (responsiveTableLabelsStarted) {
        return;
    }

    responsiveTableLabelsStarted = true;
    hydrateResponsiveTableLabels();

    document.addEventListener('livewire:navigated', () => hydrateResponsiveTableLabels());

    if (window.Livewire && typeof window.Livewire.hook === 'function') {
        window.Livewire.hook('morphed', ({ el }) => hydrateResponsiveTableLabels(el));
    }
};

document.addEventListener('DOMContentLoaded', startResponsiveTableLabels, { once: true });
document.addEventListener('livewire:initialized', startResponsiveTableLabels, { once: true });

const viewportPadding = 12;

const positionTableActionMenu = (dropdown) => {
    if (!(dropdown instanceof HTMLDetailsElement) || !dropdown.open) {
        return;
    }

    const trigger = dropdown.querySelector('.table-action-trigger');
    const menu = dropdown.querySelector('.table-action-menu');

    if (!(trigger instanceof HTMLElement) || !(menu instanceof HTMLElement)) {
        return;
    }

    menu.classList.add('table-action-menu-floating');

    const triggerRect = trigger.getBoundingClientRect();

    menu.style.top = '0px';
    menu.style.left = '0px';

    const menuRect = menu.getBoundingClientRect();
    const menuHeight = menuRect.height;
    const menuWidth = menuRect.width;

    const spaceBelow = window.innerHeight - triggerRect.bottom - viewportPadding;
    const spaceAbove = triggerRect.top - viewportPadding;

    const openUp = spaceBelow < menuHeight && spaceAbove > menuHeight;
    const top = openUp
        ? triggerRect.top - menuHeight - 8
        : triggerRect.bottom + 8;

    const initialLeft = triggerRect.right - menuWidth;
    const maxLeft = window.innerWidth - menuWidth - viewportPadding;
    const left = Math.max(viewportPadding, Math.min(initialLeft, maxLeft));

    menu.style.top = `${Math.max(viewportPadding, top)}px`;
    menu.style.left = `${left}px`;
};

const positionAllOpenTableActionMenus = () => {
    document.querySelectorAll('.table-action-dropdown[open]').forEach((dropdown) => {
        positionTableActionMenu(dropdown);
    });
};

const resetTableActionMenuPosition = (dropdown) => {
    const menu = dropdown.querySelector('.table-action-menu');

    if (!(menu instanceof HTMLElement)) {
        return;
    }

    menu.classList.remove('table-action-menu-floating');
    menu.style.top = '';
    menu.style.left = '';
};

document.addEventListener('toggle', (event) => {
    const dropdown = event.target;

    if (!(dropdown instanceof HTMLDetailsElement) || !dropdown.classList.contains('table-action-dropdown')) {
        return;
    }

    if (!dropdown.open) {
        resetTableActionMenuPosition(dropdown);
        return;
    }

    document.querySelectorAll('.table-action-dropdown[open]').forEach((other) => {
        if (other !== dropdown) {
            other.removeAttribute('open');
            resetTableActionMenuPosition(other);
        }
    });

    positionTableActionMenu(dropdown);
}, true);

document.addEventListener('click', (event) => {
    const target = event.target;

    if (target instanceof Element && target.closest('.table-action-dropdown')) {
        return;
    }

    closeAllTableActionMenus();
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeAllTableActionMenus();
    }
});

window.addEventListener('resize', positionAllOpenTableActionMenus);
window.addEventListener('scroll', positionAllOpenTableActionMenus, true);

const customModalSelector = '.grc-modal-backdrop[x-show]';
const fluxModalSelector = '[data-flux-modal] > dialog';
const modalStatePattern = /^show(?:[A-Z][A-Za-z0-9_]*)?Modal$/;

const isVisibleElement = (element) => element.isConnected
    && !element.hasAttribute('hidden')
    && window.getComputedStyle(element).display !== 'none';

const modalStateName = (element) => {
    const expression = element.getAttribute('x-show');

    if (!expression) {
        return null;
    }

    const stateName = expression.trim();

    return modalStatePattern.test(stateName) ? stateName : null;
};

const setModalStatesClosed = (element) => {
    if (!window.Alpine || typeof window.Alpine.$data !== 'function') {
        return;
    }

    const dataStack = Array.isArray(element._x_dataStack)
        ? element._x_dataStack
        : [window.Alpine.$data(element)];

    if (!dataStack.length) {
        return;
    }

    dataStack.forEach((data) => {
        if (!data || typeof data !== 'object') {
            return;
        }

        Object.keys(data).forEach((key) => {
            if (modalStatePattern.test(key) && data[key] === true) {
                data[key] = false;
            }
        });
    });
};

const closeCustomModal = (modal) => {
    const stateName = modalStateName(modal);

    if (!stateName || !window.Alpine || typeof window.Alpine.evaluate !== 'function') {
        return;
    }

    window.Alpine.evaluate(modal, `${stateName} = false`);
};

const closeOpenCustomModals = (except = null) => {
    document.querySelectorAll(customModalSelector).forEach((modal) => {
        if (modal !== except && isVisibleElement(modal)) {
            closeCustomModal(modal);
        }
    });
};

const closeOpenFluxModals = (except = null) => {
    document.querySelectorAll(fluxModalSelector).forEach((dialog) => {
        if (dialog !== except && dialog.open) {
            setModalStatesClosed(dialog);
            dialog.close();
        }
    });
};

const closeOpenModals = () => {
    closeOpenCustomModals();
    closeOpenFluxModals();
};

const clickHandlerOpensModal = (element) => {
    const attributes = Array.from(element.attributes);

    return attributes.some((attribute) => {
        if (!attribute.name.startsWith('x-on:click') && attribute.name !== '@click') {
            return false;
        }

        return /\bshow[A-Za-z0-9_]*Modal\s*=\s*true\b/.test(attribute.value);
    }) || attributes.some((attribute) => {
        if (!attribute.name.startsWith('wire:click')) {
            return false;
        }

        return /(?:^|[;\s])(?:open[A-Z][A-Za-z0-9_]*|confirm[A-Z][A-Za-z0-9_]*|showLatestImportStatus|importUsers)\s*(?:\(|$)/.test(attribute.value)
            || /\$set\(\s*['"]show[A-Za-z0-9_]*Modal['"]\s*,\s*true\s*\)/.test(attribute.value);
    });
};

const startModalCoordinator = () => {
    if (window.__grcModalCoordinatorStarted || !window.Alpine) {
        return;
    }

    window.__grcModalCoordinatorStarted = true;

    document.addEventListener('click', (event) => {
        const trigger = event.composedPath().find((element) => element instanceof Element && clickHandlerOpensModal(element));

        if (trigger && !trigger.closest(customModalSelector) && !trigger.closest(fluxModalSelector)) {
            closeOpenModals();
        }
    }, true);

    document.addEventListener('modal-show', () => {
        closeOpenCustomModals();
        closeOpenFluxModals();
    }, true);

    const coordinator = new MutationObserver((mutations) => {
        let activeCustomModal = null;
        let activeFluxModal = null;

        mutations.forEach((mutation) => {
            const element = mutation.target instanceof Element
                ? mutation.target
                : null;

            if (!element) {
                return;
            }

            if (element.matches(customModalSelector) && isVisibleElement(element)) {
                activeCustomModal = element;
            }

            if (element.matches(fluxModalSelector) && element.open) {
                activeFluxModal = element;
            }
        });

        if (activeCustomModal) {
            closeOpenCustomModals(activeCustomModal);
            closeOpenFluxModals();
        }

        if (activeFluxModal) {
            closeOpenCustomModals();
            closeOpenFluxModals(activeFluxModal);
        }

        const openCustomModals = Array.from(document.querySelectorAll(customModalSelector))
            .filter(isVisibleElement);

        if (!activeCustomModal && openCustomModals.length > 1) {
            closeOpenCustomModals(openCustomModals.at(-1));
        }
    });

    coordinator.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['open', 'style'],
        subtree: true,
    });
};

document.addEventListener('alpine:initialized', startModalCoordinator, { once: true });
