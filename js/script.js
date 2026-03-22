document.addEventListener('DOMContentLoaded', function () {
    initializeTheme();
    setupNavBadgeVisibility();
    setupClientSideValidation();
    setupBudgetCalculator();
});

function initializeTheme() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-mode');
    }

    const themeToggle = document.getElementById('themeToggle');
    if (!themeToggle) {
        return;
    }

    themeToggle.addEventListener('click', function () {
        document.body.classList.toggle('dark-mode');
        const isDarkMode = document.body.classList.contains('dark-mode');
        localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        themeToggle.innerHTML = isDarkMode
            ? '<i class="fas fa-sun"></i>'
            : '<i class="fas fa-moon"></i>';
    });
}

function setupNavBadgeVisibility() {
    const badge = document.getElementById('notificationCount');
    if (!badge) {
        return;
    }

    const value = Number.parseInt(badge.textContent || '0', 10);
    if (Number.isNaN(value) || value <= 0) {
        badge.style.display = 'none';
    }
}

function setupClientSideValidation() {
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            const email = document.getElementById('email')?.value.trim() || '';
            const password = document.getElementById('password')?.value || '';
            if (!email.includes('@') || password.length === 0) {
                event.preventDefault();
                alert('Please enter valid login details.');
            }
        });
    }

    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (event) {
            const email = document.getElementById('email')?.value.trim() || '';
            const password = document.getElementById('password')?.value || '';
            if (!email.includes('@') || password.length < 6) {
                event.preventDefault();
                alert('Please enter valid registration details.');
            }
        });
    }

    const contactForm = document.getElementById('contactDbForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function (event) {
            const name = document.getElementById('name')?.value.trim() || '';
            const email = document.getElementById('email')?.value.trim() || '';
            const message = document.getElementById('message')?.value.trim() || '';
            if (name.length < 2 || !email.includes('@') || message.length < 10) {
                event.preventDefault();
                alert('Please fill all fields correctly before submitting.');
            }
        });
    }

    const tripForm = document.getElementById('tripDbForm');
    if (tripForm) {
        tripForm.addEventListener('submit', function (event) {
            const destination = document.getElementById('destination')?.value.trim() || '';
            const startDate = document.getElementById('startDate')?.value || '';
            const endDate = document.getElementById('endDate')?.value || '';
            if (destination.length < 2 || !startDate || !endDate) {
                event.preventDefault();
                alert('Please enter a valid destination, start date, and end date.');
            }

            if (startDate && endDate && new Date(endDate) <= new Date(startDate)) {
                event.preventDefault();
                alert('End date must be after start date.');
            }
        });
    }
}

function setupBudgetCalculator() {
    const budgetForm = document.getElementById('budgetForm');
    const addButton = document.getElementById('addBudgetItemBtn');
    const categoryInput = document.getElementById('budgetCategory');
    const itemInput = document.getElementById('budgetItemName');
    const costInput = document.getElementById('budgetItemCost');
    const itemsBody = document.getElementById('budgetItemsBody');
    const totalElement = document.getElementById('budgetTotal');
    const noItemsRow = document.getElementById('noBudgetItemsRow');
    const feedbackElement = document.getElementById('budgetFeedback');

    if (!budgetForm || !addButton || !categoryInput || !itemInput || !costInput || !itemsBody || !totalElement) {
        return;
    }

    const budgetItems = [];

    function showFeedback(message, type) {
        if (!feedbackElement) {
            return;
        }

        feedbackElement.textContent = message;
        feedbackElement.className = `budget-feedback ${type}`;
    }

    function escapeHtml(value) {
        const text = String(value);
        return text
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function updateTotal() {
        const total = budgetItems.reduce((sum, item) => sum + item.cost, 0);
        totalElement.textContent = total.toFixed(2);
    }

    function renderItems() {
        itemsBody.innerHTML = '';

        if (budgetItems.length === 0) {
            if (noItemsRow) {
                itemsBody.appendChild(noItemsRow);
            } else {
                const row = document.createElement('tr');
                row.innerHTML = '<td colspan="4" class="text-muted">No budget items added yet.</td>';
                itemsBody.appendChild(row);
            }
            updateTotal();
            return;
        }

        budgetItems.forEach((item, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><span class="budget-chip">${escapeHtml(item.category)}</span></td>
                <td>${escapeHtml(item.name)}</td>
                <td class="text-end">${item.cost.toFixed(2)}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-index="${index}">Remove</button>
                </td>
            `;
            itemsBody.appendChild(row);
        });

        updateTotal();
    }

    function addBudgetItem() {
        const category = categoryInput.value.trim();
        const name = itemInput.value.trim();
        const cost = Number.parseFloat(costInput.value);

        if (!category || !name || Number.isNaN(cost) || cost < 0) {
            showFeedback('Enter a valid item name and estimated cost.', 'error');
            return;
        }

        budgetItems.push({ category, name, cost });
        itemInput.value = '';
        costInput.value = '';
        showFeedback('Budget item added.', 'success');
        renderItems();
        itemInput.focus();
    }

    budgetForm.addEventListener('submit', function (event) {
        event.preventDefault();
        addBudgetItem();
    });

    addButton.addEventListener('click', function (event) {
        event.preventDefault();
        addBudgetItem();
    });

    itemsBody.addEventListener('click', function (event) {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        const removeButton = target.closest('[data-remove-index]');
        if (!removeButton) {
            return;
        }

        const index = Number.parseInt(removeButton.getAttribute('data-remove-index') || '', 10);
        if (Number.isNaN(index) || index < 0 || index >= budgetItems.length) {
            return;
        }

        budgetItems.splice(index, 1);
        showFeedback('Budget item removed.', 'success');
        renderItems();
    });

    renderItems();
}
