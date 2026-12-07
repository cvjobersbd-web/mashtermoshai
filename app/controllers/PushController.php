<?php
require_once APP_ROOT . '/app/core/webpush.php';

/**
 * মোবাইল / কম্পিউটারে মেসেজের পুশ নোটিফিকেশন (WhatsApp এর মতো)
 *  GET  /Push/Sw           — service worker (পুরো সাইটের জন্য, scope = /)
 *  GET  /Push/Key          — VAPID পাবলিক key
 *  POST /Push/Subscribe    — এই ডিভাইস চালু (endpoint, p256dh, auth)
 *  POST /Push/Unsubscribe  — এই ডিভাইস বন্ধ
 *  POST /Push/Forget       — লগআউটের পরে এই ডিভাইসে আর কারো মেসেজ যাবে না
 *  POST /Push/Test         — নিজের ডিভাইসে একটা টেস্ট নোটিফিকেশন
 */
class PushController extends Controller
{
    private function icon(): string
    {
        $i = '';
        try { $i = trim((string)site_settings()->GetFaviconUrl()); } catch (Throwable $e) { }
        if ($i === '' || str_starts_with($i, 'data:')) return '';
        return preg_match('#^https?://#i', $i) ? $i : '/' . ltrim($i, '/');
    }

    public function Sw(): void
    {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /');
        header('Cache-Control: no-cache');
        $icon = json_encode($this->icon(), JSON_UNESCAPED_SLASHES);
        echo <<<JS
/* মাষ্টার মশাই — পুশ নোটিফিকেশন (মেসেজ, লাইভ ক্লাস) */
var ICON = {$icon};
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('push', function (e) {
    var d = {};
    try { d = e.data ? e.data.json() : {}; } catch (x) { d = { body: e.data ? e.data.text() : '' }; }
    e.waitUntil((async function () {
        var url = new URL(d.url || '/', self.location.origin).href;
        // যে চ্যাটটা এখন সামনে খোলা আছে — তার জন্য আলাদা নোটিফিকেশন লাগে না
        var cs = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        if (cs.some(function (c) { return c.focused && c.visibilityState === 'visible' && c.url === url; })) return;
        var n = 1, body = d.body || '';
        if (d.tag) {
            var old = await self.registration.getNotifications({ tag: d.tag });
            if (old.length) { n = ((old[0].data && old[0].data.n) || 1) + 1; body += '  (' + n + 'টি নতুন মেসেজ)'; }
        }
        var o = { body: body, tag: d.tag || undefined, renotify: !!d.tag, data: { url: url, n: n }, vibrate: [200, 100, 200], timestamp: Date.now() };
        if (ICON) { o.icon = ICON; o.badge = ICON; }
        await self.registration.showNotification(d.title || 'মাষ্টার মশাই', o);
    })());
});
self.addEventListener('notificationclick', function (e) {
    e.notification.close();
    var url = (e.notification.data && e.notification.data.url) || '/';
    e.waitUntil((async function () {
        var cs = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (var i = 0; i < cs.length; i++) {
            if (new URL(cs[i].url).origin === self.location.origin) {
                try { await cs[i].focus(); if ('navigate' in cs[i]) await cs[i].navigate(url); return; } catch (x) { }
            }
        }
        await self.clients.openWindow(url);
    })());
});
JS;
        exit;
    }

    public function Key(): void
    {
        $v = webpush_vapid();
        json_response(['success' => (bool)$v, 'key' => $v['pub'] ?? '']);
    }

    private function sub(): array
    {
        $ep = trim((string)input_str('endpoint', ''));
        // শুধু আসল পুশ সার্ভিসের https ঠিকানা
        if (strlen($ep) > 1000 || !preg_match('#^https://[a-z0-9.-]+(:\d+)?/#i', $ep)) json_response(['success' => false, 'message' => 'ডিভাইসের তথ্য ঠিক নেই।']);
        return [$ep, trim((string)input_str('p256dh', '')), trim((string)input_str('auth', ''))];
    }

    public function Subscribe_POST(): void
    {
        $me = current_user_id();
        if ($me === null) json_response(['success' => false, 'message' => 'আগে লগইন করুন।', 'login' => true]);
        [$ep, $p, $a] = $this->sub();
        if (strlen(b64u_dec($p)) !== 65 || strlen(b64u_dec($a)) < 16) json_response(['success' => false, 'message' => 'ডিভাইসের তথ্য ঠিক নেই।']);
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $dev = (str_contains($ua, 'Android') ? 'Android' : (preg_match('/iPhone|iPad/', $ua) ? 'iPhone' : (str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Mac') ? 'Mac' : 'Other'))))
            . ' · ' . (preg_match('/Edg\//', $ua) ? 'Edge' : (str_contains($ua, 'Firefox') ? 'Firefox' : (str_contains($ua, 'Chrome') ? 'Chrome' : (str_contains($ua, 'Safari') ? 'Safari' : 'Browser'))));
        $this->db->SavePushSub((int)$me, $ep, $p, $a, $dev);
        json_response(['success' => true, 'message' => 'নোটিফিকেশন চালু হয়েছে! এখন সাইট বন্ধ থাকলেও মেসেজ এলে ফোনে জানতে পারবেন।']);
    }

    public function Unsubscribe_POST(): void
    {
        $me = current_user_id();
        [$ep] = $this->sub();
        $this->db->DeletePushSub($ep, $me !== null ? (int)$me : null);
        json_response(['success' => true, 'message' => 'এই ডিভাইসে নোটিফিকেশন বন্ধ করা হয়েছে।']);
    }

    /** লগআউট অবস্থায় — এই ডিভাইসটা কারো নামে থাকলে মুছে ফেলা (endpoint জানা = এই ডিভাইস) */
    public function Forget_POST(): void
    {
        if (current_user_id() !== null) json_response(['success' => true]);
        [$ep] = $this->sub();
        $this->db->DeletePushSub($ep);
        json_response(['success' => true]);
    }

    /** এই ডিভাইস চালু আছে কিনা (endpoint দিয়ে) */
    public function Status_POST(): void
    {
        $me = current_user_id();
        if ($me === null) json_response(['success' => true, 'on' => false]);
        [$ep] = $this->sub();
        json_response(['success' => true, 'on' => $this->db->HasPushSub((int)$me, $ep)]);
    }

    public function Test_POST(): void
    {
        $me = current_user_id();
        if ($me === null) json_response(['success' => false, 'message' => 'আগে লগইন করুন।']);
        if (!$this->db->GetPushSubs((int)$me)) json_response(['success' => false, 'message' => 'এই অ্যাকাউন্টে কোনো ডিভাইসে নোটিফিকেশন চালু নেই।']);
        $n = push_send_now([[(int)$me, 'মাষ্টার মশাই 🔔', 'নোটিফিকেশন ঠিকমতো কাজ করছে! মেসেজ এলে এভাবেই জানতে পারবেন।', '/Chat', 'mm-test']]);
        json_response(['success' => $n > 0, 'message' => $n > 0 ? 'টেস্ট নোটিফিকেশন পাঠানো হয়েছে।' : 'পাঠানো যায়নি — একটু পরে আবার চেষ্টা করুন।']);
    }
}
