const closeAllTableActionMenus = () => {
    document.querySelectorAll('.table-action-dropdown[open]').forEach((dropdown) => {
        dropdown.removeAttribute('open');
    });
};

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
