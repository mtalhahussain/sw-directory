@if($company->images->where('type', 'gallery')->count())
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-images me-2 text-primary"></i>{{ __('companies.section_gallery') }}
    </div>
    <div class="card-body">
        <div class="row g-2">
            @foreach($company->images->where('type', 'gallery') as $img)
            <div class="col-6 col-md-4">
                <a href="{{ $img->url }}" class="d-block gallery-thumb" data-glb-index="{{ $loop->index }}"
                   data-glb-full="{{ $img->url }}" data-glb-caption="{{ $img->caption ?? '' }}">
                    <span class="glb-thumb-wrap">
                        <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? $img->caption }}"
                             class="w-100" style="height:140px; object-fit:cover; cursor:pointer;" loading="lazy">
                        <span class="glb-hover"><i class="bi bi-eye"></i></span>
                    </span>
                </a>
                @if($img->caption)
                <p class="small text-muted mt-1 mb-0">{{ $img->caption }}</p>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Fullscreen lightbox (Google-style: next/prev + zoom/pan + swipe + keyboard) --}}
<div class="glb-overlay" id="galleryLightbox" aria-hidden="true">
    <button type="button" class="glb-btn glb-close" aria-label="Close">&times;</button>
    <button type="button" class="glb-btn glb-nav glb-prev" aria-label="Previous">&lsaquo;</button>
    <button type="button" class="glb-btn glb-nav glb-next" aria-label="Next">&rsaquo;</button>

    <div class="glb-stage" id="glbStage">
        <img src="" alt="" class="glb-img" id="glbImg">
    </div>

    <div class="glb-bar">
        <span class="glb-counter" id="glbCounter"></span>
        <span class="glb-cap" id="glbCaption"></span>
    </div>

    <div class="glb-zoom">
        <button type="button" class="glb-btn glb-zoombtn" data-zoom="out" aria-label="Zoom out">&minus;</button>
        <button type="button" class="glb-btn glb-zoombtn" data-zoom="reset" aria-label="Reset zoom">&#9974;</button>
        <button type="button" class="glb-btn glb-zoombtn" data-zoom="in" aria-label="Zoom in">&#43;</button>
    </div>
</div>

