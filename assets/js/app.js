/**
 * SmartSales - Core UI & Table Interactions
 */

document.addEventListener('DOMContentLoaded', function () {
    const body = document.body;
    const toggleBtn = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeToggleIcon = document.getElementById('themeToggleIcon');
    const themeToggleLabel = document.getElementById('themeToggleLabel');

    function syncThemeSwitchUI() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        if (themeToggleIcon) {
            themeToggleIcon.className = isDark ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
        }
        if (themeToggleLabel) {
            themeToggleLabel.textContent = isDark ? 'Light' : 'Dark';
        }
    }

    syncThemeSwitchUI();

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const nextTheme = isDark ? 'light' : 'dark';
            if (nextTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.removeAttribute('data-theme');
            }
            localStorage.setItem('ss_theme', nextTheme);
            syncThemeSwitchUI();
            window.dispatchEvent(new CustomEvent('ss:themechange', { detail: { theme: nextTheme } }));
        });
    }

    // Restore desktop sidebar state
    if (window.innerWidth >= 992 && localStorage.getItem('ss_sidebar_collapsed') === 'true') {
        body.classList.add('sidebar-collapsed');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                body.classList.toggle('sidebar-mobile-open');
            } else {
                body.classList.toggle('sidebar-collapsed');
                localStorage.setItem('ss_sidebar_collapsed', body.classList.contains('sidebar-collapsed'));
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            body.classList.remove('sidebar-mobile-open');
        });
    }

    // Auto-dismiss flash alerts after 5 seconds
    document.querySelectorAll('.alert-auto-dismiss').forEach(function (alertEl) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            bsAlert.close();
        }, 5000);
    });

    // Custom confirmation alert modal for delete & destructive actions
    const confirmModalEl = document.getElementById('ssConfirmModal');
    const confirmMsgEl = document.getElementById('ssConfirmMessage');
    const confirmTitleEl = document.getElementById('ssConfirmTitle');
    const confirmIconEl = document.getElementById('ssConfirmIcon');
    const confirmIconWrapEl = document.getElementById('ssConfirmIconWrap');
    const confirmProceedBtn = document.getElementById('ssConfirmProceedBtn');
    let pendingConfirmTarget = null;

    if (confirmModalEl && confirmProceedBtn) {
        const confirmModal = bootstrap.Modal.getOrCreateInstance(confirmModalEl);

        document.addEventListener('click', function (e) {
            const el = e.target.closest('[data-confirm]');
            if (!el) return;

            if (el.dataset.confirmed === 'true') {
                delete el.dataset.confirmed;
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            pendingConfirmTarget = el;
            const msg = el.getAttribute('data-confirm') || 'Are you sure you want to delete this record?';
            const isDelete = /delete|remove/i.test(msg);
            const isRestore = /restore/i.test(msg);

            confirmMsgEl.textContent = msg;
            if (isDelete) {
                confirmTitleEl.textContent = 'Confirm Delete';
                confirmProceedBtn.textContent = 'Yes, Delete';
                confirmProceedBtn.className = 'btn btn-danger px-3 flex-grow-1';
                confirmIconEl.className = 'fa-solid fa-trash-can';
                confirmIconWrapEl.style.background = 'var(--ss-danger-soft)';
                confirmIconWrapEl.style.color = 'var(--ss-danger)';
            } else if (isRestore) {
                confirmTitleEl.textContent = 'Confirm Restore';
                confirmProceedBtn.textContent = 'Yes, Restore';
                confirmProceedBtn.className = 'btn btn-success px-3 flex-grow-1';
                confirmIconEl.className = 'fa-solid fa-rotate-left';
                confirmIconWrapEl.style.background = 'var(--ss-success-soft)';
                confirmIconWrapEl.style.color = 'var(--ss-success)';
            } else {
                confirmTitleEl.textContent = 'Confirm Action';
                confirmProceedBtn.textContent = 'Yes, Proceed';
                confirmProceedBtn.className = 'btn btn-warning text-dark fw-semibold px-3 flex-grow-1';
                confirmIconEl.className = 'fa-solid fa-triangle-exclamation';
                confirmIconWrapEl.style.background = 'var(--ss-warning-soft)';
                confirmIconWrapEl.style.color = 'var(--ss-warning)';
            }

            confirmModal.show();
        });

        confirmProceedBtn.addEventListener('click', function () {
            if (pendingConfirmTarget) {
                const target = pendingConfirmTarget;
                pendingConfirmTarget = null;
                confirmModal.hide();
                target.dataset.confirmed = 'true';
                target.click();
            }
        });
    }

    // Initialize interactive tables (search, sort, pagination)
    document.querySelectorAll('table[data-smart-table]').forEach(initSmartTable);
});

