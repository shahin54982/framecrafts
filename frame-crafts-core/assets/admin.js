(function ($) {
    'use strict';
    $(document).on('click', '#fcc-select-gallery', function () {
        const frame = wp.media({title: 'Event gallery', button: {text: 'Use selected images'}, library: {type: 'image'}, multiple: true});
        frame.on('open', function () {
            const selection = frame.state().get('selection');
            ($('#fcc-gallery').val() || '').split(',').filter(Boolean).forEach(id => selection.add(wp.media.attachment(id)));
        });
        frame.on('select', function () {
            const images = frame.state().get('selection').toJSON();
            $('#fcc-gallery').val(images.map(image => image.id).join(','));
            const preview = $('#fcc-gallery-preview').empty();
            images.forEach(image => $('<img>', {src: image.sizes?.thumbnail?.url || image.url, alt: image.alt || ''}).css({width: 70, height: 70, objectFit: 'cover', margin: '8px 8px 0 0'}).appendTo(preview));
        });
        frame.open();
    });
})(jQuery);