<style>
.glb-overlay{position:fixed;inset:0;background:rgba(0,0,0,.94);z-index:1080;display:none;flex-direction:column;align-items:center;justify-content:center;}
.glb-overlay.open{display:flex;}
.glb-stage{flex:1;width:100%;display:flex;align-items:center;justify-content:center;overflow:hidden;cursor:zoom-in;}
.glb-stage.zoomed{cursor:grab;}
.glb-stage.panning{cursor:grabbing;}
.glb-img{max-width:92vw;max-height:82vh;object-fit:contain;transition:transform .12s ease-out;will-change:transform;user-select:none;-webkit-user-drag:none;}
.glb-thumb-wrap{position:relative;display:block;overflow:hidden;border-radius:.375rem;}
.glb-hover{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.45);color:#fff;font-size:1.7rem;opacity:0;transition:opacity .15s ease;}
.gallery-thumb:hover .glb-hover{opacity:1;}
.glb-btn{background:rgba(255,255,255,.12);border:none;color:#fff;cursor:pointer;border-radius:50%;display:flex;align-items:center;justify-content:center;transition:background .15s;}
.glb-btn:hover{background:rgba(255,255,255,.28);}
.glb-close{position:absolute;top:16px;right:18px;width:44px;height:44px;font-size:1.7rem;line-height:1;}
.glb-nav{position:absolute;top:50%;transform:translateY(-50%);width:52px;height:52px;font-size:2.4rem;line-height:1;}
.glb-prev{left:14px;}
.glb-next{right:14px;}
.glb-bar{position:absolute;bottom:18px;left:0;right:0;display:flex;flex-direction:column;align-items:center;gap:4px;padding:0 70px;pointer-events:none;}
.glb-counter{color:#fff;font-size:.85rem;background:rgba(0,0,0,.5);padding:2px 10px;border-radius:20px;}
.glb-cap{color:#e9ecef;font-size:.9rem;text-align:center;text-shadow:0 1px 3px rgba(0,0,0,.8);max-width:80vw;}
.glb-zoom{position:absolute;bottom:18px;right:18px;display:flex;flex-direction:column;gap:8px;}
.glb-zoombtn{width:42px;height:42px;font-size:1.3rem;}
@media (max-width:575px){.glb-nav{width:42px;height:42px;font-size:2rem;}.glb-zoombottom{bottom:64px;}}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var overlay = document.getElementById('galleryLightbox');
    if (!overlay) return;
    var img = document.getElementById('glbImg');
    var stage = document.getElementById('glbStage');
    var counter = document.getElementById('glbCounter');
    var caption = document.getElementById('glbCaption');

    var thumbs = Array.prototype.slice.call(document.querySelectorAll('[data-glb-index]'));
    var items = thumbs.map(function (t) {
        return { full: t.dataset.glbFull, caption: t.dataset.glbCaption || '' };
    });
    var idx = 0, scale = 1, tx = 0, ty = 0, panning = false, sx = 0, sy = 0, stx = 0, sty = 0;

    function apply() {
        img.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')';
        stage.classList.toggle('zoomed', scale > 1);
    }
    function show(i) {
        idx = (i + items.length) % items.length;
        var it = items[idx];
        img.src = it.full; img.alt = it.caption;
        caption.textContent = it.caption;
        counter.textContent = (idx + 1) + ' / ' + items.length;
        scale = 1; tx = 0; ty = 0; apply();
    }
    function open(i) { overlay.classList.add('open'); document.body.style.overflow = 'hidden'; show(i); }
    function close() { overlay.classList.remove('open'); document.body.style.overflow = ''; }
    function nav(d) { show(idx + d); }

    thumbs.forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault();
            open(parseInt(t.dataset.glbIndex, 10));
        });
    });

    overlay.querySelector('.glb-close').addEventListener('click', close);
    overlay.querySelector('.glb-prev').addEventListener('click', function (e) { e.stopPropagation(); nav(-1); });
    overlay.querySelector('.glb-next').addEventListener('click', function (e) { e.stopPropagation(); nav(1); });
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay || e.target === stage) close();
    });

    overlay.querySelectorAll('[data-zoom]').forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.stopPropagation();
            var z = b.dataset.zoom;
            if (z === 'in') scale = Math.min(scale + 0.5, 5);
            else if (z === 'out') scale = Math.max(scale - 0.5, 1);
            else scale = 1;
            if (scale === 1) { tx = 0; ty = 0; }
            apply();
        });
    });

    stage.addEventListener('wheel', function (e) {
        e.preventDefault();
        scale = Math.max(1, Math.min(5, scale + (e.deltaY < 0 ? 0.3 : -0.3)));
        if (scale === 1) { tx = 0; ty = 0; }
        apply();
    }, { passive: false });

    img.addEventListener('click', function (e) {
        e.stopPropagation();
        if (scale > 1) { scale = 1; tx = 0; ty = 0; }
        else { scale = 2.5; }
        apply();
    });

    stage.addEventListener('mousedown', function (e) {
        if (scale <= 1) return;
        panning = true; sx = e.clientX; sy = e.clientY; stx = tx; sty = ty;
        stage.classList.add('panning');
    });
    window.addEventListener('mousemove', function (e) {
        if (!panning) return;
        tx = stx + (e.clientX - sx); ty = sty + (e.clientY - sy); apply();
    });
    window.addEventListener('mouseup', function () { panning = false; stage.classList.remove('panning'); });

    function dist(t) {
        return Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
    }
    var tsx = 0, tsy = 0, pinch = 0, base = 1, swiped = false;
    stage.addEventListener('touchstart', function (e) {
        if (e.touches.length === 1) { tsx = e.touches[0].clientX; tsy = e.touches[0].clientY; swiped = false; }
        else if (e.touches.length === 2) { pinch = dist(e.touches); base = scale; }
    }, { passive: true });
    stage.addEventListener('touchmove', function (e) {
        if (e.touches.length === 1 && scale <= 1) {
            var dx = e.touches[0].clientX - tsx;
            if (Math.abs(dx) > 50 && !swiped) { nav(dx < 0 ? 1 : -1); swiped = true; }
        } else if (e.touches.length === 2) {
            e.preventDefault();
            scale = Math.max(1, Math.min(5, base * (dist(e.touches) / pinch)));
            if (scale === 1) { tx = 0; ty = 0; }
            apply();
        }
    }, { passive: false });

    document.addEventListener('keydown', function (e) {
        if (!overlay.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowLeft') nav(-1);
        else if (e.key === 'ArrowRight') nav(1);
        else if (e.key === '+' || e.key === '=') { scale = Math.min(5, scale + 0.5); apply(); }
        else if (e.key === '-') { scale = Math.max(1, scale - 0.5); if (scale === 1) { tx = 0; ty = 0; } apply(); }
    });
});
</script>
@endif
