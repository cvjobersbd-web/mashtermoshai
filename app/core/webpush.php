<?php
/**
 * মোবাইল / কম্পিউটারে পুশ নোটিফিকেশন (Web Push) — WhatsApp এর মতো, সাইট বন্ধ থাকলেও।
 *  - বাইরের লাইব্রেরি বা সার্ভিস লাগে না: VAPID key সাইট নিজে বানিয়ে ডাটাবেসে রাখে (কোডে / GitHub এ না)
 *  - এনক্রিপশন: RFC 8291 (aes128gcm) · পরিচয়: RFC 8292 (VAPID, ES256 JWT)
 *  - পাঠানো হয় পেজের উত্তর দেওয়ার পরে (ইউজারকে অপেক্ষা করতে হয় না)
 */

function b64u_enc(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)); }

/** P-256 এর raw পাবলিক key (65 বাইট) → PEM */
function webpush_pub_pem(string $raw): string
{
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/** openssl key → raw পাবলিক key (0x04 || X || Y) */
function webpush_raw_pub($key): string
{
    $d = openssl_pkey_get_details($key);
    $x = str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT); $y = str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    return "\x04" . $x . $y;
}

function webpush_new_key()
{
    return openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
}

/** ['pub' => base64url (ব্রাউজারকে দেওয়ার জন্য), 'pem' => প্রাইভেট key PEM] — প্রথমবার নিজে বানিয়ে সেভ করে */
function webpush_vapid(): ?array
{
    static $v = null;
    if ($v !== null) return $v ?: null;
    if (!function_exists('openssl_pkey_new')) { $v = []; return null; }
    $db = db();
    $c = $db->GetSiteContent(['push_vapid_pub' => '', 'push_vapid_priv' => '']);
    if ($c['push_vapid_pub'] === '' || $c['push_vapid_priv'] === '') {
        $k = webpush_new_key();
        if (!$k || !openssl_pkey_export($k, $pem)) { $v = []; return null; }
        $pub = b64u_enc(webpush_raw_pub($k));
        $db->SaveSiteContent(['push_vapid_pub' => $pub, 'push_vapid_priv' => base64_encode($pem)]);
        // একসাথে দুইটা রিকোয়েস্ট বানালে — ডাটাবেসে যেটা টিকেছে সেটাই
        $c = $db->GetSiteContent(['push_vapid_pub' => $pub, 'push_vapid_priv' => base64_encode($pem)]);
    }
    return $v = ['pub' => $c['push_vapid_pub'], 'pem' => (string)base64_decode($c['push_vapid_priv'])];
}

/** DER (ECDSA) সিগনেচার → JWT এর জন্য r||s (64 বাইট) */
function webpush_der_to_raw(string $der): string
{
    $p = 2; if (ord($der[1]) & 0x80) $p += ord($der[1]) & 0x7f;
    $out = '';
    for ($i = 0; $i < 2; $i++) {
        $p++; $len = ord($der[$p]); $p++;
        $n = substr($der, $p, $len); $p += $len;
        $n = ltrim($n, "\0");
        $out .= str_pad($n, 32, "\0", STR_PAD_LEFT);
    }
    return $out;
}

