<?php
/**
 * Tutor List (Tutor Hub) — অনুমোদিত সব টিচারের তালিকা।
 *  GET /Tutors                        সেকশন আকারে (All / Premium / Top Rated / New) + পরিসংখ্যান + Tutor ID দিয়ে খোঁজা
 *  GET /Tutors/All?type=&city[]=&gender=&page= সব টিউটর — জেলা, ছেলে / মেয়ে ফিল্টার আর পেজ নম্বর সহ
 *  GET /Tutors?city=Chittagong          ওই জেলার সংখ্যা ও তালিকা — তারপর Male / Female কার্ডে চাপলে ওই জেলার ছেলে / মেয়ে টিউটর
 * "See" চাপলে টিচারের প্রোফাইল (/Profile/Show/{id}) খোলে।
 * ডাটা: Db::GetTutorDirectory() (Find Tutor পেজের মতো একই নিয়ম — সাসপেন্ড / বন্ধ অ্যাকাউন্ট দেখায় না)
 */
require_once APP_ROOT . '/app/core/tutor_filters.php';

class TutorsController extends Controller
{
    private const PER_PAGE = 16;
    /** বাংলাদেশের ৬৪ জেলা (KYC ফর্মের তালিকা) — যে জেলায় অন্তত ১ জন টিউটর আছে শুধু সেটার চিপ দেখায়।
     *  Chattogram এর বদলে "Chittagong" রাখা হয়েছে, যাতে আগের লিংক (?city=Chittagong) কাজ করে। */
    public const CITIES = ['Dhaka', 'Chittagong', 'Khulna', 'Gazipur', 'Narayanganj', 'Sylhet', 'Cumilla', 'Barishal', 'Rajshahi', 'Rangpur', 'Mymensingh',
        'Bagerhat', 'Bandarban', 'Barguna', 'Bhola', 'Bogura', 'Brahmanbaria', 'Chandpur', 'Chapainawabganj', 'Chuadanga', "Cox's Bazar", 'Dinajpur',
        'Faridpur', 'Feni', 'Gaibandha', 'Gopalganj', 'Habiganj', 'Jamalpur', 'Jashore', 'Jhalokathi', 'Jhenaidah', 'Joypurhat', 'Khagrachhari',
        'Kishoreganj', 'Kurigram', 'Kushtia', 'Lakshmipur', 'Lalmonirhat', 'Madaripur', 'Magura', 'Manikganj', 'Meherpur', 'Moulvibazar', 'Munshiganj',
        'Naogaon', 'Narail', 'Narsingdi', 'Natore', 'Netrokona', 'Nilphamari', 'Noakhali', 'Pabna', 'Panchagarh', 'Patuakhali', 'Pirojpur', 'Rajbari',
        'Rangamati', 'Satkhira', 'Shariatpur', 'Sherpur', 'Sirajganj', 'Sunamganj', 'Tangail', 'Thakurgaon'];
    public const TYPES = [
        'all' => 'All Tutors', 'premium' => 'Premium Tutors', 'top' => 'Top Rated Tutors', 'new' => 'New Tutors',
    ];

    /** ধরন অনুযায়ী টিউটর বাছাই */
    private function ofType(array $tutors, string $type): array
    {
        switch ($type) {
            case 'premium': return array_values(array_filter($tutors, fn($t) => $t->IsPremium));
            case 'top':
                $r = array_values(array_filter($tutors, fn($t) => $t->TotalReviews > 0));
                usort($r, fn($a, $b) => [$b->Rating, $b->TotalReviews] <=> [$a->Rating, $a->TotalReviews]);
                return $r;
            case 'new':
                $r = $tutors;
                usort($r, fn($a, $b) => strcmp((string)$b->JoinedAt, (string)$a->JoinedAt));
                return $r;
        }
        return $tutors;
    }

