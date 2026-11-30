(function () {
    document.querySelectorAll('[data-event-media-manager]').forEach(function (manager) {
        var rows = manager.querySelector('[data-event-media-rows]');
        var addButton = manager.querySelector('[data-add-event-media-row]');

        if (addButton && rows) {
            addButton.addEventListener('click', function () {
                var firstRow = rows.querySelector('[data-event-media-row]');
                if (!firstRow) return;
                var row = firstRow.cloneNode(true);
                row.querySelectorAll('[id]').forEach(function (el) { el.removeAttribute('id'); });
                row.querySelectorAll('label[for]').forEach(function (el) { el.removeAttribute('for'); });
                row.querySelectorAll('input').forEach(function (input) {
                    if (input.type === 'file') input.value = '';
                    if (input.type === 'text') input.value = '';
                });
                rows.appendChild(row);
            });
        }

        manager.addEventListener('click', function (event) {
            var remove = event.target.closest('[data-remove-event-media-row]');
            if (!remove) return;
            var row = remove.closest('[data-event-media-row]');
            if (row) row.remove();
        });
    });

    function renderExistingMedia(container, template, items) {
        if (!container || !template) return;
        container.replaceChildren();

        items.forEach(function (item) {
            var fragment = template.content.cloneNode(true);
            var idInput = fragment.querySelector('[data-existing-media-id]');
            var caption = fragment.querySelector('[data-existing-media-caption]');
            var remove = fragment.querySelector('[data-remove-existing-media]');
            var preview = fragment.querySelector('[data-existing-media-preview]');
            var id = String(item.id || '');

            if (idInput) idInput.value = id;
            if (caption) {
                caption.name = 'existing_media_captions[' + id + ']';
                caption.value = item.caption || '';
            }
            if (remove) remove.value = id;

            if (preview && item.url) {
                var media;
                if (item.type === 'video') {
                    media = document.createElement('video');
                    media.src = item.url;
                    media.controls = true;
                    media.preload = 'metadata';
                    media.setAttribute('playsinline', '');
                } else {
                    media = document.createElement('img');
                    media.src = item.url;
                    media.alt = item.caption || '';
                    media.loading = 'lazy';
                }
                preview.appendChild(media);
            }

            container.appendChild(fragment);
        });
    }

    document.querySelectorAll('.event-edit-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            var manager = document.querySelector('#event-edit-form [data-event-media-manager]');
            if (!manager) return;

            var items = [];
            try {
                items = JSON.parse(button.getAttribute('data-event-media') || '[]');
            } catch (error) {
                items = [];
            }

            renderExistingMedia(
                manager.querySelector('[data-existing-event-media]'),
                manager.querySelector('[data-existing-event-media-template]'),
                Array.isArray(items) ? items : []
            );

            var preview = document.getElementById('edit_cover_preview');
            var url = button.getAttribute('data-cover-image-url') || '';
            if (preview) {
                if (url) {
                    preview.src = url;
                    preview.hidden = false;
                    preview.style.display = 'block';
                } else {
                    preview.removeAttribute('src');
                    preview.hidden = true;
                }
            }
        });
    });
})();
