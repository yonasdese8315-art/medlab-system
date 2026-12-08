/* ============================================================
   MedLab — Main JavaScript
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

    /* ---- Auto-dismiss alerts after 4 s ---- */
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
        setTimeout(() => {
            el.style.transition = 'opacity .5s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 500);
        }, 4000);
    });

    /* ---- Confirm delete / action buttons ---- */
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', e => {
            const msg = btn.dataset.confirm || 'Are you sure?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    /* ---- Live table search (searches ALL tbody rows on page) ---- */
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.toLowerCase().trim();
            // Search all tables on the page
            document.querySelectorAll('table tbody tr').forEach(row => {
                // Skip rows that are purely styling rows (notes rows etc.)
                row.style.display = (!q || row.textContent.toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    }

    /* ---- Status filter select ---- */
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.addEventListener('change', () => {
            const val = statusFilter.value.toLowerCase();
            document.querySelectorAll('table tbody tr').forEach(row => {
                if (!val) { row.style.display = ''; return; }
                const badge = row.querySelector('.badge');
                row.style.display = (badge && badge.textContent.trim().toLowerCase() === val) ? '' : 'none';
            });
        });
    }

    /* ---- Highlight active nav link (fallback for non-PHP pages) ---- */
    const current = window.location.pathname.split('/').pop();
    document.querySelectorAll('.nav-links a').forEach(a => {
        if (a.getAttribute('href') && a.getAttribute('href').endsWith(current)) {
            a.classList.add('active');
        }
    });
});
