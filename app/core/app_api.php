<?php
/**
 * মোবাইল অ্যাপ (Flutter) এর লগইন
 *
 * অ্যাপ প্রতিটা রিকোয়েস্টে "X-App-Token" হেডার পাঠায়। টোকেনটা আসলে "লগইন সেভ রাখুন" এর টোকেন (RememberTokens টেবিল),
 * শুধু মেয়াদ বেশি (APP_TOKEN_DAYS)। তাই:
 *  - অ্যাডমিন কোনো ডিভাইস লগআউট করলে / পাসওয়ার্ড বদলালে টোকেন মুছে যায় → অ্যাপও লগআউট হয়
 *  - সাইটের আগের সব JSON এন্ডপয়েন্ট (চ্যাট, নোটিফিকেশন, Apply...) অ্যাপ থেকে হুবহু কাজ করে —
 *    টোকেন দিয়ে এই রিকোয়েস্টের জন্য সেশনে ইউজার বসানো হয়, CSRF লাগে না (কুকি না থাকায় CSRF এর ঝুঁকিও নেই)
 *  - অ্যাপের ভেতরের WebView একই টোকেন "mm_rem" কুকি হিসেবে রাখে → ওয়েব পেজগুলোতেও লগইন থাকে
 */

// দুইবার লোড হলেও সমস্যা নেই (index.php আর app/core/helpers.php দুই জায়গা থেকেই লোড হয়)
if (!function_exists('app_header_token')):

define('APP_TOKEN_DAYS', 180);
define('APP_SCHEME', 'mashtermoshai');

/** হেডার থেকে টোকেন (X-App-Token, না হলে Authorization: Bearer) — ফরম্যাট ঠিক না হলে '' */
function app_header_token(): string
{
    $t = $_SERVER['HTTP_X_APP_TOKEN'] ?? '';
    if (!is_string($t) || $t === '') {
        $a = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
        $t = stripos($a, 'Bearer ') === 0 ? trim(substr($a, 7)) : '';
    }
    return is_string($t) && preg_match('/^[a-f0-9]{24}:[a-f0-9]{64}$/', $t) ? $t : '';
}

/** session_start() এর আগে — কুকি ছাড়া, টোকেন থেকে বানানো আলাদা সেশন */
function app_session_begin(string $tok): void
{
    ini_set('session.use_cookies', '0');
    ini_set('session.use_only_cookies', '0');
    ini_set('session.use_trans_sid', '0');
    session_id('app' . substr(hash('sha256', $tok), 0, 60));
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';   // ভুল হলেও উত্তর JSON আকারে আসে
    $GLOBALS['__app'] = true;
}

function is_app_request(): bool
{
    return !empty($GLOBALS['__app']);
}

/** session_start() এর পরে — টোকেন যাচাই করে সেশনে ইউজার বসানো (৫ মিনিটে একবার ডাটাবেস দেখে) */
function app_session_auth(string $tok): void
{
    $fail = function (string $m): void {
        $_SESSION = [];
        json_response(['success' => false, 'auth' => false, 'message' => $m], 401);
    };
    try {
        $db = db();
        $uid = $db->CheckRememberToken($tok);
    } catch (Throwable $e) {
        error_log('[app auth] ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'সার্ভারে সমস্যা — একটু পর চেষ্টা করুন।'], 503);
    }
    if (!$uid) $fail('লগইনের মেয়াদ শেষ — আবার লগইন করুন।');
    if ((int)($_SESSION['UserId'] ?? 0) === (int)$uid && (time() - (int)($_SESSION['_app_chk'] ?? 0)) < 300) { $GLOBALS['__appAuthed'] = true; return; }
    $user = $db->GetUserById((int)$uid);
    if (!$user || !(int)$user->IsActive) $fail('অ্যাকাউন্টটি বন্ধ আছে।');
    if ($user->Role !== 'Admin' && $db->GetActiveSuspension((int)$uid)) $fail('আপনার অ্যাকাউন্ট Suspend করা হয়েছে।');
    session_set('UserId', $user->Id);
    session_set('UserName', $user->UserName);
    session_set('UserFullName', $user->FullName);
    session_set('UserEmail', $user->Email);
    session_set('UserRole', $user->Role);
    session_set('ProfileImageLink', $user->ProfileImageLink ?? '');
    $_SESSION['_app_chk'] = time();
    $GLOBALS['__appAuthed'] = true;
}

/** "/uploads/x.webp" → "https://site.com/uploads/x.webp" (অ্যাপে পূর্ণ লিংক লাগে) */
function app_abs_url(?string $u): string
{
    $u = trim((string)$u);
    if ($u === '' || preg_match('#^(https?:)?//#i', $u) || str_starts_with($u, 'data:')) return $u;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'mashtermoshai.com') . '/' . ltrim($u, '/');
}

endif;