    /** Tutor এর শহর এই জেলাগুলোর কোনোটার সাথে মিলে কিনা (Chattogram = Chittagong, Comilla = Cumilla ইত্যাদি) */
    public static function cityMatches(object $t, array $cities): bool
    {
        if (!$cities) return true;
        $hay = mb_strtolower($t->City . ' ' . $t->Location);
        // একই জেলার পুরোনো / অন্য বানান
        $alias = ['chittagong' => ['chittagong', 'chattogram'], 'cumilla' => ['cumilla', 'comilla'], 'barishal' => ['barishal', 'barisal'], 'narayanganj' => ['narayanganj', 'narayangonj'],
            'bogura' => ['bogura', 'bogra'], 'jashore' => ['jashore', 'jessore'], "cox's bazar" => ["cox's bazar", 'coxs bazar', 'cox bazar', 'coxsbazar'],
            'moulvibazar' => ['moulvibazar', 'maulvibazar', 'moulvi bazar'], 'jhalokathi' => ['jhalokathi', 'jhalokati'], 'netrokona' => ['netrokona', 'netrakona'],
            'khagrachhari' => ['khagrachhari', 'khagrachari'], 'chapainawabganj' => ['chapainawabganj', 'chapai nawabganj', 'nawabganj'],
            'brahmanbaria' => ['brahmanbaria', 'b.baria'], 'lakshmipur' => ['lakshmipur', 'laxmipur'], 'gaibandha' => ['gaibandha'], 'rangamati' => ['rangamati']];
        foreach ($cities as $c) {
            foreach ($alias[mb_strtolower($c)] ?? [mb_strtolower($c)] as $a) if ($a !== '' && str_contains($hay, $a)) return true;
        }
        return false;
    }

