/* Panelra — Efficient editor return control.
 * Keep Gutenberg's native exit action where available. The fallback is a
 * normal WordPress admin link; never intercept clicks or change save guards.
 *
 * Observe only the editor header after it mounts. Gutenberg mutates the
 * document body frequently; a body-wide MutationObserver can introduce
 * unnecessary work, especially while loading complex editing screens.
 */
(function () {
    'use strict';

    var config = window.pnlrdbEditorNavigation;
    if (!config || !config.url || !config.label) {
        return;
    }

    var buttonId = 'pnlrdb-editor-return';
    var headerSelector = '.interface-interface-skeleton__header, .editor-header, .edit-post-header';
    var nativeSelector = '.editor-header__back, .edit-post-header__back, .edit-post-fullscreen-mode-close';
    var targetSelector = '.editor-header__toolbar, .edit-post-header__toolbar-left, ' +
        '.edit-post-header__toolbar, .editor-header__toolbar-left';
    var activeHeader = null;
    var headerObserver = null;
    var parentObserver = null;
    var discoveryTimer = null;
    var scheduled = false;

    function findNativeBack(header) {
        var candidates = header.querySelectorAll(nativeSelector);
        for (var i = 0; i < candidates.length; i++) {
            var item = candidates[i];
            var control = item.matches('a, button') ? item : item.querySelector('a, button');
            if (control && control.isConnected && control.getClientRects().length) {
                var style = window.getComputedStyle(control);
                if (style.display !== 'none' && style.visibility !== 'hidden') {
                    return control;
                }
            }
        }
        return null;
    }

    function makeLink() {
        var link = document.createElement('a');
        link.id = buttonId;
        link.className = 'pnlrdb-editor-return';
        link.href = config.url;
        link.setAttribute('aria-label', config.label);
        link.title = config.label;

        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '19');
        svg.setAttribute('height', '19');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        var path = document.createElementNS(ns, 'path');
        path.setAttribute('d', 'M11 4h8v13h-8M9 7h7v13H9M13 13H3m4-4-4 4 4 4');
        svg.appendChild(path);

        var symbol = document.createElement('span');
        symbol.className = 'pnlrdb-editor-return__symbol';
        symbol.setAttribute('aria-hidden', 'true');
        symbol.appendChild(svg);
        link.appendChild(symbol);

        var label = document.createElement('span');
        label.className = 'pnlrdb-editor-return__label';
        label.textContent = config.label;
        link.appendChild(label);
        return link;
    }

    function update(header) {
        var link = document.getElementById(buttonId);
        var nativeBack = findNativeBack(header);

        if (nativeBack) {
            if (!nativeBack.classList.contains('pnlrdb-editor-native-return')) {
                nativeBack.classList.add('pnlrdb-editor-native-return');
            }
            if (link) {
                link.remove();
            }
            return;
        }

        var target = header.querySelector(targetSelector) ||
            header.querySelector('.editor-header, .edit-post-header') || header;
        if (link && link.parentNode === target) {
            return;
        }
        if (link) {
            link.remove();
        }
        target.insertBefore(makeLink(), target.firstChild);
    }

    function stopDiscovery() {
        if (discoveryTimer !== null) {
            window.clearInterval(discoveryTimer);
            discoveryTimer = null;
        }
    }

    function startDiscovery() {
        if (discoveryTimer !== null || activeHeader) {
            return;
        }
        // Poll briefly while Gutenberg mounts. Even during its busiest load
        // phase there is no observer watching every block DOM mutation.
        discoveryTimer = window.setInterval(schedule, 250);
    }

    function sync() {
        var nextHeader = document.querySelector(headerSelector);
        if (!nextHeader && !activeHeader) {
            startDiscovery();
            return;
        }
        if (nextHeader !== activeHeader) {
            if (headerObserver) {
                headerObserver.disconnect();
                headerObserver = null;
            }
            if (parentObserver) {
                parentObserver.disconnect();
                parentObserver = null;
            }
            activeHeader = nextHeader;
            if (activeHeader) {
                stopDiscovery();
                // Only changes in the header can affect the back button.
                headerObserver = new MutationObserver(schedule);
                headerObserver.observe(activeHeader, { childList: true, subtree: true });
                // Catch replacement of the header without observing all of
                // Gutenberg's document or block editing area.
                if (activeHeader.parentNode) {
                    parentObserver = new MutationObserver(schedule);
                    parentObserver.observe(activeHeader.parentNode, { childList: true });
                }
            } else {
                var oldLink = document.getElementById(buttonId);
                if (oldLink) {
                    oldLink.remove();
                }
                startDiscovery();
                return;
            }
        }
        if (activeHeader) {
            update(activeHeader);
        }
    }

    function schedule() {
        if (scheduled) {
            return;
        }
        scheduled = true;
        window.requestAnimationFrame(function () {
            scheduled = false;
            sync();
        });
    }

    function initialize() {
        sync();
        // An infrequent, constant-time check handles a replaced outer editor
        // shell. Unlike a body-wide observer, it does not scan block changes.
        window.setInterval(function () {
            if (!activeHeader || !activeHeader.isConnected) {
                schedule();
            }
        }, 2500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
}());
