<?php
/**
 * চ্যাটের নিয়ম:
 *  ১) মোবাইল নম্বর, ইমেইল, যেকোনো লিংক, সোশ্যাল মিডিয়া, Zoom / Google Meet ইত্যাদি পাঠানো যায় না (দুই পক্ষেই)
 *     — যোগাযোগ সাইটের বাইরে নিয়ে যাওয়া আটকাতে। চাতুরী করে লেখাও (০১৭ ১২৩.., "zero one seven", "fb dot com") ধরা হয়।
 *  ২) প্যাকেজ ছাড়া টিচার: কে মেসেজ দিয়েছে দেখে, কিন্তু মেসেজের লেখা আর শিক্ষার্থীর ছবি দেখে না, উত্তরও দিতে পারে না।
 *     লেখাটা ব্রাউজারে পাঠানোই হয় না — তাই পেজের কোড খুলেও পড়া যায় না।
 */

/** মেসেজে নিষিদ্ধ কিছু থাকলে কারণ (বাংলা), না থাকলে null */
function chat_contact_block(string $text): ?string
{
    $t = mb_strtolower($text);
    // বাংলা / আরবি সংখ্যা → ইংরেজি
    $t = strtr($t, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    // কথায় লেখা সংখ্যা (zero one seven / শূন্য এক সাত) → অঙ্ক
    $words = ['zero' => '0', 'oh' => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5', 'six' => '6', 'seven' => '7', 'eight' => '8', 'nine' => '9',
        'শূন্য' => '0', 'শুন্য' => '0', 'জিরো' => '0', 'এক' => '1', 'দুই' => '2', 'তিন' => '3', 'চার' => '4', 'পাঁচ' => '5', 'পাচ' => '5', 'ছয়' => '6', 'ছয়' => '6', 'সাত' => '7', 'আট' => '8', 'নয়' => '9', 'নয়' => '9'];
    $n = preg_replace_callback('/(?<![\p{L}\p{M}])(' . implode('|', array_map(fn($w) => preg_quote($w, '/'), array_keys($words))) . ')(?![\p{L}\p{M}])/u', fn($m) => $words[$m[1]], $t);

    // ===== মোবাইল নম্বর: ১০+ অঙ্কের ধারা (মাঝে স্পেস / - / . থাকলেও) বা 01XXXXXXXXX =====
    if (preg_match_all('/\+?\d[\d\s\-\.\/_\(\)\*,]{7,}\d/u', $n, $mm)) {
        foreach ($mm[0] as $run) {
            $d = preg_replace('/\D/', '', $run);
            if (strlen($d) >= 10 || preg_match('/01[3-9]\d{6,}/', $d)) return 'মোবাইল নম্বর পাঠানো যাবে না।';
        }
    }
    // ===== ইমেইল =====
    if (preg_match('/[a-z0-9._%+\-]+\s*(@|\(at\)|\[at\]|\sat\s)\s*[a-z0-9\-]+\s*(\.|\(dot\)|\[dot\]|\sdot\s)\s*[a-z]{2,}/iu', $t)
        || preg_match('/\b(gmail|yahoo|hotmail|outlook|icloud)\b/iu', $t)) return 'ইমেইল ঠিকানা পাঠানো যাবে না।';
    // ===== লিংক / ওয়েবসাইট =====
    if (preg_match('#https?://|\bwww\s*\.|\b[a-z0-9\-]{2,}\s*(\.|\(dot\)|\[dot\]|\sdot\s)\s*(com|net|org|io|me|bd|co|in|info|xyz|link|ly|gg|us|app|site|online|live|page|to|be)\b#iu', $t)) return 'লিংক বা ওয়েবসাইটের ঠিকানা পাঠানো যাবে না।';
    // ===== সোশ্যাল মিডিয়া / অন্য অ্যাপ / মিটিং লিংক =====
    $en = ['whats\s*app', 'wa\.me', 'imo', 'telegram', 't\.me', 'viber', 'messenger', 'facebook', 'fb', 'f\.b', 'instagram', 'insta', 'tiktok', 'tik\s*tok', 'snapchat', 'discord',
        'linkedin', 'twitter', 'skype', 'zoom', 'google\s*meet', 'g\s*meet', 'meet\.google', 'microsoft\s*teams', 'ms\s*teams', 'botim'];
    $bn = ['হোয়াটস\s*অ্যাপ', 'হোয়াটস\s*অ্যাপ', 'হোয়াটস\s*এপ', 'হোয়াটস\s*এপ', 'ওয়াটস\s*অ্যাপ', 'ওয়াটস\s*অ্যাপ', 'ইমো', 'টেলিগ্রাম', 'ভাইবার', 'মেসেঞ্জার', 'ফেসবুক', 'ফেইসবুক', 'এফবি', 'ইনস্টাগ্রাম', 'ইন্সটাগ্রাম', 'ইনস্টা',
        'টিকটক', 'স্কাইপ', 'জুম', 'গুগল\s*মিট', 'গুগল\s*মিটিং', 'লিংকডইন', 'লিংকড\s*ইন'];
    if (preg_match('/(?<![\p{L}\p{M}0-9])(' . implode('|', $en) . ')(?![\p{L}\p{M}0-9])/iu', $t)
        // বাংলা নামের সাথে বিভক্তি (ফেসবুকে, জুমে, ইমোতে, হোয়াটসঅ্যাপের ...) — কিন্তু "জুমা" এর মতো অন্য শব্দ না
        || preg_match('/(?<![\p{L}\p{M}])(' . implode('|', $bn) . ')(ে|এ|তে|য়|য়|এর|ের|র|ও|টা|টি|ই)?(?![\p{L}\p{M}])/u', $t))
        return 'WhatsApp, Facebook, Zoom, Google Meet সহ কোনো সোশ্যাল মিডিয়া বা অ্যাপের নাম / আইডি দেওয়া যাবে না।';
    // @username (Instagram / Telegram আইডি)
    if (preg_match('/(?<![a-z0-9])@[a-z0-9_.]{3,}/iu', $t)) return 'সোশ্যাল মিডিয়ার আইডি (@...) পাঠানো যাবে না।';
    return null;
}

function chat_block_message(string $why): string
{
    return '🔒 ' . $why . ' নিরাপত্তার জন্য চ্যাটে মোবাইল নম্বর, ইমেইল, লিংক, সোশ্যাল মিডিয়া বা Zoom / Google Meet দেওয়া যায় না — পড়ানোর বিষয়, সময় আর বেতন নিয়ে কথা বলুন।';
}

// ============================================================
// শিক্ষার্থীর নিয়ম (সরাসরি চ্যাট — গ্রুপ, অ্যাডমিনের চ্যাট আর অ্যাডমিনের "ফ্রি চ্যাট ও ক্লাস" জোড়া বাদে):
//  - Student Verification Approve না হলে মেসেজ পাঠানো যায় না
//  - প্যাকেজ ছাড়া: প্রতি টিচারকে CHAT_FREE_STUDENT_MSGS টা মেসেজ ফ্রি; টিচারের উত্তর ঝাপসা
//    (আসল লেখা ব্রাউজারে যায়ই না); লাইভ ক্লাসে ঢোকা যায় না
//  - Verification + প্যাকেজ: সব খোলা, লাইভ ক্লাসেও (আলাদা লাইভ প্যাকেজ লাগে না)
// ============================================================
const CHAT_FREE_STUDENT_MSGS = 10;

/** এই চ্যাটে শিক্ষার্থী $uid এর উপর উপরের নিয়মগুলো খাটে কিনা */
function chat_student_rules(Obj $t, int $uid): bool
{
    if (!empty($t->AdminChat) || ($t->Kind ?? '') === 'grp' || (int)($t->StudentId ?? 0) !== $uid || $uid <= 0) return false;
    if ($uid === (int)(current_user_id() ?? 0)) {
        if (is_admin() || current_role() !== 'User') return false;
    } else {
        try { $u = db()->GetUserById($uid); } catch (Throwable $e) { $u = null; }
        if (!$u || $u->Role !== 'User') return false;
    }
    return !chat_thread_free($t);
}

/** শিক্ষার্থীর প্যাকেজ আছে কিনা (অ্যাডমিন সেটিংসে প্যাকেজ বাধ্যতামূলক না হলে সবাই খোলা) */
function chat_student_paid(int $uid): bool
{
    return !student_package_required() || student_has_package($uid);
}

/** লক কার — 'teacher' (প্যাকেজ ছাড়া টিচার), 'student' (প্যাকেজ ছাড়া শিক্ষার্থী) বা '' */
function chat_lock_kind(Obj $t, int $me): string
{
    if (chat_student_rules($t, $me)) return chat_student_paid($me) ? '' : 'student';
    return chat_locked_for($t, $me) ? 'teacher' : '';
}

/** শিক্ষার্থী এখন মেসেজ পাঠাতে পারবে কিনা — না পারলে [message, link, linkText] */
function chat_student_send_block(Obj $t, int $me): ?array
{
    if (!chat_student_rules($t, $me)) return null;
    $ks = db()->KycStatus($me, 'student');
    // প্যাকেজ থাকলে Verification লাগে না
    if ($ks !== 'Approved' && !student_has_package($me)) return [$ks === 'Pending'
            ? 'আপনার Student Verification যাচাই হচ্ছে — অ্যাডমিন Approve করলেই টিচারকে মেসেজ পাঠাতে পারবেন।'
            : 'টিচারকে মেসেজ পাঠাতে আগে Student Verification করুন।',
        '/Kyc/Student?next=' . rawurlencode('/Chat?c=' . $t->Key), 'ভেরিফিকেশন করুন →'];
    if (!chat_student_paid($me) && db()->CountChatMessagesBy($t, $me) >= CHAT_FREE_STUDENT_MSGS)
        return ['আপনি এই টিচারকে ফ্রিতে ' . bn_num(CHAT_FREE_STUDENT_MSGS) . 'টা মেসেজ পাঠিয়েছেন — আরও পাঠাতে আর টিচারের উত্তর দেখতে প্যাকেজ কিনুন।',
            student_package_url(), 'প্যাকেজ কিনুন →'];
    return null;
}

/** যাকে নোটিফিকেশন যাচ্ছে সে এই চ্যাটে লক কিনা (তাহলে মেসেজের লেখা নোটিফিকেশনে যাবে না) */
function chat_recipient_locked(Obj $t, int $uid): bool
{
    if (chat_thread_free($t)) return false;
    if (chat_student_rules($t, $uid)) return !chat_student_paid($uid);
    return chat_user_locked($uid);
}

/** এই চ্যাটে আমি (টিচার) প্যাকেজ ছাড়া কিনা — তাহলে অন্যদের মেসেজ, শিক্ষার্থীর ছবি দেখা যায় না, উত্তরও দেওয়া যায় না */
function chat_locked_for(Obj $t, int $me): bool
{
    if (!empty($t->AdminChat) || is_admin()) return false;
    if (chat_student_rules($t, $me)) return !chat_student_paid($me);   // প্যাকেজ ছাড়া শিক্ষার্থী — টিচারের উত্তর ঝাপসা
    if ((int)$t->TeacherId !== $me || current_role() !== 'Teacher') return false;
    if (chat_thread_free($t)) return false;
    return !is_premium_teacher($me);
}

/** অ্যাডমিন এই টিচার-শিক্ষার্থী জোড়াকে ফ্রি করে দিয়েছে কিনা (গ্রুপ বাদে) */
function chat_thread_free(Obj $t): bool
{
    if (($t->Kind ?? '') === 'grp' || empty($t->TeacherId) || empty($t->StudentId)) return false;
    try { return db()->IsChatFree((int)$t->TeacherId, (int)$t->StudentId); } catch (Throwable $e) { return false; }
}

/** এই চ্যাট থেকে আমি (টিচার) লাইভ ক্লাস নিতে পারব কিনা — লাইভ প্যাকেজ, বা অ্যাডমিনের ফ্রি জোড়া */
function chat_live_allowed(Obj $t, int $me): bool
{
    if (teacher_live_enabled($me)) return true;
    // অ্যাডমিনের কাছ থেকে নেওয়া লাইভ ক্লাসের অনুমতি (ফি দেওয়া, ঘণ্টা বাকি আছে)
    if ((int)$t->TeacherId === $me && db()->LiveMinutesLeft($me) > 0) return true;
    return (int)$t->TeacherId === $me && chat_thread_free($t);
}

/** কোনো ইউজার (নোটিফিকেশন পাবে এমন) প্যাকেজ ছাড়া টিচার কিনা — তাহলে নোটিফিকেশনে মেসেজের লেখা যায় না */
function chat_user_locked(int $userId): bool
{
    static $c = [];
    if (isset($c[$userId])) return $c[$userId];
    try { $u = db()->GetUserById($userId); } catch (Throwable $e) { $u = null; }
    return $c[$userId] = $u && $u->Role === 'Teacher' && !is_premium_teacher($userId);
}

/** টিচারের Teacher ID (TCH-1234) — Approve হওয়া আবেদনের নম্বর থেকে */
function teacher_code(int $userId): string
{
    static $c = [];
    if (isset($c[$userId])) return $c[$userId];
    try { $id = (int)db()->scalar("SELECT MAX(`Id`) FROM `TeacherRequests` WHERE `UserId` = :u AND `Status` = 'Approved'", ['u' => $userId]); } catch (Throwable $e) { $id = 0; }
    return $c[$userId] = $id ? 'TCH-' . (1000 + $id) : '';
}

/** চ্যাটের ডান পাশের কার্ডের জন্য টিচারের তথ্য (যোগাযোগের কোনো তথ্য না) */
function chat_teacher_card(int $teacherId): array
{
    $db = db();
    $u = $db->GetUserById($teacherId);
    $d = [];
    try { $d = $db->GetTeacherDetails($teacherId); } catch (Throwable $e) { }
    $rating = null;
    try { $r = $db->one('SELECT AVG(`Rating`) AS A, COUNT(*) AS N FROM `TeacherReviews` WHERE `TeacherId` = :t', ['t' => $teacherId]); if ($r && (int)$r->N > 0) $rating = [round((float)$r->A, 1), (int)$r->N]; } catch (Throwable $e) { }
    $loc = array_filter([trim((string)($d['livingArea'] ?? '')), trim((string)($d['livingCity'] ?? ''))]);
    $j = fn($a) => implode(', ', array_slice(array_values(array_filter((array)$a)), 0, 6));
    return ['code' => teacher_code($teacherId), 'user' => (string)($u->UserName ?? ''), 'rating' => $rating,
        'rows' => array_filter(['বিষয়' => $j($d['subjects'] ?? []), 'মিডিয়াম' => $j($d['mediums'] ?? []), 'ক্লাস' => $j($d['classes'] ?? []), 'এলাকা' => implode(', ', $loc)], fn($v) => $v !== '')];
}
