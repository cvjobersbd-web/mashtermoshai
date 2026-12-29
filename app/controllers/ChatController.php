<?php
/**
 * স্টুডেন্ট ↔ টিচার চ্যাট (মেসেঞ্জারের মতো)।
 * স্টুডেন্ট টিচারের অ্যাপ্লিকেশন Accept করলে চ্যাট খোলে; Reject / Undo করলে চ্যাট বন্ধ হয়ে যায়।
 *
 *  GET  /Chat?c={key}                   চ্যাট পেজ (key: "12" = অ্যাপ্লিকেশন, "r5" = টিচার রিকোয়েস্ট) (বাঁয়ে তালিকা, ডানে কথোপকথন)
 *  GET  /Chat/Messages?c=&after=&before= মেসেজ (JSON) — নতুন মেসেজ দেখতে কয়েক সেকেন্ড পরপর ডাকা হয়
 *  GET  /Chat/Threads                    চ্যাট তালিকা (JSON)
 *  GET  /Chat/Unread                     কতগুলো চ্যাটে না-পড়া মেসেজ (নেভবারের ব্যাজ)
 *  POST /Chat/Send                       মেসেজ পাঠানো
 */
class ChatController extends Controller
{
    private const MAX_LEN = 2000;

    private function me(bool $json = false): int
    {
        $me = current_user_id();
        if ($me === null) {
            if ($json) json_response(['success' => false, 'message' => 'আগে লগইন করুন।', 'login' => true]);
            redirect('/Account/Login?returnUrl=' . rawurlencode(strtok($_SERVER['REQUEST_URI'] ?? '/Chat', '#')));
        }
        return (int)$me;
    }

    /** মেসেজ JSON আকারে (লেখা ব্রাউজারে textContent দিয়ে বসে — তাই HTML হিসেবে চলে না) */
    private function pack(array $msgs, int $me, ?Obj $t = null): array
    {
        // প্যাকেজ ছাড়া টিচার: অন্যদের মেসেজের লেখা ব্রাউজারে যায়ই না — শুধু "মেসেজ এসেছে"
        if ($t && chat_locked_for($t, $me)) {
            return array_map(fn($m) => $m->SenderId === $me ? [
                'id' => $m->Id, 'mine' => true, 'body' => (string)$m->Body, 'from' => null,
                'at' => date('c', strtotime((string)$m->CreatedAt)), 'time' => date('h:i A', strtotime((string)$m->CreatedAt)),
                'day' => date('Y-m-d', strtotime((string)$m->CreatedAt)), 'cls' => (int)($m->ClassId ?? 0),
            ] : [
                'id' => $m->Id, 'mine' => false, 'body' => '', 'locked' => true, 'from' => null,
                'at' => date('c', strtotime((string)$m->CreatedAt)), 'time' => date('h:i A', strtotime((string)$m->CreatedAt)),
                'day' => date('Y-m-d', strtotime((string)$m->CreatedAt)), 'cls' => 0,
            ], $msgs);
        }
        // গ্রুপে কে পাঠিয়েছে তার নাম দেখাতে হয়
        $names = [];
        if ($t && $t->Kind === 'grp') foreach ($this->db->GetChatGroupMembers($t->RefId) as $u) $names[$u->Id] = $u->Name . ($u->IsTeacher ? ' (Teacher)' : '');
        return array_map(fn($m) => [
            'id' => $m->Id, 'mine' => $m->SenderId === $me, 'body' => (string)$m->Body, 'from' => $names ? ($names[$m->SenderId] ?? 'সাবেক সদস্য') : null,
            'at' => date('c', strtotime((string)$m->CreatedAt)), 'time' => date('h:i A', strtotime((string)$m->CreatedAt)),
            'day' => date('Y-m-d', strtotime((string)$m->CreatedAt)), 'cls' => (int)($m->ClassId ?? 0),
        ], $msgs);
    }

    /** ক্লাসগুলো JSON আকারে — কার্ড আর "পরের ক্লাস" বার এর জন্য */
    private function packClasses(Obj $t, ?int $me = null): array
    {
        $hide = $me !== null && chat_locked_for($t, $me);   // প্যাকেজ ছাড়া — ক্লাসের লিংক দেখা যাবে না
        return array_map(function ($c) use ($hide) {
            $st = strtotime((string)$c->StartsAt);
            return ['id' => $c->Id, 'title' => (string)$c->Title, 'link' => $hide ? '' : (string)$c->Link, 'platform' => (string)$c->Platform,
                'start' => date('c', $st), 'end' => date('c', $st + $c->DurationMin * 60), 'dur' => $c->DurationMin, 'status' => (string)$c->Status,
                'when' => date('d M Y, h:i A', $st), 'day' => date('Y-m-d', $st), 'time' => date('h:i A', $st)];
        }, $this->db->GetChatClasses($t));
    }

    /** এই চ্যাটের অন্য সদস্যরা (নোটিফিকেশন পাঠাতে) */
    private function recipients(Obj $t, int $me): array
    {
        if ($t->Kind !== 'grp') return [$t->OtherId];
        return array_values(array_filter(array_map(fn($u) => $u->Id, $this->db->GetChatGroupMembers($t->RefId)), fn($id) => $id !== $me));
    }

