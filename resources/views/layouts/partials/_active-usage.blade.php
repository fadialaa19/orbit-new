@if(auth('web')->user()?->role === 'student')
<script>
(() => {
    let lastInteraction = Date.now();
    let wasActive = false;
    ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach(event => window.addEventListener(event, () => { lastInteraction = Date.now(); }, {passive: true}));
    function heartbeat() {
        const active = document.visibilityState === 'visible' && Date.now() - lastInteraction <= 90000;
        if (!active && !wasActive) return;
        wasActive = active;
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!token) return;
        fetch(@json(route('dashboard.xp-heartbeat')), {method: 'POST', keepalive: true, headers: {'X-CSRF-TOKEN': token, 'Content-Type': 'application/json'}, body: JSON.stringify({active})}).catch(() => {});
    }
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') lastInteraction = Date.now(); heartbeat(); });
    window.addEventListener('pagehide', () => { const token = document.querySelector('meta[name="csrf-token"]')?.content; if (token) fetch(@json(route('dashboard.xp-heartbeat')), {method:'POST',keepalive:true,headers:{'X-CSRF-TOKEN':token,'Content-Type':'application/json'},body:'{"active":false}'}).catch(() => {}); });
    heartbeat(); setInterval(heartbeat, 30000);
})();
</script>
@endif
