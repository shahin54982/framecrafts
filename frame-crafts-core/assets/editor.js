(function () {
    'use strict';
    function boot() {
        let scheduled = false;
        let panel = document.getElementById('elementor-panel');
        const observer = new MutationObserver(() => {
            if (scheduled) return;
            scheduled = true;
            requestAnimationFrame(() => { scheduled = false; placeCategory(); });
        });
        function placeCategory() {
            if (!panel) {
                panel = document.getElementById('elementor-panel');
                if (panel) { observer.disconnect(); observer.observe(panel, {childList: true, subtree: true}); }
            }
            const category = document.getElementById('elementor-panel-category-frame-crafts');
            if (category?.parentElement && category.parentElement.firstElementChild !== category) category.parentElement.prepend(category);
        }
        observer.observe(panel || document.body, {childList: true, subtree: true});
        placeCategory();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
