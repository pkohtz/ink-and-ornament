/* A fresh, local-only text-file choice, including on cached blog pages. */
(function () {
    'use strict';
    var label = document.querySelector('[data-journal-lines]');
    if (!label || !window.fetch) { return; }
    var source = new URL(label.getAttribute('data-journal-lines'), window.location.href);
    if (source.origin !== window.location.origin) { return; }
    fetch(source.href, { cache: 'no-store', credentials: 'omit', mode: 'same-origin' })
        .then(function (response) {
            if (!response.ok) { throw new Error('Lines unavailable'); }
            return response.text();
        })
        .then(function (text) {
            if (text.length > 102400) { return; }
            var lines = text.replace(/^\uFEFF/, '').split(/\r\n|[\n\r\v\f\u0085\u2028\u2029]/)
                .map(function (line) { return line.trim(); })
                .filter(function (line) { return line.length > 0; });
            label.textContent = lines.length ? lines[Math.floor(Math.random() * lines.length)] : 'The journal';
        })
        .catch(function () { /* Retain the server-rendered heading. */ });
}());
