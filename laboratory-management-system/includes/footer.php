    </main><!-- /main-content -->

    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-brand">
                <i class="fas fa-microscope"></i>
                <span><strong>MedLab</strong> &mdash; Tibebe Ghion Specialized Hospital, Bahir Dar University</span>
            </div>
            <div class="footer-right">
                <span>Laboratory Management System &nbsp;v3.0</span>
                <span class="footer-sep">|</span>
                <span>&copy; <?= date('Y') ?> All rights reserved</span>
            </div>
        </div>
    </footer>

</div><!-- /page-wrapper -->

<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
<script>
/* ── Sidebar toggle ── */
function toggleSidebar() {
    document.getElementById('appSidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('appSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
}

/* ── Live clock ── */
(function tickClock() {
    const el = document.getElementById('liveClock');
    if (el) {
        const now  = new Date();
        let h = now.getHours(), m = now.getMinutes(), s = now.getSeconds();
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        el.innerHTML = '<i class="fas fa-clock"></i> '
            + h + ':' + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0') + ' ' + ampm;
    }
    setTimeout(tickClock, 1000);
})();
</script>
</body>
</html>
