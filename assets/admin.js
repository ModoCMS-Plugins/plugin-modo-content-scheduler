(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[data-msched-confirm]');
        if (!form) {
            return;
        }
        var text = form.getAttribute('data-msched-confirm') || 'Are you sure?';
        if (!window.confirm(text)) {
            event.preventDefault();
        }
    });
})();
