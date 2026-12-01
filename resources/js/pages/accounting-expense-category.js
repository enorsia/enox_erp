/**
 * Accounting — Expense Categories (index tree)
 */

const TREE_ROOT = '#expense-category-tree-container';
const TREE_ITEM = '.expense-category-tree-item';
const TREE_CHILD = '.expense-category-tree-child';
const TREE_TOGGLE = '.expense-category-collapse-toggle';
const TREE_ACTIONS = '.expense-category-tree-actions';

function findDirectChildren(nodeId) {
    const parentElement = document.querySelector(`[data-tree-node-id="${nodeId}"]`);
    if (!parentElement) {
        return [];
    }

    const parentDepth = parseInt(parentElement.dataset.depth, 10);
    const directChildDepth = parentDepth + 1;
    const allItems = document.querySelectorAll(TREE_ITEM);
    const children = [];
    let foundParent = false;

    allItems.forEach((item) => {
        if (item.dataset.treeNodeId === nodeId) {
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

function collapseDescendants(nodeId) {
    const allItems = document.querySelectorAll(TREE_ITEM);
    const nodeElement = document.querySelector(`[data-tree-node-id="${nodeId}"]`);
    if (!nodeElement) {
        return;
    }

    const nodeDepth = parseInt(nodeElement.dataset.depth, 10);
    let found = false;

    allItems.forEach((item) => {
        if (item.dataset.treeNodeId === nodeId) {
            found = true;
            return;
        }
        if (!found) {
            return;
        }

        const itemDepth = parseInt(item.dataset.depth, 10);
        if (itemDepth <= nodeDepth) {
            found = false;
            return;
        }

        item.classList.add('hidden');
        const icon = item.querySelector(TREE_TOGGLE);
        if (icon) {
            icon.style.transform = 'rotate(-90deg)';
        }
    });
}

function closeSiblings(nodeId) {
    const node = document.querySelector(`[data-tree-node-id="${nodeId}"]`);
    if (!node) {
        return;
    }

    const nodeDepth = parseInt(node.dataset.depth, 10);

    document.querySelectorAll(TREE_ITEM).forEach((item) => {
        const itemDepth = parseInt(item.dataset.depth, 10);
        if (itemDepth !== nodeDepth || item.dataset.treeNodeId === nodeId) {
            return;
        }

        const icon = item.querySelector(TREE_TOGGLE);
        if (icon && icon.style.transform !== 'rotate(-90deg)') {
            collapseDescendants(item.dataset.treeNodeId);
            icon.style.transform = 'rotate(-90deg)';
        }
    });
}

window.toggleExpenseCategoryTreeCollapse = function (event, nodeId) {
    if (event.target.closest(TREE_ACTIONS)) {
        return;
    }

    const node = document.querySelector(`[data-tree-node-id="${nodeId}"]`);
    if (!node) {
        return;
    }

    const toggleIcon = node.querySelector(TREE_TOGGLE);
    const isCollapsed = toggleIcon && toggleIcon.style.transform === 'rotate(-90deg)';
    const children = findDirectChildren(nodeId);

    if (isCollapsed) {
        children.forEach((child) => child.classList.remove('hidden'));
        if (toggleIcon) {
            toggleIcon.style.transform = 'rotate(0deg)';
        }
        closeSiblings(nodeId);
    } else {
        collapseDescendants(nodeId);
        if (toggleIcon) {
            toggleIcon.style.transform = 'rotate(-90deg)';
        }
    }
};

window.deleteExpenseCategory = function (id) {
    if (!confirm('Are you sure you want to delete this expense category?')) {
        return;
    }
    if (typeof window.saveScrollPosition === 'function') {
        window.saveScrollPosition();
    }
    const form = document.getElementById('delete-expense-category-form-' + id);
    if (form) {
        form.submit();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector(TREE_ROOT);
    if (!root) {
        return;
    }

    root.querySelectorAll(TREE_CHILD).forEach((child) => child.classList.add('hidden'));
    root.querySelectorAll(TREE_TOGGLE).forEach((icon) => {
        icon.style.transform = 'rotate(-90deg)';
    });
});