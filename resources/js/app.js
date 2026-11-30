document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.alert-auto-dismiss').forEach(function (alert) {
        setTimeout(function () {
            alert.classList.remove('show');
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });
});