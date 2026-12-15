<?php
/**
 * মোবাইল অ্যাপের API (Flutter) — সব উত্তর JSON
 *
 * লগইন: অ্যাপ WebView এ সাইটের আসল লগইন পেজ খোলে (/Account/Login?returnUrl=/Api/AppLogin) —
 *       OTP, ডিভাইস লক, Suspend সব আগের মতো কাজ করে। লগইন হলে /Api/AppLogin টোকেন বানিয়ে
 *       mashtermoshai://auth?token=... তে পাঠায়, অ্যাপ টোকেনটা রেখে দেয়।
 * এরপর প্রতিটা রিকোয়েস্টে হেডার: X-App-Token: <token>  (app/core/app_api.php)
 *
 *  GET  /Api/Ping                       সাইটের নাম, লোগো (লগইন লাগে না)
 *  GET  /Api/AppLogin                   (WebView, কুকি দিয়ে লগইন থাকা অবস্থায়) → mashtermoshai://auth?token=
 *  POST /Api/Logout                     এই ফোনের টোকেন বাতিল
 *  GET  /Api/Me                         নিজের তথ্য + না-পড়া নোটিফিকেশন / চ্যাট
 *  GET  /Api/Home                       হোমের সংখ্যা, নতুন টিউশন, টিউটর
 *  GET  /Api/Tutors?q=&type=&page=      টিউটর তালিকা (all | premium | top | new)
 *  GET  /Api/Circulars?q=&page=         টিউশন সার্কুলার
 *
 * অ্যাপ সাইটের আগের JSON এন্ডপয়েন্টও সরাসরি ব্যবহার করে:
 *  /Chat/Threads, /Chat/Messages, /Chat/Send, /Notification/GetNotifications, /Notification/MarkAllAsRead,
 *  /Tuition/ApplyCircular, /Chat/Unread
 * শিক্ষকের যোগাযোগের তথ্য (ফোন / ইমেইল / ঠিকানা) এখানে কখনো পাঠানো হয় না।
 */
class ApiController extends Controller
{
    private const PER_PAGE = 20;

    private function need(): int
    {
        $me = current_user_id();
        if ($me === null) json_response(['success' => false, 'auth' => false, 'message' => 'আগে লগইন করুন।'], 401);
        return (int)$me;
    }

    /** GET /Api/Ping */
    public function Ping(): void
    {
        $s = site_settings();
        json_response(['success' => true, 'name' => (string)($s->SiteName ?? 'Mashter Moshai'), 'logo' => app_abs_url($s->GetNavbarLogo()),
            'minVersion' => 1, 'time' => date('c')]);
    }

    /** GET /Api/AppLogin — WebView এ লগইন শেষ হলে এখানে আসে; টোকেন বানিয়ে অ্যাপে ফেরত পাঠায় */
    public function AppLogin(): void
    {
        $me = current_user_id();
        if ($me === null) redirect('/Account/Login?returnUrl=' . rawurlencode('/Api/AppLogin'));
        $tok = $this->db->CreateRememberToken((int)$me, APP_TOKEN_DAYS);
        // WebView ও যেন লগইন থাকে — একই টোকেন কুকিতে
        remember_cookie_set($tok, time() + APP_TOKEN_DAYS * 86400);
        header('Cache-Control: no-store');
        header('Location: ' . APP_SCHEME . '://auth?token=' . rawurlencode($tok), true, 302);
        exit;
    }

    /** POST /Api/Logout */
    public function Logout_POST(): void
    {
        $tok = app_header_token();
        if ($tok !== '') $this->db->DeleteRememberToken($tok);
        $_SESSION = [];
        json_response(['success' => true]);
    }

