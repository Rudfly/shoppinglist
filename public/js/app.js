/**
 * Shoppinglist App
 */

(function() {
    'use strict';

    // Config from WordPress
    const config = window.SL_Config || {};
    const restUrl = config.restUrl || '/wp-json/shoppinglist/v1/';

    // Get public ID from body
    const publicId = document.body.dataset.publicId;

    // State
    let items = [];
    let categories = {};
    let currentPerson = '';

    // Elements
    const itemsContainer = document.getElementById('sl-items-container');
    const checkedSection = document.getElementById('sl-checked-section');
    const checkedItems = document.getElementById('sl-checked-items');
    const checkedCount = document.getElementById('sl-checked-count');
    const checkedToggle = document.getElementById('sl-checked-toggle');
    const addInput = document.getElementById('sl-add-input');
    const addBtn = document.getElementById('sl-add-btn');
    const personInput = document.getElementById('sl-person-input');
    const shareBtn = document.getElementById('sl-share-btn');
    const shareModal = document.getElementById('sl-share-modal');
    const activityBtn = document.getElementById('sl-activity-btn');
    const activityDrawer = document.getElementById('sl-activity-drawer');
    const activityList = document.getElementById('sl-activity-list');
    const refreshRecipesBtn = document.getElementById('sl-refresh-recipes');
    const deleteCheckedBtn = document.getElementById('sl-delete-checked');
    const refreshDealsBtn = document.getElementById('sl-refresh-deals');

    /**
     * Initialize
     */
    function init() {
        if (!publicId) return;

        // Load saved person name
        loadPersonName();

        // Load items
        loadItems();

        // Setup event listeners
        setupEventListeners();
    }

    /**
     * Load person name from localStorage
     */
    function loadPersonName() {
        const saved = localStorage.getItem('sl_person_' + publicId);
        if (saved && personInput) {
            personInput.value = saved;
            currentPerson = saved;
        }
    }

    /**
     * Save person name to localStorage
     */
    function savePersonName(name) {
        currentPerson = name;
        localStorage.setItem('sl_person_' + publicId, name);
    }

    /**
     * Load items from API
     */
    async function loadItems() {
        try {
            const response = await fetch(restUrl + 'lists/' + publicId + '/items');
            const data = await response.json();

            if (data.items) {
                items = data.items;
                categories = data.categories || {};
                renderItems();
            }
        } catch (error) {
            console.error('Error loading items:', error);
            showToast('Fehler beim Laden der Liste');
        }
    }

    /**
     * Render items grouped by category
     */
    function renderItems() {
        if (!itemsContainer) return;

        // checked ist 0 oder 1 (Integer oder String aus JSON)
        const openItems = items.filter(item => item.checked == 0);
        const checkedItemsList = items.filter(item => item.checked == 1);

        // Group by category
        const grouped = {};
        openItems.forEach(item => {
            const cat = item.category || 'sonstiges';
            if (!grouped[cat]) {
                grouped[cat] = [];
            }
            grouped[cat].push(item);
        });

        // Render open items
        if (openItems.length === 0) {
            itemsContainer.innerHTML = `
                <div class="sl-empty-state">
                    <div class="sl-empty-icon">🛒</div>
                    <h2>Liste ist leer</h2>
                    <p>Füge deinen ersten Artikel hinzu!</p>
                </div>
            `;
        } else {
            let html = '';
            for (const catKey in grouped) {
                const cat = categories[catKey] || { label: catKey, icon: '📦' };
                const catItems = grouped[catKey];

                html += `
                    <div class="sl-category-group" data-category="${escapeHtml(catKey)}">
                        <div class="sl-category-header">
                            <span class="sl-category-icon">${cat.icon}</span>
                            <span class="sl-category-name">${escapeHtml(cat.label)}</span>
                            <span class="sl-category-count">${catItems.length}</span>
                        </div>
                        <div class="sl-category-items">
                            ${catItems.map(item => renderItem(item)).join('')}
                        </div>
                    </div>
                `;
            }
            itemsContainer.innerHTML = html;
        }

        // Render checked items
        if (checkedSection) {
            if (checkedItemsList.length > 0) {
                checkedSection.style.display = 'block';
                checkedCount.textContent = checkedItemsList.length;
                checkedItems.innerHTML = checkedItemsList.map(item => renderItem(item, true)).join('');
            } else {
                checkedSection.style.display = 'none';
            }
        }

        // Attach item event listeners
        attachItemListeners();
    }

    /**
     * Render single item
     */
    function renderItem(item, isChecked = false) {
        const meta = [];
        if (item.quantity) meta.push(item.quantity);
        if (item.note) meta.push(item.note);
        if (isChecked && item.checked_by) {
            meta.push('✓ von ' + item.checked_by);
        } else if (item.added_by) {
            meta.push(item.added_by);
        }

        return `
            <div class="sl-item ${isChecked ? 'sl-item-checked' : ''}" data-id="${item.id}">
                <button class="sl-item-check ${isChecked ? 'checked' : ''}" data-action="${isChecked ? 'uncheck' : 'check'}"></button>
                <div class="sl-item-content">
                    <span class="sl-item-name">${escapeHtml(item.name)}</span>
                    ${meta.length > 0 ? `<span class="sl-item-meta">${escapeHtml(meta.join(' · '))}</span>` : ''}
                </div>
            </div>
        `;
    }

    /**
     * Attach event listeners to items
     */
    function attachItemListeners() {
        document.querySelectorAll('.sl-item-check').forEach(btn => {
            btn.addEventListener('click', async function(e) {
                e.stopPropagation();
                const itemEl = this.closest('.sl-item');
                const itemId = itemEl.dataset.id;
                const action = this.dataset.action;

                if (action === 'check') {
                    await checkItem(itemId);
                } else {
                    await uncheckItem(itemId);
                }
            });
        });

        // Swipe to delete (simple version)
        document.querySelectorAll('.sl-item').forEach(item => {
            let startX = 0;
            let currentX = 0;

            item.addEventListener('touchstart', (e) => {
                startX = e.touches[0].clientX;
            });

            item.addEventListener('touchmove', (e) => {
                currentX = e.touches[0].clientX;
                const diff = startX - currentX;
                if (diff > 50) {
                    item.style.transform = `translateX(-${Math.min(diff, 80)}px)`;
                }
            });

            item.addEventListener('touchend', async () => {
                const diff = startX - currentX;
                if (diff > 80) {
                    const itemId = item.dataset.id;
                    if (confirm('Artikel löschen?')) {
                        await deleteItem(itemId);
                    }
                }
                item.style.transform = '';
            });
        });
    }

    /**
     * Add item
     */
    async function addItem(name) {
        if (!name.trim()) return;

        try {
            const response = await fetch(restUrl + 'lists/' + publicId + '/items', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    name: name.trim(),
                    added_by: currentPerson
                })
            });

            const data = await response.json();

            if (data.success) {
                items.push(data.item);
                renderItems();
                showToast('Hinzugefügt: ' + name);
            }
        } catch (error) {
            console.error('Error adding item:', error);
            showToast('Fehler beim Hinzufügen');
        }
    }

    /**
     * Check item
     */
    async function checkItem(itemId) {
        try {
            const response = await fetch(restUrl + 'items/' + itemId + '/check', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    person: currentPerson
                })
            });

            const data = await response.json();

            if (data.success) {
                const index = items.findIndex(i => i.id == itemId);
                if (index !== -1) {
                    items[index] = data.item;
                }
                renderItems();
                showToast('✓ Erledigt - Artikel ist unter "Abgehakt"');
            }
        } catch (error) {
            console.error('Error checking item:', error);
        }
    }

    /**
     * Uncheck item
     */
    async function uncheckItem(itemId) {
        try {
            const response = await fetch(restUrl + 'items/' + itemId + '/uncheck', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    person: currentPerson
                })
            });

            const data = await response.json();

            if (data.success) {
                const index = items.findIndex(i => i.id == itemId);
                if (index !== -1) {
                    items[index] = data.item;
                }
                renderItems();
            }
        } catch (error) {
            console.error('Error unchecking item:', error);
        }
    }

    /**
     * Delete item
     */
    async function deleteItem(itemId) {
        try {
            const response = await fetch(restUrl + 'items/' + itemId, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    person: currentPerson
                })
            });

            const data = await response.json();

            if (data.success) {
                items = items.filter(i => i.id != itemId);
                renderItems();
                showToast('Artikel gelöscht');
            }
        } catch (error) {
            console.error('Error deleting item:', error);
        }
    }

    /**
     * Delete all checked items
     */
    async function deleteAllChecked() {
        try {
            const response = await fetch(restUrl + 'lists/' + publicId + '/items/checked', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                }
            });

            const data = await response.json();

            if (data.success) {
                items = items.filter(i => i.checked == 0);
                renderItems();
                showToast('Alle abgehakten Artikel gelöscht');
            }
        } catch (error) {
            console.error('Error deleting checked items:', error);
            showToast('Fehler beim Löschen');
        }
    }

    /**
     * Load activity
     */
    async function loadActivity() {
        if (!activityList) return;

        try {
            const response = await fetch(restUrl + 'lists/' + publicId + '/activity');
            const data = await response.json();

            if (data.activity) {
                renderActivity(data.activity);
            }
        } catch (error) {
            console.error('Error loading activity:', error);
        }
    }

    /**
     * Render activity
     */
    function renderActivity(activity) {
        if (!activityList) return;

        if (activity.length === 0) {
            activityList.innerHTML = '<p style="text-align: center; color: #9ca3af; padding: 20px;">Noch keine Aktivitäten</p>';
            return;
        }

        const actionIcons = {
            'add': { icon: '+', class: 'add' },
            'check': { icon: '✓', class: 'check' },
            'uncheck': { icon: '↩', class: 'check' },
            'delete': { icon: '×', class: 'delete' }
        };

        const actionTexts = {
            'add': 'hat hinzugefügt',
            'check': 'hat abgehakt',
            'uncheck': 'hat wieder geöffnet',
            'delete': 'hat gelöscht'
        };

        activityList.innerHTML = activity.map(item => {
            const action = actionIcons[item.action] || { icon: '•', class: 'add' };
            const actionText = actionTexts[item.action] || item.action;
            const person = item.person || 'Jemand';
            const time = formatTime(item.created_at);

            return `
                <div class="sl-activity-item">
                    <div class="sl-activity-icon ${action.class}">${action.icon}</div>
                    <div class="sl-activity-content">
                        <div class="sl-activity-text">
                            <strong>${escapeHtml(person)}</strong> ${actionText} <strong>${escapeHtml(item.item_name)}</strong>
                        </div>
                        <div class="sl-activity-time">${time}</div>
                    </div>
                </div>
            `;
        }).join('');
    }

    /**
     * Load share data
     */
    async function loadShareData() {
        try {
            const response = await fetch(restUrl + 'lists/' + publicId + '/share');
            const data = await response.json();

            if (data.whatsapp_url) {
                const whatsappBtn = document.getElementById('sl-share-whatsapp');
                if (whatsappBtn) {
                    whatsappBtn.href = data.whatsapp_url;
                }
            }
        } catch (error) {
            console.error('Error loading share data:', error);
        }
    }

    /**
     * Refresh recipes
     */
    async function refreshRecipes() {
        if (!refreshRecipesBtn) return;

        refreshRecipesBtn.disabled = true;
        refreshRecipesBtn.innerHTML = '<span class="sl-spinner" style="width: 20px; height: 20px; border-width: 2px;"></span> Lade...';

        try {
            const response = await fetch(restUrl + 'lists/' + publicId + '/recipes/refresh', {
                method: 'POST'
            });

            const data = await response.json();

            if (data.recipes) {
                showToast('Neue Rezepte geladen!');
                setTimeout(() => window.location.reload(), 500);
            }
        } catch (error) {
            console.error('Error refreshing recipes:', error);
            showToast('Fehler beim Laden neuer Rezepte');
        } finally {
            refreshRecipesBtn.disabled = false;
            refreshRecipesBtn.innerHTML = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                </svg>
                Neue Vorschläge
            `;
        }
    }

    /**
     * Add ingredient to list
     */
    async function addIngredient(ingredient) {
        await addItem(ingredient);
    }

    /**
     * Setup event listeners
     */
    function setupEventListeners() {
        // Quick add
        if (addBtn && addInput) {
            addBtn.addEventListener('click', () => {
                addItem(addInput.value);
                addInput.value = '';
            });

            addInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    addItem(addInput.value);
                    addInput.value = '';
                }
            });
        }

        // Person input
        if (personInput) {
            personInput.addEventListener('change', () => {
                savePersonName(personInput.value);
            });
            personInput.addEventListener('blur', () => {
                savePersonName(personInput.value);
            });
        }

        // Checked toggle
        if (checkedToggle && checkedItems) {
            checkedToggle.addEventListener('click', () => {
                const isVisible = checkedItems.style.display !== 'none';
                checkedItems.style.display = isVisible ? 'none' : 'block';
                if (deleteCheckedBtn) {
                    deleteCheckedBtn.style.display = isVisible ? 'none' : 'flex';
                }
                checkedToggle.classList.toggle('open', !isVisible);
            });
        }

        // Delete all checked
        if (deleteCheckedBtn) {
            deleteCheckedBtn.addEventListener('click', async () => {
                if (confirm('Alle abgehakten Artikel endgültig löschen?')) {
                    await deleteAllChecked();
                }
            });
        }

        // Share button
        if (shareBtn && shareModal) {
            shareBtn.addEventListener('click', () => {
                loadShareData();
                shareModal.classList.add('open');
            });

            const shareClose = document.getElementById('sl-share-close');
            if (shareClose) {
                shareClose.addEventListener('click', () => {
                    shareModal.classList.remove('open');
                });
            }

            // Copy link
            const copyBtn = document.getElementById('sl-share-copy');
            if (copyBtn) {
                copyBtn.addEventListener('click', () => {
                    navigator.clipboard.writeText(window.location.href).then(() => {
                        showToast('Link kopiert!');
                        shareModal.classList.remove('open');
                    });
                });
            }

            // Close on backdrop click
            shareModal.addEventListener('click', (e) => {
                if (e.target === shareModal) {
                    shareModal.classList.remove('open');
                }
            });
        }

        // Activity drawer
        if (activityBtn && activityDrawer) {
            activityBtn.addEventListener('click', () => {
                loadActivity();
                activityDrawer.classList.add('open');
            });

            const activityClose = document.getElementById('sl-activity-close');
            if (activityClose) {
                activityClose.addEventListener('click', () => {
                    activityDrawer.classList.remove('open');
                });
            }
        }

        // Refresh recipes
        if (refreshRecipesBtn) {
            refreshRecipesBtn.addEventListener('click', refreshRecipes);
        }

        // Add ingredient buttons
        document.querySelectorAll('.sl-add-ingredient').forEach(btn => {
            btn.addEventListener('click', function() {
                const ingredient = this.dataset.ingredient;
                addIngredient(ingredient);
            });
        });

        // Add deal item buttons
        document.querySelectorAll('.sl-add-deal-item').forEach(btn => {
            btn.addEventListener('click', function() {
                const item = this.dataset.item;
                addItem(item);
            });
        });

        // Refresh deals
        if (refreshDealsBtn) {
            refreshDealsBtn.addEventListener('click', async () => {
                refreshDealsBtn.disabled = true;
                showToast('Angebote werden aktualisiert...');

                try {
                    await fetch(restUrl + 'lists/' + publicId + '/deals/refresh', {
                        method: 'POST'
                    });
                    setTimeout(() => window.location.reload(), 500);
                } catch (error) {
                    console.error('Error refreshing deals:', error);
                    showToast('Fehler beim Aktualisieren');
                    refreshDealsBtn.disabled = false;
                }
            });
        }
    }

    /**
     * Show toast message
     */
    function showToast(message) {
        let toast = document.getElementById('sl-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'sl-toast';
            toast.className = 'sl-toast';
            document.body.appendChild(toast);
        }

        toast.textContent = message;
        toast.classList.add('show');

        setTimeout(() => {
            toast.classList.remove('show');
        }, 2500);
    }

    /**
     * Format time
     */
    function formatTime(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = (now - date) / 1000;

        if (diff < 60) return 'Gerade eben';
        if (diff < 3600) return Math.floor(diff / 60) + ' Min.';
        if (diff < 86400) return Math.floor(diff / 3600) + ' Std.';
        if (diff < 172800) return 'Gestern';

        return date.toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit' });
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
