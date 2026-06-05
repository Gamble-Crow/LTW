<?php if (!empty($_SESSION['user_id'])): ?>
    </main>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var toggle  = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    if (!toggle || !sidebar) return;

    
    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        document.body.classList.toggle('sb-open');
    });

    
    document.addEventListener('click', function (e) {
        if (!document.body.classList.contains('sb-open')) return;
        if (!sidebar.contains(e.target)) {
            document.body.classList.remove('sb-open');
        }
    });

    
    sidebar.addEventListener('click', function (e) {
        var link = e.target.closest('a');
        if (link && link.href) {
            document.body.classList.remove('sb-open');
        }
    });
})();
</script>
</body>
</html>