/** VAPID Authorization হেডার */
function webpush_auth_header(string $endpoint, array $vapid): ?string
{
    $u = parse_url($endpoint);
    if (empty($u['scheme']) || empty($u['host'])) return null;
    $aud = $u['scheme'] . '://' . $u['host'] . (!empty($u['port']) ? ':' . $u['port'] : '');
    $mail = trim((string)(mail_settings()['mail_from_email'] ?? ''));
    $sub = filter_var($mail, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $mail : site_public_url();
    $h = b64u_enc(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $c = b64u_enc(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
    $key = openssl_pkey_get_private($vapid['pem']);
    if (!$key || !openssl_sign("$h.$c", $sig, $key, OPENSSL_ALGO_SHA256)) return null;
    return 'vapid t=' . $h . '.' . $c . '.' . b64u_enc(webpush_der_to_raw($sig)) . ', k=' . $vapid['pub'];
}

/** লেখা এনক্রিপ্ট (RFC 8291, aes128gcm) — ব্রাউজারের p256dh আর auth দিয়ে */
function webpush_encrypt(string $payload, string $p256dhB64, string $authB64): ?string
{
    $uaPub = b64u_dec($p256dhB64); $auth = b64u_dec($authB64);
    if (strlen($uaPub) !== 65 || strlen($auth) < 16) return null;
    $eph = webpush_new_key();
    if (!$eph) return null;
    $asPub = webpush_raw_pub($eph);
    $peer = openssl_pkey_get_public(webpush_pub_pem($uaPub));
    if (!$peer) return null;
    $secret = openssl_pkey_derive($peer, $eph, 32);
    if ($secret === false) return null;
    $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\0" . $uaPub . $asPub, $auth);
    $salt = random_bytes(16);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $tag = '';
    $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    if ($ct === false) return null;
    return $salt . pack('N', 4096) . chr(65) . $asPub . $ct . $tag;
}

/**
 * ইউজারের সব ডিভাইসে পুশ পাঠানোর জন্য জমা রাখে (পেজের উত্তর দেওয়ার পরে যায়)
 * $tag: একই tag এর নতুন নোটিফিকেশন আগেরটাকে বদলে দেয় (যেমন একই চ্যাটের মেসেজ)
 */
function push_notify(int $userId, string $title, string $body, string $url = '/', string $tag = ''): void
{
    if ($userId <= 0) return;
    static $hooked = false;
    $GLOBALS['__push_q'][] = [$userId, $title, $body, $url, $tag];
    if (!$hooked) { $hooked = true; register_shutdown_function('push_flush'); }
}

function push_flush(): void
{
    $q = $GLOBALS['__push_q'] ?? [];
    $GLOBALS['__push_q'] = [];
    if (!$q || !function_exists('curl_multi_init')) return;
    if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    try { push_send_now($q); } catch (Throwable $e) { error_log('[webpush] ' . $e->getMessage()); }
}

/** এখনই পাঠানো — [[userId, title, body, url, tag], ...] · ফেরত: কয়টা ডিভাইসে গেছে */
function push_send_now(array $q): int
{
    $vapid = webpush_vapid();
    if (!$vapid) return 0;
    $db = db();
    $mh = curl_multi_init(); $hs = [];
    foreach ($q as [$uid, $title, $body, $url, $tag]) {
        foreach ($db->GetPushSubs((int)$uid) as $s) {
            $payload = json_encode(['title' => mb_substr($title, 0, 80), 'body' => mb_substr($body, 0, 180), 'url' => $url, 'tag' => $tag], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $enc = webpush_encrypt($payload, (string)$s->P256dh, (string)$s->Auth);
            $auth = webpush_auth_header((string)$s->Endpoint, $vapid);
            if ($enc === null || $auth === null) continue;
            $hdr = ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: 86400', 'Urgency: high', 'Authorization: ' . $auth];
            if ($tag !== '') $hdr[] = 'Topic: ' . substr(preg_replace('/[^A-Za-z0-9_-]/', '', $tag), 0, 32);
            $ch = curl_init((string)$s->Endpoint);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $enc, CURLOPT_HTTPHEADER => $hdr, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4]);
            curl_multi_add_handle($mh, $ch);
            $hs[] = [$ch, (int)$s->Id];
        }
    }
    if (!$hs) { curl_multi_close($mh); return 0; }
    do { $st = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 1.0); } while ($run && $st === CURLM_OK);
    $ok = 0;
    foreach ($hs as [$ch, $sid]) {
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code >= 200 && $code < 300) { $ok++; $db->TouchPushSub($sid); }
        elseif (in_array($code, [404, 410], true)) $db->DeletePushSubId($sid);   // ব্রাউজার অনুমতি তুলে নিয়েছে / মেয়াদ শেষ
        elseif ($code) error_log('[webpush] HTTP ' . $code . ' ' . mb_substr((string)curl_multi_getcontent($ch), 0, 200));
        curl_multi_remove_handle($mh, $ch); curl_close($ch);
    }
    curl_multi_close($mh);
    return $ok;
}
