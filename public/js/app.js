(function () {
    // ── Stepped AI Loading Progress Overlay ──
    document.querySelectorAll('[data-ai-wait]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var overlay = document.getElementById('ai-overlay');
            var title = document.getElementById('ai-overlay-title');
            if (title && form.getAttribute('data-ai-wait')) {
                title.textContent = form.getAttribute('data-ai-wait');
            }
            if (overlay) {
                overlay.classList.add('show');
                var steps = Array.from(overlay.querySelectorAll('[data-ai-step]'));
                if (steps.length > 0) {
                    var idx = 0;
                    steps.forEach(function (el, i) {
                        el.classList.remove('active', 'done');
                        if (i === 0) el.classList.add('active');
                    });
                    setInterval(function () {
                        if (idx < steps.length - 1) {
                            steps[idx].classList.remove('active');
                            steps[idx].classList.add('done');
                            idx++;
                            steps[idx].classList.add('active');
                        }
                    }, 2600);
                }
            }
        });
    });

    // ── Upload Zone Interactive Selection Preview & Drag Feedback ──
    document.querySelectorAll('.upload-zone').forEach(function (zone) {
        var input = zone.querySelector('input[type="file"]');
        var label = zone.querySelector('.upload-zone-label');
        var desc = zone.querySelector('.upload-zone-desc');
        if (!input) return;

        var defaultLabel = label ? label.textContent : '';
        var defaultDesc = desc ? desc.textContent : '';

        input.addEventListener('change', function () {
            if (input.files && input.files.length > 0) {
                zone.classList.add('has-files');
                var names = Array.from(input.files).map(function (f) { return f.name; });
                if (label) {
                    label.textContent = input.files.length === 1
                        ? '✓ ' + names[0]
                        : '✓ ' + input.files.length + ' files selected';
                }
                if (desc) {
                    desc.textContent = input.files.length > 1 ? names.slice(0, 3).join(', ') : 'Ready to upload';
                }
            } else {
                zone.classList.remove('has-files');
                if (label) label.textContent = defaultLabel;
                if (desc) desc.textContent = defaultDesc;
            }
        });

        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function () { zone.classList.add('drag-over'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function () { zone.classList.remove('drag-over'); });
        });
    });
})();

function toggleSidebar() {
    var sidebar = document.querySelector('.app-sidebar');
    var backdrop = document.getElementById('sidebar-backdrop');
    if (sidebar) sidebar.classList.toggle('open');
    if (backdrop) backdrop.classList.toggle('open');
}

function closeSidebar() {
    var sidebar = document.querySelector('.app-sidebar');
    var backdrop = document.getElementById('sidebar-backdrop');
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('open');
}