    /** GET /Tutors */
    public function Index(): void
    {
        $all = $this->db->GetTutorDirectory();
        // জেলা বাছাই (চিপে চাপলে) — তাহলে নিচের সংখ্যা আর তালিকা শুধু ওই জেলার
        $city = (string)input_str('city', '');
        if (!in_array($city, self::CITIES, true)) $city = '';
        $tutors = $city !== '' ? array_values(array_filter($all, fn($t) => self::cityMatches($t, [$city]))) : $all;
        // Tutor ID (যেমন TCH-1024 বা 1024) অথবা নাম দিয়ে খোঁজা
        $raw = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)input_str('tid', ''))), 0, 60);
        $tid = strtoupper($raw);
        $tidError = '';
        $nameHits = [];
        $isId = $tid !== '' && preg_match('/^(?:TCH-?)?\d{1,7}$/', $tid);
        if ($raw !== '' && !$isId) {
            // নাম দিয়ে — নামের যেকোনো অংশ (বড়/ছোট হাতের অক্ষর, ডট বাদ দিয়ে)
            $norm = fn($s) => mb_strtolower(preg_replace('/[.\s]+/u', ' ', trim((string)$s)));
            $needle = $norm($raw);
            foreach ($all as $t) if ($needle !== '' && str_contains($norm($t->FullName), $needle)) $nameHits[] = $t;
            pixel_track('Search', ['search_string' => $raw, 'content_category' => 'Tutor Name']);
            if (!$nameHits) $tidError = "“{$raw}” নামে কোনো টিউটর পাওয়া যায়নি।";
        }
        if ($isId) {
            if (preg_match('/^(?:TCH-?)?(\d{1,7})$/', $tid, $m)) {
                // এই পেজেই টিউটরের কার্ড দেখায় (প্রোফাইলে নিয়ে যায় না)
                foreach ($all as $t) if ($t->TutorId === 'TCH-' . $m[1]) { $nameHits[] = $t; break; }
            }
            if (!$nameHits) $tidError = "“{$tid}” আইডির কোনো টিউটর পাওয়া যায়নি।";
            pixel_track('Search', ['search_string' => $tid, 'content_category' => 'Tutor ID']);
        }
        $male = count(array_filter($tutors, fn($t) => strcasecmp($t->Gender, 'Male') === 0));
        $female = count(array_filter($tutors, fn($t) => strcasecmp($t->Gender, 'Female') === 0));
        $cityCounts = [];
        foreach (self::CITIES as $c) {
            $n = count(array_filter($all, fn($t) => self::cityMatches($t, [$c])));
            if ($n > 0) $cityCounts[$c] = $n;
        }
        arsort($cityCounts);
        $sections = [];
        foreach (self::TYPES as $k => $label) {
            $list = array_slice($this->ofType($tutors, $k), 0, 12);
            if ($list) $sections[$k] = ['title' => $label, 'tutors' => $list];
        }
        $facets = tf_facets($this->db, $all);
        $this->view(null, $sections, [
            'F' => tf_blank(), 'Counts' => tf_counts($facets, tf_blank()), 'AreaCounts' => [], 'AllCount' => count($facets),
            'Total' => count($tutors), 'Male' => $male, 'Female' => $female, 'Cities' => $cityCounts, 'City' => $city,
            'Tid' => $raw, 'TidError' => $tidError, 'NameHits' => $nameHits,
        ]);
    }

    /** ফিল্টার চালানো — [ধরন অনুযায়ী সব, facets, ফিল্টার, ফল] */
    private function filtered(string $type): array
    {
        $dir = $this->db->GetTutorDirectory();
        $facets = tf_facets($this->db, $dir);
        $base = $this->ofType($dir, $type);
        $f = tf_read();
        // "Premium / New / Top" তালিকায় নিজের সাজানো থাকে — অন্য কিছু বাছাই না করলে
        $res = tf_apply($base, $facets, $type !== 'all' && $f['sort'] === 'rec' ? ['sort' => 'keep'] + $f : $f);
        if ($type !== 'all' && $f['sort'] === 'rec') { $ids = array_flip(array_map(fn($t) => (int)$t->UserId, $res)); $res = array_values(array_filter($base, fn($t) => isset($ids[(int)$t->UserId]))); }
        $sub = array_intersect_key($facets, array_flip(array_map(fn($t) => (int)$t->UserId, $base)));
        return [$sub, $f, $res];
    }

    /** GET /Tutors/All?type=all&dist[]=Dhaka&cls[]=ssc&sal[]=3to5&page=2 — ফিল্টার সহ সব টিউটর */
    public function All(): void
    {
        $type = (string)input_str('type', 'all');
        if (!isset(self::TYPES[$type])) $type = 'all';
        [$facets, $f, $tutors] = $this->filtered($type);
        $total = count($tutors);
        $active = tf_active_count($f);
        if ($active && input_int('page', 1) <= 1) pixel_track('Search', ['search_string' => implode(', ', array_merge($f['dist'], $f['area'], $f['sub'])), 'content_category' => self::TYPES[$type]]);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, input_int('page', 1)));
        $title = $f['gender'] !== '' && $type === 'all' && $active === 1 ? ucfirst($f['gender']) . ' Tutors' : self::TYPES[$type];
        $this->view(null, array_slice($tutors, ($page - 1) * self::PER_PAGE, self::PER_PAGE), [
            'Type' => $type, 'Title' => $title, 'F' => $f, 'Active' => $active, 'Page' => $page, 'Pages' => $pages, 'Total' => $total,
            'Counts' => tf_counts($facets, $f), 'AreaCounts' => tf_area_counts($facets, $f, $f['dist']), 'All' => count($facets),
        ]);
    }

    /** GET /Tutors/Count?...(একই ফিল্টার) — ফিল্টার বদলালে সাথে সাথে কতজন, প্রতিটা অপশনে কতজন, বাছাই করা জেলার এলাকা */
    public function Count(): void
    {
        $type = (string)input_str('type', 'all');
        if (!isset(self::TYPES[$type])) $type = 'all';
        [$facets, $f, $tutors] = $this->filtered($type);
        json_response(['success' => true, 'n' => count($tutors), 'counts' => tf_counts($facets, $f), 'areas' => tf_area_counts($facets, $f, $f['dist'])]);
    }

    /** GET /Tutors/Profile/{userId} — টিচারের পূর্ণ ডিটেইলস (লগইন ছাড়াও দেখা যায়; ফোন / ইমেইল / ঠিকানা দেখায় না) */
    public function Profile(): void
    {
        $uid = input_int('id', 0);
        $me = current_user_id();
        $isOwner = $me !== null && (int)$me === $uid;
        $isAdmin = is_admin();
        $all = $this->db->GetTutorDirectory();
        $t = null;
        foreach ($all as $x) if ($x->UserId === $uid) { $t = $x; break; }
        $user = $this->db->GetUserById($uid);
        // অ্যাডমিন টিচার আবেদন যাচাইয়ের সময় (এখনো টিচার না) পুরো ফর্ম দেখতে পারেন
        if (!$user || ($user->Role !== 'Teacher' && !($isAdmin && $this->db->HasTeacherDetails($uid)))) not_found('এই টিউটরকে পাওয়া যায়নি।');
        if (!$t && !$isOwner && !$isAdmin) not_found('এই টিউটরের প্রোফাইল এখন দেখা যাচ্ছে না।');
        if (!$t) { // মালিক / অ্যাডমিন — তালিকায় না থাকলেও (যেমন সাবস্ক্রিপশন নেই) দেখতে পারবে
            $name = !is_blank($user->FullName) ? (string)$user->FullName : (string)$user->UserName;
            $t = obj(['UserId' => $uid, 'TutorId' => '', 'FullName' => $name, 'Initials' => initials($name, 'T'), 'PhotoUrl' => (string)($user->ProfileImageLink ?? ''),
                'Institution' => 'Not specified', 'Subjects' => [], 'Classes' => [], 'Mediums' => [], 'City' => '', 'Location' => '', 'ExperienceYears' => 0,
                'MonthlyFee' => 0, 'AvailableTime' => '', 'About' => '', 'IsPremium' => false, 'IsTopRated' => false, 'Gender' => (string)($user->Gender ?? ''), 'TeachingMode' => '']);
        }
        if (!$isOwner && $me !== null && current_role() !== 'Admin') $this->db->RecordProfileView($uid, (int)$me);
        if (!$isOwner) pixel_track('ViewContent', ['content_type' => 'tutor', 'content_ids' => [(string)$uid], 'content_name' => (string)$t->FullName]);
        // নিজে বা অ্যাডমিন দেখলে গোনা হয় না
        if ($isOwner || $isAdmin) { $this->db->EnsureTeacherDetailsTable(); $views = (int)$this->db->scalar('SELECT COALESCE(MAX(`PageViews`), 0) FROM `TeacherDetails` WHERE `UserId` = :u', ['u' => $uid]); }
        else $views = $this->db->BumpTeacherPageViews($uid);

        // একই শহর বা একই বিষয়ের অন্য টিউটর
        $related = [];
        foreach ($all as $x) {
            if ($x->UserId === $uid) continue;
            $score = ($t->City !== '' && strcasecmp($x->City, $t->City) === 0 ? 2 : 0) + count(array_intersect(array_map('mb_strtolower', $x->Subjects), array_map('mb_strtolower', $t->Subjects)));
            if ($score > 0) $related[] = [$score, $x];
        }
        usort($related, fn($a, $b) => $b[0] <=> $a[0]);
        $related = array_map(fn($r) => $r[1], array_slice($related, 0, 8));
        if (count($related) < 4) foreach ($all as $x) { if (count($related) >= 8) break; if ($x->UserId !== $uid && !in_array($x, $related, true)) $related[] = $x; }

        $cv = '';
        try { $cv = (string)$this->db->scalar("SELECT `CvLink` FROM `TeacherRequests` WHERE `UserId` = :u AND `Status` = 'Approved' ORDER BY `Id` DESC LIMIT 1", ['u' => $uid]); } catch (Throwable $e) { }
        $lastSeen = null;
        try { $lastSeen = $this->db->GetTeacherIntro($uid)->LastSeenAt; } catch (Throwable $e) { }

        $this->view(null, $t, [
            'User' => $user, 'D' => $this->db->GetTeacherDetails($uid), 'IsOwner' => $isOwner, 'IsAdmin' => $isAdmin, 'Views' => $views,
            'Related' => $related, 'Stats' => $this->db->TeacherPlatformStats($uid), 'Cv' => preg_match('#^https?://#i', $cv) ? $cv : '',
            'Reviews' => $this->db->GetTeacherReviews($uid, 30), 'RStats' => $this->db->TeacherReviewStats($uid),
            'CanReview' => $me !== null && !$isOwner && current_role() !== 'Admin' && $this->db->CanReviewTeacher((int)$me, $uid),
            'MyReview' => $me !== null ? $this->db->GetMyTeacherReview($uid, (int)$me) : null,
            'Saved' => $me !== null && !$isOwner ? $this->db->IsSaved((int)$me, 'tutor', $uid) : false,
            'LastSeen' => $lastSeen,
        ]);
    }
}
