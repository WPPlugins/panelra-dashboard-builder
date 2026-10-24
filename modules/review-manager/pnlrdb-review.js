/* Panelra review preferences. No external requests are made automatically. */
(function () {
    'use strict';
    function ready() {
        var modal = document.getElementById('pnlrdb-review-modal');
        var banner = document.getElementById('pnlrdb-review-banner');
        if (!modal && !banner) { return; }
        var dialog = modal && modal.querySelector('.pnlrdb-review-dialog');
        var previousFocus = null;
        if (modal && dialog) {
            previousFocus = document.activeElement;
            modal.hidden = false;
            document.body.classList.add('pnlrdb-review-open');
            var closeButton = modal.querySelector('.pnlrdb-review-close');
            (closeButton || dialog).focus();
        }
        function closeModal() {
            if (!modal) { return; }
            modal.hidden = true;
            document.body.classList.remove('pnlrdb-review-open');
            if (previousFocus && previousFocus.focus) { previousFocus.focus(); }
        }
        function savePreference(choice, button) {
            if (!window.pnlrdbReview || button.disabled) { return; }
            button.disabled = true;
            var data = new URLSearchParams({
                action: 'pnlrdb_review_preference',
                nonce: window.pnlrdbReview.nonce,
                choice: choice
            });
            fetch(window.pnlrdbReview.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                body: data.toString()
            }).then(function (response) { return response.json(); })
              .then(function (result) {
                  if (!result || !result.success) { throw new Error('Failed to save review preference'); }
                  closeModal();
                  if (banner) { banner.remove(); }
              }).catch(function () {
                  var error = (button.closest('.pnlrdb-review-dialog') || document).querySelector('.pnlrdb-review-error');
                  if (error) {
                      error.textContent = window.pnlrdbReview.error;
                      error.hidden = false;
                  }
              }).finally(function () { button.disabled = false; });
        }
        document.querySelectorAll('[data-pnlrdb-review-choice]').forEach(function (button) {
            button.addEventListener('click', function () {
                savePreference(button.getAttribute('data-pnlrdb-review-choice'), button);
            });
        });
        if (modal && dialog) {
            var reviewLink = modal.querySelector('.pnlrdb-review-primary');
            if (reviewLink) { reviewLink.addEventListener('click', closeModal); }
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    var later = modal.querySelector('[data-pnlrdb-review-choice="later"]');
                    if (later) { later.click(); }
                }
            });
            document.addEventListener('keydown', function (event) {
                if (modal.hidden) { return; }
                if (event.key === 'Escape') {
                    event.preventDefault();
                    var later = modal.querySelector('[data-pnlrdb-review-choice="later"]');
                    if (later) { later.click(); }
                }
                if (event.key !== 'Tab') { return; }
                var focusable = Array.prototype.slice.call(dialog.querySelectorAll('a[href], button:not([disabled])'));
                if (!focusable.length) { return; }
                var first = focusable[0];
                var last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault(); last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault(); first.focus();
                }
            });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready);
    } else {
        ready();
    }
}());