    /** GET /Api/Me */
    public function Me(): void
    {
        $me = $this->need();
        $u = $this->db->GetUserById($me);
        if (!$u) json_response(['success' => false, 'auth' => false, 'message' => 'অ্যাকাউন্ট পাওয়া যায়নি।'], 401);
        $notif = 0; $chat = 0;
        try { $notif = (int)$this->db->GetUnreadNotificationCount($me); } catch (Throwable $e) { }
        try { $chat = (int)$this->db->CountUnreadChats($me); } catch (Throwable $e) { }
        $role = (string)$u->Role;
        json_response(['success' => true, 'user' => [
            'id' => (int)$u->Id, 'name' => (string)($u->FullName ?: $u->UserName), 'username' => (string)$u->UserName,
            'email' => (string)$u->Email, 'role' => $role, 'isTeacher' => $role === 'Teacher', 'isAdmin' => $role === 'Admin',
            'photo' => app_abs_url($u->ProfileImageLink ?? ''), 'initials' => initials((string)($u->FullName ?: $u->UserName), 'U'),
            'dashboard' => $role === 'Teacher' ? '/Teacher/TeacherDashboard' : ($role === 'Admin' ? '/Admin/Dashboard' : '/User/Dashboard'),
        ], 'unread' => ['notifications' => $notif, 'chats' => $chat]]);
    }

    /** GET /Api/Home */
    public function Home(): void
    {
        $n = ['all' => 0, 'tch' => 0, 'stu' => 0];
        try {
            foreach ($this->db->all('SELECT `Role`, COUNT(*) AS N FROM `Users` GROUP BY `Role`') as $r) {
                $n['all'] += (int)$r->N;
                if ($r->Role === 'Teacher') $n['tch'] += (int)$r->N;
                elseif ($r->Role !== 'Admin') $n['stu'] += (int)$r->N;
            }
        } catch (Throwable $e) { }
        $feed = ['posts' => []];
        try { $feed = $this->db->GetCircularFeed(['location' => '', 'class' => '', 'subject' => '', 'medium' => [], 'type' => [], 'q' => ''], 'recent', current_user_id(), 6); } catch (Throwable $e) { }
        $tutors = $this->ofType($this->directory(), 'premium');
        if (count($tutors) < 8) $tutors = array_merge($tutors, array_slice($this->ofType($this->directory(), 'top'), 0, 8));
        $seen = []; $tutors = array_values(array_filter($tutors, function ($t) use (&$seen) { if (isset($seen[$t->UserId])) return false; return $seen[$t->UserId] = true; }));
        json_response(['success' => true,
            'counts' => ['users' => $n['all'], 'teachers' => $n['tch'], 'students' => $n['stu']],
            'circulars' => array_map([$this, 'packCircular'], $feed['posts']),
            'tutors' => array_map([$this, 'packTutor'], array_slice($tutors, 0, 8)),
        ]);
    }

    /** GET /Api/Tutors?q=&type=&page= */
    public function Tutors(): void
    {
        $type = (string)input_str('type', 'all');
        $list = $this->ofType($this->directory(), in_array($type, ['all', 'premium', 'top', 'new'], true) ? $type : 'all');
        $q = mb_strtolower(trim((string)input_str('q', '')));
        if ($q !== '') {
            $list = array_values(array_filter($list, function ($t) use ($q) {
                $hay = mb_strtolower(implode(' ', [$t->FullName, $t->TutorId, implode(' ', (array)$t->Subjects), $t->Location, implode(' ', (array)$t->Classes)]));
                foreach (preg_split('/\s+/u', $q) as $w) if ($w !== '' && !str_contains($hay, $w)) return false;
                return true;
            }));
        }
        $total = count($list);
        $page = max(1, (int)input_int('page', 1));
        json_response(['success' => true, 'total' => $total, 'page' => $page, 'hasMore' => $page * self::PER_PAGE < $total,
            'tutors' => array_map([$this, 'packTutor'], array_slice($list, ($page - 1) * self::PER_PAGE, self::PER_PAGE))]);
    }

