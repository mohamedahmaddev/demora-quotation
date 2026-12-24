{{-- Design switcher: swaps the sheet in place, no page reload, and remembers the pick. --}}
<script>
(function () {
    var chips = document.getElementById('design-chips');
    var sheet = document.getElementById('quotation-sheet');
    var styleSlot = document.getElementById('design-style');
    if (!chips || !sheet) return;

    var base = @json(route('admin.quotations.print', $quotation));
    var storageKey = 'demora-design-{{ $quotation->id }}';
    var current = @json($design);

    function setActive(key) {
        Array.prototype.forEach.call(chips.querySelectorAll('.qv-chip'), function (chip) {
            chip.classList.toggle('is-active', chip.getAttribute('data-design') === key);
        });
    }

    function apply(key, updateUrl) {
        chips.classList.add('is-loading');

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
                setActive(key);
                current = key;

                try { localStorage.setItem(storageKey, key); } catch (e) {}
                if (updateUrl && window.history && history.replaceState) {
                    history.replaceState(null, '', base + '?design=' + encodeURIComponent(key));
                }
            })
            .catch(function () {
                window.location.href = base + '?design=' + encodeURIComponent(key);
            })
            .then(function () {
                chips.classList.remove('is-loading');
            });
    }

    chips.addEventListener('click', function (event) {
        var chip = event.target.closest('.qv-chip');
        if (!chip || chip.classList.contains('is-active')) return;
        apply(chip.getAttribute('data-design'), true);
    });

    // The design picked last for this quotation wins over the one in the link.
    try {
        var saved = localStorage.getItem(storageKey);
        if (saved && saved !== current && chips.querySelector('.qv-chip[data-design="' + saved + '"]')) {
            apply(saved, true);
        }
    } catch (e) {}
})();
</script>