/**
 * Enhances a table with client-side search, column sorting, and pagination.
 */
function initSmartTable(table) {
    const tbody = table.querySelector('tbody');
    if (!tbody) return;

    const allRows = Array.from(tbody.querySelectorAll('tr'));
    const searchSelector = table.getAttribute('data-search-input');
    const searchInput = searchSelector ? document.querySelector(searchSelector) : null;
    const pageSize = parseInt(table.getAttribute('data-page-size') || '10', 10);
    const paginationContainer = document.querySelector(table.getAttribute('data-pagination') || '');

    let currentPage = 1;
    let filteredRows = [...allRows];
    let sortCol = -1;
    let sortAsc = true;

    function render() {
        const totalPages = Math.max(1, Math.ceil(filteredRows.length / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const start = (currentPage - 1) * pageSize;
        const end = start + pageSize;

        allRows.forEach(row => (row.style.display = 'none'));
        filteredRows.slice(start, end).forEach(row => (row.style.display = ''));

        if (paginationContainer) {
            renderPagination(totalPages);
        }
    }

    function renderPagination(totalPages) {
        if (filteredRows.length <= pageSize) {
            paginationContainer.innerHTML = '';
            return;
        }

        let html = '<nav><ul class="pagination pagination-sm mb-0">';
        html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${currentPage - 1}">Prev</a>
                 </li>`;

        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || Math.abs(i - currentPage) <= 1) {
                html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                            <a class="page-link" href="#" data-page="${i}">${i}</a>
                         </li>`;
            } else if (Math.abs(i - currentPage) === 2) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${currentPage + 1}">Next</a>
                 </li>`;
        html += '</ul></nav>';

        paginationContainer.innerHTML = html;
        paginationContainer.querySelectorAll('a[data-page]').forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const target = parseInt(this.getAttribute('data-page'), 10);
                if (target >= 1 && target <= totalPages) {
                    currentPage = target;
                    render();
                }
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            filteredRows = allRows.filter(row => row.textContent.toLowerCase().includes(q));
            currentPage = 1;
            render();
        });
    }

    table.querySelectorAll('thead th.sortable').forEach((th, index) => {
        th.addEventListener('click', function () {
            if (sortCol === index) {
                sortAsc = !sortAsc;
            } else {
                sortCol = index;
                sortAsc = true;
            }

            filteredRows.sort((a, b) => {
                const aText = (a.children[index]?.textContent || '').trim();
                const bText = (b.children[index]?.textContent || '').trim();

                const aNum = parseFloat(aText.replace(/[^0-9.-]+/g, ''));
                const bNum = parseFloat(bText.replace(/[^0-9.-]+/g, ''));

                if (!isNaN(aNum) && !isNaN(bNum) && /^(?:[\s$€£+-]|Rs\.?\s*|PKR\s*)*[\d,.]+%?$/i.test(aText)) {
                    return sortAsc ? aNum - bNum : bNum - aNum;
                }
                return sortAsc ? aText.localeCompare(bText) : bText.localeCompare(aText);
            });

            filteredRows.forEach(row => tbody.appendChild(row));
            currentPage = 1;
            render();
        });
    });

    render();
}
