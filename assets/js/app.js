// Fresh Inventory — Main JS

// Sidebar toggle
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// Close sidebar on outside click (mobile)
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.querySelector('.menu-toggle');
    if (sidebar && !sidebar.contains(e.target) && toggle && !toggle.contains(e.target)) {
        sidebar.classList.remove('open');
    }
});

// Global search
let searchTimeout;
function globalSearchHandler(val) {
    clearTimeout(searchTimeout);
    const dropdown = document.getElementById('searchDropdown');
    if (!dropdown) return;
    if (val.length < 2) { dropdown.classList.remove('show'); return; }
    searchTimeout = setTimeout(() => {
        fetch('search.php?q=' + encodeURIComponent(val))
            .then(r => r.json())
            .then(data => {
                if (data.length === 0) {
                    dropdown.innerHTML = '<div class="search-result-item text-muted">No results found</div>';
                } else {
                    dropdown.innerHTML = data.map(p => `
                        <a href="view_product.php?id=${p.id}" class="search-result-item">
                            ${p.image ? `<img src="uploads/${p.image}" style="width:32px;height:32px;object-fit:cover;border-radius:6px;">` : '<div style="width:32px;height:32px;background:#f1f5f9;border-radius:6px;display:grid;place-items:center;"><i class="fas fa-box" style="color:#94a3b8;font-size:0.8rem;"></i></div>'}
                            <div>
                                <div style="font-weight:600">${p.name}</div>
                                <div style="font-size:0.75rem;color:#64748b">${p.category || ''} · ${p.status}</div>
                            </div>
                        </a>
                    `).join('');
                }
                dropdown.classList.add('show');
            });
    }, 300);
}

document.addEventListener('click', function(e) {
    const sb = document.getElementById('searchDropdown');
    if (sb && !sb.closest('.search-box')?.contains(e.target)) {
        sb.classList.remove('show');
    }
});

// Image preview upload
function initImageUpload(inputId, previewId, areaId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    const area = document.getElementById(areaId);
    if (!input || !preview || !area) return;

    input.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                area.querySelector('.upload-placeholder').style.display = 'none';
            };
            reader.readAsDataURL(file);
        }
    });

    ['dragover','dragenter'].forEach(ev => {
        area.addEventListener(ev, function(e) { e.preventDefault(); area.classList.add('dragover'); });
    });
    ['dragleave','dragend','drop'].forEach(ev => {
        area.addEventListener(ev, function(e) {
            e.preventDefault();
            area.classList.remove('dragover');
            if (ev === 'drop' && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                input.dispatchEvent(new Event('change'));
            }
        });
    });
}

// Auto-dismiss flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flash = document.querySelector('.flash');
    if (flash) {
        setTimeout(() => {
            flash.style.transition = 'opacity .5s';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500);
        }, 4000);
    }

    // Scroll to top button
    const scrollBtn = document.querySelector('.scroll-top');
    if (scrollBtn) {
        window.addEventListener('scroll', () => {
            scrollBtn.classList.toggle('show', window.scrollY > 200);
        });
        scrollBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    // Table filter
    const filterBtns = document.querySelectorAll('[data-filter]');
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const filter = this.dataset.filter;
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            document.querySelectorAll('tbody tr').forEach(row => {
                if (filter === 'all' || row.dataset.status === filter) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });

    // Delete confirm
    document.querySelectorAll('.btn-delete-confirm').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });
});

// Donut chart helper (pure SVG/JS, no library needed)
function drawDonut(canvasId, data, colors) {
    const svg = document.getElementById(canvasId);
    if (!svg) return;
    const total = data.reduce((a, b) => a + b, 0);
    if (total === 0) return;
    const cx = 60, cy = 60, r = 50, stroke = 20;
    let offset = -Math.PI / 2;
    let paths = '';
    data.forEach((val, i) => {
        const angle = (val / total) * 2 * Math.PI;
        const x1 = cx + r * Math.cos(offset);
        const y1 = cy + r * Math.sin(offset);
        const x2 = cx + r * Math.cos(offset + angle);
        const y2 = cy + r * Math.sin(offset + angle);
        const largeArc = angle > Math.PI ? 1 : 0;
        paths += `<path d="M ${cx} ${cy} L ${x1} ${y1} A ${r} ${r} 0 ${largeArc} 1 ${x2} ${y2} Z" fill="${colors[i]}" opacity="0.9"/>`;
        offset += angle;
    });
    // Inner circle to create donut
    paths += `<circle cx="${cx}" cy="${cy}" r="${r - stroke}" fill="white"/>`;
    svg.innerHTML = paths;
}
