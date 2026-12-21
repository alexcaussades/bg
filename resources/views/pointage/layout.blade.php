<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#101113">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('images/pwa-192.png') }}">
<title>@yield('title', 'Pointage - RegBio')</title>
<style>
:root{color-scheme:dark;--bg:#101113;--panel:#191a1d;--line:#303135;--muted:#a3a4aa;--green:#20a45b;--red:#e43b4d;--white:#f7f7f8}
*{box-sizing:border-box}html{background:var(--bg)}body{margin:0;background:var(--bg);color:var(--white);font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}button,input,textarea{font:inherit}.pt-shell{width:min(100%,560px);min-height:100dvh;margin:0 auto;padding:env(safe-area-inset-top) 16px calc(104px + env(safe-area-inset-bottom))}
.pt-top{height:58px;display:flex;align-items:center;justify-content:space-between}.pt-brand{font-size:14px;font-weight:800;letter-spacing:.14em;color:#dfe0e3}.pt-back{font-size:25px;color:#ddd}
.pt-date{display:flex;align-items:center;justify-content:space-between;margin:16px 0 24px;color:#c5c6cb;font-size:17px;font-weight:650}.pt-date a{font-size:30px;padding:0 10px}
.pt-total{text-align:center;padding:10px 0 30px}.pt-total-num{font-size:76px;line-height:1;font-weight:760;letter-spacing:-4px}.pt-total-label{color:var(--muted);font-size:13px;margin-top:10px}
.pt-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.pt-time{border-radius:25px;padding:21px 20px 18px;min-height:190px;border:1px solid}.pt-time.start{background:#15271d;border-color:#28583b;color:var(--green)}.pt-time.end{background:#2a191c;border-color:#603138;color:var(--red)}
.pt-time-title{font-size:18px;font-weight:700}.pt-time-value{display:block;width:100%;margin:17px 0 14px;padding:0;border:0;background:transparent;color:inherit;font-size:clamp(29px,8vw,40px);font-weight:760;letter-spacing:-1px;outline:none}
.pt-time-value::-webkit-calendar-picker-indicator{opacity:.55;filter:invert(1)}.pt-modify{border:0;background:transparent;color:inherit;font-weight:700;padding:0;cursor:pointer}
.pt-card{margin-top:15px;background:var(--panel);border:1px solid var(--line);border-radius:21px;padding:17px}.pt-row{display:flex;align-items:center;justify-content:space-between;gap:12px}.pt-small{font-size:13px;color:var(--muted)}.pt-chip{display:inline-flex;align-items:center;gap:8px;color:#c5c6cb;font-size:13px}
.pt-icon{width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:#242529;font-size:22px;flex:none}
.pt-action{width:100%;border:0;border-radius:13px;padding:13px 15px;background:#1d8c50;color:white;font-weight:750;margin-top:14px;cursor:pointer}.pt-action.red{background:#b92f40}.pt-action:disabled{opacity:.35}
.pt-note{width:100%;min-height:75px;border:1px solid var(--line);border-radius:13px;background:#111214;color:white;padding:12px;resize:vertical}
.pt-input{border:1px solid var(--line);border-radius:12px;background:#111214;color:white;padding:12px;width:100%}
.pt-pills{display:flex;gap:8px;flex-wrap:wrap}.pt-pill{border:1px solid #44464b;background:#222429;color:#eee;border-radius:12px;padding:10px 13px;cursor:pointer}
.pt-success{margin:12px 0;padding:12px;border-radius:12px;background:#153321;color:#8ce0ac}.pt-error{margin:12px 0;padding:12px;border-radius:12px;background:#3a1c22;color:#ff9da7}
.pt-nav{position:fixed;z-index:10;bottom:0;left:50%;transform:translateX(-50%);width:min(100%,560px);padding:12px 8px calc(12px + env(safe-area-inset-bottom));display:grid;grid-template-columns:repeat(4,1fr);background:rgba(17,18,20,.97);border-top:1px solid #303135;backdrop-filter:blur(16px)}
.pt-nav a{display:flex;flex-direction:column;align-items:center;gap:5px;color:#777980;font-size:12px}.pt-nav a.active{color:#f4f4f5;font-weight:700}.pt-nav .ico{font-size:24px;line-height:1.1}
.pt-section-title{font-size:20px;font-weight:750;margin:12px 0 4px}.pt-stat{font-size:34px;font-weight:760;letter-spacing:-1px}.pt-green{color:var(--green)}.pt-red{color:var(--red)}
.pt-calendar{display:grid;grid-template-columns:repeat(7,1fr);gap:5px;margin-top:15px}.pt-dayhead{text-align:center;color:#8e9097;font-size:11px;padding:8px 0}.pt-day{min-height:57px;border-radius:11px;background:#1b1c20;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;font-size:13px}.pt-day.out{opacity:.28}.pt-dot{width:5px;height:5px;border-radius:50%;background:var(--green)}.pt-day.today{outline:1px solid #777}.pt-list-item{padding:14px 0;border-bottom:1px solid #303135}.pt-list-item:last-child{border:0}
@media(min-width:700px){.pt-shell{padding-top:20px}.pt-nav{bottom:18px;border:1px solid #303135;border-radius:20px}.pt-time{min-height:205px}}
</style>
</head>
<body>
<main class="pt-shell">
<header class="pt-top"><a class="pt-back" href="{{ route('home') }}" aria-label="Retour">‹</a><div class="pt-brand">REGBIO</div><div style="display:flex;gap:7px;align-items:center"><button id="push-enable" type="button" class="pt-pill" style="padding:7px 9px;font-size:11px">Activer rappel</button><button id="pwa-install" type="button" class="pt-pill" style="display:none;padding:7px 10px;font-size:12px">Installer</button></div></header>
<div id="push-status" class="pt-small" role="status" aria-live="polite" style="margin:-5px 0 12px;text-align:right"></div>
@if(session('success'))<div class="pt-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="pt-error">{{ $errors->first() }}</div>@endif
@yield('content')
</main>
<nav class="pt-nav">
<a href="{{ route('pointage.index') }}" class="@yield('nav_today')"><span class="ico">◷</span><span>Aujourd'hui</span></a>
<a href="{{ route('pointage.history') }}" class="@yield('nav_history')"><span class="ico">▦</span><span>Historique</span></a>
<a href="{{ route('pointage.summary') }}" class="@yield('nav_summary')"><span class="ico">▥</span><span>Résumé</span></a>
<a href="{{ route('pointage.index') }}#reglages" class="@yield('nav_settings')"><span class="ico">⚙</span><span>Réglages</span></a>
</nav>
<script>
let pointageServiceWorker = null;
if ('serviceWorker' in navigator) {
  window.addEventListener('load', async () => {
    try { pointageServiceWorker = await navigator.serviceWorker.register('{{ asset('service-worker.js') }}'); }
    catch (error) { console.error('Service worker RegBio:', error); }
  });
}

const pushButton = document.getElementById('push-enable');
const pushStatus = document.getElementById('push-status');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
const pushKeyUrl = @json(route('pointage.push.key'));
const pushSubscribeUrl = @json(route('pointage.push.subscribe'));
const pushUnsubscribeUrl = @json(route('pointage.push.unsubscribe'));

function urlBase64ToUint8Array(base64String) {
  const padding = '='.repeat((4 - base64String.length % 4) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const raw = atob(base64);
  return Uint8Array.from([...raw].map(char => char.charCodeAt(0)));
}

async function refreshPushState() {
  if (!pushButton) return;
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
    pushButton.disabled = true;
    pushButton.textContent = 'Push indisponible';
    pushStatus.textContent = 'Ce navigateur ne prend pas en charge les notifications push.';
    return;
  }
  try {
    const registration = await navigator.serviceWorker.ready;
    const subscription = await registration.pushManager.getSubscription();
    pushButton.textContent = subscription ? 'Désactiver' : 'Activer rappel';
    pushStatus.textContent = subscription ? 'Rappel activé sur cet appareil.' : 'Rappel à 16 h : non activé.';
  } catch (error) {
    pushStatus.textContent = 'Impossible de vérifier les notifications.';
  }
}

if (pushButton) pushButton.addEventListener('click', async () => {
  pushButton.disabled = true;
  try {
    const registration = await navigator.serviceWorker.ready;
    let subscription = await registration.pushManager.getSubscription();

    if (subscription) {
      await fetch(pushUnsubscribeUrl, {
        method: 'DELETE',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json'},
        body: JSON.stringify({endpoint: subscription.endpoint})
      });
      await subscription.unsubscribe();
      pushStatus.textContent = 'Rappel désactivé sur cet appareil.';
      pushButton.textContent = 'Activer rappel';
      return;
    }

    if (Notification.permission === 'denied') {
      pushStatus.textContent = 'Notifications bloquées : autorise-les dans les paramètres du navigateur.';
      return;
    }
    const permission = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
    if (permission !== 'granted') {
      pushStatus.textContent = 'Autorisation des notifications refusée.';
      return;
    }

    const keyResponse = await fetch(pushKeyUrl, {headers: {'Accept': 'application/json'}});
    const keyData = await keyResponse.json();
    if (!keyResponse.ok || !keyData.enabled || !keyData.publicKey) throw new Error('Clés VAPID non configurées sur le serveur.');

    subscription = await registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(keyData.publicKey)
    });
    const response = await fetch(pushSubscribeUrl, {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json'},
      body: JSON.stringify(subscription.toJSON())
    });
    if (!response.ok) throw new Error('Impossible d’enregistrer cet appareil sur RegBio.');
    pushStatus.textContent = 'Rappel activé : notification les jours ouvrés à 16 h.';
    pushButton.textContent = 'Désactiver';
  } catch (error) {
    pushStatus.textContent = error.message || 'Erreur lors de l’activation des notifications.';
  } finally {
    pushButton.disabled = false;
  }
});
refreshPushState();

let deferredInstallPrompt = null;
const installButton = document.getElementById('pwa-install');
window.addEventListener('beforeinstallprompt', event => {
  event.preventDefault(); deferredInstallPrompt = event;
  if (installButton) installButton.style.display = 'inline-flex';
});
if (installButton) installButton.addEventListener('click', async () => {
  if (!deferredInstallPrompt) return;
  deferredInstallPrompt.prompt();
  await deferredInstallPrompt.userChoice;
  deferredInstallPrompt = null; installButton.style.display = 'none';
});
</script>
</body>
</html>
