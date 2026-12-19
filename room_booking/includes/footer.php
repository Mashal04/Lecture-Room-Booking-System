</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
<script>
// Mobile sidebar toggle
(function () {
    var btn = document.getElementById('menuBtn');
    var scrim = document.getElementById('scrim');
    if (!btn) return;
    function set(open) { document.body.classList.toggle('menu-open', open); }
    btn.addEventListener('click', function () { set(!document.body.classList.contains('menu-open')); });
    scrim.addEventListener('click', function () { set(false); });
})();
</script>
</body>
</html>