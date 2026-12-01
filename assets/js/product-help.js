/*
 * Stackless: "?" help popovers. The <details> element opens and closes on its own; this adds
 * Esc to close, closing on a click outside, one popover open at a time, and flipping the
 * popover to the left when it would run off the screen.
 */
(function () {
    'use strict';

    var SELECTOR = 'details.stackless-help';

    function closeAll(except) {
        document.querySelectorAll(SELECTOR + '[open]').forEach(function (help) {
            if (help !== except) {
                help.open = false;
            }
        });
    }

    function place(help) {
        var pop = help.querySelector('.stackless-help__pop');
        if (!pop) {
            return;
        }
        help.classList.remove('stackless-help--end');
        var rect = pop.getBoundingClientRect();
        if (rect.right > document.documentElement.clientWidth - 8) {
            help.classList.add('stackless-help--end');
        }
    }

    // "toggle" does not bubble; listen in the capture phase so popovers added later work too.
    document.addEventListener('toggle', function (event) {
        var help = event.target;
        if (!help.matches || !help.matches(SELECTOR) || !help.open) {
            return;
        }
        closeAll(help);
        place(help);
    }, true);

    document.addEventListener('click', function (event) {
        var inside = event.target.closest ? event.target.closest(SELECTOR) : null;
        closeAll(inside);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        var open = document.querySelector(SELECTOR + '[open]');
        if (!open) {
            return;
        }
        var focusInside = open.contains(document.activeElement);
        open.open = false;
        if (focusInside) {
            var toggle = open.querySelector('summary');
            if (toggle) {
                toggle.focus();
            }
        }
    });
})();

/* Licensing → per-variation terms: the length and unit show only for a fixed term. */
(function () {
    'use strict';
    document.addEventListener('change', function (event) {
        var select = event.target;
        if (!select.classList || !select.classList.contains('stackless-sl-variations__validity')) {
            return;
        }
        var term = select.parentNode.querySelector('.stackless-sl-variations__term');
        if (term) {
            term.hidden = select.value !== 'days';
        }
    });
})();
