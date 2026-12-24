{{-- Design switcher: swaps the sheet in place, no page reload, and remembers the pick. --}}
<script>
(function () {
    var select = document.getElementById('design-select');
    var row = document.querySelector('.qv-designs');
    var sheet = document.getElementById('quotation-sheet');
    var styleSlot = document.getElementById('design-style');
    if (!select || !sheet) return;

    var base = @json(route('admin.quotations.print', $quotation));
    var storageKey = 'demora-design-{{ $quotation->id }}';
    var current = @json($design);

    // PDF / Word / PowerPoint must export the design on screen, not the site default.
    var exportLinks = [].slice.call(document.querySelectorAll('a[data-export]')).map(function (a) {
        return { el: a, base: a.getAttribute('href').split('?')[0] };
    });

    function syncExports(key) {
        exportLinks.forEach(function (link) {
            link.el.setAttribute('href', link.base + '?design=' + encodeURIComponent(key));
        });
    }

    function apply(key, updateUrl) {
        if (row) row.classList.add('is-loading');

        fetch(base + '?design=' + encodeURIComponent(key), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (response) {
                if (!response.ok) throw new Error('http ' + response.status);
                return response.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var nextSheet = doc.getElementById('quotation-sheet');
                var nextStyle = doc.getElementById('design-style');
                if (!nextSheet) throw new Error('no sheet');

                sheet.innerHTML = nextSheet.innerHTML;
                if (nextStyle && styleSlot) styleSlot.innerHTML = nextStyle.innerHTML;
                select.value = key;
                current = key;
                syncExports(key);

                try { localStorage.setItem(storageKey, key); } catch (e) {}
                if (updateUrl && window.history && history.replaceState) {
                    history.replaceState(null, '', base + '?design=' + encodeURIComponent(key));
                }
            })
            .catch(function () {
                window.location.href = base + '?design=' + encodeURIComponent(key);
            })
            .then(function () {
                if (row) row.classList.remove('is-loading');
            });
    }

    syncExports(current);

    select.addEventListener('change', function () {
        if (select.value !== current) apply(select.value, true);
    });

    // The design picked last for this quotation wins over the one in the link.
    try {
        var saved = localStorage.getItem(storageKey);
        if (saved && saved !== current && select.querySelector('option[value="' + saved + '"]')) {
            select.value = saved;
            apply(saved, true);
        }
    } catch (e) {}
})();
</script>
