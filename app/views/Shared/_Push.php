<?php
/**
 * পুশ নোটিফিকেশন — সব পেজে (ছোট স্ক্রিপ্ট)।
 *  লগইন থাকলে: অনুমতি আগেই দেওয়া থাকলে চুপচাপ ডিভাইসটা সার্ভারে মিলিয়ে রাখে
 *  লগআউট থাকলে: এই ডিভাইস কারো নামে থাকলে সরিয়ে দেয় (অন্যের মেসেজ যেন না আসে)
 *  window.mmPush: state() / enable() / disable() / test() — চ্যাট পেজের বাটন এগুলো ব্যবহার করে
 */
$__pushIn = current_user_id() !== null;
?>
<script>
(function () {
    var LOGGED = <?= $__pushIn ? 'true' : 'false' ?>;
    var ok = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext;
    var isIOS = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
    function tok() { var i = document.querySelector('input[name="__RequestVerificationToken"]'); return i ? i.value : ''; }
    function post(url, data) {
        var fd = new FormData(); Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); }); fd.append('__RequestVerificationToken', tok());
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).catch(function () { return { success: false, message: 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।' }; });
    }
    function b64(s) { s = (s + '===='.slice(s.length % 4)).replace(/-/g, '+').replace(/_/g, '/'); var r = atob(s), a = new Uint8Array(r.length); for (var i = 0; i < r.length; i++) a[i] = r.charCodeAt(i); return a; }
    function subData(sub) { var j = sub.toJSON(); return { endpoint: j.endpoint, p256dh: (j.keys || {}).p256dh || '', auth: (j.keys || {}).auth || '' }; }
    var regP = null, busy = null;
    function ls(k, v) { try { if (v === undefined) return localStorage.getItem(k); if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) { return null; } }
    var MUTE = 'mm_pn_muted', ASKED = 'mm_pn_asked';
    function reg() { if (!regP) regP = navigator.serviceWorker.register('/Push/Sw', { scope: '/' }).then(function () { return navigator.serviceWorker.ready; }); return regP; }
    async function current() { if (!ok) return null; var r = await navigator.serviceWorker.getRegistration('/'); return r ? r.pushManager.getSubscription() : null; }

    var api = {
        supported: ok,
        needsHomeScreen: !ok && isIOS && !standalone,   // iPhone: আগে Home Screen এ যোগ করতে হয়
        /** 'on' | 'off' | 'muted' | 'denied' | 'unsupported' | 'ios' */
        state: async function () {
            if (!ok) return api.needsHomeScreen ? 'ios' : 'unsupported';
            if (Notification.permission === 'denied') return 'denied';
            if (ls(MUTE)) return 'muted';
            if (Notification.permission !== 'granted') return 'off';
            var s = await current(); if (!s) return 'off';
            var r = await post('/Push/Status', subData(s));
            return r.on ? 'on' : 'off';
        },
        enable: function () { if (!busy) busy = api._enable().finally(function () { busy = null; }); return busy; },
        _enable: async function () {
            ls(MUTE, null);
            if (!ok) return { success: false, message: api.needsHomeScreen ? 'iPhone এ আগে Safari এর Share বাটন → "Add to Home Screen" চাপুন, তারপর Home Screen থেকে সাইটটা খুলে চালু করুন।' : 'এই ব্রাউজারে নোটিফিকেশন হয় না — Chrome দিয়ে খুলুন।' };
            var p = await Notification.requestPermission();
            if (p !== 'granted') return { success: false, denied: p === 'denied', message: p === 'denied' ? 'নোটিফিকেশন Block করা আছে — ব্রাউজারের ঠিকানার পাশের 🔒 চিহ্ন → Notifications → Allow করুন।' : 'অনুমতি দেওয়া হয়নি।' };
            try {
                var k = await (await fetch('/Push/Key', { credentials: 'same-origin' })).json();
                if (!k.key) return { success: false, message: 'সার্ভারে সমস্যা — পরে চেষ্টা করুন।' };
                var r = await reg();
                var s = await r.pushManager.getSubscription();
                if (!s) s = await r.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(k.key) });
                return post('/Push/Subscribe', subData(s));
            } catch (e) { return { success: false, message: 'চালু করা যায়নি — আবার চেষ্টা করুন। (' + (e && e.message || e) + ')' }; }
        },
        /** মিউট — এই ডিভাইসে আর নোটিফিকেশন আসবে না, যতক্ষণ না আবার চালু করেন */
        disable: async function () {
            ls(MUTE, '1');
            var s = await current(); if (!s) return { success: true, message: 'নোটিফিকেশন মিউট করা হয়েছে।' };
            var r = await post('/Push/Unsubscribe', subData(s));
            try { await s.unsubscribe(); } catch (e) { }
            return r;
        },
        test: function () { return post('/Push/Test', {}); }
    };
    window.mmPush = api;

    // শুরু থেকেই চালু: লগইন করা ইউজার মিউট না করলে — অনুমতি আগে দেওয়া থাকলে চুপচাপ চালু,
    // না থাকলে প্রথমবার সাইটে কোথাও চাপলে ফোন অনুমতি চায় (ব্রাউজারের নিয়মে একবার Allow লাগেই)
    if (ok && LOGGED && !ls(MUTE)) {
        if (Notification.permission === 'default' && Date.now() > +(ls(ASKED) || 0)) {
            var ask = function () {
                document.removeEventListener('pointerup', ask, true); document.removeEventListener('keyup', ask, true);
                ls(ASKED, String(Date.now() + 3 * 86400000));   // "না" বা বন্ধ করে দিলে ৩ দিন পর আবার
                api.enable().then(function () { document.dispatchEvent(new Event('mm-push-change')); });
            };
            document.addEventListener('pointerup', ask, true); document.addEventListener('keyup', ask, true);
        } else if (Notification.permission === 'granted') {
            window.addEventListener('load', function () { setTimeout(async function () { if (!(await current())) { await api.enable(); document.dispatchEvent(new Event('mm-push-change')); } }, 1200); });
        }
    }

    // পেজ খুললে: চালু থাকলে সার্ভারের সাথে মিলিয়ে রাখা / লগআউট হলে সরিয়ে দেওয়া
    if (ok) window.addEventListener('load', function () {
        setTimeout(async function () {
            try {
                var s = await current(); if (!s) return;
                if (!LOGGED) { await post('/Push/Forget', subData(s)); try { await s.unsubscribe(); } catch (e) { } return; }
                if (Notification.permission === 'granted') { reg(); var st = await post('/Push/Status', subData(s)); if (!st.on) post('/Push/Subscribe', subData(s)); }
            } catch (e) { }
        }, 1500);
    });
})();
</script>