    /** GET /Api/Circulars?q=&page= */
    public function Circulars(): void
    {
        $page = max(1, min(10, (int)input_int('page', 1)));
        $f = ['location' => '', 'class' => '', 'subject' => '', 'medium' => [], 'type' => [], 'q' => mb_substr(trim((string)input_str('q', '')), 0, 80)];
        $feed = ['posts' => [], 'total' => 0];
        try { $feed = $this->db->GetCircularFeed($f, 'recent', current_user_id(), self::PER_PAGE * $page); } catch (Throwable $e) { error_log('[api circulars] ' . $e->getMessage()); }
        $posts = array_slice($feed['posts'], ($page - 1) * self::PER_PAGE, self::PER_PAGE);
        $applied = [];
        $me = current_user_id();
        if ($me !== null && current_role() === 'Teacher' && $posts) {
            try {
                $ids = implode(',', array_map(fn($p) => (int)$p->Id, $posts));
                foreach ($this->db->all("SELECT `PostId` FROM `TuitionCircularApplications` WHERE `TeacherId` = :t AND `PostId` IN ($ids)", ['t' => (int)$me]) as $r) $applied[(int)$r->PostId] = true;
            } catch (Throwable $e) { }
        }
        json_response(['success' => true, 'total' => (int)$feed['total'], 'page' => $page,
            'hasMore' => $page < 10 && $page * self::PER_PAGE < (int)$feed['total'],
            'canApply' => current_role() === 'Teacher',
            'circulars' => array_map(fn($p) => $this->packCircular($p) + ['applied' => isset($applied[(int)$p->Id])], $posts)]);
    }

    // ------------------------------------------------------------------

    private function directory(): array
    {
        static $d = null;
        if ($d === null) { try { $d = $this->db->GetTutorDirectory(); } catch (Throwable $e) { $d = []; } }
        return $d;
    }

    /** Tutors পেজের মতো একই বাছাই */
    private function ofType(array $tutors, string $type): array
    {
        switch ($type) {
            case 'premium': return array_values(array_filter($tutors, fn($t) => !empty($t->IsPremium)));
            case 'top':
                $r = array_values(array_filter($tutors, fn($t) => (int)$t->TotalReviews > 0));
                usort($r, fn($a, $b) => [$b->Rating, $b->TotalReviews] <=> [$a->Rating, $a->TotalReviews]);
                return $r;
            case 'new':
                $r = $tutors;
                usort($r, fn($a, $b) => strcmp((string)($b->JoinedAt ?? ''), (string)($a->JoinedAt ?? '')));
                return $r;
        }
        return $tutors;
    }

    /** টিউটর কার্ড — শুধু ওয়েবের কার্ডে যা দেখা যায় (যোগাযোগের তথ্য নেই) */
    private function packTutor($t): array
    {
        return [
            'userId' => (int)$t->UserId, 'tutorId' => (string)$t->TutorId, 'name' => (string)$t->FullName, 'initials' => (string)$t->Initials,
            'photo' => app_abs_url((string)$t->PhotoUrl), 'locked' => !empty($t->Locked),
            'subjects' => array_slice(array_values((array)$t->Subjects), 0, 5), 'classes' => array_slice(array_values((array)$t->Classes), 0, 4),
            'location' => (string)$t->Location, 'institution' => (string)$t->Institution, 'mode' => (string)$t->TeachingMode,
            'experience' => (int)$t->ExperienceYears, 'feeMin' => (int)$t->MonthlyFee, 'feeMax' => (int)$t->FeeMax,
            'rating' => round((float)$t->Rating, 1), 'reviews' => (int)$t->TotalReviews,
            'premium' => !empty($t->IsPremium), 'topRated' => !empty($t->IsTopRated),
            'url' => '/Tutors/Profile/' . (int)$t->UserId,
        ];
    }

    private function packCircular($p): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($p->Content ?? ''))));
        return [
            'id' => (int)$p->Id, 'title' => (string)($p->Title ?? ''), 'text' => mb_strimwidth($text, 0, 500, '…'),
            'class' => (string)($p->ClassLevel ?? ''), 'subjects' => (string)($p->Subjects ?? ''), 'area' => (string)($p->PreferredArea ?? ''),
            'budget' => (string)($p->Budget ?? ''), 'medium' => (string)($p->Medium ?? ''), 'type' => (string)($p->TuitionType ?? ''),
            'image' => app_abs_url((string)($p->ImageUrl ?? '')), 'author' => (string)($p->UserFullName ?? ''),
            'views' => (int)($p->ViewCount ?? 0), 'comments' => (int)($p->CommentCount ?? 0), 'likes' => (int)($p->LikeCount ?? 0),
            'ago' => function_exists('time_ago') ? time_ago((string)$p->CreatedAt) : (string)$p->CreatedAt,
            'url' => '/Tuition/Circular#circular-post-' . (int)$p->Id,
        ];
    }
}
