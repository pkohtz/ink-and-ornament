/* WordPress media picker for the reading widget. Dashboard only. */
(function () {
    'use strict';
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.iao-choose-cover, .iao-remove-cover');
        if (!button) { return; }
        var controls = button.closest('.iao-book-controls');
        var input = controls.querySelector('.iao-cover-id');
        var preview = controls.querySelector('.iao-cover-preview');
        function changeCover(id, url) {
            input.value = id;
            preview.textContent = '';
            if (url) {
                var image = document.createElement('img');
                image.src = url;
                image.alt = '';
                image.style.maxWidth = '100%';
                image.style.height = 'auto';
                preview.appendChild(image);
            }
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (button.classList.contains('iao-remove-cover')) { changeCover(0, ''); return; }
        if (!window.wp || !wp.media) { return; }
        var frame = wp.media({ title: iaoWidgetLabels.title, button: { text: iaoWidgetLabels.button }, library: { type: 'image' }, state: 'library', multiple: false });
        frame.on('select', function () {
            var image = frame.state().get('selection').first().toJSON();
            var url = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
            changeCover(image.id, url);
        });
        frame.open();
    });
}());