    /** মোবাইল / কম্পিউটারে পুশ নোটিফিকেশন (WhatsApp এর মতো) — প্রতিটা মেসেজে, একই চ্যাটের গুলো একটার মধ্যে */
    private function pushMsg(Obj $t, int $me, string $body): void
    {
        try {
            require_once APP_ROOT . '/app/core/webpush.php';
            $myName = (string)(session_get('UserFullName') ?: session_get('UserName') ?: 'মাষ্টার মশাই');
            $grp = $t->Kind === 'grp';
            foreach ($this->recipients($t, $me) as $uid) {
                $locked = $grp ? chat_user_locked((int)$uid) : chat_recipient_locked($t, (int)$uid);
                push_notify((int)$uid, $grp ? $myName . ' · ' . $t->OtherName : $myName,
                    $locked ? 'আপনাকে মেসেজ পাঠিয়েছেন — দেখতে প্যাকেজ কিনুন' : str_preview($body, 140), '/Chat?c=' . $t->Key, 'chat-' . $t->Key);
            }
        } catch (Throwable $e) { error_log('[push chat] ' . $e->getMessage()); }
    }

    /** প্যাকেজ ছাড়া টিচারের তালিকা: শিক্ষার্থীর ছবি আর শেষ মেসেজের লেখা লুকানো */
    private function lockThreads(array $threads, int $me): array
    {
        foreach ($threads as $t) {
            $t->Locked = chat_locked_for($t, $me);
            $t->Code = $t->Kind !== 'grp' && $t->OtherRole === 'Teacher' ? teacher_code((int)$t->OtherId) : '';
            if (!$t->Locked) continue;
            $t->OtherPhoto = '';
            if (($t->LastBody ?? '') !== '' && empty($t->LastMine)) $t->LastBody = '🔒 নতুন মেসেজ — দেখতে প্যাকেজ কিনুন';
        }
        return $threads;
    }

    private function packThreads(array $threads): array
    {
        return array_map(fn($t) => [
            'id' => $t->Key, 'name' => $t->OtherName, 'photo' => $t->OtherPhoto, 'initials' => $t->Initials, 'role' => $t->OtherRole, 'group' => $t->Kind === 'grp',
            'sub' => $t->Kind === 'grp' ? $t->Topic : (($t->Code ?? '') !== '' ? 'Teacher ID: ' . $t->Code : (($t->OtherUser ?? '') !== '' ? '@' . $t->OtherUser : '')),
            'kind' => $t->Kind, 'locked' => !empty($t->Locked),
            'topic' => $t->Topic, 'last' => $t->LastBody !== '' ? str_preview($t->LastBody, 70) : '', 'lastMine' => $t->LastMine, 'ago' => time_ago($t->LastAt), 'unread' => $t->Unread,
        ], $threads);
    }

    /** GET /Chat */
    public function Index(): void
    {
        $me = $this->me();
        // অ্যাডমিনদের মধ্যে শুধু Super Admin চ্যাট খুলতে পারেন (যেকোনো ইউজারকে লাইভ ক্লাস পাঠানো — প্র্যাকটিস)
        if (current_role() === 'Admin' && !admin_is_super()) redirect('/Admin/Dashboard');
        $threads = $this->lockThreads($this->db->GetChatThreads($me), $me);
        $cid = trim((string)input_str('c', ''));
        $current = $cid !== '' ? $this->db->GetChatThread($cid, $me) : null;
        $closed = $cid !== '' && !$current; // লিংক আছে কিন্তু চ্যাট বন্ধ / অনুমতি নেই
        $msgs = [];
        $card = null;
        if ($current) {
            $current->Locked = chat_locked_for($current, $me);
            $current->LockKind = chat_lock_kind($current, $me);
            if ($current->Locked) $current->OtherPhoto = '';
            // ডান পাশের প্রোফাইল কার্ড (যোগাযোগের কোনো তথ্য না)
            if ($current->Kind !== 'grp' && empty($current->AdminChat)) {
                try {
                    $card = $current->OtherRole === 'Teacher' ? chat_teacher_card((int)$current->OtherId)
                        : ['code' => '', 'user' => (string)($current->OtherUser ?? ''), 'rating' => null, 'rows' => array_filter(['বিষয় / ক্লাস' => $current->Kind === 'dir' ? '' : (string)$current->Topic], fn($v) => $v !== '')];
                } catch (Throwable $e) { $card = null; }
            }
            $msgs = $this->db->GetChatMessages($current, 0, 0, 50);
            $this->db->MarkChatRead($current, $me);
            foreach ($threads as $t) if ($t->Key === $current->Key) $t->Unread = 0;
        }
        $this->view(null, $threads, [
            'Current' => $current, 'Closed' => $closed, 'Messages' => $this->pack($msgs, $me, $current), 'HasOlder' => count($msgs) === 50,
            'SeenUpTo' => $current ? $this->db->GetChatSeenUpTo($current, $me) : 0, 'Me' => $me,
            'ThreadJson' => $this->packThreads($threads),
            'Classes' => $current ? $this->packClasses($current, $me) : [], 'IsTeacher' => $current ? $current->TeacherId === $me : false,
            'LivePkg' => $current ? chat_live_allowed($current, $me) : teacher_live_enabled($me), 'LiveOk' => ($current ? chat_live_allowed($current, $me) : teacher_live_enabled($me)) && bbb_ready(), 'Card' => $card,
            'TeacherPkg' => current_role() === 'Teacher' && is_premium_teacher($me), 'CanFind' => current_role() === 'User',
            'Contacts' => current_role() === 'Teacher' ? array_values($this->db->TeacherChatContacts($me)) : [],
            'IsSuper' => is_admin() && admin_is_super(),
            // চ্যাট থেকে লাইভ ক্লাসের অনুমতি (রিকোয়েস্ট → অ্যাডমিনের ফি → EPS)
            'LiveReq' => current_role() === 'Teacher' ? $this->db->GetOpenLiveReq($me) : null,
            'LiveMin' => current_role() === 'Teacher' ? $this->db->LiveMinutesLeft($me) : 0,
            'LivePrem' => teacher_live_enabled($me),
            // শিক্ষার্থী: Verification / ফ্রি মেসেজের সীমা
            'StudentBlock' => $current ? chat_student_send_block($current, $me) : null,
            'FreeLeft' => $current && ($current->LockKind ?? '') === 'student' ? max(0, CHAT_FREE_STUDENT_MSGS - $this->db->CountChatMessagesBy($current, $me)) : null,
        ]);
    }

