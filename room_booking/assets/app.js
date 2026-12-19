// Confirm dialogs for forms marked data-confirm="..."
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
        if (!window.confirm(form.dataset.confirm)) {
            ev.preventDefault();
        }
    });
});

// Client-side check on the request form: end time must be after start time.
(function () {
    var start = document.getElementById('start_time');
    var end = document.getElementById('end_time');
    if (!start || !end) return;

    function check() {
        if (start.value && end.value && end.value <= start.value) {
            end.setCustomValidity('End time must be after start time.');
        } else {
            end.setCustomValidity('');
        }
    }
    start.addEventListener('input', check);
    end.addEventListener('input', check);
})();

// Bootstrap validation styling
document.querySelectorAll('.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
        if (!form.checkValidity()) {
            ev.preventDefault();
            ev.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
