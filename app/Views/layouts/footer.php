            </div>
        </section>
        <footer class="gt-footer">
            <span>&copy; <?= date('Y') ?> GraphTick Management System.</span>
            <span>Developer: Malick Umair Rehan</span>
            <span>Company: <a href="https://wa.me/923122384584" target="_blank" rel="noopener">Seakumb Digital</a></span>
            <span><a href="mailto:seakumbdigital@gmail.com">seakumbdigital@gmail.com</a></span>
            <span><a href="https://wa.me/923122384584" target="_blank" rel="noopener">WhatsApp: +92 312 2384584</a></span>
        </footer>
    </main>
</div>

<div class="gt-toast-container"></div>

<div id="seakumbConnectivity" style="position:fixed;right:12px;bottom:12px;z-index:1080;display:none;padding:6px 10px;border-radius:999px;background:#fff3cd;color:#856404;font-size:.78rem;box-shadow:0 2px 8px rgba(0,0,0,.12)" aria-live="polite"></div>

<script src="assets/vendor/jquery.min.js"></script>
<script src="assets/vendor/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/adminlte.min.js"></script>
<script src="assets/vendor/sweetalert2.all.min.js"></script>
<script src="assets/js/graphtick.js"></script>
<script>
document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {e.preventDefault(); Swal.fire({title: 'Are you sure?', text: f.dataset.confirm || 'This action cannot be undone.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Continue'}).then(r => {if (r.isConfirmed) f.submit()})}));
document.querySelectorAll('[data-gt-share]').forEach(b => b.addEventListener('click', () => { if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(location.href).then(() => Graphtick.toast('Link copied to clipboard', 'success')).catch(() => Graphtick.toast('Could not copy link', 'error')); } else { Graphtick.toast(location.href, 'info'); } }));
(function(){const badge=document.getElementById('seakumbConnectivity');function update(){if(!badge)return;badge.textContent=navigator.onLine?'Online':'Offline: server data unavailable';badge.style.display=navigator.onLine?'none':'block'}window.addEventListener('online',update);window.addEventListener('offline',update);update();if('serviceWorker' in navigator)navigator.serviceWorker.register('./sw.js',{scope:'./'}).catch(()=>{});})();
(function(){if(!('Notification' in window)||Notification.permission!=='granted')return;var csrf=document.querySelector('meta[name="csrf-token"]');fetch('index.php?route=notifications/pending',{credentials:'same-origin',headers:{Accept:'application/json'}}).then(function(r){return r.json()}).then(function(d){(d.items||[]).forEach(function(n){var notice=new Notification(n.title,{body:n.message,tag:'gt-'+n.id});notice.onclick=function(){location.href='index.php?route='+(n.url||'notifications').split('?')[0]};fetch('index.php?route=notifications/browser-ack',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf?csrf.content:''},body:JSON.stringify({id:n.id})});});}).catch(function(){});})();
</script>
<?php if (!empty($pageScript)) echo $pageScript; ?>
</body>
</html>