    /** GET /Chat/AdminFind?q= — Super Admin: চ্যাট শুরু করতে যেকোনো ইউজার খোঁজা (নাম / ইউজারনেম / ইমেইল / মোবাইল) */
    public function AdminFind(): void
    {
        $this->me(true);
        if (!is_admin() || !admin_is_super()) json_response(['success' => false, 'message' => 'শুধু Super Admin।']);
        $q = trim((string)input_str('q', ''));
        if (mb_strlen($q) < 2) json_response(['success' => true, 'users' => []]);
        $like = '%' . $q . '%';
        $rows = $this->db->all("SELECT `Id`, `FullName`, `UserName`, `Role`, `ProfileImageLink` FROM `Users` WHERE `Role` <> 'Admin' AND `IsActive` = 1
            AND (`FullName` LIKE :a OR `UserName` LIKE :b OR `Email` LIKE :c OR `MobileNumber` LIKE :d) ORDER BY `Id` DESC LIMIT 12", ['a' => $like, 'b' => $like, 'c' => $like, 'd' => $like]);
        json_response(['success' => true, 'users' => array_map(function ($u) {
            $n = !is_blank($u->FullName) ? (string)$u->FullName : (string)$u->UserName;
            return ['id' => (int)$u->Id, 'name' => $n, 'user' => (string)$u->UserName, 'role' => (string)$u->Role === 'Teacher' ? 'Teacher' : 'Student', 'photo' => (string)($u->ProfileImageLink ?? ''), 'initials' => initials($n, 'U')];
        }, $rows)]);
    }

    /** GET /Chat/FindTeacher?q= — প্যাকেজ নেওয়া শিক্ষার্থী: নাম / ইউজারনেম / ইমেইল / Teacher ID দিয়ে টিচার খোঁজা (যোগাযোগের তথ্য ফেরত দেয় না) */
    public function FindTeacher(): void
    {
        $this->me(true);
        if (current_role() !== 'User') json_response(['success' => false, 'message' => 'শুধু শিক্ষার্থীরা টিচার খুঁজতে পারবেন।']);
        $q = trim((string)input_str('q', ''));
        if (mb_strlen($q) < 2) json_response(['success' => true, 'teachers' => []]);
        $base = "SELECT DISTINCT u.`Id`, u.`FullName`, u.`UserName`, u.`ProfileImageLink` FROM `Users` u JOIN `TeacherRequests` r ON r.`UserId` = u.`Id` AND r.`Status` = 'Approved'
            WHERE u.`Role` = 'Teacher' AND u.`IsActive` = 1 AND ";
        if (preg_match('/^\s*(?:tch)?\s*-?\s*(\d{4,})\s*$/i', $q, $m)) {
            $rows = $this->db->all($base . "r.`Id` = :rid LIMIT 5", ['rid' => (int)$m[1] - 1000]);
        } elseif (filter_var($q, FILTER_VALIDATE_EMAIL)) {
            $rows = $this->db->all($base . "LOWER(u.`Email`) = :e LIMIT 5", ['e' => mb_strtolower($q)]);  // ইমেইল পুরোটা মিললেই — আংশিক না
        } else {
            $like = '%' . ltrim($q, '@') . '%';
            $rows = $this->db->all($base . "(u.`FullName` LIKE :a OR u.`UserName` LIKE :b) ORDER BY u.`Id` DESC LIMIT 12", ['a' => $like, 'b' => $like]);
        }
        $out = [];
        foreach ($rows as $u) {
            $id = (int)$u->Id;
            if ($this->db->GetActiveSuspension($id)) continue;
            $n = !is_blank($u->FullName) ? (string)$u->FullName : (string)$u->UserName;
            $out[] = ['id' => $id, 'name' => $n, 'user' => (string)$u->UserName, 'code' => teacher_code($id), 'photo' => (string)($u->ProfileImageLink ?? ''), 'initials' => initials($n, 'T'), 'open' => true];
        }
        json_response(['success' => true, 'teachers' => $out]);
    }

    /** POST /Chat/AdminStart (userId) — Super Admin যেকোনো ইউজারের সাথে চ্যাট খোলে (প্যাকেজ লাগে না) */
    public function AdminStart_POST(): void
    {
        $me = $this->me();
        if (!is_admin() || !admin_is_super()) redirect('/Admin/Dashboard');
        $u = $this->db->GetUserById(input_int('userId', 0));
        if (!$u || $u->Role === 'Admin' || (int)$u->Id === $me) { tempdata_set('Error', 'ইউজার পাওয়া যায়নি।'); redirect('/Chat'); }
        redirect('/Chat?c=' . $this->db->OpenDirectChat((int)$u->Id, $me));
    }

    /** GET /Chat/Messages?c=&after=&before=&read=1 */
    public function Messages(): void
    {
        $me = $this->me(true);
        $t = $this->db->GetChatThread(trim((string)input_str('c', '')), $me);
        if (!$t) json_response(['success' => false, 'closed' => true, 'message' => 'এই চ্যাটটি এখন বন্ধ।']);
        $before = input_int('before', 0);
        $msgs = $this->db->GetChatMessages($t, $before > 0 ? 0 : input_int('after', 0), $before, 50);
        if (input_int('read', 0) === 1) $this->db->MarkChatRead($t, $me);
        json_response(['success' => true, 'messages' => $this->pack($msgs, $me, $t), 'hasOlder' => $before > 0 && count($msgs) === 50,
            'seenUpTo' => $this->db->GetChatSeenUpTo($t, $me), 'classes' => $this->packClasses($t, $me)]);
    }

    /** GET /Chat/Threads */
    public function Threads(): void
    {
        $me = $this->me(true);
        json_response(['success' => true, 'threads' => $this->packThreads($this->lockThreads($this->db->GetChatThreads($me), $me))]);
    }

    /** GET /Chat/Unread */
    public function Unread(): void
    {
        $me = current_user_id();
        json_response(['success' => true, 'count' => $me === null || (current_role() === 'Admin' && !admin_is_super()) ? 0 : $this->db->CountUnreadChats((int)$me)]);
    }

    /**
     * POST /Chat/Start (teacherId) — শিক্ষার্থী যেকোনো টিচারের সাথে সরাসরি চ্যাট শুরু করে (প্যাকেজ লাগে না)
     */
    public function Start_POST(): void
    {
        $me = $this->me();
        $tid = input_int('teacherId', 0);
        $back = input_str('from', '') === 'chat' ? '/Chat' : '/Tutors/Profile/' . $tid;
        if (current_role() !== 'User') { tempdata_set('Error', 'শুধু শিক্ষার্থীরা টিচারের সাথে চ্যাট শুরু করতে পারেন।'); redirect($back); }
        $t = $tid > 0 ? $this->db->GetUserById($tid) : null;
        if (!$t || $t->Role !== 'Teacher' || !(int)$t->IsActive || $this->db->GetActiveSuspension($tid)) { tempdata_set('Error', 'এই টিচারের সাথে এখন চ্যাট করা যাচ্ছে না।'); redirect($back); }
        // Student Verification Approve না হলে চ্যাট শুরু হয় না (অ্যাডমিনের ফ্রি জোড়া বাদে)
        if (!$this->db->IsChatFree($tid, $me) && !student_has_package($me) && ($ks = $this->db->KycStatus($me, 'student')) !== 'Approved') {   // প্যাকেজ থাকলে Verification লাগে না
            tempdata_set('Error', $ks === 'Pending' ? 'আপনার Student Verification যাচাই হচ্ছে — অ্যাডমিন Approve করলেই টিচারকে মেসেজ পাঠাতে পারবেন।' : 'টিচারকে মেসেজ পাঠাতে আগে Student Verification করুন।');
            redirect('/Kyc/Student?next=' . rawurlencode($back));
        }
        redirect('/Chat?c=' . $this->db->OpenDirectChat($me, $tid));
    }

    /** POST /Chat/Send  (c, body) */
    public function Send_POST(): void
    {
        $me = $this->me(true);
        $t = $this->db->GetChatThread(trim((string)input_str('c', '')), $me);
        if (!$t) json_response(['success' => false, 'closed' => true, 'message' => 'এই চ্যাটটি বন্ধ হয়ে গেছে — আর মেসেজ পাঠানো যাবে না।']);
        // শিক্ষার্থী: Verification লাগে, প্যাকেজ ছাড়া প্রতি টিচারকে ১০টা মেসেজ
        if ($sb = chat_student_send_block($t, $me)) json_response(['success' => false, 'needPackage' => $sb[1], 'linkText' => $sb[2], 'message' => $sb[0]]);
        // প্যাকেজ ছাড়া টিচার উত্তর দিতে পারে না
        if (chat_lock_kind($t, $me) === 'teacher') json_response(['success' => false, 'needPackage' => '/Package?for=teacher', 'linkText' => 'প্যাকেজ কিনুন →', 'message' => 'চ্যাট করতে টিচার প্যাকেজ কিনুন।']);
        $body = trim(str_replace(["\r\n", "\r"], "\n", (string)input_str('body', '')));
        $body = preg_replace("/\n{4,}/", "\n\n\n", $body);
        if ($body === '') json_response(['success' => false, 'message' => 'কিছু লিখুন।']);
        // মোবাইল নম্বর, ইমেইল, লিংক, সোশ্যাল মিডিয়া, Zoom / Meet — দুই পক্ষেই বন্ধ (Super Admin এর চ্যাট বাদে)
        if (empty($t->AdminChat) && !is_admin() && ($why = chat_contact_block($body)) !== null) json_response(['success' => false, 'blocked' => true, 'message' => chat_block_message($why)]);
        if (mb_strlen($body) > self::MAX_LEN) json_response(['success' => false, 'message' => 'মেসেজ সর্বোচ্চ ' . self::MAX_LEN . ' অক্ষর হতে পারে।']);
        if ($this->db->CountRecentChatMessages($me, 60) >= 30) json_response(['success' => false, 'message' => 'খুব দ্রুত মেসেজ পাঠাচ্ছেন — একটু পর আবার চেষ্টা করুন।']);

        $id = $this->db->AddChatMessage($t, $me, $body);
        $this->pushMsg($t, $me, $body);
        // অন্যজনকে নোটিফিকেশন — শুধু প্রথম না-পড়া মেসেজে (প্রতিটা মেসেজে নয়)
        $myName = (string)(session_get('UserFullName') ?? session_get('UserName') ?? 'User');
        if ($t->Kind === 'grp') {
            // গ্রুপ: যার কাছে এটাই প্রথম না-পড়া মেসেজ, শুধু তাকে নোটিফিকেশন
            foreach ($this->db->GroupUnreadFor($t->RefId, $me) as $uid => $n) {
                if ($n === 1) $this->db->CreateNotification($uid, 'নতুন গ্রুপ মেসেজ', "$myName — {$t->OtherName}" . (chat_user_locked((int)$uid) ? ' — মেসেজ দেখতে টিচার প্যাকেজ কিনুন' : ': ' . str_preview($body, 60)), 'info', '/Chat?c=' . $t->Key, 'fa-users');
            }
        } elseif (!$this->db->HasUnreadFrom($t, $me)) {
            $this->db->CreateNotification($t->OtherId, 'নতুন মেসেজ', "$myName আপনাকে মেসেজ পাঠিয়েছেন" . (chat_recipient_locked($t, (int)$t->OtherId) ? ' — দেখতে প্যাকেজ কিনুন।' : ': ' . str_preview($body, 60)), 'info', '/Chat?c=' . $t->Key, 'fa-comment-dots');
        }
        $msgs = $this->db->GetChatMessages($t, max(0, input_int('after', 0)), 0, 50);
        json_response(['success' => true, 'id' => $id, 'messages' => $this->pack($msgs, $me, $t)]);
    }

    /** POST /Chat/CreateClass (c, title, link, date, time, duration) — শুধু এই চ্যাটের টিচার */
    public function CreateClass_POST(): void
    {
        $me = $this->me(true);
        $t = $this->db->GetChatThread(trim((string)input_str('c', '')), $me);
        if (!$t) json_response(['success' => false, 'closed' => true, 'message' => 'এই চ্যাটটি বন্ধ হয়ে গেছে।']);
        if ($t->TeacherId !== $me) json_response(['success' => false, 'message' => 'শুধু টিচার ক্লাস সেট করতে পারবেন।']);
        // Zoom / Google Meet আর না — সাইটের নিজের লাইভ ক্লাস (BigBlueButton), শুধু Premium টিচার প্যাকেজে
        if (!chat_live_allowed($t, $me)) json_response(['success' => false, 'needReq' => true, 'message' => 'লাইভ ক্লাস নিতে আগে অ্যাডমিনের কাছে রিকোয়েস্ট পাঠান — কেন লাইভ ক্লাস নিচ্ছেন আর কত ঘণ্টা লাগবে লিখুন। অ্যাডমিন ফি পাঠালে EPS এ দিলেই চালু হবে।']);
        if (!bbb_ready()) json_response(['success' => false, 'message' => 'লাইভ ক্লাসের সার্ভার এখনো চালু হয়নি — অ্যাডমিনকে জানান।']);
        $title = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)input_str('title', ''))), 0, 150);
        if ($title !== '' && ($why = chat_contact_block($title)) !== null) json_response(['success' => false, 'message' => chat_block_message($why)]);
        $platform = 'মাষ্টার মশাই লাইভ';
        $link = '#';
        $date = (string)input_str('date', ''); $time = (string)input_str('time', '');
        $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $time);
        if (!$dt || $dt->format('Y-m-d H:i') !== $date . ' ' . $time) json_response(['success' => false, 'message' => 'ক্লাসের তারিখ আর সময় দিন।']);
        if ($dt->getTimestamp() < time() - 600) json_response(['success' => false, 'message' => 'অতীতের সময়ে ক্লাস সেট করা যাবে না।']);
        if ($dt->getTimestamp() > time() + 180 * 86400) json_response(['success' => false, 'message' => '৬ মাসের বেশি পরের ক্লাস সেট করা যাবে না।']);
        $dur = input_int('duration', 60);
        if (!in_array($dur, [30, 45, 60, 90, 120], true)) $dur = 60;
        // প্যাকেজ / ফ্রি জোড়া ছাড়া — অনুমতির বাকি মিনিট থেকে কাটা যাবে
        $useMin = !teacher_live_enabled($me) && !chat_thread_free($t);
        if ($useMin && ($left = $this->db->LiveMinutesLeft($me)) < $dur) json_response(['success' => false, 'needReq' => $left <= 0, 'message' => 'আপনার লাইভ ক্লাসের অনুমতিতে আর ' . bn_num($left) . ' মিনিট বাকি — এর মধ্যে ক্লাসের সময় দিন, অথবা আরও সময়ের জন্য নতুন রিকোয়েস্ট পাঠান।']);
        if ($title === '') $title = $t->Topic !== '' ? $t->Topic . ' ক্লাস' : 'অনলাইন ক্লাস';
        if ($this->db->CountRecentChatMessages($me, 60) >= 30) json_response(['success' => false, 'message' => 'একটু পর আবার চেষ্টা করুন।']);

        $cid = $this->db->CreateChatClass($t, $me, $title, $link, $platform, $dt->format('Y-m-d H:i:s'), $dur);
        if ($useMin) { $used = $this->db->UseLiveMinutes($me, $dur); if ($used) $this->db->SetChatClassLiveUse($cid, $used); }
        $link = '/Live/Chat/' . $cid;
        $this->db->exec('UPDATE `ChatClasses` SET `Link` = :l WHERE `Id` = :i', ['l' => $link, 'i' => $cid]);
        $when = $dt->format('d M Y, h:i A');
        $this->db->AddChatMessage($t, $me, "📅 লাইভ ক্লাস: $title — $when ($platform)\n" . site_public_url() . $link, $cid);
        $this->pushMsg($t, $me, "📅 লাইভ ক্লাস: $title — $when");
        $myName = (string)(session_get('UserFullName') ?? session_get('UserName') ?? 'Teacher');
        foreach ($this->recipients($t, $me) as $uid) $this->db->CreateNotification($uid, 'নতুন অনলাইন ক্লাস 📅', "$myName $when এ \"$title\" ক্লাস সেট করেছেন ($platform)" . ($t->Kind === 'grp' ? " — গ্রুপ: {$t->OtherName}" : '') . '।', 'success', '/Chat?c=' . $t->Key, 'fa-video');
        $msgs = $this->db->GetChatMessages($t, max(0, input_int('after', 0)), 0, 50);
        json_response(['success' => true, 'messages' => $this->pack($msgs, $me, $t), 'classes' => $this->packClasses($t, $me)]);
    }

    /** POST /Chat/LiveRequest (reason, hours) — টিচার অ্যাডমিনের কাছে চ্যাট থেকে লাইভ ক্লাসের অনুমতি চায় */
    public function LiveRequest_POST(): void
    {
        $me = $this->me(true);
        if (current_role() !== 'Teacher') json_response(['success' => false, 'message' => 'শুধু টিচাররা লাইভ ক্লাসের রিকোয়েস্ট পাঠাতে পারেন।']);
        if ($open = $this->db->GetOpenLiveReq($me)) json_response(['success' => false, 'message' => $open->Status === 'FeeSent' ? 'অ্যাডমিন ফি পাঠিয়েছেন — আগে সেটা পেমেন্ট করুন।' : 'আপনার একটা রিকোয়েস্ট অ্যাডমিন দেখছেন — উত্তরের অপেক্ষা করুন।']);
        $reason = trim(preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", strip_tags((string)input_str('reason', '')))));
        if (mb_strlen($reason) < 10) json_response(['success' => false, 'field' => 'reason', 'message' => 'কেন লাইভ ক্লাস নিচ্ছেন — একটু বিস্তারিত লিখুন (অন্তত ১০ অক্ষর)।']);
        if (mb_strlen($reason) > 1500) json_response(['success' => false, 'field' => 'reason', 'message' => '১৫০০ অক্ষরের মধ্যে লিখুন।']);
        $hours = (int)input_int('hours', 0);
        if ($hours < 1 || $hours > 200) json_response(['success' => false, 'field' => 'hours', 'message' => 'কত ঘণ্টা লাইভ ক্লাস নেবেন — ১ থেকে ২০০ এর মধ্যে দিন।']);
        $this->db->CreateLiveReq($me, mb_substr($reason, 0, 1500), $hours);
        $who = (string)(session_get('UserFullName') ?: session_get('UserName'));
        foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '📡 লাইভ ক্লাসের রিকোয়েস্ট', "$who চ্যাট থেকে " . bn_num($hours) . ' ঘণ্টা লাইভ ক্লাস নিতে চান — দেখে প্লাটফর্ম ফি পাঠান।', 'info', '/Admin/LiveAccess', 'fa-video'); } catch (Throwable $e) { } }
        json_response(['success' => true, 'message' => 'রিকোয়েস্ট অ্যাডমিনের কাছে পাঠানো হয়েছে! অ্যাডমিন ফি পাঠালে নোটিফিকেশন পাবেন, তখন EPS এ পেমেন্ট করলেই লাইভ ক্লাস চালু।']);
    }

    /** POST /Chat/CancelClass (c, id) — টিচার ক্লাস বাতিল করে */
    public function CancelClass_POST(): void
    {
        $me = $this->me(true);
        $t = $this->db->GetChatThread(trim((string)input_str('c', '')), $me);
        if (!$t) json_response(['success' => false, 'closed' => true, 'message' => 'এই চ্যাটটি বন্ধ হয়ে গেছে।']);
        $c = $this->db->GetChatClass(input_int('id', 0));
        if (!$c || $t->TeacherId !== $me || $c->TeacherId !== $me || $c->Kind !== $t->Kind || $c->AppId !== $t->RefId) json_response(['success' => false, 'message' => 'ক্লাসটি পাওয়া যায়নি।']);
        if ($c->Status !== 'Cancelled') {
            $this->db->CancelChatClass($c->Id);
            // শুরু হওয়ার আগে বাতিল — অনুমতির মিনিট ফেরত
            if (strtotime((string)$c->StartsAt) > time()) { try { $this->db->RefundChatClassMinutes((int)$c->Id); } catch (Throwable $e) { } }
            $when = date('d M Y, h:i A', strtotime((string)$c->StartsAt));
            $this->db->AddChatMessage($t, $me, "❌ ক্লাস বাতিল: {$c->Title} — $when");
            $this->pushMsg($t, $me, "❌ ক্লাস বাতিল: {$c->Title} — $when");
            foreach ($this->recipients($t, $me) as $uid) $this->db->CreateNotification($uid, 'ক্লাস বাতিল', "$when এর \"{$c->Title}\" ক্লাসটি বাতিল করা হয়েছে।", 'warning', '/Chat?c=' . $t->Key, 'fa-calendar-xmark');
        }
        $msgs = $this->db->GetChatMessages($t, max(0, input_int('after', 0)), 0, 50);
        json_response(['success' => true, 'messages' => $this->pack($msgs, $me, $t), 'classes' => $this->packClasses($t, $me)]);
    }

    // ============================================================
    // ===== গ্রুপ চ্যাট — টিচার নিজের স্টুডেন্টদের নিয়ে গ্রুপ বানায় =====
    // ============================================================
    private function cleanGroupName(): string
    {
        $n = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('name', '')))), 0, 80);
        if ($n === '') json_response(['success' => false, 'message' => 'গ্রুপের নাম দিন (যেমন: HSC Physics ব্যাচ — সন্ধ্যা ৬টা)।']);
        return $n;
    }

    /** শুধু টিচারের নিজের স্টুডেন্ট (যাদের সাথে চ্যাট আছে) */
    private function pickStudents(int $me): array
    {
        $contacts = $this->db->TeacherChatContacts($me);
        return array_values(array_filter(array_map('intval', (array)($_POST['members'] ?? [])), fn($id) => isset($contacts[$id])));
    }

    /** গ্রুপটা এই টিচারের কিনা */
    private function ownGroup(int $me): Obj
    {
        $t = $this->db->GetChatThread(trim((string)input_str('c', '')), $me);
        if (!$t || $t->Kind !== 'grp') json_response(['success' => false, 'message' => 'গ্রুপটি পাওয়া যায়নি।']);
        if ($t->TeacherId !== $me) json_response(['success' => false, 'message' => 'শুধু গ্রুপের টিচার এটা করতে পারবেন।']);
        return $t;
    }

    /** POST /Chat/GroupCreate (name, members[]) */
    public function GroupCreate_POST(): void
    {
        $me = $this->me(true);
        if (current_role() !== 'Teacher') json_response(['success' => false, 'message' => 'শুধু টিচাররা গ্রুপ বানাতে পারবেন।']);
        if (!is_premium_teacher($me)) json_response(['success' => false, 'needPackage' => '/Package?for=teacher', 'message' => 'গ্রুপ বানাতে টিচার প্যাকেজ কিনুন।']);
        $name = $this->cleanGroupName();
        if (($why = chat_contact_block($name)) !== null) json_response(['success' => false, 'message' => chat_block_message($why)]);
        $ids = $this->pickStudents($me);
        if (!$ids) json_response(['success' => false, 'message' => 'অন্তত একজন স্টুডেন্ট বাছাই করুন।']);
        if ((int)$this->db->scalar('SELECT COUNT(*) FROM `ChatGroups` WHERE `TeacherId` = :t', ['t' => $me]) >= 50) json_response(['success' => false, 'message' => 'সর্বোচ্চ ৫০টি গ্রুপ বানানো যায়।']);
        $gid = $this->db->CreateChatGroup($me, $name, $ids);
        $t = $this->db->GetChatThread('g' . $gid, $me);
        $myName = (string)(session_get('UserFullName') ?? session_get('UserName') ?? 'Teacher');
        $wid = $this->db->AddChatMessage($t, $me, "👋 $myName গ্রুপটি তৈরি করেছেন। এখানে ক্লাসের মেসেজ আর অনলাইন ক্লাসের লিংক দেওয়া হবে।");
        // স্বাগত মেসেজটা "পড়া" ধরা — স্টুডেন্টরা আলাদা "গ্রুপে যোগ" নোটিফিকেশন পায়; পরের মেসেজে আবার নোটিফিকেশন যাবে
        $this->db->exec('UPDATE `ChatGroupMembers` SET `LastReadId` = :l WHERE `GroupId` = :g', ['l' => $wid, 'g' => $gid]);
        foreach ($ids as $uid) $this->db->CreateNotification($uid, 'নতুন গ্রুপে যোগ করা হয়েছে', "$myName আপনাকে \"$name\" গ্রুপে যোগ করেছেন।", 'info', '/Chat?c=g' . $gid, 'fa-users');
        json_response(['success' => true, 'redirect' => '/Chat?c=g' . $gid]);
    }

    /** GET /Chat/GroupInfo?c=g12 — সদস্য তালিকা (+ টিচারের জন্য যোগ করা যায় এমন স্টুডেন্ট) */
    public function GroupInfo(): void
    {
        $me = $this->me(true);
        $t = $this->db->GetChatThread(trim((string)input_str('c', '')), $me);
        if (!$t || $t->Kind !== 'grp') json_response(['success' => false, 'message' => 'গ্রুপটি পাওয়া যায়নি।']);
        $members = $this->db->GetChatGroupMembers($t->RefId);
        $in = array_flip(array_map(fn($u) => $u->Id, $members));
        $canAdd = $t->TeacherId === $me ? array_values(array_filter($this->db->TeacherChatContacts($me), fn($c) => !isset($in[$c->Id]))) : [];
        $map = fn($u) => ['id' => $u->Id, 'name' => $u->Name, 'photo' => $u->Photo, 'initials' => $u->Initials, 'teacher' => !empty($u->IsTeacher)];
        json_response(['success' => true, 'name' => $t->OtherName, 'owner' => $t->TeacherId === $me, 'members' => array_map($map, $members), 'canAdd' => array_map($map, $canAdd)]);
    }

    /** POST /Chat/GroupAdd (c, members[]) */
    public function GroupAdd_POST(): void
    {
        $me = $this->me(true);
        $t = $this->ownGroup($me);
        $ids = $this->pickStudents($me);
        if (!$ids) json_response(['success' => false, 'message' => 'যোগ করার জন্য স্টুডেন্ট বাছাই করুন।']);
        $n = $this->db->AddChatGroupMembers($t->RefId, $ids);
        $myName = (string)(session_get('UserFullName') ?? session_get('UserName') ?? 'Teacher');
        foreach ($ids as $uid) $this->db->CreateNotification($uid, 'নতুন গ্রুপে যোগ করা হয়েছে', "$myName আপনাকে \"{$t->OtherName}\" গ্রুপে যোগ করেছেন।", 'info', '/Chat?c=' . $t->Key, 'fa-users');
        json_response(['success' => true, 'message' => "$n জনকে যোগ করা হয়েছে।"]);
    }

    /** POST /Chat/GroupRemove (c, userId) */
    public function GroupRemove_POST(): void
    {
        $me = $this->me(true);
        $t = $this->ownGroup($me);
        $uid = input_int('userId', 0);
        if ($uid === $me) json_response(['success' => false, 'message' => 'নিজেকে সরানো যাবে না — গ্রুপ মুছে দিতে পারেন।']);
        $this->db->RemoveChatGroupMember($t->RefId, $uid);
        json_response(['success' => true, 'message' => 'সদস্য সরানো হয়েছে।']);
    }

    /** POST /Chat/GroupRename (c, name) */
    public function GroupRename_POST(): void
    {
        $me = $this->me(true);
        $t = $this->ownGroup($me);
        $this->db->RenameChatGroup($t->RefId, $this->cleanGroupName());
        json_response(['success' => true, 'message' => 'নাম বদলানো হয়েছে।']);
    }

    /** POST /Chat/GroupDelete (c) */
    public function GroupDelete_POST(): void
    {
        $me = $this->me(true);
        $t = $this->ownGroup($me);
        $this->db->DeleteChatGroup($t->RefId);
        json_response(['success' => true, 'redirect' => '/Chat']);
    }
}
