@auth
<div id="attendance-reminder-alerts" style="position:fixed;right:18px;bottom:20px;z-index:10050;max-width:360px" aria-live="polite"></div>
<script>
(() => {
    let busy = false;
    const shown = new Set();
    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(@json(route('attendance-reminders.inbox')), {headers: {'Accept':'application/json'}, credentials:'same-origin'});
            if (!response.ok) return;
            const payload = await response.json();
            for (const n of (payload.notifications?.data || []).slice().reverse()) {
                if (n.read_at || shown.has(n.id)) continue;
                shown.add(n.id);
                const card = document.createElement('div'); card.className = 'alert alert-info shadow';
                const title = document.createElement('strong'); title.textContent = n.title;
                const body = document.createElement('p'); body.textContent = n.body;
                const link = document.createElement('a'); link.href = @json(route('attendance-reminders.inbox')); link.textContent = 'View notifications';
                const close = document.createElement('button'); close.className = 'close'; close.textContent = '×'; close.setAttribute('aria-label','Dismiss'); close.onclick = () => card.remove();
                card.append(close, title, body, link); document.getElementById('attendance-reminder-alerts').append(card);
                if (document.getElementById('attendance-reminder-alerts').children.length > 3) document.getElementById('attendance-reminder-alerts').firstChild.remove();
            }
        } catch (_) {} finally { busy = false; }
    }
    refresh(); setInterval(refresh, 15000);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('attendance-reminder-received', refresh);
})();
</script>
@endauth
