/**
 * Accounting — Office Management
 * Tree collapse/expand on the offices index page only.
 */

const OFFICE_TREE_ROOT = '#office-tree-container';
const OFFICE_ITEM = '.office-tree-item';
const OFFICE_CHILD = '.office-tree-child';
const OFFICE_TOGGLE = '.office-collapse-toggle';
const OFFICE_ACTIONS = '.office-tree-actions';

function findOfficeDirectChildren(officeNodeId) {
    const parentElement = document.querySelector(`[data-office-id="${officeNodeId}"]`);
    if (!parentElement) {
        return [];
    }

    const parentDepth = parseInt(parentElement.dataset.depth, 10);
    const directChildDepth = parentDepth + 1;
    const allItems = document.querySelectorAll(OFFICE_ITEM);
    const children = [];
    let foundParent = false;

    allItems.forEach((item) => {
        if (item.dataset.officeId === officeNodeId) {
            foundParent = true;
            return;
        }

        if (!foundParent) {
            return;
        }

        const itemDepth = parseInt(item.dataset.depth, 10);

        if (itemDepth <= parentDepth) {
            foundParent = false;
            return;
        }

        if (itemDepth === directChildDepth) {
            children.push(item);
        }
    });

    return children;
}

function collapseOfficeDescendants(officeNodeId) {
    const allItems = document.querySelectorAll(OFFICE_ITEM);
    const officeElement = document.querySelector(`[data-office-id="${officeNodeId}"]`);
    if (!officeElement) {
        return;
    }

    const officeDepth = parseInt(officeElement.dataset.depth, 10);
    let foundOffice = false;

    allItems.forEach((item) => {
        if (item.dataset.officeId === officeNodeId) {
            foundOffice = true;
            return;
        }

        if (!foundOffice) {
            return;
        }

        const itemDepth = parseInt(item.dataset.depth, 10);

        if (itemDepth <= officeDepth) {
            foundOffice = false;
            return;
        }

        item.classList.add('hidden');

        const icon = item.querySelector(OFFICE_TOGGLE);
        if (icon) {
            icon.style.transform = 'rotate(-90deg)';
        }
    });
}

function closeOfficeSiblings(officeNodeId) {
    const office = document.querySelector(`[data-office-id="${officeNodeId}"]`);
    if (!office) {
        return;
    }

    const officeDepth = parseInt(office.dataset.depth, 10);
    const allItems = document.querySelectorAll(OFFICE_ITEM);

    allItems.forEach((item) => {
        const itemDepth = parseInt(item.dataset.depth, 10);

        if (itemDepth !== officeDepth || item.dataset.officeId === officeNodeId) {
            return;
        }

        const icon = item.querySelector(OFFICE_TOGGLE);
        if (icon && icon.style.transform !== 'rotate(-90deg)') {
            collapseOfficeDescendants(item.dataset.officeId);
            icon.style.transform = 'rotate(-90deg)';
        }
    });
}

window.toggleOfficeTreeCollapse = function (event, officeNodeId) {
    if (event.target.closest(OFFICE_ACTIONS)) {
        return;
    }

    const office = document.querySelector(`[data-office-id="${officeNodeId}"]`);
    if (!office) {
        return;
    }

    const toggleIcon = office.querySelector(OFFICE_TOGGLE);
    const isCollapsed = toggleIcon && toggleIcon.style.transform === 'rotate(-90deg)';
    const children = findOfficeDirectChildren(officeNodeId);

    if (isCollapsed) {
        children.forEach((child) => child.classList.remove('hidden'));
        if (toggleIcon) {
            toggleIcon.style.transform = 'rotate(0deg)';
        }
        closeOfficeSiblings(officeNodeId);
    } else {
        collapseOfficeDescendants(officeNodeId);
        if (toggleIcon) {
            toggleIcon.style.transform = 'rotate(-90deg)';
        }
    }
};

window.deleteAccountingOffice = function (id) {
    if (!confirm('Are you sure you want to delete this office?')) {
        return;
    }

    if (typeof window.saveScrollPosition === 'function') {
        window.saveScrollPosition();
    }

    const form = document.getElementById('delete-form-' + id);
    if (form) {
        form.submit();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector(OFFICE_TREE_ROOT);
    if (!root) {
        return;
    }

    root.querySelectorAll(OFFICE_CHILD).forEach((child) => {
        child.classList.add('hidden');
    });

    root.querySelectorAll(OFFICE_TOGGLE).forEach((icon) => {
        icon.style.transform = 'rotate(-90deg)';
    });
});