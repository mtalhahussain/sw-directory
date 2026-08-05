(function () {
    function setIcon(inputEl, previewEl, name) {
        inputEl.value = name;
        previewEl.innerHTML = '<i class="bi ' + name + ' fs-5"></i>';
    }

    function buildGrid(gridEl, inputEl, previewEl, modalEl) {
        var frag = document.createDocumentFragment();
        (window.BOOTSTRAP_ICON_NAMES || []).forEach(function (name) {
            var col = document.createElement('div');
            col.className = 'col-3 col-md-2';
            col.setAttribute('data-icon-name', name);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-light border w-100 py-2 d-flex flex-column align-items-center gap-1';
            btn.title = name;
            btn.innerHTML = '<i class="bi ' + name + ' fs-4"></i><span class="small text-truncate w-100">' + name + '</span>';
            btn.addEventListener('click', function () {
                setIcon(inputEl, previewEl, name);
                var bsModal = bootstrap.Modal.getInstance(modalEl);
                if (bsModal) bsModal.hide();
            });

            col.appendChild(btn);
            frag.appendChild(col);
        });
        gridEl.appendChild(frag);
    }

    document.querySelectorAll('[data-icon-picker]').forEach(function (root) {
        var id = root.getAttribute('data-icon-picker');
        var modalEl = document.getElementById(id + '-modal');
        var gridEl = document.getElementById(id + '-grid');
        var searchEl = document.getElementById(id + '-search');
        var inputEl = document.getElementById(id + '-input');
        var previewEl = document.getElementById(id + '-preview');
        var built = false;

        inputEl.addEventListener('input', function () {
            previewEl.innerHTML = '<i class="bi ' + inputEl.value + ' fs-5"></i>';
        });

        modalEl.addEventListener('show.bs.modal', function () {
            if (!built) {
                buildGrid(gridEl, inputEl, previewEl, modalEl);
                built = true;
            }
        });

        searchEl.addEventListener('input', function () {
            var q = searchEl.value.trim().toLowerCase();
            gridEl.querySelectorAll('[data-icon-name]').forEach(function (col) {
                var match = !q || col.getAttribute('data-icon-name').indexOf(q) !== -1;
                col.classList.toggle('d-none', !match);
            });
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            searchEl.value = '';
            gridEl.querySelectorAll('[data-icon-name]').forEach(function (col) {
                col.classList.remove('d-none');
            });
        });
    });
})();
