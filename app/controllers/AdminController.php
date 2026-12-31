<?php
class AdminController extends Controller
{
    private const IMAGE_EXTS = ['.jpg', '.jpeg', '.png', '.gif', '.webp'];

    /** পেজ অ্যাকশনের জন্য: Admin না হলে Login এ পাঠায়; অনুমতি না থাকলে "অনুমতি নেই" পেজ */
    private function requireAdminPage(): void
    {
        if (!is_admin()) $this->redirectToAction('Login', 'Account');
        $rule = admin_action_rule($this->actionName());
        if (!admin_can($rule)) {
            http_response_code(403);
            $this->view('Admin/NoAccess', null, ['Rule' => $rule]);
        }
    }

    /** JSON অ্যাকশনের জন্য — অনুমতি যাচাই + POST হলে Activity Log এ লেখা */
    private function requireAdminJson(): void
    {
        if (!is_admin()) json_response(['success' => false, 'message' => 'Unauthorized']);
        $action = $this->actionName();
        $rule = admin_action_rule($action);
        if (!admin_can($rule)) {
            json_response(['success' => false, 'message' => $rule === 'super' ? 'এই কাজটা শুধু Super Admin করতে পারেন।' : 'এই কাজের অনুমতি আপনার নেই — Super Admin এর সাথে যোগাযোগ করুন।']);
        }
        if (is_post() && !isset($this->logged)) { $this->logged = true; $this->logActivity($action); }
    }

    private bool $logged;

    private function actionName(): string { return (string)($GLOBALS['__route']['action'] ?? ''); }

    /** Activity Log: কাজের নাম (বাংলায়) + কোন id / কী */
    private function logActivity(string $action): void
    {
        $labels = [
            'ApprovePayment' => 'পেমেন্ট Approve', 'RejectPayment' => 'পেমেন্ট Reject', 'DeletePayment' => 'পেমেন্ট মুছেছেন',
            'ProcessTeacherRequest' => 'টিচার আবেদন প্রসেস', 'DeleteTeacherAccount' => 'টিচার অ্যাকাউন্ট মুছেছেন',
            'SuspendUser' => 'ইউজার Suspend', 'UnsuspendUser' => 'Suspend তুলেছেন', 'ToggleUserStatus' => 'ইউজার চালু/বন্ধ', 'DeleteUser' => 'ইউজার মুছেছেন',
            'UpdatePassword' => 'ইউজারের পাসওয়ার্ড বদল', 'EduFeedStatus' => 'Educational Feed পোস্টের স্ট্যাটাস', 'UpdateReviewStatus' => 'রিভিউ স্ট্যাটাস', 'DeleteReview' => 'রিভিউ মুছেছেন',
            'SavePackage' => 'প্যাকেজ সেভ', 'DeletePackage' => 'প্যাকেজ মুছেছেন', 'TogglePackage' => 'প্যাকেজ চালু/বন্ধ', 'SetStudentPostFree' => 'শিক্ষার্থীর পোস্ট ফ্রি সুইচ',
            'SavePaymentMethod' => 'পেমেন্ট মেথড সেভ', 'SaveAgentNumbers' => 'এজেন্ট নম্বর বদল', 'SaveSubAlertDays' => 'মেয়াদ শেষের সতর্কতার দিন বদল', 'ApproveDevice' => 'নতুন ডিভাইস Accept', 'RejectDevice' => 'নতুন ডিভাইস বাতিল', 'RevokeDevice' => 'ডিভাইস লগআউট', 'SaveDeviceLock' => 'এক ডিভাইসের নিয়ম চালু/বন্ধ', 'SavePartner' => 'পার্টনার (এজেন্সি) সেভ', 'SaveReferenceOptions' => 'রেফারেন্সের অপশন সেভ', 'SaveHeroText' => 'হোম পেজের হিরো লেখা সেভ', 'SaveContactInfo' => 'Contact পেজের নম্বর/ইমেইল সেভ', 'ToggleCourse' => 'কোর্স লুকানো/দেখানো', 'KycDecide' => 'Verification Approve / বাতিল', 'KycUpdateDecide' => 'Verification এর পরিবর্তন Approve / বাতিল', 'LiveAppFee' => 'লাইভ ক্লাসের প্লাটফর্ম ফি পাঠানো', 'LiveAppDecide' => 'লাইভ ক্লাসের আবেদন Approve / বাতিল', 'ReleaseRecording' => 'লাইভ রেকর্ডিং রেকর্ডেড কোর্স হিসেবে ছাড়া', 'SaveTelegram' => 'Telegram বট যুক্ত', 'SaveTelegramEvents' => 'Telegram নোটিফিকেশন সেটিং', 'AddCoursePayout' => 'টিচারকে কোর্সের টাকা দেওয়া', 'SaveCourseSettings' => 'কোর্সের ভাগ (%) বদল', 'SaveLiveSettings' => 'লাইভ ক্লাস সার্ভার সেটিং', 'SaveAuthPage' => 'লগইন/সাইনআপ পেজের ছবি ও লেখা সেভ', 'PurgeOrphanUser' => 'মুছে ফেলা ইউজারের বাকি ডাটা মুছেছেন', 'TogglePartner' => 'পার্টনার চালু/বন্ধ', 'DeletePartner' => 'পার্টনার মুছেছেন', 'ResetPartnerToken' => 'পার্টনারের রিপোর্ট লিংক বদল', 'DeletePaymentMethod' => 'পেমেন্ট মেথড মুছেছেন', 'SavePaymentAccount' => 'পেমেন্ট অ্যাকাউন্ট নম্বর সেভ',
            'DeletePaymentAccount' => 'পেমেন্ট অ্যাকাউন্ট মুছেছেন', 'SavePaymentRules' => 'পেমেন্টের নিয়ম সেভ', 'SaveMailSettings' => 'Email (SMTP) সেটিং সেভ', 'SaveMetaPixel' => 'Meta Pixel সেটিং সেভ',
            'SaveSettings' => 'সাইট সেটিং (লোগো/রঙ/হিরো) সেভ', 'SaveHomeSections' => 'হোম সেকশন চালু/বন্ধ', 'SaveHomeCategories' => 'হোমের ক্যাটাগরি সেভ',
            'SaveCategory' => 'ক্যাটাগরি সেভ', 'DeleteCategory' => 'ক্যাটাগরি মুছেছেন', 'DeleteCategoryGroup' => 'ক্যাটাগরি গ্রুপ মুছেছেন',
            'AddNotice' => 'নোটিশ যোগ', 'EditNotice' => 'নোটিশ এডিট', 'DeleteNotice' => 'নোটিশ মুছেছেন',
            'DeleteTuitionPost' => 'টিউশন পোস্ট মুছেছেন', 'UpdateApplicationStatus' => 'টিউশন অ্যাপ্লিকেশন স্ট্যাটাস',
            'SaveAdmin' => 'অ্যাডমিন যোগ/এডিট', 'AdminSetActive' => 'অ্যাডমিন চালু/বন্ধ', 'RemoveAdmin' => 'অ্যাডমিন সরিয়েছেন', 'ResetAdminPassword' => 'অ্যাডমিনের পাসওয়ার্ড রিসেট', 'UploadAdminPhoto' => 'অ্যাডমিনের প্রোফাইল ছবি', 'RemoveAdminPhoto' => 'অ্যাডমিনের প্রোফাইল ছবি সরানো',
        ];
        if ((str_starts_with($action, 'Upload') && $action !== 'UploadAdminPhoto') || in_array($action, ['CategoryDefaultText', 'SendTestEmail', 'TestMetaPixel'], true)) return; // শুধু ছবি আপলোড/প্রিভিউ — লগ নয়
        $bits = [];
        foreach (['id', 'userId', 'postId', 'paymentId', 'status', 'which', 'name', 'email'] as $k) {
            $v = $_POST[$k] ?? null;
            if (is_string($v) && $v !== '' && mb_strlen($v) <= 80) $bits[] = $k . ': ' . $v;
        }
        $label = $labels[$action] ?? $action; $detail = implode(' · ', $bits); $db = $this->db; $uid = (int)current_user_id();
        // শুধু সফল হলে লেখা হয় (ব্যর্থ চেষ্টা লগে আসে না)
        $GLOBALS['__on_json_success'] = function () use ($db, $uid, $label, $detail) { $db->LogAdminActivity($uid, $label, $detail); };
    }

    /** সাধারণ অ্যাডমিন অন্য অ্যাডমিনের অ্যাকাউন্টে হাত দিতে পারবে না (শুধু Super Admin) */
    private function guardAdminTarget(int $userId): void
    {
        $u = $userId > 0 ? $this->db->GetUserById($userId) : null;
        if ($u && $u->Role === 'Admin' && !admin_is_super()) json_response(['success' => false, 'message' => 'অন্য অ্যাডমিনের অ্যাকাউন্ট শুধু Super Admin বদলাতে পারেন।']);
        if ($u && $u->Role === 'Admin' && (int)$u->Id === (int)current_user_id() && in_array($this->actionName(), ['ToggleUserStatus', 'SuspendUser', 'DeleteUser'], true)) {
            json_response(['success' => false, 'message' => 'নিজের অ্যাকাউন্টে এটা করা যাবে না।']);
        }
    }

    // ============================================================
    // ===== DASHBOARD =====
    // ============================================================
    public function Dashboard(): void
    {
        $this->requireAdminPage();
        $users = $this->db->GetAllUsers();
        $this->view(null, $users, [
            'Suspensions' => $this->db->GetActiveSuspensionsMap(),
            'RefMap' => $this->db->GetReferralSourceMap(),
            'PartnerMap' => $this->db->GetPartnerSignupMap(),
            'HowMap' => $this->db->GetHowHeardMap(),
            'UserCount' => count($users),
            'PendingCount' => $this->db->GetPendingTeacherRequestCount(),
        ]);
    }

    /** GET /Admin/TeacherOverview/{id?} */
    public function TeacherOverview(): void
    {
        $this->requireAdminPage();
        $all = $this->db->GetAllTeachers();
        $bag = ['AllTeachers' => $all];
        $id = input_int('id', null);
        if ($id !== null) {
            foreach ($all as $t) {
                if ($t->Id === $id) {
                    $bag['SelectedTeacher'] = $t;
                    $bag['RefSource'] = $this->db->GetReferralSource((int)$t->Id);
                    $bag['TeacherStats'] = $this->db->GetTeacherDashboardStats($t->Id);
                    $bag['PostStats'] = $this->db->GetTeacherPostStats($t->Id);
                    $bag['DirectRequests'] = $this->db->GetTeacherDirectRequests($t->FullName);
                    $bag['TuitionApps'] = $this->db->GetUserTuitionApplications($t->Id);
                    break;
                }
            }
        }
        $this->view(null, null, $bag);
    }

    /** GET /Admin/UserOverview/{id?} */
    public function UserOverview(): void
    {
        $this->requireAdminPage();
        $all = $this->db->GetAllNonAdminUsers();
        [$nf, $nt, $nr, $nm] = $this->newUserFilter();
        $bag = ['AllUsers' => $all, 'NewUsers' => $this->db->GetNewUsers($nf, $nt, $nr, $nm), 'NewF' => [$nf, $nt, $nr, $nm], 'NewOpen' => isset($_GET['nf']) || isset($_GET['new'])];
        $id = input_int('id', null);
        if ($id !== null) {
            foreach ($all as $u) {
                if ($u->Id === $id) {
                    $bag['SelectedUser'] = $u;
                    $bag['RefSource'] = $this->db->GetReferralSource((int)$u->Id);
                    $bag['UserStats'] = $this->db->GetUserOverviewStats($u->Id);
                    $bag['UserPostStats'] = $this->db->GetUserPostStats($u->Id);
                    $bag['TeachersEngaged'] = $this->db->GetTeachersEngagedWithUser($u->Id);
                    $bag['UserTuitionApps'] = $this->db->GetUserTuitionApplications($u->Id);
                    break;
                }
            }
        }
        $this->view(null, null, $bag);
    }

    /**
     * GET /Admin/StudentDistricts?by=now|home&d=জেলা — কোন জেলা থেকে কত জন শিক্ষার্থী।
     * জেলা বের হয় শিক্ষার্থীর দেওয়া তথ্য থেকে: বর্তমান = যাচাই ফর্মের জেলা/ঠিকানা → প্রোফাইলের শহর → প্রোফাইলের ঠিকানা →
     * টিউটর রিকোয়েস্ট / টিউশন পোস্টের এলাকা; গ্রামের বাড়ি = যাচাই ফর্মের স্থায়ী ঠিকানা → প্রোফাইলের স্থায়ী ঠিকানা।
     */
    public function StudentDistricts(): void
    {
        $this->requireAdminPage();
        require_once APP_ROOT . '/app/core/district_guess.php';
        $by = input_str('by', 'now') === 'home' ? 'home' : 'now';
        if (input_str('who', '') === 'teacher') { $this->teacherDistricts(); return; }
        $q = function (string $sql): array { try { return $this->db->all($sql); } catch (Throwable $e) { return []; } };
        $kyc = []; $city = []; $treq = []; $circ = [];
        foreach ($q("SELECT `UserId`, `Data`, `Status` FROM `KycRequests` WHERE `Kind` = 'student' ORDER BY `Id`") as $r) {
            $j = json_decode((string)$r->Data, true); if (is_array($j)) $kyc[(int)$r->UserId] = $j + ['_st' => (string)$r->Status];
        }
        foreach ($q("SELECT `UserId`, `City` FROM `UserProfileExtras` WHERE `City` IS NOT NULL AND `City` <> ''") as $r) $city[(int)$r->UserId] = (string)$r->City;
        foreach ($q("SELECT `StudentUserId`, `PreferredArea` FROM `TutorRequests` WHERE `StudentUserId` IS NOT NULL ORDER BY `Id`") as $r) if (trim((string)$r->PreferredArea) !== '') $treq[(int)$r->StudentUserId] = (string)$r->PreferredArea;
        foreach ($q("SELECT `UserId`, `PreferredArea` FROM `TuitionCircularPosts` ORDER BY `Id`") as $r) if (trim((string)$r->PreferredArea) !== '') $circ[(int)$r->UserId] = (string)$r->PreferredArea;

        $all = $q("SELECT `Id`, `FullName`, `UserName`, `StreetAddress`, `PermanentAddress`, `CreatedAt`, `IsActive` FROM `Users` WHERE `Role` NOT IN ('Admin', 'Teacher') ORDER BY `Id` DESC");
        $counts = []; $byDist = []; $known = 0;
        foreach ($all as $u) {
            $id = (int)$u->Id; $k = $kyc[$id] ?? [];
            $src = $by === 'now'
                ? [['যাচাই ফর্ম (বর্তমান জেলা)', (string)($k['district'] ?? ''), true], ['যাচাই ফর্ম (বর্তমান ঠিকানা)', (string)($k['presentAddress'] ?? ''), false],
                   ['প্রোফাইল (শহর)', $city[$id] ?? '', false], ['প্রোফাইল (ঠিকানা)', (string)$u->StreetAddress, false],
                   ['টিউটর রিকোয়েস্ট', $treq[$id] ?? '', false], ['টিউশন পোস্ট', $circ[$id] ?? '', false]]
                : [['যাচাই ফর্ম (স্থায়ী ঠিকানা)', (string)($k['permanentAddress'] ?? ''), false], ['প্রোফাইল (স্থায়ী ঠিকানা)', (string)$u->PermanentAddress, false]];
            $dist = ''; $from = ''; $text = '';
            foreach ($src as [$label, $val, $exact]) {
                if (trim($val) === '') continue;
                $dist = $exact ? (bd_match_district($val) ?: guess_district($val)) : guess_district($val);
                if ($dist !== '') { $from = $label; $text = $val; break; }
            }
            if ($dist === '') continue;
            $known++;
            $counts[$dist] = ($counts[$dist] ?? 0) + 1;
            $byDist[$dist][] = (object)['Id' => $id, 'Name' => (string)$u->FullName, 'UserName' => (string)$u->UserName, 'From' => $from, 'Text' => $text,
                'Joined' => (string)$u->CreatedAt, 'Active' => (int)$u->IsActive === 1, 'Kyc' => (string)($k['_st'] ?? '')];
        }
        arsort($counts);
        $sel = input_str('d', '');
        if (!isset($counts[$sel])) $sel = (string)(array_key_first($counts) ?? '');
        $this->view(null, $byDist[$sel] ?? [], ['Who' => 'student', 'By' => $by, 'Counts' => $counts, 'Sel' => $sel, 'Total' => count($all), 'Known' => $known]);
    }

    /** GET /Admin/Creators?s=Pending|Approved|Rejected — Content Creator আবেদন */
    public function Creators(): void
    {
        $this->requireAdminPage();
        $st = (string)input_str('s', '');
        if (!in_array($st, ['', 'Pending', 'Approved', 'Rejected'], true)) $st = '';
        $list = [];
        try { $list = $this->db->GetCreatorAppsAdmin($st); } catch (Throwable $e) { error_log('[creators] ' . $e->getMessage()); }
        $this->view('Creators', $list, ['S' => $st, 'Counts' => $this->db->CountCreatorApps()]);
    }

    /** POST /Admin/CreatorStatus (id, status=Approved|Rejected|Pending, note) */
    public function CreatorStatus_POST(): void
    {
        $this->requireAdminJson();
        $a = $this->db->GetCreatorAppById((int)input_int('id', 0));
        $st = (string)input_str('status', '');
        if (!$a || !in_array($st, ['Approved', 'Rejected', 'Pending'], true)) json_response(['success' => false, 'message' => 'আবেদনটি পাওয়া যায়নি।']);
        $note = mb_substr(trim((string)input_str('note', '')), 0, 300);
        $this->db->SetCreatorStatus((int)$a->Id, $st, $note);
        if ($st !== 'Pending') {
            $ok = $st === 'Approved';
            try { $this->db->CreateNotification((int)$a->UserId, $ok ? 'অভিনন্দন! আপনি এখন Content Creator' : 'Content Creator আবেদন গ্রহণ করা হয়নি',
                $ok ? 'নিয়মিত মানসম্মত শিক্ষামূলক কনটেন্ট বানান — পুরস্কার আর বিশেষ সম্মানীর সুযোগ থাকছে।' . ($note !== '' ? ' ' . $note : '')
                    : ($note !== '' ? $note : 'চাইলে আবার আবেদন করতে পারেন।'), $ok ? 'success' : 'warning', '/Creator', 'fa-photo-film'); } catch (Throwable $e) { }
        }
        json_response(['success' => true]);
    }

    /** জেলাভিত্তিক টিচার — Find Tutor এর তালিকার টিচাররা (প্রোফাইলের শহর / এলাকা থেকে জেলা) */
    private function teacherDistricts(): void
    {
        $all = $this->db->GetTutorDirectory();
        $counts = []; $byDist = []; $known = 0;
        foreach ($all as $t) {
            $dist = ''; $from = ''; $text = '';
            foreach ([['প্রোফাইল (শহর)', (string)$t->City], ['প্রোফাইল (এলাকা)', $t->Location !== 'Bangladesh' ? (string)$t->Location : '']] as [$label, $val]) {
                if (trim($val) === '') continue;
                $dist = bd_match_district($val) ?: guess_district($val);
                if ($dist !== '') { $from = $label; $text = $val; break; }
            }
            if ($dist === '') continue;
            $known++;
            $counts[$dist] = ($counts[$dist] ?? 0) + 1;
            $byDist[$dist][] = (object)['Id' => (int)$t->UserId, 'Name' => (string)$t->FullName, 'UserName' => '', 'From' => $from, 'Text' => $text,
                'Joined' => (string)$t->JoinedAt, 'Active' => true, 'Kyc' => 'Approved', 'Premium' => !empty($t->IsPremium)];
        }
        arsort($counts);
        $sel = input_str('d', '');
        if (!isset($counts[$sel])) $sel = (string)(array_key_first($counts) ?? '');
        $this->view('StudentDistricts', $byDist[$sel] ?? [], ['Who' => 'teacher', 'By' => 'now', 'Counts' => $counts, 'Sel' => $sel, 'Total' => count($all), 'Known' => $known]);
    }

    /** User Overview → নতুন ইউজার ফিল্টার: [from, to, role, mobileOnly] — ডিফল্ট গত ৭ দিন */
    private function newUserFilter(): array
    {
        $ok = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) && strtotime((string)$v) ? (string)$v : null;
        $f = $ok(input_str('nf', '')) ?? date('Y-m-d', strtotime('-6 days'));
        $t = $ok(input_str('nt', '')) ?? date('Y-m-d');
        if ($f > $t) [$f, $t] = [$t, $f];
        $r = (string)input_str('nr', '');
        return [$f, $t, in_array($r, ['teacher', 'student'], true) ? $r : '', input_str('nm', '') === '1'];
    }

    /** GET /Admin/NewUsersExcel?nf=&nt=&nr=&nm= — নতুন ইউজারদের মোবাইল নম্বর সহ তালিকা (Excel .xlsx) */
    public function NewUsersExcel(): void
    {
        $this->requireAdminPage();
        [$f, $t, $r, $m] = $this->newUserFilter();
        require_once APP_ROOT . '/app/core/xlsx.php';
        $rows = [['নতুন ইউজার — ' . date('d M Y', strtotime($f)) . ($f !== $t ? ' থেকে ' . date('d M Y', strtotime($t)) : '')
            . ($r === 'teacher' ? ' · শুধু টিচার' : ($r === 'student' ? ' · শুধু শিক্ষার্থী' : '')) . ($m ? ' · শুধু যাদের মোবাইল আছে' : '')], [],
            ['#', 'সাইনআপের তারিখ', 'নাম', 'ইউজারনেম', 'মোবাইল নম্বর', 'ইমেইল', 'টিচার / শিক্ষার্থী', 'ইমেইল ভেরিফাই', 'অ্যাকাউন্ট']];
        $i = 0;
        foreach ($this->db->GetNewUsers($f, $t, $r, $m) as $u) {
            $rows[] = [++$i, date('d M Y, h:i A', strtotime((string)$u->CreatedAt)), (string)($u->FullName ?: $u->UserName), '@' . $u->UserName, (string)($u->MobileNumber ?? ''),
                (string)($u->Email ?? ''), $u->Role === 'Teacher' ? 'Teacher' : 'Student', !empty($u->EmailVerified) ? 'হ্যাঁ' : 'না', (int)$u->IsActive ? 'চালু' : 'বন্ধ'];
        }
        if ($i === 0) $rows[] = ['এই সময়ে কোনো নতুন ইউজার নেই'];
        $rows[] = []; $rows[] = ['মোট', $i . ' জন'];
        xlsx_send('new-users-' . $f . ($f !== $t ? '-to-' . $t : ''), [['name' => 'নতুন ইউজার', 'rows' => $rows, 'bold' => [0, 2, count($rows) - 1], 'widths' => [6, 22, 26, 20, 16, 30, 16, 14, 11], 'freeze' => 3]]);
    }

    /** GET /Admin/StudentOverview/{id?} — শুধু ভেরিফাইড শিক্ষার্থীদের অ্যাক্টিভিটি */
    public function StudentOverview(): void
    {
        $this->requireAdminPage();
        $all = array_values(array_filter($this->db->GetAllNonAdminUsers(), fn($u) => role_label($u->Role, $u->Id) === 'Student'));
        $bag = ['AllUsers' => $all, 'Mode' => 'student'];
        $id = input_int('id', null);
        if ($id !== null) {
            foreach ($all as $u) {
                if ($u->Id === $id) {
                    $bag['SelectedUser'] = $u;
                    $bag['RefSource'] = $this->db->GetReferralSource((int)$u->Id);
                    $bag['UserStats'] = $this->db->GetUserOverviewStats($u->Id);
                    $bag['UserPostStats'] = $this->db->GetUserPostStats($u->Id);
                    $bag['TeachersEngaged'] = $this->db->GetTeachersEngagedWithUser($u->Id);
                    $bag['UserTuitionApps'] = $this->db->GetUserTuitionApplications($u->Id);
                    $bag['StuPackage'] = $this->db->GetUserPackageState($u->Id)['Student'] ?? null;
                    $bag['StuRequests'] = $this->db->GetStudentTutorRequests($u->Id);
                    $bag['StuCourses'] = $this->db->GetMyCourses($u->Id);
                    $bag['StuPayments'] = $this->db->GetUserPayments($u->Id);
                    break;
                }
            }
        }
        $this->view('UserOverview', null, $bag);
    }

    // ============================================================
    // ===== USER MANAGEMENT =====
    // ============================================================
    /** GET /Admin/UserDetails?id= */
    public function UserDetails(): void
    {
        $this->requireAdminJson();
        $u = $this->db->GetUserById(input_int('id', 0));
        if (!$u) json_response(['success' => false, 'message' => 'User not found']);
        $keys = ['Id', 'UserName', 'FullName', 'Email', 'Role', 'IsActive', 'MobileNumber', 'Gender', 'AgeRange', 'PrimaryDeviceType',
            'YearsOfExperience', 'AreaType', 'Country', 'StreetAddress', 'PermanentAddress', 'EducationLevel', 'CurrentStudyStatus',
            'ExamDegreeTitle', 'InstitutionName', 'PassingYear', 'IsCSEStudent', 'CvLink', 'GithubProfile', 'PortfolioLink',
            'LinkedInProfile', 'ProfileImageLink'];
        $out = [];
        foreach ($keys as $k) $out[$k] = $u->$k;
        $out['CreatedAt'] = fmt_date($u->CreatedAt, 'Y-m-d H:i');
        $out['LastLoginAt'] = $u->LastLoginAt ? fmt_date($u->LastLoginAt, 'Y-m-d H:i') : 'Never';
        // পেজের JS এগুলো সরাসরি innerHTML এ বসায় — তাই HTML-escape (XSS প্রতিরোধ)
        $out = array_map(fn($v) => is_string($v) ? e($v) : $v, $out);
        $out['JoinedVia'] = joined_via_full((int)$u->Id);   // নিজেই escape করা HTML
        json_camel(['success' => true, 'user' => $out]);
    }

    /** POST /Admin/DeleteUser */
    /**
     * POST /Admin/SuspendUser
     * duration: 1h | 1d | 2d | 3d | 7d | 30d | custom | permanent
     */
    public function SuspendUser_POST(): void
    {
        $this->requireAdminJson();
        $this->guardAdminTarget((int)input_int('id', 0));
        $id = input_int('id', 0) ?? 0;
        $user = $this->db->GetUserById($id);
        if (!$user) json_response(['success' => false, 'message' => 'User not found.']);
        if ($user->Role === 'Admin') json_response(['success' => false, 'message' => 'অ্যাডমিনকে Suspend করা যাবে না।']);

        $duration = (string)input_str('duration', '');
        $reason = trim((string)input_str('reason', ''));
        if (mb_strlen($reason) > 500) json_response(['success' => false, 'message' => 'কারণ সর্বোচ্চ ৫০০ অক্ষর।']);

        $presets = ['1h' => '+1 hour', '1d' => '+1 day', '2d' => '+2 days', '3d' => '+3 days', '7d' => '+7 days', '30d' => '+30 days'];
        $permanent = false; $until = null;
        if ($duration === 'permanent') {
            $permanent = true;
        } elseif (isset($presets[$duration])) {
            $until = date('Y-m-d H:i:s', strtotime($presets[$duration]));
        } elseif ($duration === 'custom') {
            $raw = trim((string)input_str('until', ''));
            $ts = $raw !== '' ? strtotime($raw) : false;
            if (!$ts) json_response(['success' => false, 'message' => 'সঠিক তারিখ ও সময় দিন।']);
            if ($ts <= time() + 60) json_response(['success' => false, 'message' => 'Suspend শেষের সময় এখনকার পরে হতে হবে।']);
            $until = date('Y-m-d H:i:s', $ts);
        } else {
            json_response(['success' => false, 'message' => 'সময় বেছে নিন।']);
        }

        if (!$this->db->SuspendUser($id, $until, $permanent, $reason === '' ? null : $reason, current_user_id())) {
            json_response(['success' => false, 'message' => 'Suspend করা যায়নি।']);
        }
        $when = $permanent ? 'স্থায়ীভাবে' : date('d M Y, h:i A', strtotime($until)) . ' পর্যন্ত';
        $this->db->CreateNotification($id, 'Account Suspended', "আপনার অ্যাকাউন্ট $when Suspend করা হয়েছে।" . ($reason !== '' ? ' কারণ: ' . rtrim($reason, '।.') . '।' : ''), 'danger', null, 'fa-user-slash');
        json_response(['success' => true, 'message' => ($user->FullName ?: $user->UserName) . " — $when Suspend করা হয়েছে।"]);
    }

    /** POST /Admin/UnsuspendUser */
    public function UnsuspendUser_POST(): void
    {
        $this->requireAdminJson();
        $this->guardAdminTarget((int)input_int('id', 0));
        $id = input_int('id', 0) ?? 0;
        if (!$this->db->LiftSuspension($id, current_user_id())) json_response(['success' => false, 'message' => 'এই ইউজার এখন Suspend অবস্থায় নেই।']);
        $this->db->CreateNotification($id, 'Suspension Lifted', 'আপনার অ্যাকাউন্টের Suspend তুলে নেওয়া হয়েছে। আবার স্বাগতম!', 'success', null, 'fa-user-check');
        json_response(['success' => true, 'message' => 'Suspend তুলে নেওয়া হয়েছে।']);
    }

    public function DeleteUser_POST(): void
    {
        $this->requireAdminJson();
        $this->guardAdminTarget((int)input_int('id', 0));
        $id = input_int('id', 0);
        if (!admin_is_super()) json_response(['success' => false, 'message' => 'ইউজার মুছতে পারেন শুধু Super Admin।']);
        if (current_user_id() === $id) json_response(['success' => false, 'message' => 'Cannot delete your own account']);
        try {
            if ($this->db->DeleteUser($id)) json_response(['success' => true, 'message' => 'ইউজার আর তার সব ডাটা পুরোপুরি মুছে ফেলা হয়েছে।']);
        } catch (Throwable $e) {}
        json_response(['success' => false, 'message' => 'Failed to delete user']);
    }

    /**
     * GET /Admin/DeleteUsers?q= — শুধু Super Admin:
     *  ১) মুছে ফেলা ইউজারদের রয়ে যাওয়া ডাটা ("Deleted user") — পুরোপুরি মুছে ফেলা
     *  ২) ইউজার খুঁজে অ্যাকাউন্ট + সব ডাটা মুছে ফেলা
     */
    public function DeleteUsers(): void
    {
        $this->requireAdminPage();
        $q = trim((string)input_str('q', ''));
        $found = [];
        if ($q !== '') {
            $like = '%' . mb_strtolower($q) . '%';
            $found = $this->db->all("SELECT `Id`, `UserName`, `FullName`, `Email`, `Role`, `CreatedAt`, `MobileNumber` FROM `Users` WHERE `Role` <> 'Admin' AND (LOWER(`UserName`) LIKE :l OR LOWER(`FullName`) LIKE :l2 OR LOWER(`Email`) LIKE :l3 OR `MobileNumber` LIKE :l4 OR CAST(`Id` AS CHAR) = :id) ORDER BY `Id` DESC LIMIT 30",
                ['l' => $like, 'l2' => $like, 'l3' => $like, 'l4' => '%' . $q . '%', 'id' => $q]);
        }
        $this->view(null, $this->db->FindOrphanUsers(), ['Q' => $q, 'Found' => $found]);
    }

    /** POST /Admin/PurgeOrphanUser (id | all=1) — মুছে ফেলা ইউজারের বাকি সব ডাটা মোছে (Users এ থাকলে কিছু করে না) */
    public function PurgeOrphanUser_POST(): void
    {
        $this->requireAdminJson();
        if (!admin_is_super()) json_response(['success' => false, 'message' => 'এটা শুধু Super Admin করতে পারেন।']);
        $orph = $this->db->FindOrphanUsers();
        $ids = input_bool('all') ? array_keys($orph) : [(int)input_int('id', 0)];
        $done = 0; $rows = 0;
        foreach ($ids as $id) {
            if ($id <= 0 || !isset($orph[$id])) continue;
            if ($this->db->scalar('SELECT COUNT(*) FROM `Users` WHERE `Id` = :i', ['i' => $id])) continue;   // আসল ইউজার — এখান থেকে না
            $rows += $this->db->PurgeUserData($id); $done++;
        }
        if (!$done) json_response(['success' => false, 'message' => 'মোছার মতো কিছু পাওয়া যায়নি।']);
        json_response(['success' => true, 'message' => "{$done} জন মুছে ফেলা ইউজারের সব ডাটা ({$rows}টা রেকর্ড) পুরোপুরি মুছে ফেলা হয়েছে।"]);
    }

    /** POST /Admin/ToggleUserStatus */
    public function ToggleUserStatus_POST(): void
    {
        $this->requireAdminJson();
        $this->guardAdminTarget((int)input_int('id', 0));
        $id = input_int('id', 0);
        $isActive = input_bool('isActive');
        if (current_user_id() === $id) json_response(['success' => false, 'message' => 'Cannot disable your own account']);
        if ($this->db->ToggleUserStatus($id, $isActive)) {
            if ($isActive) {
                $this->db->CreateNotification($id, '✅ Account Activated', 'Your account has been activated. You can now log in.', 'success', null, 'fa-check-circle');
            } else {
                $this->db->CreateNotification($id, '⚠️ Account Deactivated', 'Your account has been deactivated by an administrator.', 'warning', null, 'fa-exclamation-triangle');
            }
            json_response(['success' => true, 'message' => 'User status updated successfully']);
        }
        json_response(['success' => false, 'message' => 'Failed to update user status']);
    }

    /** POST /Admin/UpdatePassword */
    public function UpdatePassword_POST(): void
    {
        $this->requireAdminJson();
        $this->guardAdminTarget((int)input_int('id', 0));
        $id = input_int('id', 0);
        $pw = (string)input_str('newPassword', '');
        if (trim($pw) === '' || strlen($pw) < 6) json_response(['success' => false, 'message' => 'Password must be at least 6 characters']);
        $tu = $this->db->GetUserById((int)$id);
        if ($tu && $tu->Role === 'Admin' && ($pp = admin_password_problem($pw)) !== '') json_response(['success' => false, 'message' => $pp]);
        if ($this->db->UpdatePassword($id, $pw)) {
            $this->db->CreateNotification($id, '🔑 Password Changed', 'Your account password was changed by an administrator.', 'warning', null, 'fa-key');
            json_response(['success' => true, 'message' => 'Password updated successfully']);
        }
        json_response(['success' => false, 'message' => 'Failed to update password']);
    }

    // ============================================================
    // ===== Teacher Verification (টিচার / শিক্ষার্থীর পরিচয় যাচাই) =====
    // ============================================================
    /** GET /Admin/Kyc?k=teacher|student&s=Pending|Approved|Rejected|all */
    public function Kyc(): void
    {
        $this->requireAdminPage();
        $k = input_str('k', '') === 'student' ? 'student' : 'teacher';
        $counts = $this->db->KycCounts();
        if (input_str('k', '') === '' && $counts['teacher']['Pending'] === 0 && $counts['student']['Pending'] > 0) $k = 'student';
        $s = (string)input_str('s', 'Pending'); if (!in_array($s, ['Pending', 'Approved', 'Rejected', 'all'], true)) $s = 'Pending';
        $q = mb_substr(trim((string)input_str('q', '')), 0, 60);
        $list = $this->db->GetKycList($k, $s, $q);
        // কে কার রেফারেন্সে এসেছে — রেফারেল (ইউজারের লিংক/কোড) আর এজেন্সি (পার্টনার) লিংক/কোড
        $refMap = $this->db->GetReferralSourceMap(); $ptMap = $this->db->GetPartnerSignupMap();
        // টিচার: আবেদনের ফর্ম + পেমেন্টের অবস্থা
        $apps = [];
        if ($k === 'teacher') {
            $this->db->EnsureTeacherRequestPaymentCol();
            foreach ($list as $x) {
                $tr = $x->TeacherRequestId ? $this->db->GetTeacherRequestById((int)$x->TeacherRequestId) : null;
                if (!$tr) $tr = $this->db->GetLatestTeacherRequest($x->UserId);
                if (!$tr) continue;
                $raw = $this->db->one('SELECT `PaymentId` FROM `TeacherRequests` WHERE `Id` = :i', ['i' => (int)$tr->Id]);
                $apps[$x->Id] = ['req' => $tr, 'pay' => $raw && !empty($raw->PaymentId) ? $this->db->GetPaymentRequest((int)$raw->PaymentId) : null];
            }
        }
        // শিক্ষার্থী: প্যাকেজ কিনেছে কিনা (সর্বশেষ শিক্ষার্থী প্যাকেজের পেমেন্ট)
        $pays = [];
        if ($k === 'student') foreach ($list as $x) {
            try { $p = $this->db->one("SELECT `Id`, `PackageName`, `Amount`, `Status`, `MethodName`, `CreatedAt` FROM `PaymentRequests` WHERE `UserId` = :u AND `Audience` = 'Student' ORDER BY `Id` DESC LIMIT 1", ['u' => $x->UserId]); if ($p) $pays[$x->Id] = $p; } catch (Throwable $e) { }
        }
        // Approve এর পরে তথ্য বদলের অনুরোধ — আগের Approve করা তথ্যের পাশে নতুন তথ্য
        $updates = [];
        try { foreach ($this->db->GetKycUpdates($k) as $u) $updates[] = ['upd' => $u, 'base' => $this->db->GetKyc($u->UserId, $k)]; } catch (Throwable $e) { }
        $this->view(null, $list, ['Kind' => $k, 'S' => $s, 'Q' => $q, 'Counts' => $counts, 'Apps' => $apps, 'StuPays' => $pays,
            'Updates' => $updates, 'UpdCounts' => $this->db->CountKycUpdates(),
            'RefMap' => $refMap, 'PtMap' => $ptMap]);
    }

    /** POST /Admin/KycUpdateDecide (id, action = Approve|Reject, note) — Approve এর পরে তথ্য বদলের অনুরোধ */
    public function KycUpdateDecide_POST(): void
    {
        $this->requireAdminJson();
        $u = $this->db->GetKycById((int)input_int('id', 0));
        if (!$u || !in_array($u->Kind, Db::KYC_UPD_KIND, true)) json_response(['success' => false, 'message' => 'পরিবর্তনের অনুরোধ পাওয়া যায়নি।']);
        if ($u->Status !== 'Pending') json_response(['success' => false, 'message' => 'এটা আগেই দেখা হয়েছে — পেজ রিফ্রেশ করুন।']);
        $act = (string)input_str('action', '');
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        if (!in_array($act, ['Approve', 'Reject'], true)) json_response(['success' => false, 'message' => 'ভুল অনুরোধ।']);
        $isT = $u->Kind === Db::KYC_UPD_KIND['teacher'];
        $lbl = ($isT ? 'Teacher' : 'Student') . ' Verification';
        $link = $isT ? '/Kyc/Teacher' : '/Kyc/Student';
        if ($act === 'Approve') {
            if (!$this->db->ApplyKycUpdate($u, (int)current_user_id(), $note)) json_response(['success' => false, 'message' => 'ইউজারের আগের Verification এখন Approve অবস্থায় নেই — পরিবর্তন বসানো যায়নি।']);
            try { $this->db->CreateNotification($u->UserId, "$lbl এর পরিবর্তন Approve হয়েছে ✅", 'আপনার পাঠানো নতুন তথ্য এখন চালু হয়েছে।', 'success', $link, 'fa-circle-check'); } catch (Throwable $e) { }
            json_response(['success' => true, 'message' => 'পরিবর্তন Approve হয়েছে — নতুন তথ্য চালু।']);
        }
        $this->db->RejectKycUpdate($u, (int)current_user_id(), $note);
        try { $this->db->CreateNotification($u->UserId, "$lbl এর পরিবর্তন গ্রহণ করা হয়নি", ($note !== '' ? "কারণ: $note — " : '') . 'আগের Approve করা তথ্যই চালু আছে।', 'warning', $link, 'fa-circle-xmark'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => 'পরিবর্তন বাতিল — আগের তথ্যই থাকল।']);
    }

    /** POST /Admin/KycDecide (id, action = Approve|Reject, note) */
    public function KycDecide_POST(): void
    {
        $this->requireAdminJson();
        $act = (string)input_str('action', '');
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        if (!in_array($act, ['Approve', 'Reject'], true)) json_response(['success' => false, 'message' => 'ভুল অনুরোধ।']);
        [$ok, $msg] = $this->kycDecideOne((int)input_int('id', 0), $act, $note, false);
        json_response(['success' => $ok, 'message' => $msg]);
    }

    /** POST /Admin/KycBulk (ids = "1,2,3", action = Approve|Reject, note) — একসাথে অনেকগুলো (শুধু যাচাই বাকি গুলো) */
    public function KycBulk_POST(): void
    {
        $this->requireAdminJson();
        $act = (string)input_str('action', '');
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        if (!in_array($act, ['Approve', 'Reject'], true)) json_response(['success' => false, 'message' => 'ভুল অনুরোধ।']);
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)input_str('ids', ''))), fn($i) => $i > 0)));
        if (!$ids) json_response(['success' => false, 'message' => 'কিছু সিলেক্ট করা হয়নি।']);
        if (count($ids) > 300) json_response(['success' => false, 'message' => 'একবারে সর্বোচ্চ ৩০০টা করা যায়।']);
        @set_time_limit(300);
        $done = 0; $skip = 0;
        foreach ($ids as $id) {
            try { [$ok] = $this->kycDecideOne($id, $act, $note, true); } catch (Throwable $e) { error_log('[kyc bulk] ' . $e->getMessage()); $ok = false; }
            $ok ? $done++ : $skip++;
        }
        $msg = bn_num($done) . 'টা ' . ($act === 'Approve' ? 'Approve' : 'Reject') . ' হয়েছে।' . ($skip ? ' ' . bn_num($skip) . 'টা বাদ গেছে (আগেই দেখা হয়েছে বা নতুন তথ্য এসেছে)।' : '');
        json_response(['success' => $done > 0, 'message' => $msg, 'done' => $done, 'skipped' => $skip]);
    }

    /** একটা Verification এর সিদ্ধান্ত — [সফল?, মেসেজ] */
    private function kycDecideOne(int $id, string $act, string $note, bool $onlyPending): array
    {
        $k = $this->db->GetKycById($id);
        if (!$k) return [false, 'Verification পাওয়া যায়নি।'];
        $latest = $this->db->GetKyc($k->UserId, (string)$k->Kind);
        if (!$latest || $latest->Id !== $k->Id) return [false, 'ইউজার এর পরে নতুন তথ্য জমা দিয়েছেন — পেজ রিফ্রেশ করুন।'];
        if ($onlyPending && $k->Status !== 'Pending') return [false, 'আগেই দেখা হয়েছে।'];
        // বাতিলের কারণ ঐচ্ছিক — দিলে ইউজার দেখতে পায়
        $this->db->SetKycStatus($k->Id, $act === 'Approve' ? 'Approved' : 'Rejected', $note, (int)current_user_id());
        $isT = $k->Kind === 'teacher';
        $link = $isT ? '/Kyc/Teacher' : '/Kyc/Student';
        $extra = '';
        try {
            if ($act === 'Approve') {
                $this->db->CreateNotification($k->UserId, ($isT ? 'Teacher' : 'Student') . ' Verification Approve হয়েছে ✅', $isT ? 'আপনার পরিচয় (Academic ID Card) যাচাই সম্পন্ন হয়েছে।' : 'আপনার শিক্ষার্থী Teacher Verification Approve হয়েছে — এখন প্যাকেজ কিনতে ও টিউশন পোস্ট করতে পারবেন।', 'success', $isT ? $link : '/Package?for=student', 'fa-id-card');
                if ($isT) {
                    $tr = $this->db->GetLatestTeacherRequest($k->UserId);
                    if ($tr && in_array($tr->Status, ['Pending', 'AwaitingPayment'], true) && $this->db->FinalizeTeacherIfReady((int)$tr->Id)) {
                        // Verification Approve = টিচার (Tutor List এ আসে); প্যাকেজ কিনলে ছবি, সম্পূর্ণ তথ্য আর যোগাযোগ খোলে
                        $hasPkg = $this->db->GetActiveTeacherSubscription($k->UserId) !== null;
                        $extra = ' ইউজার এখন টিচার — Tutor List এ দেখা যাবে।' . ($hasPkg ? '' : (!empty($tr->PaymentId) ? ' প্যাকেজের পেমেন্ট Teacher Payment Requests এ Accept করলে ছবি, সম্পূর্ণ তথ্য আর যোগাযোগ খুলবে।' : ' প্যাকেজ না কেনা পর্যন্ত শুধু বেসিক তথ্য দেখাবে (ছবি / যোগাযোগ বন্ধ)।'));
                        $this->db->CreateNotification($k->UserId, "🎓 You're now a Teacher!", 'অভিনন্দন! আপনার টিচার আবেদন Approve হয়েছে — Teacher Dashboard থেকে শুরু করুন।' . ($hasPkg ? '' : ' টিচার প্যাকেজ কিনলে Tutor List এ আপনার ছবি, সম্পূর্ণ তথ্য আর শিক্ষার্থীদের যোগাযোগের সুযোগ খুলে যাবে।'), 'success', '/Teacher/TeacherDashboard', 'fa-chalkboard-teacher');
                    }
                }
            } else {
                $this->db->CreateNotification($k->UserId, ($isT ? 'Teacher' : 'Student') . ' Verification গ্রহণ করা হয়নি', ($note !== '' ? "কারণ: $note — " : '') . 'তথ্য ও ছবি ঠিক করে আবার জমা দিন।', 'danger', $link, 'fa-id-card');
            }
        } catch (Throwable $e) { error_log('[kyc decide] ' . $e->getMessage()); }
        return [true, ($act === 'Approve' ? 'Approve হয়েছে।' : 'বাতিল করা হয়েছে — ইউজার কারণ দেখে আবার জমা দিতে পারবেন।') . $extra];
    }

    // ============================================================
    // ===== TEACHER REQUESTS =====
    // ============================================================
    public function TeacherRequests(): void
    {
        $this->requireAdminPage();
        // নাম বদলে "Teacher Payment Requests" — আবেদনের ফর্ম আর NID এখন Verification পেজে
        if (!input_bool('old')) redirect('/Admin/TeacherPayments');
        $this->db->EnsureTeacherRequestPaymentCol();
        $requests = $this->db->GetAllTeacherRequests();
        // প্রতিটা আবেদনের পেমেন্টের তথ্য (প্যাকেজ, টাকা, মেথড, TxnID, রিসিট)
        $payIds = []; $pays = [];
        foreach ($this->db->all('SELECT `Id`, `PaymentId` FROM `TeacherRequests` WHERE `PaymentId` IS NOT NULL') as $r) $payIds[(int)$r->Id] = (int)$r->PaymentId;
        foreach ($requests as $r) if (isset($payIds[(int)$r->Id])) { $p = $this->db->GetPaymentRequest($payIds[(int)$r->Id]); if ($p) $pays[(int)$r->Id] = $p; }
        $this->view(null, $requests, [
            'Payments' => $pays,
            'UserCount' => count($this->db->GetAllUsers()),
            'PendingCount' => count(array_filter($requests, fn($r) => $r->Status === 'Pending')),
        ]);
    }

    /** POST /Admin/ProcessTeacherRequest (id, action=Approve|Reject, adminNote) */
    public function ProcessTeacherRequest_POST(): void
    {
        $this->requireAdminJson();
        $id = input_int('id', 0);
        $action = input_str('action');
        $note = input_str('adminNote');
        if ($action !== 'Approve' && $action !== 'Reject') json_response(['success' => false, 'message' => 'Invalid action']);

        $status = $action === 'Approve' ? 'Approved' : 'Rejected';
        $req = $this->db->GetTeacherRequestById($id);
        // আবেদনের সাথে টিচার প্যাকেজের পেমেন্ট — Approve করলে পেমেন্টও Accept (Subscription চালু), Reject করলে পেমেন্টও বাতিল
        $this->db->EnsureTeacherRequestPaymentCol();
        $raw = $this->db->one('SELECT * FROM `TeacherRequests` WHERE `Id` = :i', ['i' => $id]);
        $pay = $raw && !empty($raw->PaymentId) ? $this->db->GetPaymentRequest((int)$raw->PaymentId) : null;
        if ($action === 'Approve' && $raw && $raw->Status === 'AwaitingPayment') json_response(['success' => false, 'message' => 'এই আবেদনকারী এখনো প্যাকেজের পেমেন্ট জমা দেননি — পেমেন্টের পর Approve করুন।']);
        if ($action === 'Approve' && $pay && $pay->Status === 'Rejected') json_response(['success' => false, 'message' => 'এই আবেদনের পেমেন্ট বাতিল করা হয়েছে — নতুন পেমেন্ট ছাড়া Approve করা যাবে না।']);
        if ($pay && $pay->Status === 'Pending') {
            if ($action === 'Approve') $this->db->ApprovePayment((int)$pay->Id, (int)current_user_id(), 'টিচার আবেদনের সাথে Approve');
            else $this->db->RejectPayment((int)$pay->Id, (int)current_user_id(), $note !== null && $note !== '' ? (string)$note : 'টিচার আবেদন গ্রহণ হয়নি');
        }
        if ($this->db->UpdateTeacherRequest($id, $status, $note)) {
            if ($action === 'Approve' && $req) {
                $this->db->MakeUserTeacher($req->UserId);
                $this->db->CreateNotification($req->UserId, "🎓 You're now a Teacher!",
                    'Congratulations! Your teacher request has been approved. Access your Teacher Dashboard now.',
                    'success', '/Teacher/TeacherDashboard', 'fa-chalkboard-teacher');
            } elseif ($action === 'Reject' && $req) {
                $msg = is_blank($note) ? 'Your teacher request was not approved. You can try again later.'
                    : "Your teacher request was not approved. Reason: $note";
                $this->db->CreateNotification($req->UserId, '❌ Teacher Request Rejected', $msg, 'danger', '/Teacher/RequestForm', 'fa-times-circle');
            }
            json_response(['success' => true, 'message' => 'Teacher request ' . strtolower($action) . 'd successfully']);
        }
        json_response(['success' => false, 'message' => 'Failed to process request']);
    }

    /** POST /Admin/DeleteTeacherAccount (id = userId, requestId) */
    public function DeleteTeacherAccount_POST(): void
    {
        // আর পুরোপুরি ডিলিট করা হয় না — টিচার থেকে সাধারণ ইউজার / স্টুডেন্ট অ্যাকাউন্টে নামিয়ে দেওয়া হয় (অ্যাকাউন্ট, পোস্ট, মেসেজ সব থাকে)
        $this->requireAdminJson();
        $id = input_int('id', 0);
        $requestId = input_int('requestId', 0);
        if ($id > 0 && current_user_id() === $id) json_response(['success' => false, 'message' => 'নিজের অ্যাকাউন্ট বদলানো যাবে না।']);
        $u = $id > 0 ? $this->db->GetUserById($id) : null;
        if ($u && $u->Role === 'Admin') json_response(['success' => false, 'message' => 'অ্যাডমিন অ্যাকাউন্ট এখান থেকে বদলানো যায় না।']);
        if ($u && $u->Role === 'Teacher') $this->db->exec("UPDATE `Users` SET `Role` = 'User' WHERE `Id` = :i AND `Role` = 'Teacher'", ['i' => $id]);
        if ($requestId > 0) $this->db->exec("UPDATE `TeacherRequests` SET `Status` = 'Removed', `AdminNote` = :n WHERE `Id` = :i", ['n' => 'অ্যাডমিন টিচার থেকে সরিয়েছেন (' . date('d M Y') . ')', 'i' => $requestId]);
        if ($u) {
            $this->db->exec("UPDATE `TeacherRequests` SET `Status` = 'Removed' WHERE `UserId` = :u AND `Status` IN ('Approved', 'Pending', 'AwaitingPayment')", ['u' => $id]);
            $this->db->CreateNotification($id, 'টিচার অ্যাকাউন্ট বন্ধ', 'অ্যাডমিন আপনার টিচার অ্যাকাউন্ট বন্ধ করেছেন — আপনার অ্যাকাউন্ট এখন সাধারণ ইউজার / স্টুডেন্ট অ্যাকাউন্ট। প্রশ্ন থাকলে Helpdesk এ যোগাযোগ করুন।', 'warning', '/Helpdesk', 'fa-user-graduate');
            json_response(['success' => true, 'message' => "{$u->FullName} এখন সাধারণ ইউজার / স্টুডেন্ট অ্যাকাউন্ট — অ্যাকাউন্ট মুছে ফেলা হয়নি।"]);
        }
        json_response(['success' => false, 'message' => 'ইউজার পাওয়া যায়নি।']);
    }

    /** GET /Admin/GetTeacherRequestDetails?id= */
    public function GetTeacherRequestDetails(): void
    {
        $this->requireAdminJson();
        $r = $this->db->GetTeacherRequestById(input_int('id', 0));
        if (!$r) json_response(['success' => false, 'message' => 'Request not found']);
        $keys = ['Id', 'UserId', 'FullName', 'Email', 'MobileNumber', 'Education', 'Institution', 'SubjectExpertise', 'Experience',
            'TeachingStyle', 'AvailableDays', 'PreferredTime', 'HourlyRate', 'CvLink', 'WhyTeach', 'Status'];
        $out = [];
        foreach ($keys as $k) $out[$k] = $r->$k;
        $out['RequestDate'] = fmt_date($r->RequestDate, 'd M Y, H:i');
        $out['AdminNote'] = $r->AdminNote;
        // পেজের JS এগুলো সরাসরি innerHTML এ বসায় — তাই HTML-escape (XSS প্রতিরোধ)
        $out = array_map(fn($v) => is_string($v) ? e($v) : $v, $out);
        json_camel(['success' => true, 'request' => $out]);
    }

    // ============================================================
    // ===== TUTOR REQUESTS (Student → Teacher) =====
    // ============================================================
    /**
     * GET /Admin/TutorRequests?status=
     * (মূল প্রজেক্টে এই রুটটি কমেন্ট করা ছিল, কিন্তু অ্যাডমিন নোটিফিকেশন এই লিংকে যায় —
     *  তাই View টি সহ পেজটি চালু রাখা হয়েছে)
     */
    public function TutorRequests(): void
    {
        $this->requireAdminPage();
        $status = input_str('status', 'all') ?: 'all';
        $stats = $this->db->GetTutorRequestStats();
        $this->view(null, $this->db->GetAllTutorRequests($status), [
            'TotalCount' => $stats->Total,
            'PendingCount' => $stats->Pending,
            'ContactedCount' => $stats->Contacted,
            'CompletedCount' => $stats->Completed,
            'CurrentStatus' => $status,
        ]);
    }

    /** POST /Admin/UpdateTutorRequestStatus */
    public function UpdateTutorRequestStatus_POST(): void
    {
        $this->requireAdminJson();
        $status = input_str('status');
        if (is_blank($status)) json_response(['success' => false, 'message' => 'Status is required.']);
        if (!in_array($status, ['Pending', 'Contacted', 'Completed', 'Cancelled', 'Accepted', 'Rejected'], true)) json_response(['success' => false, 'message' => 'Invalid status value.']);
        if ($this->db->UpdateTutorRequestStatus(input_int('id', 0), $status, input_str('adminNote'))) {
            json_response(['success' => true, 'message' => 'Status updated successfully.']);
        }
        json_response(['success' => false, 'message' => 'Failed to update status.']);
    }

    /**
     * Tutor Request → টিউশন সার্কুলারের পোস্ট (শিরোনাম + লেখা)। অভিভাবকের নাম / নম্বর / ইমেইল থাকে না,
     * নোটে যোগাযোগের তথ্য থাকলে ঢেকে দেওয়া হয়।
     */
    public static function tutorRequestToPost(Obj $r): array
    {
        $v = fn($x) => trim((string)($x ?? ''));
        $area = $v($r->PreferredArea); $cls = $v($r->StudentClass); $subj = $v($r->RequiredSubject);
        $mode = $v($r->TeachingMode); $budget = $v($r->MonthlyBudget); $days = $v($r->PreferredDays); $time = $v($r->PreferredTime);
        $notes = $v($r->AdditionalNotes); $gender = '';
        $subj = preg_replace('/\s*,\s*/u', ', ', $subj);
        if (preg_match('/Tutor\s*Preference\s*:\s*(Male|Female|Any[^\n,.;]*)/i', $notes, $m)) {
            $g = strtolower($m[1]);
            $gender = str_starts_with($g, 'male') ? 'পুরুষ' : (str_starts_with($g, 'female') ? 'মহিলা' : '');
            $notes = trim(preg_replace('/\s*Tutor\s*Preference\s*:\s*(Male|Female|Any[^\n,.;]*)[,.;]?/i', ' ', $notes));
        }
        $notes = trim(contact_mask($notes));
        $ml = strtolower($mode);
        $modeBn = $mode === '' ? '' : (str_contains($ml, 'both') ? 'বাসায় গিয়ে বা অনলাইন (দুটোই চলবে)'
            : (str_contains($ml, 'online') ? 'অনলাইন' : ((str_contains($ml, 'home') || str_contains($ml, 'offline')) ? 'বাসায় গিয়ে' : $mode)));
        $budgetTxt = $budget === '' ? '' : (preg_match('/^[\d,\s]+$/', $budget) ? '৳' . trim($budget) . ' / মাস' : $budget);

        $title = 'টিচার দরকার' . ($area !== '' ? ' — ' . $area : '') . ($cls !== '' ? ' (' . $cls . ')' : '');
        $intro = ($area !== '' ? $area . ' এলাকায় ' : '') . ($cls !== '' ? $cls . ' এর ' : '') . 'একজন শিক্ষার্থীর জন্য '
            . ($gender !== '' ? $gender . ' ' : '') . 'টিচার দরকার।';
        $lines = [];
        if ($subj !== '') $lines[] = '📚 বিষয়: ' . $subj;
        if ($cls !== '') $lines[] = '🎓 ক্লাস: ' . $cls;
        if ($area !== '') $lines[] = '📍 এলাকা: ' . $area;
        if ($modeBn !== '') $lines[] = '🏠 পড়ানোর ধরন: ' . $modeBn;
        if ($gender !== '') $lines[] = '👨‍🏫 টিচার: ' . $gender;
        if ($days !== '') $lines[] = '📅 সপ্তাহে: ' . $days;
        if ($time !== '') $lines[] = '⏰ সময়: ' . $time;
        if ($budgetTxt !== '') $lines[] = '💰 বেতন: ' . $budgetTxt;
        if ($notes !== '') $lines[] = '📝 অন্যান্য: ' . $notes;
        $body = $intro . "\n\n" . implode("\n", $lines) . "\n\nআগ্রহী টিচাররা Apply করুন।";
        return ['title' => mb_substr($title, 0, 300), 'body' => $body, 'area' => $area];
    }

    /** টিউশন কোড — এলাকার নামের ইংরেজি অক্ষর + ৪ অংক, না থাকলে TUITION#### */
    private function makeTuitionCode(?string $area): string
    {
        $p = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$area), 0, 8));
        return ($p !== '' ? $p : 'TUITION') . random_int(1000, 9998);
    }

    /** POST /Admin/QuickTuitionPost — Tutor Request থেকে বানানো পোস্ট সরাসরি টিউশন সার্কুলারে */
    public function QuickTuitionPost_POST(): void
    {
        $this->requireAdminJson();
        $title = trim((string)input_str('title', '')); $body = trim(str_replace("\r", '', (string)input_str('body', '')));
        if ($title === '') json_response(['success' => false, 'message' => 'শিরোনাম দিন।']);
        if ($body === '') json_response(['success' => false, 'message' => 'পোস্টের লেখা খালি রাখা যাবে না।']);
        if (mb_strlen($title) > 300 || mb_strlen($body) > 4000) json_response(['success' => false, 'message' => 'লেখা অনেক বড় — শিরোনাম ৩০০, বিস্তারিত ৪০০০ অক্ষরের মধ্যে রাখুন।']);
        $r = input_int('requestId', 0) ? $this->db->GetTutorRequestById((int)input_int('requestId', 0)) : null;
        try {
            $m = $this->emptyTuitionPost();
            $m->Title = $title; $m->SpecialNote = $body; $m->Status = 'Open'; $m->PostedDate = now();
            $m->TuitionCode = $this->makeTuitionCode($r ? (string)($r->PreferredArea ?? '') : '');
            $id = $this->db->CreateTuitionPost($m);
            json_response(['success' => true, 'message' => 'পোস্ট টিউশন সার্কুলারে চলে গেছে (কোড ' . $m->TuitionCode . ')।', 'url' => '/Tuition/Details/' . (int)$id]);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => 'পোস্ট করা যায়নি: ' . $e->getMessage()]);
        }
    }

    /** POST /Admin/DeleteTutorRequest */
    public function DeleteTutorRequest_POST(): void
    {
        $this->requireAdminJson();
        if ($this->db->DeleteTutorRequest(input_int('id', 0))) json_response(['success' => true, 'message' => 'Request deleted successfully.']);
        json_response(['success' => false, 'message' => 'Failed to delete request.']);
    }

    // ============================================================
    // ===== NOTICE MANAGEMENT =====
    // ============================================================
    public function ManageNotices(): void
    {
        $this->requireAdminPage();
        $this->view(null, $this->db->GetAllNotices());
    }

    public function AddNotice(): void
    {
        $this->requireAdminPage();
        $this->view(null, obj([
            'Id' => 0, 'Title' => '', 'Content' => '', 'Category' => 'News', 'ImageUrl' => '',
            'PublishedDate' => now(), 'IsAnnouncement' => false, 'IsActive' => true,
        ]));
    }

    private function noticeFromForm(): Obj
    {
        return obj([
            'Id' => input_int('Id', 0),
            'Title' => input_str('Title', ''),
            'Content' => input_str('Content', ''),
            'Category' => input_str('Category', 'News') ?: 'News',
            'ImageUrl' => input_str('ImageUrl', '') ?? '',
            'PublishedDate' => input_str('PublishedDate'),
            'IsAnnouncement' => input_bool('IsAnnouncement'),
            'IsActive' => input_bool('IsActive'),
        ]);
    }

    /** "PublishedDate" ফর্ম থেকে এলে তারিখ ঠিক করা */
    private function normalizeNoticeModel(Obj $m): void
    {
        if (strcasecmp((string)$m->Category, 'News') === 0) $m->IsAnnouncement = false;
        $d = to_dt($m->PublishedDate);
        if (!$d || (int)$d->format('Y') < 2000 || (int)$d->format('Y') > 2100) $m->PublishedDate = now();
        if ($m->IsAnnouncement) { $m->ImageUrl = ''; $m->IsActive = true; }
    }

    public function AddNotice_POST(): void
    {
        $this->requireAdminPage();
        $m = $this->noticeFromForm();
        if (is_blank($m->Title)) $this->view('AddNotice', $m, ['Error' => 'Title is required.']);
        if (is_blank($m->Content)) $this->view('AddNotice', $m, ['Error' => 'Content is required.']);
        $this->normalizeNoticeModel($m);
        $err = null;
        if ($this->db->CreateNotice($m, $err)) {
            tempdata_set('Success', $m->IsAnnouncement ? 'Announcement added successfully!' : 'News added successfully!');
            $this->redirectToAction('ManageNotices');
        }
        $this->view('AddNotice', $m, ['Error' => "Failed to add notice: $err"]);
    }

    public function EditNotice(): void
    {
        $this->requireAdminPage();
        $n = $this->db->GetNoticeById(input_int('id', 0));
        if (!$n) {
            tempdata_set('Error', 'Notice not found.');
            $this->redirectToAction('ManageNotices');
        }
        $this->view(null, $n);
    }

    public function EditNotice_POST(): void
    {
        $this->requireAdminPage();
        $m = $this->noticeFromForm();
        if (is_blank($m->Title)) $this->view('EditNotice', $m, ['Error' => 'Title is required.']);
        if (is_blank($m->Content)) $this->view('EditNotice', $m, ['Error' => 'Content is required.']);
        $this->normalizeNoticeModel($m);
        $err = null;
        if ($this->db->UpdateNotice($m, $err)) {
            tempdata_set('Success', $m->IsAnnouncement ? 'Announcement updated successfully!' : 'News updated successfully!');
            $this->redirectToAction('ManageNotices');
        }
        $this->view('EditNotice', $m, ['Error' => "Failed to update notice: $err"]);
    }

    public function DeleteNotice_POST(): void
    {
        $this->requireAdminJson();
        if ($this->db->DeleteNotice(input_int('id', 0))) json_response(['success' => true, 'message' => 'Notice deleted successfully.']);
        json_response(['success' => false, 'message' => 'Failed to delete notice.']);
    }

    /** ছবি আপলোডের কমন লজিক */
    private function uploadImage(string $field, string $dir, string $prefix, array $exts, int $maxBytes, string $sizeMsg, string $typeMsg, string $okMsg): void
    {
        $this->requireAdminJson();
        $file = upload_file($field);
        if (!$file) json_response(['success' => false, 'message' => 'Please select an image.']);
        $ext = strtolower('.' . pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $exts, true)) json_response(['success' => false, 'message' => $typeMsg]);
        if ($file['size'] > $maxBytes) json_response(['success' => false, 'message' => $sizeMsg]);
        try {
            $url = save_upload($file, $dir, $prefix . ticks(), $ext);
            json_response(['success' => true, 'message' => $okMsg, 'imageUrl' => $url]);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function UploadNoticeImage_POST(): void
    {
        $this->uploadImage('noticeImage', 'notices', 'notice_', self::IMAGE_EXTS, 5 * 1024 * 1024,
            'Image size must be less than 5MB.', 'Only JPG, PNG, GIF, or WEBP images are allowed.', 'Image uploaded successfully!');
    }

    // ============================================================
    // ===== SITE SETTINGS =====
    // ============================================================
    public function Settings(): void
    {
        $this->requireAdminPage();
        $this->view(null, $this->db->GetSiteSettings(), ['Section' => (string)input_str('s', '')]);
    }

    public function SaveSettings_POST(): void
    {
        $this->requireAdminJson();
        $s = $this->db->GetSiteSettings();
        $str = fn($k, $def) => has_input($k) ? (string)input_str($k, '') : $def;
        $s->HeroImageUrls = $str('HeroImageUrls', $s->HeroImageUrls);
        $s->TutorSectionImageUrl = $str('TutorSectionImageUrl', $s->TutorSectionImageUrl);
        $s->SiteName = $str('SiteName', $s->SiteName);
        $s->NavbarLogoUrl = $str('NavbarLogoUrl', $s->NavbarLogoUrl);
        $s->FooterLogoUrl = $str('FooterLogoUrl', $s->FooterLogoUrl);
        $s->SliderEnabled = has_input('SliderEnabled') ? input_bool('SliderEnabled') : false;
        $s->SliderIntervalSeconds = input_int('SliderIntervalSeconds', 0) ?? 0;
        $s->LogoSizePx = input_int('LogoSizePx', 0) ?? 0;
        $s->LogoShape = $str('LogoShape', 'circle');
        foreach (['PrimaryColor', 'SecondaryColor', 'AccentColor', 'TextColor', 'NavbarBgColor', 'FooterBgColor'] as $c) {
            $s->$c = $str($c, $s->$c);
        }
        if ($s->SliderIntervalSeconds < 1) $s->SliderIntervalSeconds = 5;
        if ($s->SliderIntervalSeconds > 60) $s->SliderIntervalSeconds = 60;
        $s->LogoSizePx = max(24, min(100, $s->LogoSizePx));
        $shape = strtolower(trim($s->LogoShape ?: 'circle'));
        $s->LogoShape = in_array($shape, ['circle', 'square', 'rounded'], true) ? $shape : 'circle';

        $err = null;
        if ($this->db->SaveSiteSettings($s, $err)) json_response(['success' => true, 'message' => 'Settings saved successfully!']);
        json_response(['success' => false, 'message' => "Failed: $err"]);
    }

    // ============================================================
    // ===== REVIEWS =====
    // ============================================================
    /** GET /Admin/Reviews?status= */
    public function Reviews(): void
    {
        $this->requireAdminPage();
        $all = $this->db->GetReviews('all');
        $avg = $all ? round(array_sum(array_map(fn($r) => (int)$r->Rating, $all)) / count($all), 1) : 0;
        $this->view(null, $all, [
            'TotalCount' => count($all),
            'LiveCount' => count(array_filter($all, fn($r) => $r->Status === 'Approved')),
            'AvgRating' => $avg,
        ]);
    }

    /** POST /Admin/UpdateReviewStatus */
    public function UpdateReviewStatus_POST(): void
    {
        $this->requireAdminJson();
        $status = (string)input_str('status', '');
        if (!in_array($status, ['Approved', 'Rejected', 'Pending'], true)) json_response(['success' => false, 'message' => 'Invalid status.']);
        $note = trim((string)input_str('note', ''));
        $r = $this->db->UpdateReviewStatus(input_int('id', 0) ?? 0, $status, $note === '' ? null : mb_substr($note, 0, 300));
        if (!$r) json_response(['success' => false, 'message' => 'Review not found.']);

        $link = $r->Role === 'Teacher' ? '/Teacher/TeacherDashboard?section=review' : '/User/Dashboard?section=review';
        if ($status === 'Approved') {
            $this->db->CreateNotification($r->UserId, 'Review Approved 🎉', 'আপনার রিভিউ এখন হোম পেজে দেখানো হচ্ছে। ধন্যবাদ!', 'success', $link, 'fa-star');
        } elseif ($status === 'Rejected') {
            $this->db->CreateNotification($r->UserId, 'Review Not Approved', $note !== '' ? "অ্যাডমিন: $note" : 'আপনার রিভিউটি এবার প্রকাশ করা হয়নি। চাইলে এডিট করে আবার পাঠাতে পারেন।', 'warning', $link, 'fa-star-half-alt');
        }
        json_response(['success' => true, 'status' => $status]);
    }

    /** POST /Admin/DeleteReview */
    public function DeleteReview_POST(): void
    {
        $this->requireAdminJson();
        if ($this->db->DeleteReview(input_int('id', 0) ?? 0)) json_response(['success' => true]);
        json_response(['success' => false, 'message' => 'Review not found.']);
    }

    /** POST /Admin/SaveBecomeTutorSection — হোম পেজের Become a Tutor সেকশনের লেখা */
    public function SaveBecomeTutorSection_POST(): void
    {
        $this->requireAdminJson();
        $def = become_tutor_defaults();
        $limits = ['bt_badge' => 40, 'bt_kicker' => 60, 'bt_title' => 30, 'bt_line1' => 70, 'bt_line2' => 70];
        $vals = ['bt_enabled' => input_bool('bt_enabled') ? '1' : '0'];
        foreach ($limits as $k => $max) {
            $v = trim((string)input_str($k, ''));
            if ($v === '') $v = $def[$k];
            if (mb_strlen($v) > $max) json_response(['success' => false, 'message' => "লেখাটা খুব বড় (সর্বোচ্চ $max অক্ষর)।"]);
            $vals[$k] = $v;
        }
        $perks = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)input_str('bt_perks', ''))), fn($x) => $x !== ''));
        if (count($perks) > 6) json_response(['success' => false, 'message' => 'সুবিধা সর্বোচ্চ ৬টা লাইন দেওয়া যাবে।']);
        foreach ($perks as $pk) if (mb_strlen($pk) > 60) json_response(['success' => false, 'message' => 'প্রতিটি সুবিধা সর্বোচ্চ ৬০ অক্ষর।']);
        $vals['bt_perks'] = implode("\n", $perks);

        $err = null;
        if ($this->db->SaveSiteContent($vals, $err)) json_response(['success' => true, 'message' => 'Become a Tutor সেকশন সেভ হয়েছে!']);
        json_response(['success' => false, 'message' => "Failed: $err"]);
    }

    /** POST /Admin/SaveHomeFaqs — হোম পেজের FAQ: enabled, items=[{q,a}] JSON, reset=true হলে ডিফল্ট */
    public function SaveHomeFaqs_POST(): void
    {
        $this->requireAdminJson();
        if (input_bool('reset')) {
            $this->db->SaveSiteContent(['home_faqs' => '', 'home_faq_enabled' => '1']);
            $items = home_faq_defaults();
            json_response(['success' => true, 'message' => 'Default প্রশ্ন-উত্তরে ফেরানো হয়েছে।', 'enabled' => true,
                'items' => array_map(fn($f) => ['q' => $f[0], 'a' => $f[1]], $items)]);
        }
        $raw = json_decode((string)input_str('items', '[]'), true);
        if (!is_array($raw)) json_response(['success' => false, 'message' => 'ভুল ডাটা।']);
        $clean = fn($v) => trim(preg_replace('/[ \t]+/u', ' ', str_replace(["\r\n", "\r"], "\n", strip_tags((string)$v))));
        $list = [];
        foreach ($raw as $i => $f) {
            if (!is_array($f)) continue;
            $q = $clean($f['q'] ?? ''); $a = $clean($f['a'] ?? '');
            if ($q === '' && $a === '') continue;
            $n = count($list) + 1;
            if ($q === '') json_response(['success' => false, 'message' => "প্রশ্ন $n — প্রশ্ন লিখুন।", 'index' => $i]);
            if ($a === '') json_response(['success' => false, 'message' => "প্রশ্ন $n — উত্তর লিখুন।", 'index' => $i]);
            if (mb_strlen($q) > 200) json_response(['success' => false, 'message' => "প্রশ্ন $n — প্রশ্ন সর্বোচ্চ ২০০ অক্ষর।", 'index' => $i]);
            if (mb_strlen($a) > 1500) json_response(['success' => false, 'message' => "প্রশ্ন $n — উত্তর সর্বোচ্চ ১৫০০ অক্ষর।", 'index' => $i]);
            $list[] = ['q' => $q, 'a' => $a];
        }
        if (count($list) > 20) json_response(['success' => false, 'message' => 'সর্বোচ্চ ২০টা প্রশ্ন দেওয়া যাবে।']);
        $enabled = input_bool('enabled');
        $err = null;
        if ($this->db->SaveSiteContent(['home_faqs' => json_encode($list, JSON_UNESCAPED_UNICODE), 'home_faq_enabled' => $enabled ? '1' : '0'], $err)) {
            json_response(['success' => true, 'message' => 'FAQ সেভ হয়েছে — হোম পেজে বদলে গেছে!', 'enabled' => $enabled, 'items' => $list]);
        }
        json_response(['success' => false, 'message' => "Failed: $err"]);
    }

    /** POST /Admin/SaveHomeSections — sections = JSON {key: true|false} (হোম পেজের কোন সেকশন দেখাবে) */
    public function SaveHomeSections_POST(): void
    {
        $this->requireAdminJson();
        $in = json_decode((string)input_str('sections', '{}'), true);
        if (!is_array($in)) json_response(['success' => false, 'message' => 'ভুল ডাটা।']);
        $off = [];
        $vals = [];
        foreach (array_keys(home_section_list()) as $k) {
            $on = !array_key_exists($k, $in) || (bool)$in[$k];
            if ($k === 'become') $vals['bt_enabled'] = $on ? '1' : '0';
            elseif ($k === 'faq') $vals['home_faq_enabled'] = $on ? '1' : '0';
            elseif (!$on) $off[] = $k;
        }
        $vals['home_sections_off'] = json_encode($off);
        $err = null;
        if ($this->db->SaveSiteContent($vals, $err)) {
            $n = count(home_section_list()) - count($off) - ($vals['bt_enabled'] === '0' ? 1 : 0) - ($vals['home_faq_enabled'] === '0' ? 1 : 0);
            json_response(['success' => true, 'message' => "সেভ হয়েছে — হোম পেজে এখন {$n}টা সেকশন চালু।"]);
        }
        json_response(['success' => false, 'message' => "Failed: $err"]);
    }

    /** POST /Admin/SaveHomeCategories — ids = কমা দিয়ে (খালি = অটোমেটিক) */
    public function SaveHomeCategories_POST(): void
    {
        $this->requireAdminJson();
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)input_str('ids', ''))), fn($x) => $x > 0)));
        if (count($ids) > 12) json_response(['success' => false, 'message' => 'সর্বোচ্চ ১২টা ক্যাটাগরি বাছাই করা যাবে।']);
        $valid = [];
        foreach ($this->db->GetCategoryGroups(false) as $g) foreach ($g->Categories as $c) $valid[$c->Id] = true;
        $ids = array_values(array_filter($ids, fn($i) => isset($valid[$i])));
        $err = null;
        if ($this->db->SaveSiteContent(['home_cats' => $ids ? json_encode($ids) : ''], $err)) {
            json_response(['success' => true, 'message' => $ids ? count($ids) . 'টা ক্যাটাগরি হোম পেজে দেখাবে।' : 'অটোমেটিক — প্রত্যেক গ্রুপ থেকে মিলিয়ে ৮টা দেখাবে।', 'ids' => $ids]);
        }
        json_response(['success' => false, 'message' => "Failed: $err"]);
    }

    /** POST /Admin/SaveSocialLinks — ফুটারের সোশ্যাল মিডিয়া আইকন + লিংক */
    /** POST /Admin/SaveContactInfo — Contact পেজের মোবাইল, WhatsApp, ইমেইল, সময়, ঠিকানা */
    public function SaveContactInfo_POST(): void
    {
        $this->requireAdminJson();
        $v = [];
        foreach (['ct_phone' => 30, 'ct_whatsapp' => 30, 'ct_email' => 120, 'ct_hours' => 120, 'ct_address' => 200, 'ct_note' => 300] as $k => $n) {
            $x = trim(strip_tags((string)input_str($k, '')));
            if (mb_strlen($x) > $n) json_response(['success' => false, 'message' => "লেখা বেশি লম্বা ({$n} অক্ষরের মধ্যে)।", 'field' => $k]);
            $v[$k] = $x;
        }
        $num = '/^[+০-৯0-9][০-৯0-9\s\-]{5,20}$/u';
        if ($v['ct_phone'] === '' && $v['ct_email'] === '') json_response(['success' => false, 'message' => 'অন্তত মোবাইল নম্বর বা ইমেইল দিন।', 'field' => 'ct_phone']);
        if ($v['ct_phone'] !== '' && !preg_match($num, $v['ct_phone'])) json_response(['success' => false, 'message' => 'মোবাইল নম্বর সঠিক নয় (যেমন 01805843825)।', 'field' => 'ct_phone']);
        if ($v['ct_whatsapp'] !== '' && !preg_match($num, $v['ct_whatsapp'])) json_response(['success' => false, 'message' => 'WhatsApp নম্বর সঠিক নয়।', 'field' => 'ct_whatsapp']);
        if ($v['ct_email'] !== '' && !filter_var($v['ct_email'], FILTER_VALIDATE_EMAIL)) json_response(['success' => false, 'message' => 'ইমেইল সঠিক নয়।', 'field' => 'ct_email']);
        $err = null;
        if (!$this->db->SaveSiteContent($v, $err)) json_response(['success' => false, 'message' => 'সেভ হয়নি: ' . $err]);
        json_response(['success' => true, 'message' => 'যোগাযোগের তথ্য সেভ হয়েছে — Contact পেজে দেখুন।']);
    }

    public function SaveSocialLinks_POST(): void
    {
        $this->requireAdminJson();
        $list = json_decode((string)input_str('links', '[]'), true);
        if (!is_array($list)) json_response(['success' => false, 'message' => 'ভুল ডাটা।']);
        if (count($list) > 15) json_response(['success' => false, 'message' => 'সর্বোচ্চ ১৫টা সোশ্যাল মিডিয়া দেওয়া যাবে।']);
        $pl = social_platforms();
        $out = [];
        foreach ($list as $i => $it) {
            $p = is_array($it) ? (string)($it['p'] ?? '') : '';
            if (!isset($pl[$p])) json_response(['success' => false, 'message' => 'অজানা সোশ্যাল মিডিয়া।']);
            $raw = trim((string)($it['url'] ?? ''));
            if ($raw === '') json_response(['success' => false, 'message' => $pl[$p][0] . ' — লিংক দিন, অথবা এটা মুছে দিন।', 'index' => $i]);
            $url = social_normalize_url($p, $raw);
            if ($url === null) json_response(['success' => false, 'message' => $pl[$p][0] . ' — লিংকটা সঠিক নয়। উদাহরণ: ' . $pl[$p][2], 'index' => $i]);
            $out[] = ['p' => $p, 'url' => $url];
        }
        $err = null;
        if ($this->db->SaveSiteContent(['social_links' => json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)], $err)) {
            json_response(['success' => true, 'message' => 'সোশ্যাল মিডিয়া লিংক সেভ হয়েছে!', 'links' => $out]);
        }
        json_response(['success' => false, 'message' => "Failed: $err"]);
    }

    /** POST /Admin/SaveMailSettings — Forgot Password ইত্যাদির ইমেইল পাঠানোর SMTP সেটিং */
    public function SaveMailSettings_POST(): void
    {
        $this->requireAdminJson();
        $cur = mail_settings();
        $v = [
            'mail_site_url'   => rtrim(trim((string)input_str('mail_site_url', '')), '/'),
            'mail_host'       => trim((string)input_str('mail_host', '')),
            'mail_port'       => trim((string)input_str('mail_port', '465')),
            'mail_secure'     => strtolower(trim((string)input_str('mail_secure', 'ssl'))),
            'mail_user'       => trim((string)input_str('mail_user', '')),
            'mail_from_email' => trim((string)input_str('mail_from_email', '')),
            'mail_from_name'  => trim((string)input_str('mail_from_name', '')),
        ];
        if (!preg_match('#^https?://[A-Za-z0-9.\-]+(:\d+)?$#', $v['mail_site_url'])) json_response(['success' => false, 'message' => 'Site URL ঠিক নেই — যেমন: https://mashtermoshai.com']);
        if ($v['mail_host'] !== '' && !preg_match('/^[A-Za-z0-9.\-]{3,120}$/', $v['mail_host'])) json_response(['success' => false, 'message' => 'SMTP Host ঠিক নেই — যেমন: mail.mashtermoshai.com']);
        if (!ctype_digit($v['mail_port']) || (int)$v['mail_port'] < 1 || (int)$v['mail_port'] > 65535) json_response(['success' => false, 'message' => 'Port ঠিক নেই (465 অথবা 587)।']);
        if (!in_array($v['mail_secure'], ['ssl', 'tls', 'none'], true)) $v['mail_secure'] = 'ssl';
        if ($v['mail_user'] !== '' && !filter_var($v['mail_user'], FILTER_VALIDATE_EMAIL)) json_response(['success' => false, 'message' => 'Username হিসেবে পুরো ইমেইল ঠিকানা দিন — যেমন: noreply@mashtermoshai.com']);
        if ($v['mail_from_email'] !== '' && !filter_var($v['mail_from_email'], FILTER_VALIDATE_EMAIL)) json_response(['success' => false, 'message' => 'From Email ঠিক নেই।']);
        if (mb_strlen($v['mail_from_name']) > 80) json_response(['success' => false, 'message' => 'From Name সর্বোচ্চ ৮০ অক্ষর।']);
        $pass = (string)input_str('mail_pass', '');
        $v['mail_pass'] = $pass !== '' ? $pass : (string)$cur['mail_pass'];   // খালি রাখলে আগের পাসওয়ার্ডই থাকবে
        if (input_bool('clear_pass')) $v['mail_pass'] = '';
        $err = null;
        if ($this->db->SaveSiteContent($v, $err)) json_response(['success' => true, 'message' => 'ইমেইল সেটিং সেভ হয়েছে! এবার "Send Test Email" দিয়ে পরীক্ষা করুন।', 'hasPass' => $v['mail_pass'] !== '']);
        json_response(['success' => false, 'message' => "Failed: $err"]);
    }

    /** POST /Admin/SendTestEmail */
    public function SendTestEmail_POST(): void
    {
        $this->requireAdminJson();
        $to = trim((string)input_str('to', ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) json_response(['success' => false, 'message' => 'সঠিক ইমেইল ঠিকানা দিন।']);
        $m = Mailer::fromSettings();
        $site = site_settings()->GetSafeSiteName();
        $html = Mailer::template('টেস্ট ইমেইল ✅', '<p>অভিনন্দন! আপনার সাইটের ইমেইল সেটিং ঠিকমতো কাজ করছে। এখন থেকে Forgot Password এর ইমেইল ইউজারদের কাছে পৌঁছাবে।</p>');
        $err = null;
        if ($m->send($to, '', "$site — Test Email", $html, "আপনার সাইটের ইমেইল সেটিং ঠিকমতো কাজ করছে।", $err)) {
            json_response(['success' => true, 'message' => "টেস্ট ইমেইল পাঠানো হয়েছে: $to — ইনবক্স চেক করুন।"]);
        }
        json_response(['success' => false, 'message' => 'ইমেইল পাঠানো যায়নি: ' . $err]);
    }

    public function UploadHeroImage_POST(): void
    {
        $this->uploadImage('heroImage', 'hero', 'hero_', self::IMAGE_EXTS, 5 * 1024 * 1024,
            'Image size must be less than 5MB.', 'Only JPG, PNG, GIF, or WEBP images are allowed.', 'Image uploaded!');
    }

    public function UploadTutorSectionImage_POST(): void
    {
        $this->uploadImage('tutorSectionImage', 'tutor-section', 'tutor_', self::IMAGE_EXTS, 5 * 1024 * 1024,
            'Image size must be less than 5MB.', 'Only JPG, PNG, GIF, or WEBP images are allowed.', 'Image uploaded!');
    }

    /** POST /Admin/UploadProfilePromo — প্রোফাইল পেজের প্রোমো ছবি আপলোড */
    public function UploadProfilePromo_POST(): void
    {
        $this->uploadImage('promoImage', 'promo', 'promo_', self::IMAGE_EXTS, 5 * 1024 * 1024,
            'Image size must be less than 5MB.', 'Only JPG, PNG, GIF, or WEBP images are allowed.', 'Image uploaded!');
    }

    /** POST /Admin/SaveProfilePromo (pp_image, pp_link, pp_enabled, reset) */
    public function SaveProfilePromo_POST(): void
    {
        $this->requireAdminJson();
        // which = student (pp_*) | teacher (tp_*)
        $isT = input_str('which', 'student') === 'teacher';
        $k = $isT ? 'tp_' : 'pp_';
        $defaults = $isT ? teacher_promo_defaults() : profile_promo_defaults();
        if (input_bool('reset')) {
            $this->db->SaveSiteContent($defaults);
            json_response(['success' => true, 'message' => $isT ? 'ডিফল্ট কার্ডে ফেরত নেওয়া হয়েছে।' : 'আগের (ডিফল্ট) ছবিতে ফেরত নেওয়া হয়েছে।'] + $defaults);
        }
        $img = trim((string)input_str($k . 'image', ''));
        $link = trim((string)input_str($k . 'link', ''));
        // শুধু http(s) লিংক বা এই সাইটের /uploads/ ফাইল (টিচারের বেলায় খালি = ডিজাইন করা কার্ড)
        if (($img === '' && !$isT) || ($img !== '' && !(preg_match('#^https?://[^\s"\'<>]+$#i', $img) || preg_match('#^/uploads/[A-Za-z0-9/_.-]+$#', $img)))) {
            json_response(['success' => false, 'message' => 'ছবির লিংক ঠিক নেই — https:// দিয়ে শুরু হওয়া লিংক দিন অথবা ছবি আপলোড করুন।']);
        }
        if (mb_strlen($img) > 500) json_response(['success' => false, 'message' => 'লিংক খুব বড়।']);
        if ($link !== '' && !(preg_match('#^https?://[^\s"\'<>]+$#i', $link) || is_local_url($link))) {
            json_response(['success' => false, 'message' => 'ক্লিক লিংক ঠিক নেই — /FindTutor এর মতো সাইটের পাথ বা https:// লিংক দিন।']);
        }
        $vals = [$k . 'image' => $img, $k . 'link' => mb_substr($link, 0, 300), $k . 'enabled' => input_bool($k . 'enabled') ? '1' : '0'];
        $err = null;
        if (!$this->db->SaveSiteContent($vals, $err)) json_response(['success' => false, 'message' => 'সেভ করা যায়নি: ' . $err]);
        json_response(['success' => true, 'message' => $isT ? 'টিচার প্রোফাইলের প্রোমো সেভ হয়েছে।' : 'প্রোফাইল প্রোমো ছবি সেভ হয়েছে।'] + $vals);
    }

    /** POST /Admin/SaveCircularBanner (which = circular|findtutor, banner, enabled, reset) — পেজের উপরের ব্যানার ছবি */
    /** এডিটরের HTML পরিষ্কার করে; বেশি লম্বা হলে থামায় */
    private function richInput(string $k, int $maxText, string $label, bool $required = true): string
    {
        $h = sanitize_rich_html((string)input_str($k, ''));
        $plain = trim(html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8'));
        if ($required && $plain === '') json_response(['success' => false, 'message' => "{$label} খালি রাখা যাবে না।", 'field' => $k]);
        if (mb_strlen($plain) > $maxText || strlen($h) > $maxText * 12) json_response(['success' => false, 'message' => "{$label} বেশি লম্বা — {$maxText} অক্ষরের মধ্যে রাখুন।", 'field' => $k]);
        return $h;
    }

    /** POST /Admin/SaveHeroText — হোম পেজের হিরো: নিজের মতো সাজানো শিরোনাম + বর্ণনা, চলমান লেখা, বাটন (reset=1 হলে ডিফল্ট) */
    public function SaveHeroText_POST(): void
    {
        $this->requireAdminJson();
        $d = hero_text_defaults();
        $old = ['hx_title1' => '', 'hx_title2' => '', 'hx_title_hl' => '', 'hx_desc' => ''];
        if (input_bool('reset')) { $this->db->SaveSiteContent($d + $old); json_response(['success' => true, 'message' => 'আগের (ডিফল্ট) লেখায় ফেরত নেওয়া হয়েছে।'] + $d); }
        $v = ['hx_title_html' => $this->richInput('hx_title_html', 120, 'শিরোনাম'), 'hx_desc_html' => $this->richInput('hx_desc_html', 600, 'বর্ণনা')];
        foreach (['hx_marquee' => 120, 'hx_btn' => 40, 'hx_btn_link' => 300] as $k => $n) {
            $x = trim(strip_tags((string)input_str($k, '')));
            if (mb_strlen($x) > $n) json_response(['success' => false, 'message' => "লেখা বেশি লম্বা ({$n} অক্ষরের মধ্যে রাখুন)।", 'field' => $k]);
            $v[$k] = $x;
        }
        if ($v['hx_btn'] === '') json_response(['success' => false, 'message' => 'বাটনের লেখা খালি রাখা যাবে না।', 'field' => 'hx_btn']);
        if ($v['hx_btn_link'] === '') $v['hx_btn_link'] = $d['hx_btn_link'];
        if (!preg_match('#^(/[^/\\\\]|https?://)#i', $v['hx_btn_link']) && $v['hx_btn_link'] !== '/') json_response(['success' => false, 'message' => 'বাটনের লিংক / দিয়ে শুরু হবে (যেমন /FindTutor) অথবা https:// দিয়ে।', 'field' => 'hx_btn_link']);
        $err = null;
        if (!$this->db->SaveSiteContent($v + $old, $err)) json_response(['success' => false, 'message' => 'সেভ হয়নি: ' . $err]);
        json_response(['success' => true, 'message' => 'হিরো সেকশনের লেখা সেভ হয়েছে — হোম পেজে দেখুন।'] + $v);
    }

    /** POST /Admin/SaveAuthPage — লগইন / সাইনআপ পেজের ছবি, শিরোনাম, বর্ণনা, তিনটা আইকন দেখাবে কিনা (reset=1 হলে ডিফল্ট) */
    public function SaveAuthPage_POST(): void
    {
        $this->requireAdminJson();
        $d = auth_page_defaults();
        if (input_bool('reset')) { $this->db->SaveSiteContent($d); json_response(['success' => true, 'message' => 'আগের (ডিফল্ট) ছবি আর লেখায় ফেরত নেওয়া হয়েছে।'] + $d); }
        $img = trim((string)input_str('auth_img', ''));
        if ($img === '') $img = $d['auth_img'];
        if (!preg_match('#^(https?://|/uploads/)\S+$#i', $img) || mb_strlen($img) > 500) json_response(['success' => false, 'message' => 'ছবির লিংক সঠিক নয় — ছবি আপলোড করুন বা https:// দিয়ে শুরু লিংক দিন।', 'field' => 'auth_img']);
        $v = ['auth_img' => $img, 'auth_title_html' => $this->richInput('auth_title_html', 120, 'শিরোনাম'),
            'auth_desc_html' => $this->richInput('auth_desc_html', 400, 'বর্ণনা', false), 'auth_feats' => input_bool('auth_feats') ? '1' : '0'];
        $err = null;
        if (!$this->db->SaveSiteContent($v, $err)) json_response(['success' => false, 'message' => 'সেভ হয়নি: ' . $err]);
        json_response(['success' => true, 'message' => 'লগইন / সাইনআপ পেজ সেভ হয়েছে।'] + $v);
    }

    public function UploadAuthImage_POST(): void
    {
        $this->uploadImage('authImage', 'hero', 'auth_', self::IMAGE_EXTS, 5 * 1024 * 1024,
            'ছবি ৫ MB এর কম হতে হবে।', 'শুধু JPG, PNG, GIF বা WEBP ছবি দেওয়া যাবে।', 'ছবি আপলোড হয়েছে — এখন Save চাপুন।');
    }

    public function SaveCircularBanner_POST(): void
    {
        $this->requireAdminJson();
        $which = input_str('which', 'circular');
        [$k, $defaults, $page] = match ($which) {
            'findtutor' => ['ft_', findtutor_banner_defaults(), 'Find Tutor'],
            'package' => ['pk_', package_banner_defaults(), 'Package'],
            'helpdesk' => ['hd_', helpdesk_banner_defaults(), 'Help Desk'],
            default => ['tc_', circular_banner_defaults(), 'Tuition Circular'],
        };
        if (input_bool('reset')) {
            $this->db->SaveSiteContent($defaults);
            json_response(['success' => true, 'message' => 'আগের (ডিফল্ট) ব্যানারে ফেরত নেওয়া হয়েছে।'] + $defaults);
        }
        $img = trim((string)input_str($k . 'banner', ''));
        if ($k === 'pk_' && $img === '' && !input_bool('pk_banner_enabled')) {
            $vals = ['pk_banner' => '', 'pk_banner_enabled' => '0'];
            if (input($k . 'banner_text', null) !== null) $vals['pk_banner_text'] = input_bool('pk_banner_text') ? '1' : '0';
            $this->db->SaveSiteContent($vals);
            json_response(['success' => true, 'message' => 'Package ব্যানার সেভ হয়েছে (ছবি ছাড়া)।'] + $vals);
        }
        if ($img === '' || !(preg_match('#^https?://[^\s"\'<>]+$#i', $img) || preg_match('#^/uploads/[A-Za-z0-9/_.-]+$#', $img))) {
            json_response(['success' => false, 'message' => 'ছবির লিংক ঠিক নেই — https:// দিয়ে শুরু হওয়া লিংক দিন অথবা ছবি আপলোড করুন।']);
        }
        if (mb_strlen($img) > 500) json_response(['success' => false, 'message' => 'লিংক খুব বড়।']);
        $vals = [$k . 'banner' => $img, $k . 'banner_enabled' => input_bool($k . 'banner_enabled') ? '1' : '0'];
        if ($k === 'pk_' && input($k . 'banner_text', null) !== null) $vals['pk_banner_text'] = input_bool('pk_banner_text') ? '1' : '0';
        $err = null;
        if (!$this->db->SaveSiteContent($vals, $err)) json_response(['success' => false, 'message' => 'সেভ করা যায়নি: ' . $err]);
        json_response(['success' => true, 'message' => "$page ব্যানার সেভ হয়েছে।"] + $vals);
    }

    // ============================================================
    // ===== REFERRAL — বোনাস সেটিং, উইথড্র আবেদন (টাকা পাঠানো), রেফারেল তালিকা =====
    // ============================================================
    /** GET /Admin/Referrals?w=Pending|Paid|Rejected|all */
    public function Referrals(): void
    {
        $this->requireAdminPage();
        $w = (string)input_str('w', 'Pending');
        if (!in_array($w, ['Pending', 'Paid', 'Rejected', 'all'], true)) $w = 'Pending';
        // বোনাস ছাড়া রেফারার: কোন তারিখের হিসাব দেখাবে (ডিফল্ট আজ)
        $okd = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) && strtotime((string)$v) ? (string)$v : date('Y-m-d');
        $nbF = $okd(input_str('from', '')); $nbT = $okd(input_str('to', ''));
        if ($nbF > $nbT) [$nbF, $nbT] = [$nbT, $nbF];
        [$sf, $stt] = $this->socialDates();
        $this->view(null, null, ['Social' => $this->db->SocialRefSignups($sf, $stt), 'SocFrom' => $sf, 'SocTo' => $stt,
            'Settings' => $this->db->ReferralSettings(), 'Stats' => $this->db->ReferralAdminStats(), 'Tab' => $w,
            'Withdrawals' => [], 'Referrals' => $this->db->GetReferralsAdmin(), 'Overview' => $this->db->GetReferrerOverview(), 'NoBonus' => $this->db->GetRefNoBonusUsers(), 'NoBonusRange' => $this->db->NoBonusRangeCounts($nbF, $nbT), 'NbFrom' => $nbF, 'NbTo' => $nbT]);
    }

    /**
     * GET /Admin/NoBonusReferralsExcel?from=Y-m-d&to=Y-m-d — বোনাস ছাড়া রেফারাররা কোন তারিখে কতজন রেফার করেছে (Excel .xlsx)
     *  শিট ১: সারাংশ (প্রতি রেফারার মোট) · শিট ২: তারিখ অনুযায়ী · শিট ৩: প্রতিটা রেফারেলের বিস্তারিত
     */
    public function NoBonusReferralsExcel(): void
    {
        $this->requireAdminPage();
        require_once APP_ROOT . '/app/core/xlsx.php';
        $d = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) && strtotime((string)$v) ? (string)$v : date('Y-m-d');
        $from = $d(input_str('from', '')); $to = $d(input_str('to', ''));
        if ($from > $to) [$from, $to] = [$to, $from];
        // বাছাই করা রেফারার (ids = টিক দেওয়া, codes = কোড পেস্ট করা) — কিছু না দিলে বোনাস ছাড়া সবাই
        $pick = array_filter(array_map('intval', preg_split('/[^0-9]+/', (string)input_str('ids', ''))));
        preg_match_all('/MM[A-Z0-9]{6}/', strtoupper((string)input_str('codes', '')), $cm);
        if ($cm[0]) $pick = array_merge($pick, array_values($this->db->RefUserIdsByCodes($cm[0])));
        $pick = array_values(array_unique($pick));
        $refs = []; foreach ($pick ? $this->db->GetRefUsersByIds($pick) : $this->db->GetRefNoBonusUsers() as $u) $refs[(int)$u->Id] = $u;
        $rows = $this->db->GetNoBonusReferrals($from, $to, $pick ? array_keys($refs) : null);
        $nm = fn($u) => $u ? (string)($u->FullName ?: $u->UserName) : 'Deleted user';
        // যে এসেছে সে টিচার না শিক্ষার্থী — টিচার / টিচারের আবেদন / টিচার প্যাকেজ → টিচার; Student Verification / শিক্ষার্থী প্যাকেজ → শিক্ষার্থী
        $aud = [];
        if ($rows) foreach ($this->db->all('SELECT `UserId`, `Audience` FROM `PaymentRequests` WHERE `Status` IN (\'Approved\', \'Pending\') AND `UserId` IN (' . implode(',', array_map(fn($r) => (int)$r->ReferredUserId, $rows)) . ')') as $p) $aud[(int)$p->UserId][(string)$p->Audience] = true;
        $kind = function ($r) use ($aud) {
            $uid = (int)$r->ReferredUserId; $tr = account_track($uid);
            if ($tr === 'teacher' || isset($aud[$uid]['Teacher'])) return ['t', db()->GetUserById($uid)?->Role === 'Teacher' ? 'টিচার' : 'টিচার (আবেদন করেছে, এখনো Approve হয়নি)'];
            if ($tr === 'student' || isset($aud[$uid]['Student'])) return ['s', 'শিক্ষার্থী'];
            return ['n', 'এখনো ঠিক করেনি (টিচার / শিক্ষার্থী কোনোটার ফর্ম দেয়নি)'];
        };
        foreach ($rows as $r) [$r->K, $r->KLabel] = $kind($r);
        $fd = fn($v) => date('d M Y', strtotime((string)$v));
        $range = $from === $to ? $fd($from) : $fd($from) . ' — ' . $fd($to);
        $src = function ($r) {
            if (($r->Via ?? '') === 'code') return 'প্যাকেজ কেনার সময় কোড';
            if (($r->Via ?? '') === 'signupcode' || ($r->Src ?? '') === 'code') return 'সাইনআপে কোড';
            $s = (string)($r->Src ?? ''); return isset(Db::REF_SOURCES[$s]) && $s !== 'link' ? Db::REF_SOURCES[$s][0] . ' লিংক' : 'লিংক';
        };
        // সারাংশ
        $z = ['n' => 0, 'b' => 0, 't' => 0, 's' => 0, 'x' => 0];
        $sum = []; foreach ($refs as $id => $u) $sum[$id] = $z;
        $byDay = [];
        foreach ($rows as $r) {
            $id = (int)$r->ReferrerId; $kk = $r->K === 'n' ? 'x' : $r->K; $day = substr((string)$r->CreatedAt, 0, 10);
            $sum[$id] ??= $z; $byDay[$day][$id] ??= $z;
            foreach ([&$sum[$id], &$byDay[$day][$id]] as &$c) { $c['n']++; $c[$kk]++; if ($r->Bought) $c['b']++; } unset($c);
        }
        uasort($sum, fn($a, $b) => $b['n'] <=> $a['n']);
        $s1 = [[$pick ? 'বাছাই করা ' . count($refs) . ' জন রেফারার — রেফারেলের হিসাব' : 'বোনাস ছাড়া রেফারার — রেফারেলের হিসাব'], ['তারিখ', $range], ['মোট রেফারেল', count($rows)], ['প্যাকেজ কিনেছে', count(array_filter($rows, fn($r) => $r->Bought))],
            ['টিচার হিসেবে এসেছে', count(array_filter($rows, fn($r) => $r->K === 't'))], ['শিক্ষার্থী হিসেবে এসেছে', count(array_filter($rows, fn($r) => $r->K === 's'))],
            ['এখনো ঠিক করেনি', count(array_filter($rows, fn($r) => $r->K === 'n'))], [],
            ['#', 'রেফারারের নাম', 'ইউজারনেম', 'ইমেইল', 'রেফারেল কোড', 'মোট রেফার', 'টিচার', 'শিক্ষার্থী', 'এখনো ঠিক করেনি', 'প্যাকেজ কিনেছে', 'এখনো কেনেনি']];
        $i = 0; foreach ($sum as $id => $x) { $u = $refs[$id] ?? null; $s1[] = [++$i, $nm($u), $u ? '@' . $u->UserName : '', (string)($u->Email ?? ''), (string)($u->Code ?? ''), $x['n'], $x['t'], $x['s'], $x['x'], $x['b'], $x['n'] - $x['b']]; }
        $s1[] = ['', 'মোট', '', '', '', count($rows), count(array_filter($rows, fn($r) => $r->K === 't')), count(array_filter($rows, fn($r) => $r->K === 's')), count(array_filter($rows, fn($r) => $r->K === 'n')),
            count(array_filter($rows, fn($r) => $r->Bought)), count(array_filter($rows, fn($r) => !$r->Bought))];
        // তারিখ অনুযায়ী
        $s2 = [['তারিখ', 'রেফারারের নাম', 'রেফারেল কোড', 'কতজন রেফার করেছে', 'টিচার', 'শিক্ষার্থী', 'এখনো ঠিক করেনি', 'প্যাকেজ কিনেছে']];
        ksort($byDay);
        foreach ($byDay as $day => $list) { uasort($list, fn($a, $b) => $b['n'] <=> $a['n']); foreach ($list as $id => $x) { $u = $refs[$id] ?? null; $s2[] = [$fd($day), $nm($u), (string)($u->Code ?? ''), $x['n'], $x['t'], $x['s'], $x['x'], $x['b']]; }
            $s2[] = [$fd($day) . ' — মোট', '', '', array_sum(array_column($list, 'n')), array_sum(array_column($list, 't')), array_sum(array_column($list, 's')), array_sum(array_column($list, 'x')), array_sum(array_column($list, 'b'))]; }
        if (count($s2) === 1) $s2[] = ['এই সময়ে কোনো রেফারেল নেই'];
        // বিস্তারিত
        // রেফার করা ইউজারের মোবাইল: প্রোফাইলের নম্বর, না থাকলে Verification ফর্মে দেওয়া নিজের নম্বর; কোথাও না থাকলে ঘর খালি
        $kycMob = [];
        if ($rows) { try { foreach ($this->db->all('SELECT `UserId`, `Data` FROM `KycRequests` WHERE `UserId` IN (' . implode(',', array_map(fn($r) => (int)$r->ReferredUserId, $rows)) . ') ORDER BY `Id`') as $k) { $kd = json_decode((string)$k->Data, true); $m = trim((string)($kd['mobile'] ?? '')); if ($m !== '') $kycMob[(int)$k->UserId] = $m; } } catch (Throwable $e) { } }
        $mob = fn($r) => trim((string)($r->MobileNumber ?? '')) !== '' ? trim((string)$r->MobileNumber) : ($kycMob[(int)$r->ReferredUserId] ?? '');
        $s3 = [['#', 'তারিখ ও সময়', 'যে এসেছে', 'মোবাইল নম্বর', 'ইউজারনেম', 'ইমেইল', 'রেফারার', 'রেফারেল কোড', 'টিচার না শিক্ষার্থী', 'কোথা থেকে', 'প্যাকেজ কিনেছে?']];
        $i = 0; foreach ($rows as $r) { $u = $refs[(int)$r->ReferrerId] ?? null;
            $s3[] = [++$i, date('d M Y, h:i A', strtotime((string)$r->CreatedAt)), (string)($r->Name ?: $r->UserName ?: 'Deleted user'), $mob($r), $r->UserName ? '@' . $r->UserName : '', (string)($r->Email ?? ''), $nm($u), (string)($u->Code ?? ''), $r->KLabel, $src($r), $r->Bought ? 'হ্যাঁ' : 'না']; }
        $bold2 = [0]; foreach ($s2 as $k => $row) if (str_contains((string)($row[0] ?? ''), '— মোট')) $bold2[] = $k;
        xlsx_send(($pick ? 'selected-referrers-' : 'no-bonus-referrals-') . $from . ($from !== $to ? '-to-' . $to : ''), [
            ['name' => 'সারাংশ', 'rows' => $s1, 'bold' => [0, 8, count($s1) - 1], 'widths' => [6, 26, 20, 30, 14, 12, 10, 12, 16, 15, 14], 'freeze' => 9],
            ['name' => 'তারিখ অনুযায়ী', 'rows' => $s2, 'bold' => $bold2, 'widths' => [22, 26, 14, 18, 10, 12, 16, 15], 'freeze' => 1],
            ['name' => 'রেফার করা ইউজার (মোবাইল সহ)', 'rows' => $s3, 'bold' => [0], 'widths' => [6, 22, 26, 16, 20, 30, 24, 14, 34, 22, 15], 'freeze' => 1],
        ]);
    }

    /**
     * GET /Admin/RefKindReport?ids=1,2&from=&to=&format=xlsx|print
     * বাছাই করা রেফারারদের রেফারেলে কে এসেছে আর সে টিচার না শিক্ষার্থী — Excel, অথবা প্রিন্টের পেজ (ব্রাউজারে Save as PDF)।
     * ids না দিলে সব রেফারার; তারিখ না দিলে সব সময়ের।
     */
    public function RefKindReport(): void
    {
        $this->requireAdminPage();
        $pick = array_values(array_unique(array_filter(array_map('intval', preg_split('/[^0-9]+/', (string)input_str('ids', ''))))));
        $okd = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) && strtotime((string)$v) ? (string)$v : '';
        $from = $okd(input_str('from', '')); $to = $okd(input_str('to', ''));
        if ($from !== '' && $to !== '' && $from > $to) [$from, $to] = [$to, $from];
        $all = array_values(array_filter($this->db->GetReferralsAdmin(), function ($r) use ($pick, $from, $to) {
            if ($r->Status === 'Revoked') return false;
            if ($pick && !in_array((int)$r->ReferrerId, $pick, true)) return false;
            $d = substr((string)$r->CreatedAt, 0, 10);
            return ($from === '' || $d >= $from) && ($to === '' || $d <= $to);
        }));
        usort($all, fn($a, $b) => strcmp((string)$a->CreatedAt, (string)$b->CreatedAt));
        $uids = array_map(fn($r) => (int)$r->ReferredUserId, $all);
        $km = $this->db->RefKindMap($uids);
        $paid = []; $ver = []; $mob = [];
        if ($uids) {
            $in = implode(',', array_unique($uids));
            try { foreach ($this->db->all("SELECT `UserId` FROM `PaymentRequests` WHERE `Status` = 'Approved' AND `UserId` IN ($in)") as $p) $paid[(int)$p->UserId] = 1; } catch (Throwable $e) { }
            try { $this->db->EnsureEmailVerify(); } catch (Throwable $e) { }
            try { foreach ($this->db->all("SELECT `Id`, `EmailVerified`, `MobileNumber` FROM `Users` WHERE `Id` IN ($in)") as $u) { $ver[(int)$u->Id] = $u->EmailVerified === null || (int)$u->EmailVerified === 1; $mob[(int)$u->Id] = (string)($u->MobileNumber ?? ''); } }
            catch (Throwable $e) { try { foreach ($this->db->all("SELECT `Id`, `MobileNumber` FROM `Users` WHERE `Id` IN ($in)") as $u) $mob[(int)$u->Id] = (string)($u->MobileNumber ?? ''); } catch (Throwable $e2) { } }
        }
        // রেফারার অনুযায়ী ভাগ (বাছাই করা কেউ ০ জন আনলেও তালিকায় থাকে)
        $groups = [];
        $refUsers = $pick ? $this->db->GetRefUsersByIds($pick) : [];
        foreach ($refUsers as $u) $groups[(int)$u->Id] = ['name' => (string)($u->FullName ?: $u->UserName), 'user' => (string)$u->UserName, 'code' => (string)($u->Code ?? ''), 'list' => []];
        foreach ($all as $r) {
            $k = (int)$r->ReferrerId;
            $groups[$k] ??= ['name' => (string)($r->ReferrerName ?: $r->ReferrerUser ?: ('#' . $k)), 'user' => (string)$r->ReferrerUser, 'code' => (string)$r->RefCode, 'list' => []];
            $uid = (int)$r->ReferredUserId;
            $r->K = $km[$uid] ?? 'n'; $r->KLabel = Db::REF_KIND_LABEL[$r->K] ?? Db::REF_KIND_LABEL['n'];
            $r->Bought = $r->Status === 'Credited' || isset($paid[$uid]); $r->Verified = $ver[$uid] ?? true; $r->Mobile = $mob[$uid] ?? '';
            $groups[$k]['list'][] = $r;
        }
        uasort($groups, fn($a, $b) => count($b['list']) <=> count($a['list']));
        $cnt = function (array $l) { $c = ['n' => count($l), 't' => 0, 'ta' => 0, 's' => 0, 'x' => 0, 'b' => 0];
            foreach ($l as $r) { $c[$r->K === 'n' ? 'x' : $r->K]++; if ($r->Bought) $c['b']++; } return $c; };
        $fd = fn($v) => date('d M Y', strtotime((string)$v));
        $range = $from === '' && $to === '' ? 'সব সময়' : (($from !== '' ? $fd($from) : 'শুরু থেকে') . ' — ' . ($to !== '' ? $fd($to) : 'আজ পর্যন্ত'));
        $tot = $cnt($all);
        $title = ($pick ? 'বাছাই করা ' . count($groups) . ' জন রেফারার' : 'সব রেফারার') . ' — কে কাকে রেফার করেছে, কে টিচার / শিক্ষার্থী';

        // পেজেই দেখানোর জন্য (খুঁজুন বাটন) — রেফারার অনুযায়ী সংখ্যা
        if (input_str('format', 'xlsx') === 'json') {
            $out = [];
            foreach ($groups as $id => $g) { $c = $cnt($g['list']); $out[] = ['id' => $id, 'name' => $g['name'], 'user' => $g['user'], 'code' => $g['code']] + $c; }
            json_response(['success' => true, 'range' => $range, 'total' => $tot, 'rows' => $out]);
        }
        if (input_str('format', 'xlsx') === 'print') {
            // A4 মাপের আলাদা আলাদা পাতা বানিয়ে পাঠানো হয় — ব্রাউজার প্রতিটা পাতার ছবি তুলে সরাসরি PDF ফাইল নামায় (বাংলা লেখা ঠিক থাকে)
            while (ob_get_level() > 0) ob_end_clean();
            header('Content-Type: text/html; charset=utf-8');
            $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
            $pill = ['t' => '#DBEAFE;color:#1D4ED8', 'ta' => '#EDE9FE;color:#6D28D9', 's' => '#DCFCE7;color:#166534', 'n' => '#F1F5F9;color:#475569'];
            $PER = 34;   // এক পাতায় কয়টা সারি
            $pages = []; $cur = ''; $used = 0;
            $flush = function () use (&$pages, &$cur, &$used) { if ($cur !== '') $pages[] = $cur; $cur = ''; $used = 0; };
            $head = '<div class="hd"><b>মাষ্টার মশাই — রেফারেল রিপোর্ট</b><span>' . $h($range) . '</span></div>';
            // প্রথম পাতা: শিরোনাম + মোট হিসাব
            $cur = '<h1>মাষ্টার মশাই — রেফারেল রিপোর্ট</h1><p class="sub">' . $h($title) . '<br>তারিখ: ' . $h($range) . ' · তৈরি: ' . $h(date('d M Y, h:i A')) . '</p>'
                . '<div class="bar"><span>মোট রেফারেল: ' . $tot['n'] . '</span><span>টিচার: ' . $tot['t'] . '</span><span>টিচার (আবেদন করেছে): ' . $tot['ta'] . '</span><span>শিক্ষার্থী: ' . $tot['s'] . '</span><span>এখনো ঠিক করেনি: ' . $tot['x'] . '</span><span>প্যাকেজ কিনেছে: ' . $tot['b'] . '</span></div>';
            $used = 6;
            $sumHead = '<table><tr><th style="width:5%">#</th><th>রেফারার</th><th style="width:13%">কোড</th><th style="width:7%">মোট</th><th style="width:8%">টিচার</th><th style="width:10%">টিচার (আবেদন)</th><th style="width:10%">শিক্ষার্থী</th><th style="width:10%">ঠিক করেনি</th><th style="width:9%">কিনেছে</th></tr>';
            $cur .= $sumHead; $used++;
            $i = 0;
            foreach ($groups as $g) {
                if ($used >= $PER) { $cur .= '</table>'; $flush(); $cur = $head . $sumHead; $used = 2; }
                $c = $cnt($g['list']);
                $cur .= '<tr><td>' . (++$i) . '</td><td class="el">' . $h($g['name']) . ($g['user'] !== '' ? ' <small>@' . $h($g['user']) . '</small>' : '') . '</td><td>' . $h($g['code']) . '</td><td><b>' . $c['n'] . '</b></td><td>' . $c['t'] . '</td><td>' . $c['ta'] . '</td><td>' . $c['s'] . '</td><td>' . $c['x'] . '</td><td>' . $c['b'] . '</td></tr>';
                $used++;
            }
            $cur .= '</table>'; $used++;
            // প্রতিজন রেফারারের বিস্তারিত — দরকার হলে পরের পাতায় "(চলমান)" লিখে চলে
            $detHead = '<table><tr><th style="width:5%">#</th><th style="width:20%">যে এসেছে</th><th style="width:15%">ইউজারনেম</th><th style="width:24%">ইমেইল</th><th style="width:12%">কবে</th><th style="width:16%">টিচার না শিক্ষার্থী</th><th style="width:8%">কিনেছে</th></tr>';
            foreach ($groups as $g) {
                $c = $cnt($g['list']);
                $title2 = $h($g['name']) . ($g['code'] !== '' ? ' · ' . $h($g['code']) : '') . ' — ' . $c['n'] . ' জন (টিচার ' . ($c['t'] + $c['ta']) . ', শিক্ষার্থী ' . $c['s'] . ', ঠিক করেনি ' . $c['x'] . ')';
                if ($used + 4 > $PER) $flush();
                if ($cur === '') { $cur = $head; $used = 1; }
                $cur .= '<h2>' . $title2 . '</h2>'; $used += 2;
                if (!$g['list']) { $cur .= '<p class="sub">এই সময়ে কেউ আসেনি।</p>'; $used++; continue; }
                $cur .= $detHead; $used++;
                $j = 0;
                foreach ($g['list'] as $r) {
                    if ($used >= $PER) { $cur .= '</table>'; $flush(); $cur = $head . '<h2>' . $title2 . ' (চলমান)</h2>' . $detHead; $used = 4; }
                    $cur .= '<tr><td>' . (++$j) . '</td><td class="el">' . $h($r->ReferredName ?: $r->ReferredUser ?: 'Deleted user') . '</td><td class="el">' . ($r->ReferredUser ? '@' . $h($r->ReferredUser) : '') . '</td><td class="el">' . $h($r->ReferredEmail) . '</td><td>' . $h(date('d M Y', strtotime((string)$r->CreatedAt))) . '</td><td><span class="k" style="background:' . $pill[$r->K] . '">' . $h($r->KLabel) . '</span></td><td>' . ($r->Bought ? 'হ্যাঁ' : '—') . '</td></tr>';
                    $used++;
                }
                $cur .= '</table>'; $used++;
            }
            $flush();
            $fname = 'referral-report-' . ($from ?: 'all') . ($to && $to !== $from ? '-to-' . $to : '') . '.pdf';
            echo '<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $h($fname) . '</title>
                <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
                <style>@page{size:A4;margin:0}*{box-sizing:border-box}body{margin:0;background:#CBD5E1;font-family:"Hind Siliguri","Noto Sans Bengali",Arial,sans-serif;color:#0F172A}
                .top{position:sticky;top:0;z-index:5;background:#0F172A;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;font-size:14px}
                .top button{padding:9px 16px;border:none;border-radius:8px;background:#DC2626;color:#fff;font-weight:700;cursor:pointer;font-size:14px;font-family:inherit}.top button.p{background:#475569}
                .pg{width:794px;height:1123px;background:#fff;margin:16px auto;padding:38px 36px;overflow:hidden;font-size:12px;position:relative}
                .pg .no{position:absolute;bottom:16px;right:36px;font-size:10.5px;color:#64748B}
                h1{font-size:21px;margin:0 0 4px}h2{font-size:13px;margin:10px 0 5px;background:#0F172A;color:#fff;padding:5px 9px;border-radius:5px}
                .sub{color:#475569;margin:0 0 10px;font-size:12px}.bar{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 12px}.bar span{background:#F1F5F9;border-radius:999px;padding:3px 10px;font-weight:700;font-size:11.5px}
                .hd{display:flex;justify-content:space-between;border-bottom:2px solid #0F172A;padding:0 0 5px;margin:0 0 8px;font-size:11.5px}
                table{width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 6px}th,td{border:1px solid #CBD5E1;padding:0 6px;height:27px;text-align:left;vertical-align:middle;font-size:11px}
                th{background:#E2E8F0;font-size:10.5px}td.el{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}td small{color:#64748B}
                .k{display:inline-block;padding:0 7px;border-radius:999px;font-weight:700;font-size:10.5px;white-space:nowrap}
                @media print{body{background:#fff}.top{display:none}.pg{margin:0;page-break-after:always}}</style></head><body>';
            echo '<div class="top"><button id="dl">PDF ফাইল ডাউনলোড</button><button class="p" onclick="window.print()">প্রিন্ট</button><span id="st">PDF তৈরি হচ্ছে… (' . count($pages) . ' পাতা)</span></div>';
            foreach ($pages as $k => $pg) echo '<div class="pg">' . $pg . '<div class="no">পাতা ' . ($k + 1) . ' / ' . count($pages) . '</div></div>';
            // কোনো বাইরের লাইব্রেরি ছাড়া: প্রতিটা পাতা SVG (foreignObject) দিয়ে ছবি → ছবিগুলো দিয়ে নিজেই PDF ফাইল বানানো
            echo '<script>(function(){var st=document.getElementById("st"),btn=document.getElementById("dl"),busy=false,FN=' . json_encode($fname) . ';
                var css=[].map.call(document.querySelectorAll("style"),function(x){return x.textContent;}).join("\n").replace(/@media print\{[^}]*\{[^}]*\}[^}]*\{[^}]*\}[^}]*\{[^}]*\}\}/,"");
                function shot(el){return new Promise(function(ok,no){var W=794,H=1123,S=2,cl=el.cloneNode(true);cl.style.margin="0";
                    var x=new XMLSerializer().serializeToString(cl);
                    var svg="<svg xmlns=\"http://www.w3.org/2000/svg\" width=\""+W+"\" height=\""+H+"\"><foreignObject x=\"0\" y=\"0\" width=\"100%\" height=\"100%\"><div xmlns=\"http://www.w3.org/1999/xhtml\" style=\"font-family:\x27Hind Siliguri\x27,\x27Nirmala UI\x27,Vrinda,\x27Noto Sans Bengali\x27,Arial,sans-serif\"><style>"+css.replace(/&/g,"&amp;").replace(/</g,"&lt;")+"</style>"+x+"</div></foreignObject></svg>";
                    var im=new Image();im.onload=function(){var c=document.createElement("canvas");c.width=W*S;c.height=H*S;var g=c.getContext("2d");g.fillStyle="#fff";g.fillRect(0,0,c.width,c.height);g.scale(S,S);g.drawImage(im,0,0);
                        try{ok(c.toDataURL("image/jpeg",0.88));}catch(e){no(e);}};im.onerror=no;im.src="data:image/svg+xml;charset=utf-8,"+encodeURIComponent(svg);});}
                function bytes(d){var b=atob(d.split(",")[1]),u=new Uint8Array(b.length);for(var i=0;i<b.length;i++)u[i]=b.charCodeAt(i);return u;}
                function makePdf(imgs){var parts=[],off=[],len=0,enc=new TextEncoder();function put(x){var u=typeof x==="string"?enc.encode(x):x;parts.push(u);len+=u.length;}
                    var n=imgs.length,W=595.28,H=841.89,kids=[];put("%PDF-1.4\n%\xE2\xE3\xCF\xD3\n");
                    function obj(id,body,stream){off[id]=len;put(id+" 0 obj\n"+body+"\n");if(stream){put("stream\n");put(stream);put("\nendstream\n");}put("endobj\n");}
                    for(var i=0;i<n;i++)kids.push((3+i*3)+" 0 R");
                    obj(1,"<< /Type /Catalog /Pages 2 0 R >>");obj(2,"<< /Type /Pages /Kids ["+kids.join(" ")+"] /Count "+n+" >>");
                    for(var i=0;i<n;i++){var p=3+i*3,im=imgs[i],cs="q "+W+" 0 0 "+H+" 0 0 cm /Im0 Do Q";
                        obj(p,"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 "+W+" "+H+"] /Resources << /XObject << /Im0 "+(p+1)+" 0 R >> >> /Contents "+(p+2)+" 0 R >>");
                        obj(p+1,"<< /Type /XObject /Subtype /Image /Width 1588 /Height 2246 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length "+im.length+" >>",im);
                        obj(p+2,"<< /Length "+cs.length+" >>",cs);}
                    var x=len,cnt=3+n*3;put("xref\n0 "+cnt+"\n0000000000 65535 f \n");for(var k=1;k<cnt;k++)put(String(off[k]).padStart(10,"0")+" 00000 n \n");
                    put("trailer\n<< /Size "+cnt+" /Root 1 0 R >>\nstartxref\n"+x+"\n%%EOF");return new Blob(parts,{type:"application/pdf"});}
                async function make(){if(busy)return;busy=true;btn.disabled=true;try{if(document.fonts&&document.fonts.ready)await document.fonts.ready;
                    var pgs=document.querySelectorAll(".pg"),imgs=[];
                    for(var i=0;i<pgs.length;i++){st.textContent="PDF তৈরি হচ্ছে… পাতা "+(i+1)+" / "+pgs.length;imgs.push(bytes(await shot(pgs[i])));}
                    var a=document.createElement("a");a.href=URL.createObjectURL(makePdf(imgs));a.download=FN;document.body.appendChild(a);a.click();
                    st.textContent="PDF ডাউনলোড হয়েছে ("+pgs.length+" পাতা) — না এলে বাম পাশের লাল বাটনে আবার চাপুন।";}
                catch(e){console.error(e);st.textContent="PDF বানানো যায়নি — প্রিন্ট বাটন চেপে Save as PDF বাছাই করুন।";}busy=false;btn.disabled=false;}
                btn.onclick=make;window.addEventListener("load",function(){setTimeout(make,400);});})();</script></body></html>';
            exit;
        }

        require_once APP_ROOT . '/app/core/xlsx.php';
        $s1 = [[$title], ['তারিখ', $range], ['মোট রেফারেল', $tot['n']], ['টিচার', $tot['t']], ['টিচার (আবেদন করেছে, Approve হয়নি)', $tot['ta']], ['শিক্ষার্থী', $tot['s']], ['এখনো ঠিক করেনি', $tot['x']], ['প্যাকেজ কিনেছে', $tot['b']], [],
            ['#', 'রেফারারের নাম', 'ইউজারনেম', 'রেফারেল কোড', 'মোট রেফার', 'টিচার', 'টিচার (আবেদন)', 'শিক্ষার্থী', 'এখনো ঠিক করেনি', 'প্যাকেজ কিনেছে']];
        $i = 0; foreach ($groups as $g) { $c = $cnt($g['list']); $s1[] = [++$i, $g['name'], $g['user'] !== '' ? '@' . $g['user'] : '', $g['code'], $c['n'], $c['t'], $c['ta'], $c['s'], $c['x'], $c['b']]; }
        $s1[] = ['', 'মোট', '', '', $tot['n'], $tot['t'], $tot['ta'], $tot['s'], $tot['x'], $tot['b']];
        $s2 = [['রেফারার', 'রেফারেল কোড', '#', 'যে এসেছে', 'ইউজারনেম', 'ইমেইল', 'মোবাইল', 'কবে এসেছে', 'টিচার না শিক্ষার্থী', 'ইমেইল ভেরিফাই', 'প্যাকেজ কিনেছে?']];
        $bold2 = [0];
        foreach ($groups as $g) {
            $c = $cnt($g['list']);
            $s2[] = [$g['name'] . ' — মোট ' . $c['n'] . ' জন (টিচার ' . ($c['t'] + $c['ta']) . ', শিক্ষার্থী ' . $c['s'] . ', ঠিক করেনি ' . $c['x'] . ')', $g['code']]; $bold2[] = count($s2) - 1;
            $j = 0; foreach ($g['list'] as $r) $s2[] = [$g['name'], $g['code'], ++$j, (string)($r->ReferredName ?: $r->ReferredUser ?: 'Deleted user'), $r->ReferredUser ? '@' . $r->ReferredUser : '', (string)$r->ReferredEmail, $r->Mobile, date('d M Y, h:i A', strtotime((string)$r->CreatedAt)), $r->KLabel, $r->Verified ? 'হ্যাঁ' : 'না', $r->Bought ? 'হ্যাঁ' : 'না'];
            if (!$g['list']) $s2[] = ['', '', '', 'এই সময়ে কেউ আসেনি'];
        }
        xlsx_send('referral-teacher-student-' . date('Y-m-d'), [
            ['name' => 'সারাংশ', 'rows' => $s1, 'bold' => [0, 9, count($s1) - 1], 'widths' => [6, 28, 20, 14, 12, 10, 14, 12, 16, 15], 'freeze' => 10],
            ['name' => 'বিস্তারিত', 'rows' => $s2, 'bold' => $bold2, 'widths' => [26, 14, 6, 26, 18, 30, 16, 22, 26, 14, 15], 'freeze' => 1],
        ]);
    }

    /** POST /Admin/RefLinkCheck (links) — রেফারেল লিংক / কোড পেস্ট করলে প্রতিটা থেকে কতজন এসেছে */
    public function RefLinkCheck_POST(): void
    {
        $this->requireAdminJson();
        $txt = mb_substr((string)input_str('links', ''), 0, 20000);
        $found = [];   // code|src => [code, src, count]
        if (preg_match_all('/(?:[?&]ref=)?\b(MM[A-Z0-9]{6})\b([^\s]*)/i', $txt, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) {
                $code = strtoupper($x[1]); $src = '';
                if (preg_match('/[?&]src=([A-Za-z0-9_-]{1,20})/', $x[0] . $x[2], $sm)) $src = Db::CleanRefSrc($sm[1]) ?: '';
                $k = $code . '|' . $src;
                $found[$k] = ($found[$k] ?? [$code, $src, 0]); $found[$k][2]++;
            }
        }
        if (!$found) json_response(['success' => false, 'message' => 'কোনো রেফারেল লিংক বা কোড পাওয়া যায়নি — যেমন https://mashtermoshai.com/?ref=MMDQ4R97&src=copy অথবা শুধু MMDQ4R97 দিন।']);
        $out = [];
        foreach (array_slice($found, 0, 100) as [$code, $src, $times]) {
            $st = $this->db->RefLinkStats($code, $src);
            $out[] = $st ? $st + ['times' => $times, 'srcLabel' => $src !== '' ? (Db::REF_SOURCES[$src][0] ?? $src) : ''] : ['code' => $code, 'src' => $src, 'missing' => true, 'times' => $times];
        }
        json_response(['success' => true, 'items' => $out]);
    }

    /** POST /Admin/RefUserSearch (q) — বোনাস ছাড়া তালিকায় যোগ করার জন্য ইউজার খোঁজা */
    public function RefUserSearch_POST(): void
    {
        $this->requireAdminJson();
        $off = $this->db->RefNoBonusIds();
        $out = array_map(fn($u) => ['id' => (int)$u->Id, 'name' => (string)($u->FullName ?: $u->UserName), 'user' => (string)$u->UserName, 'email' => (string)$u->Email,
            'role' => role_label((string)$u->Role, (int)$u->Id), 'code' => (string)($u->Code ?? ''), 'off' => in_array((int)$u->Id, $off, true),
            'joined' => fmt_date($u->CreatedAt, 'd M Y, h:i A', ''), 'photo' => (string)($u->ProfileImageLink ?? ''), 'ini' => initials((string)($u->FullName ?: $u->UserName))],
            $this->db->SearchUsersForReferral((string)input_str('q', ''), 12));
        json_response(['success' => true, 'users' => $out]);
    }

    /** POST /Admin/SetRefNoBonus (id, on) — এই ইউজারের রেফারেলে ৳ বোনাস বন্ধ / চালু (গোনা চলতে থাকে) */
    public function SetRefNoBonus_POST(): void
    {
        $this->requireAdminJson();
        $u = $this->db->GetUserById((int)input_int('id', 0));
        if (!$u || $u->Role === 'Admin') json_response(['success' => false, 'message' => 'ইউজার পাওয়া যায়নি।']);
        $on = input_bool('on');
        $this->db->SetRefNoBonus((int)$u->Id, $on);
        try { $this->db->GetReferralCode((int)$u->Id); } catch (Throwable $e) { }   // কোড না থাকলে এখনই বানিয়ে রাখা
        $nm = (string)($u->FullName ?: $u->UserName);
        json_response(['success' => true, 'message' => $on ? "$nm এর রেফারেলে এখন থেকে বোনাস যাবে না — শুধু গোনা হবে।" : "$nm এর রেফারেল বোনাস আবার চালু হয়েছে।"]);
    }

    /**
     * GET /Admin/Reports?type=&from=&to=&q=&export=csv|print — সাইটের সব রিপোর্ট; Excel (CSV) বা PDF (প্রিন্ট করে Save as PDF)
     */
    public function Reports(): void
    {
        $this->requireAdminPage();
        require_once APP_ROOT . '/app/core/reports.php';
        $type = (string)input_str('type', 'summary');
        if (!isset(REPORT_TYPES[$type])) $type = 'summary';
        $from = report_date(input_str('from', '')); $to = report_date(input_str('to', ''));
        $q = mb_substr(trim((string)input_str('q', '')), 0, 60);
        $R = build_report($type, $from, $to, $q);
        $exp = (string)input_str('export', '');
        if ($exp === 'csv') report_csv($R, 'mashtermoshai-' . $type . '-' . date('Y-m-d'));
        $this->view(null, $R, ['Type' => $type, 'From' => $from, 'To' => $to, 'Q' => $q, 'Print' => $exp === 'print']);
    }

    /** GET /Admin/Coupons — স্পেশাল অফারের কুপন কোড: কোন প্যাকেজে, কত দাম, কতদিন, কতবার */
    public function Coupons(): void
    {
        $this->requireAdminPage();
        $this->view(null, $this->db->GetCoupons(), ['Packages' => $this->db->GetPackages(null, true)]);
    }

    /** POST /Admin/SaveCoupon (id?, code, audience, months, price, endsAt, maxUses, active, note) */
    public function SaveCoupon_POST(): void
    {
        $this->requireAdminJson();
        $id = input_int('id', 0) ?: null;
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string)input_str('code', '')));
        $aud = (string)input_str('audience', '');
        $months = max(0, (int)input_int('months', 0));
        $price = (int)input_int('price', -1);
        $ends = trim((string)input_str('endsAt', ''));
        if (strlen($code) < 3 || strlen($code) > 30) json_response(['success' => false, 'message' => 'কুপন কোড ৩–৩০ অক্ষরের দিন (ইংরেজি অক্ষর / সংখ্যা)।']);
        if (!in_array($aud, ['Teacher', 'Student'], true)) json_response(['success' => false, 'message' => 'কার জন্য — টিচার না শিক্ষার্থী বাছাই করুন।']);
        if ($price < 0 || $price > 100000) json_response(['success' => false, 'message' => 'অফারের দাম সঠিক নয়।']);
        if ($ends !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ends)) json_response(['success' => false, 'message' => 'শেষ তারিখ সঠিক নয়।']);
        $ex = $this->db->GetCouponByCode($code);
        if ($ex && (int)$ex->Id !== (int)$id) json_response(['success' => false, 'message' => 'এই কোড আগেই আছে — অন্য কোড দিন।']);
        $this->db->SaveCoupon($id, ['Code' => $code, 'Audience' => $aud, 'DurationMonths' => $months, 'Price' => $price, 'EndsAt' => $ends !== '' ? $ends . ' 23:59:59' : null,
            'MaxUses' => max(0, (int)input_int('maxUses', 0)), 'IsActive' => input_bool('active') ? 1 : 0, 'Note' => mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 200)]);
        json_response(['success' => true, 'message' => 'কুপন সেভ হয়েছে।']);
    }

    /** GET /Admin/CouponUsers/{id} — এই কোড দিয়ে কে কে প্যাকেজ কিনেছে */
    public function CouponUsers(): void
    {
        $this->requireAdminPage();
        $c = $this->db->GetCoupon((int)input_int('id', 0));
        if (!$c) not_found('কুপনটি পাওয়া যায়নি।');
        $this->view('CouponUsers', $c, ['Users' => $this->db->GetCouponUsers((string)$c->Code)]);
    }

    /** POST /Admin/CouponImage (id, image) — কুপনের কার্ডের ছবি বদলানো */
    public function CouponImage_POST(): void
    {
        $this->requireAdminJson();
        $c = $this->db->GetCoupon((int)input_int('id', 0));
        if (!$c) json_response(['success' => false, 'message' => 'কুপনটি পাওয়া যায়নি।']);
        $f = upload_file('image');
        if (!$f) json_response(['success' => false, 'message' => 'একটা ছবি বাছাই করুন।']);
        $ext = strtolower('.' . pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        if ($ext === '.jpeg') $ext = '.jpg';
        if (!in_array($ext, ['.jpg', '.png', '.webp'], true)) json_response(['success' => false, 'message' => 'JPG, PNG বা WEBP ছবি দিন।']);
        if ((int)$f['size'] > 5 * 1024 * 1024) json_response(['success' => false, 'message' => 'ছবি ৫ MB এর কম হতে হবে।']);
        if (@getimagesize($f['tmp_name']) === false) json_response(['success' => false, 'message' => 'ছবিটি সঠিক নয়।']);
        $url = save_upload($f, 'coupons', 'c' . (int)$c->Id . '_' . bin2hex(random_bytes(4)), $ext);
        $old = (string)($c->ImageUrl ?? '');
        $this->db->SetCouponImage((int)$c->Id, $url);
        if ($old !== '' && str_starts_with($old, '/uploads/coupons/c')) delete_upload($old);
        json_response(['success' => true, 'message' => 'ছবি বদলানো হয়েছে।', 'url' => $url]);
    }

    /** POST /Admin/DeleteCoupon (id) */
    public function DeleteCoupon_POST(): void
    {
        $this->requireAdminJson();
        $this->db->DeleteCoupon((int)input_int('id', 0));
        json_response(['success' => true]);
    }

    /** GET /Admin/ReferralUser/{userId} — একজন ইউজারের রেফারেল বিস্তারিত: লিংক, কোড, কোথায় শেয়ার, কত জন এসেছে / কিনেছে, টাকা তোলা / ছাড় */
    public function ReferralUser(): void
    {
        $this->requireAdminPage();
        $u = $this->db->GetUserById((int)input_int('id', 0));
        if (!$u) not_found('ইউজার পাওয়া যায়নি।');
        $this->view(null, $u, $this->db->GetReferrerDetail((int)$u->Id) + ['Settings' => $this->db->ReferralSettings(), 'NoBonus' => $this->db->IsRefNoBonus((int)$u->Id)]);
    }

    /** GET /Admin/Withdrawals?w=Pending|Paid|Rejected|all — রেফারেল বোনাসের উইথড্র আবেদন: দেখে টাকা পাঠিয়ে Paid / বাতিল */
    /** GET /Admin/Refunds?s=Pending|Approved|Rejected|all — Help Desk থেকে আসা রিফান্ড আবেদন */
    public function Refunds(): void
    {
        $this->requireAdminPage();
        $s = (string)input_str('s', 'Pending');
        if (!in_array($s, ['Pending', 'Approved', 'Rejected', 'all'], true)) $s = 'Pending';
        $this->view(null, $this->db->GetRefundRequests($s), ['S' => $s, 'PendingCount' => $this->db->CountPendingRefunds()]);
    }

    /** POST /Admin/DecideRefund (id, status = Approved|Rejected, note) — ইউজারকে নোটিফিকেশন যায়; টাকা ফেরত হাতে পাঠাতে হয় */
    public function DecideRefund_POST(): void
    {
        $this->requireAdminJson();
        $r = $this->db->GetRefundRequest(input_int('id', 0));
        if (!$r) json_response(['success' => false, 'message' => 'আবেদনটা পাওয়া যায়নি।']);
        $st = (string)input_str('status', '');
        if (!in_array($st, ['Approved', 'Rejected'], true)) json_response(['success' => false, 'message' => 'Approve না Reject বাছাই করুন।']);
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 500);
        if ($st === 'Rejected' && $note === '') json_response(['success' => false, 'message' => 'বাতিলের কারণ লিখুন — ইউজার দেখবেন।']);
        $this->db->DecideRefund((int)$r->Id, $st, $note, (int)current_user_id());
        $pk = $r->PackageName ?: ('TxnID ' . $r->TxnId);
        try {
            $this->db->CreateNotification((int)$r->UserId, $st === 'Approved' ? 'রিফান্ড অনুমোদিত ✅' : 'রিফান্ড আবেদন বাতিল',
                $st === 'Approved' ? "আপনার “{$pk}” এর রিফান্ড অনুমোদিত হয়েছে — ৭–১০ কর্মদিবসের মধ্যে যে মাধ্যমে পেমেন্ট করেছিলেন সেখানে টাকা ফেরত যাবে।" . ($note !== '' ? " ($note)" : '')
                    : "আপনার “{$pk}” এর রিফান্ড আবেদন গ্রহণ করা হয়নি — কারণ: $note", $st === 'Approved' ? 'success' : 'warning', '/Helpdesk/Contact#refundReq', 'fa-rotate-left');
        } catch (Throwable $e) { }
        json_response(['success' => true]);
    }

    public function Withdrawals(): void
    {
        $this->requireAdminPage();
        $w = (string)input_str('w', 'Pending');
        if (!in_array($w, ['Pending', 'Paid', 'Rejected', 'all'], true)) $w = 'Pending';
        $list = $this->db->GetWithdrawalsAdmin($w, 300);
        $bal = [];
        foreach ($list as $x) $bal[(int)$x->UserId] ??= $this->db->GetReferralSummary((int)$x->UserId);
        $counts = [];
        foreach (['Pending', 'Paid', 'Rejected'] as $s) $counts[$s] = (int)$this->db->scalar('SELECT COUNT(*) FROM `ReferralWithdrawals` WHERE `Status` = :s', ['s' => $s]);
        $this->view(null, $list, ['Stats' => $this->db->ReferralAdminStats(), 'Tab' => $w, 'Balances' => $bal, 'Counts' => $counts]);
    }

    /** POST /Admin/SaveReferralSettings (bonus, min, enabled) */
    public function SaveReferralSettings_POST(): void
    {
        $this->requireAdminJson();
        $bonus = input_int('bonus', -1); $min = input_int('min', 0);
        if ($bonus < 0 || $bonus > 10000) json_response(['success' => false, 'message' => 'বোনাস ০ থেকে ১০০০০ টাকার মধ্যে দিন।']);
        if ($min < 1 || $min > 100000) json_response(['success' => false, 'message' => 'সর্বনিম্ন উইথড্র ঠিক নেই।']);
        $this->db->SaveSiteContent(['ref_bonus' => (string)$bonus, 'ref_min_withdraw' => (string)$min, 'ref_enabled' => input_bool('enabled') ? '1' : '0']);
        json_response(['success' => true, 'message' => "সেভ হয়েছে — এখন থেকে রেফার করা কেউ প্যাকেজ কিনলে ৳{$bonus}।"]);
    }

    // ============================================================
    // ===== পার্টনার / এজেন্সি রেফারেল (লিংক + কোড) =====
    // ============================================================
    /** GET /Admin/References?from=&to= — ইউজাররা কার রেফারেন্সে / কোথা থেকে এসেছে (সাইনআপ আর প্যাকেজ কেনার সময় যা বেছেছে) */
    public function References(): void
    {
        $this->requireAdminPage();
        [$from, $to] = $this->partnerDates();
        $this->view(null, $this->db->GetReferenceReport($from, $to), ['Options' => $this->db->ReferenceOptions(), 'From' => $from, 'To' => $to]);
    }

    /** Referrals পেজ — সোশ্যাল মিডিয়া সেকশনের তারিখ (sf / st); না দিলে শুরু থেকে আজ পর্যন্ত */
    private function socialDates(): array
    {
        $ok = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) && strtotime((string)$v) ? (string)$v : null;
        $f = $ok(input_str('sf', '')); $t = $ok(input_str('st', ''));
        if ($f && $t && $f > $t) [$f, $t] = [$t, $f];
        return [$f, $t];
    }

    /**
     * GET /Admin/SocialReferralsExcel?sf=&st= — কে কোন সোশ্যাল মিডিয়া (Facebook, Instagram, LinkedIn ...) থেকে জেনে সাইনআপ করেছে — Excel (.xlsx)
     * তারিখ না দিলে শুরু থেকে আজ পর্যন্ত সবাই।
     */
    public function SocialReferralsExcel(): void
    {
        $this->requireAdminPage();
        [$from, $to] = $this->socialDates();
        require_once APP_ROOT . '/app/core/xlsx.php';
        $S = $this->db->SocialRefSignups($from, $to);
        $period = ($from || $to) ? date('d M Y', strtotime($from ?: '2000-01-01')) . ' — ' . date('d M Y', strtotime($to ?: date('Y-m-d'))) : 'শুরু থেকে আজ পর্যন্ত (সবাই)';
        if (!$from && $to) $period = 'শুরু থেকে ' . date('d M Y', strtotime($to));
        $s1 = [['সোশ্যাল মিডিয়া থেকে আসা ইউজার'], ['সময়', $period], ['তৈরি', date('d M Y, h:i A')], [],
            ['সোশ্যাল মিডিয়া', 'টিচার', 'শিক্ষার্থী', 'মোট সাইনআপ', 'প্যাকেজ কিনেছে (জন)', 'মোট কেনা (৳)']];
        $hdr = count($s1) - 1;
        foreach ($S['summary'] as $k => $x) $s1[] = [$x['label'], $x['t'], $x['s'], $x['t'] + $x['s'], $x['buyers'], $x['revenue']];
        $s1[] = ['মোট', array_sum(array_column($S['summary'], 't')), array_sum(array_column($S['summary'], 's')), count($S['users']), array_sum(array_column($S['summary'], 'buyers')), array_sum(array_column($S['summary'], 'revenue'))];
        $s2 = [['#', 'সাইনআপের তারিখ', 'নাম', 'ইউজারনেম', 'ইমেইল', 'মোবাইল', 'টিচার / শিক্ষার্থী', 'কোন সোশ্যাল মিডিয়া থেকে', 'প্যাকেজ কিনেছে?', 'মোট কেনা (৳)']];
        $i = 0;
        foreach ($S['users'] as $u) $s2[] = [++$i, date('d M Y, h:i A', strtotime((string)$u->CreatedAt)), (string)($u->FullName ?: $u->UserName), '@' . $u->UserName, (string)($u->Email ?? ''),
            (string)($u->MobileNumber ?? ''), $u->Role === 'Teacher' ? 'Teacher' : 'Student', $u->Platform, $u->Bought > 0 ? 'হ্যাঁ' : 'না', $u->Bought];
        if ($i === 0) $s2[] = ['এই সময়ে সোশ্যাল মিডিয়া থেকে কেউ সাইনআপ করেনি'];
        xlsx_send('social-media-signups-' . ($from || $to ? ($from ?: 'start') . '-to-' . ($to ?: date('Y-m-d')) : 'all-' . date('Y-m-d')), [
            ['name' => 'সারাংশ', 'rows' => $s1, 'bold' => [0, $hdr, count($s1) - 1], 'widths' => [24, 12, 12, 14, 20, 16], 'freeze' => $hdr + 1],
            ['name' => 'কে কোথা থেকে', 'rows' => $s2, 'bold' => [0], 'widths' => [6, 22, 26, 20, 30, 16, 16, 24, 14, 14], 'freeze' => 1],
        ]);
    }

    /** POST /Admin/SaveReferenceOptions — off[] = বন্ধ অপশন, custom = JSON {key: label}, add = নতুন অপশনের নাম */
    public function SaveReferenceOptions_POST(): void
    {
        $this->requireAdminJson();
        $all = $this->db->ReferenceOptions();
        $custom = [];
        foreach ($all as $k => $o) if ($o['custom']) $custom[$k] = $o['label'];
        $remove = (string)input_str('remove', '');
        if ($remove !== '' && isset($custom[$remove])) unset($custom[$remove]);
        $add = trim(strip_tags((string)input_str('add', '')));
        if ($add !== '') {
            if (mb_strlen($add) > 40) json_response(['success' => false, 'message' => 'নাম ৪০ অক্ষরের মধ্যে দিন।']);
            foreach ($all as $o) if (mb_strtolower($o['label']) === mb_strtolower($add)) json_response(['success' => false, 'message' => "“{$add}” আগেই আছে।"]);
            if (count($custom) >= 30) json_response(['success' => false, 'message' => 'সর্বোচ্চ ৩০টা নতুন অপশন যোগ করা যায়।']);
            $custom['c_' . bin2hex(random_bytes(4))] = $add;
        }
        $offIn = $_POST['off'] ?? null;
        $off = [];
        if (is_array($offIn)) { foreach ($offIn as $k) if (is_string($k) && $k !== 'other' && (isset($all[$k]) || isset($custom[$k]))) $off[] = $k; }
        else { foreach ($all as $k => $o) if (!$o['on'] && $k !== 'other') $off[] = $k; }   // শুধু যোগ/মোছা — আগের চালু/বন্ধ ঠিক থাকে
        $off = array_values(array_intersect($off, array_merge(array_keys(Db::REFERENCE_DEFAULTS), array_keys($custom))));
        $this->db->SaveReferenceOptions($off, $custom);
        json_response(['success' => true, 'message' => 'সেভ হয়েছে।']);
    }

    /** GET /Admin/Partners?from=&to= — একটাই স্থায়ী এজেন্সি লিংক + কোড, আর তা থেকে কত জন সাইনআপ / প্যাকেজ কিনেছে (তারিখ অনুযায়ী) */
    public function Partners(): void
    {
        $this->requireAdminPage();
        $p = $this->db->GetDefaultPartner();
        [$from, $to] = $this->partnerDates();
        $this->view(null, $p, ['Report' => $this->db->GetPartnerReport((int)$p->Id, $from, $to), 'From' => $from, 'To' => $to]);
    }

    private function partnerDates(): array
    {
        $d = function (string $k): ?string { $v = trim((string)input_str($k, '')); $x = DateTime::createFromFormat('!Y-m-d', $v); return $x && $x->format('Y-m-d') === $v ? $v : null; };
        $from = $d('from'); $to = $d('to');
        if ($from && $to && $from > $to) [$from, $to] = [$to, $from];
        return [$from, $to];
    }

    /** GET /Admin/Partner/{id} — পুরোনো লিংক; এখন একটাই পেজ */
    public function Partner(): void
    {
        $this->requireAdminPage();
        $this->redirectToAction('Partners');
    }

    /** POST /Admin/SavePartner (id = 0 হলে নতুন) */
    public function SavePartner_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        $name = trim((string)input_str('name', ''));
        $code = strtoupper(trim((string)input_str('code', '')));
        $contact = mb_substr(trim((string)input_str('contact', '')), 0, 150);
        $note = mb_substr(trim((string)input_str('note', '')), 0, 300);
        $landing = input_str('landing', 'register') === 'home' ? 'home' : 'register';
        if ($name === '' || mb_strlen($name) > 100) json_response(['success' => false, 'message' => 'এজেন্সি / পার্টনারের নাম দিন (১০০ অক্ষরের মধ্যে)।']);
        if ($id > 0 && !$this->db->GetPartner($id)) json_response(['success' => false, 'message' => 'পার্টনার পাওয়া যায়নি।']);
        if ($code === '') $code = $this->db->GeneratePartnerCode($name);
        if (($err = $this->db->ValidPartnerCode($code)) !== null) json_response(['success' => false, 'message' => $err]);
        if ($this->db->PartnerCodeTaken($code, $id)) json_response(['success' => false, 'message' => "{$code} কোডটি আগেই ব্যবহার হয়েছে — অন্য কোড দিন।"]);
        if ($id > 0) {
            $this->db->UpdatePartner($id, $name, $code, $contact, $note, $landing);
            json_response(['success' => true, 'message' => 'সেভ হয়েছে।', 'id' => $id]);
        }
        $id = $this->db->CreatePartner($name, $code, $contact, $note, $landing, (int)current_user_id());
        json_response(['success' => true, 'message' => "পার্টনার তৈরি হয়েছে — কোড: {$code}", 'id' => $id]);
    }

    /** POST /Admin/TogglePartner (id, on) — বন্ধ থাকলে লিংক / কোড কাজ করে না, পুরোনো হিসাব থাকে */
    public function TogglePartner_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        if (!$this->db->GetPartner($id)) json_response(['success' => false, 'message' => 'পার্টনার পাওয়া যায়নি।']);
        $on = input_bool('on');
        $this->db->SetPartnerActive($id, $on);
        json_response(['success' => true, 'message' => $on ? 'চালু হয়েছে — লিংক আর কোড এখন কাজ করবে।' : 'বন্ধ হয়েছে — লিংক আর কোড আর কাজ করবে না (পুরোনো হিসাব থাকবে)।']);
    }

    /** POST /Admin/DeletePartner (id) — শুধু Super Admin */
    public function DeletePartner_POST(): void
    {
        $this->requireAdminJson();
        if (!admin_is_super()) json_response(['success' => false, 'message' => 'পার্টনার মুছতে পারেন শুধু Super Admin — চাইলে "বন্ধ" করে রাখুন।']);
        $id = (int)input_int('id', 0);
        if (!$this->db->GetPartner($id)) json_response(['success' => false, 'message' => 'পার্টনার পাওয়া যায়নি।']);
        $this->db->DeletePartner($id);
        json_response(['success' => true, 'message' => 'পার্টনার মুছে ফেলা হয়েছে।']);
    }

    /** POST /Admin/ResetPartnerToken (id) — এজেন্সির রিপোর্ট লিংক বদলায় (পুরোনোটা আর খুলবে না) */
    public function ResetPartnerToken_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        if (!$this->db->GetPartner($id)) json_response(['success' => false, 'message' => 'পার্টনার পাওয়া যায়নি।']);
        $t = $this->db->ResetPartnerToken($id);
        json_response(['success' => true, 'message' => 'নতুন রিপোর্ট লিংক তৈরি হয়েছে — পুরোনো লিংক আর খুলবে না।', 'url' => site_public_url() . '/Partner/Report?t=' . $t]);
    }

    /** GET /Admin/PartnerCsv/{id}?from=&to= — এই পার্টনার থেকে আসা ইউজারদের তালিকা (CSV) */
    public function PartnerCsv(): void
    {
        $this->requireAdminPage();
        $p = $this->db->GetDefaultPartner();
        [$from, $to] = $this->partnerDates();
        $r = $this->db->GetPartnerReport((int)$p->Id, $from, $to);
        $safe = fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        $name = 'agency_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$p->Code) . '_' . ($from ?: 'start') . '_to_' . ($to ?: date('Y-m-d')) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $t = $r['totals'];
        fputcsv($out, ['Agency Link', partner_link((string)$p->Code), 'Code', $p->Code, 'From', $from ?: 'Start', 'To', $to ?: date('Y-m-d')]);
        fputcsv($out, []);
        fputcsv($out, ['SUMMARY', 'Link Clicks', 'Signups', 'Email Verified', 'Bought Package (people)', 'Packages Sold', 'Revenue (BDT)', 'Pending Payments']);
        fputcsv($out, ['Total', $t['clicks'], $t['signups'], $t['verified'], $t['buyers'], $t['orders'], $t['revenue'], $t['pending']]);
        fputcsv($out, []);
        fputcsv($out, ['DATE', 'Link Clicks', 'Signups', 'Bought Package (people)', 'Packages Sold', 'Revenue (BDT)', 'Pending Payments']);
        foreach ($r['daily'] as $d => $x) fputcsv($out, [$d, $x['clicks'], $x['signups'], $x['buyers'], $x['orders'], $x['revenue'], $x['pending']]);
        fputcsv($out, []);
        fputcsv($out, ['#', 'Signup Date', 'Name', 'Username', 'Email', 'Phone', 'Role', 'Joined Via', 'Email Verified', 'Packages Bought', 'Total Paid (BDT)', 'Last Package', 'Pending Payments']);
        foreach ($r['users'] as $i => $u) {
            fputcsv($out, array_map($safe, [$i + 1, fmt_date($u->SignedUp, 'Y-m-d H:i'), (string)$u->FullName, (string)$u->UserName, (string)$u->Email, (string)($u->MobileNumber ?? ''), $u->Role === 'Teacher' ? 'Teacher' : ($u->Role === 'Admin' ? 'Admin' : 'Student'),
                $u->Via === 'code' ? 'Code' : 'Link', $u->Verified ? 'Yes' : 'No', $u->Orders, $u->Paid, $u->LastPackage, $u->Pending]));
        }
        fclose($out);
        exit;
    }

    // ============================================================
    // ===== কোর্স (সব টিচারের কোর্স, টাকার ভাগ, টিচারকে টাকা দেওয়া) =====
    // ============================================================
    /** GET /Admin/Courses */
    public function Courses(): void { $this->requireAdminPage(); $this->coursesPage('course'); }

    /** GET /Admin/LiveClasses — লাইভ ক্লাস / ব্যাচ: বিক্রি, টাকার ভাগ, টিচারকে পাওনা (কোর্স থেকে আলাদা হিসাব) */
    public function LiveClasses(): void { $this->requireAdminPage(); $this->coursesPage('live'); }

    private function coursesPage(string $kind): void
    {
        $pend = 0;
        try {
            $this->db->EnsureCourseTables();
            $km = $this->db->CourseKindMap();
            foreach ($this->db->all("SELECT `CourseId` FROM `PaymentRequests` WHERE `CourseId` IS NOT NULL AND `Status` = 'Pending'") as $r) if (($km[(int)$r->CourseId] ?? 'course') === $kind) $pend++;
        } catch (Throwable $e) { }
        $this->view('Courses', $this->db->GetAllCoursesAdmin($kind), ['Ledger' => $this->db->GetCourseLedger($kind), 'Pct' => course_admin_pct(), 'PendingPay' => $pend, 'Kind' => $kind]);
    }

    // ============================================================ লাইভ ক্লাসের আবেদন
    /** GET /Admin/LiveApps?s=Pending|FeeSent|Paid|Approved|Rejected — টিচারের আবেদন, যোগাযোগ, ফি, Approve */
    /** /Admin/LiveAccess — চ্যাট থেকে লাইভ ক্লাসের রিকোয়েস্ট (কারণ, কত ঘণ্টা) */
    public function LiveAccess(): void
    {
        $this->requireAdminPage();
        $s = (string)input_str('s', '');
        if (!in_array($s, ['', 'Pending', 'FeeSent', 'Active', 'Rejected'], true)) $s = '';
        $list = $this->db->GetLiveReqsAdmin($s);
        foreach ($list as $a) {
            $tid = (int)$a->TeacherId;
            $a->Sub = null; try { $a->Sub = $this->db->GetActiveTeacherSubscription($tid); } catch (Throwable $e) { }
            $k = null; try { $k = $this->db->GetKyc($tid, 'teacher'); } catch (Throwable $e) { }
            $a->WhatsApp = (string)($k->D['whatsapp'] ?? ($k->D['mobile'] ?? ''));
            if ((string)($a->TeacherMobile ?? '') === '') $a->TeacherMobile = (string)($k->D['mobile'] ?? '');
            $a->FeePay = $this->db->one("SELECT r.*, m.`Name` AS MethodName FROM `PaymentRequests` r LEFT JOIN `PaymentMethods` m ON m.`Id` = r.`MethodId` WHERE r.`LiveReqId` = :l ORDER BY r.`Id` DESC LIMIT 1", ['l' => $a->Id]);
        }
        $this->view('LiveAccess', $list, ['S' => $s, 'Counts' => $this->db->CountLiveReqs()]);
    }

    /** POST /Admin/LiveAccessFee (id, fee) — প্লাটফর্ম ফি পাঠানো (০ = এখনই চালু) */
    public function LiveAccessFee_POST(): void
    {
        $this->requireAdminJson();
        $r = $this->db->GetLiveReq((int)input_int('id', 0));
        if (!$r || !in_array($r->Status, ['Pending', 'FeeSent'], true)) json_response(['success' => false, 'message' => 'রিকোয়েস্টটি পাওয়া যায়নি বা আগেই শেষ হয়েছে।']);
        if ((int)$this->db->scalar("SELECT COUNT(*) FROM `PaymentRequests` WHERE `LiveReqId` = :l AND `Status` = 'Pending'", ['l' => $r->Id]) > 0)
            json_response(['success' => false, 'message' => 'টিচারের ফি এর পেমেন্ট যাচাইয়ের অপেক্ষায় আছে — আগে সেটা Accept / Reject করুন।']);
        $fee = trim((string)input_str('fee', ''));
        if ($fee === '' || !ctype_digit($fee) || (int)$fee > 999999) json_response(['success' => false, 'message' => 'সঠিক ফি দিন (০ থেকে ৯৯৯৯৯৯)।']);
        $fee = (int)$fee;
        $this->db->SetLiveReqFee($r->Id, $fee);
        try {
            if ($fee > 0) $this->db->CreateNotification($r->TeacherId, 'লাইভ ক্লাসের প্লাটফর্ম ফি 💳', bn_num($r->Hours) . ' ঘণ্টা লাইভ ক্লাসের জন্য ফি ' . taka($fee) . ' — EPS এ পেমেন্ট করলেই চালু হবে।', 'info', '/Payment/Checkout?liveaccess=' . $r->Id, 'fa-video');
            else $this->db->CreateNotification($r->TeacherId, 'লাইভ ক্লাস চালু হয়েছে 🎉', 'অ্যাডমিন ফি ছাড়াই চালু করেছেন — চ্যাট থেকে ' . bn_num($r->Hours) . ' ঘণ্টা লাইভ ক্লাস নিতে পারবেন।', 'success', '/Chat', 'fa-video');
        } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => $fee > 0 ? 'ফি পাঠানো হয়েছে — টিচার নোটিফিকেশন পাবেন।' : 'ফি ছাড়াই চালু করা হয়েছে।']);
    }

    /** POST /Admin/LiveAccessReject (id, note) */
    public function LiveAccessReject_POST(): void
    {
        $this->requireAdminJson();
        $r = $this->db->GetLiveReq((int)input_int('id', 0));
        if (!$r || !in_array($r->Status, ['Pending', 'FeeSent'], true)) json_response(['success' => false, 'message' => 'রিকোয়েস্টটি পাওয়া যায়নি বা আগেই শেষ হয়েছে।']);
        if ((int)$this->db->scalar("SELECT COUNT(*) FROM `PaymentRequests` WHERE `LiveReqId` = :l AND `Status` = 'Pending'", ['l' => $r->Id]) > 0)
            json_response(['success' => false, 'message' => 'ফি এর পেমেন্ট যাচাই বাকি — আগে পেমেন্টটা দেখুন।']);
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        $this->db->RejectLiveReq($r->Id, $note);
        try { $this->db->CreateNotification($r->TeacherId, 'লাইভ ক্লাসের রিকোয়েস্ট বাতিল', 'অ্যাডমিন আপনার রিকোয়েস্টটি বাতিল করেছেন' . ($note !== '' ? ' — কারণ: ' . $note : '') . '। চাইলে আবার পাঠাতে পারেন।', 'warning', '/Chat', 'fa-video'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => 'বাতিল করা হয়েছে।']);
    }

    public function LiveApps(): void
    {
        $this->requireAdminPage();
        $s = (string)input_str('s', '');
        if (!in_array($s, ['', 'Pending', 'FeeSent', 'Paid', 'Approved', 'Rejected'], true)) $s = '';
        $list = $this->db->GetLiveAppsAdmin($s);
        foreach ($list as $a) {
            $tid = (int)$a->TeacherId;
            $a->Sub = null; try { $a->Sub = $this->db->GetActiveTeacherSubscription($tid); } catch (Throwable $e) { }
            $a->TeacherOpen = teacher_profile_open($tid);
            $k = null; try { $k = $this->db->GetKyc($tid, 'teacher'); } catch (Throwable $e) { }
            $a->WhatsApp = (string)($k->D['whatsapp'] ?? '');
            if ($a->WhatsApp === '') { $a->WhatsApp = (string)($k->D['mobile'] ?? ''); }
            if ((string)($a->TeacherMobile ?? '') === '') $a->TeacherMobile = (string)($k->D['mobile'] ?? '');
            $a->FeePay = $this->db->one("SELECT * FROM `PaymentRequests` WHERE `CourseId` = :c AND `Audience` = 'Publish' ORDER BY `Id` DESC LIMIT 1", ['c' => $a->Id]);
            $r = $this->db->one('SELECT COUNT(*) AS N, COALESCE(SUM(`Price`), 0) AS G, COALESCE(SUM(`TeacherShare`), 0) AS T FROM `CourseEnrollments` WHERE `CourseId` = :c', ['c' => $a->Id]);
            $a->Sold = (int)($r->N ?? 0); $a->Gross = (int)($r->G ?? 0); $a->TShare = (int)($r->T ?? 0);
        }
        $this->view('LiveApps', $list, ['S' => $s, 'Counts' => $this->db->CountLiveApps()]);
    }

    /** POST /Admin/LiveAppFee (id, fee, pct) — প্লাটফর্ম ফি আর প্রতিটা বিক্রিতে টিচারের ভাগ (%) ঠিক করে টিচারকে পাঠানো */
    public function LiveAppFee_POST(): void
    {
        $this->requireAdminJson();
        $c = $this->db->GetCourse((int)input_int('id', 0));
        if (!$c || $c->AppStatus === '') json_response(['success' => false, 'message' => 'আবেদনটি পাওয়া যায়নি।']);
        if ($c->CreatorApp) json_response(['success' => false, 'message' => 'Content Creator এর কাছ থেকে প্লাটফর্ম ফি নেওয়া হয় না — জন প্রতি ফি বসিয়ে Approve করুন।']);
        if (!in_array($c->AppStatus, ['Pending', 'FeeSent'], true)) json_response(['success' => false, 'message' => 'এই অবস্থায় ফি বদলানো যায় না (ফি দেওয়া হয়ে গেছে বা আবেদন শেষ)।']);
        if ($c->AppStatus === 'FeeSent' && (int)$this->db->scalar("SELECT COUNT(*) FROM `PaymentRequests` WHERE `CourseId` = :c AND `Audience` = 'Publish' AND `Status` = 'Pending'", ['c' => $c->Id]) > 0)
            json_response(['success' => false, 'message' => 'টিচারের ফি এর পেমেন্ট যাচাইয়ের অপেক্ষায় আছে — আগে সেটা Accept / Reject করুন।']);
        $fee = trim((string)input_str('fee', ''));
        if (!preg_match('/^\d{1,6}$/', $fee)) json_response(['success' => false, 'message' => 'প্লাটফর্ম ফি দিন (টাকায়, ফি না নিলে 0)।']);
        // টিচারের ভাগ আলাদা করে ঠিক করা হয় না — শিক্ষার্থীদের দেওয়া পুরো টাকা টিচারের (অ্যাডমিনের আয় = প্লাটফর্ম ফি)
        $this->db->SetLiveAppFee($c->Id, (int)$fee, 100);
        try {
            if ((int)$fee > 0) $this->db->CreateNotification((int)$c->TeacherId, '📡 লাইভ ক্লাসের প্লাটফর্ম ফি', '“' . $c->Title . '” লাইভ ক্লাসের প্লাটফর্ম ফি ' . taka((int)$fee) . " — EPS এ পেমেন্ট করুন, তারপর অ্যাডমিন Approve করবেন।", 'info', '/Course/LiveApply', 'fa-credit-card');
            else $this->db->CreateNotification((int)$c->TeacherId, '📡 লাইভ ক্লাসের আবেদন', '“' . $c->Title . "” লাইভ ক্লাসের জন্য কোনো প্লাটফর্ম ফি লাগবে না — অ্যাডমিন শীঘ্রই Approve করবেন।", 'success', '/Course/LiveApply', 'fa-circle-check');
        } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => (int)$fee > 0 ? 'ফি পাঠানো হয়েছে — টিচার EPS এ পেমেন্ট করলে এখানে "ফি পরিশোধ" দেখাবে।' : 'ফি ছাড়া — এখন সরাসরি Approve করতে পারবেন।']);
    }

    /** POST /Admin/LiveAppPrice (id, price) — জন প্রতি ফি (লাইভ ক্লাসের প্রাইস) বদলানো */
    public function LiveAppPrice_POST(): void
    {
        $this->requireAdminJson();
        $c = $this->db->GetCourse((int)input_int('id', 0));
        if (!$c || $c->AppStatus === '') json_response(['success' => false, 'message' => 'আবেদনটি পাওয়া যায়নি।']);
        $price = trim((string)input_str('price', ''));
        if (!preg_match('/^\d{1,6}$/', $price) || (int)$price < 10) json_response(['success' => false, 'message' => 'জন প্রতি ফি দিন — অন্তত ৳১০ (শুধু সংখ্যা)।']);
        $price = (int)$price;
        if ($price === (int)$c->Price) json_response(['success' => true, 'message' => 'ফি আগের মতোই আছে।']);
        $this->db->exec('UPDATE `Courses` SET `Price` = :p, `RegularPrice` = NULL, `UpdatedAt` = :u WHERE `Id` = :i', ['p' => $price, 'u' => now(), 'i' => $c->Id]);
        try { $this->db->CreateNotification((int)$c->TeacherId, '💲 লাইভ ক্লাসের দাম বদলেছে', '“' . $c->Title . '” লাইভ ক্লাসের জন প্রতি ফি অ্যাডমিন ' . taka((int)$c->Price) . ' থেকে ' . taka($price) . ' করেছেন।', 'info', $c->CreatorApp ? '/Creator/Live' : '/Course/LiveApply', 'fa-tag'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => 'জন প্রতি ফি ' . taka($price) . ' করা হয়েছে — এখন থেকে শিক্ষার্থীরা এই দামে কিনবে (আগে যারা কিনেছে তাদের দাম বদলাবে না)।']);
    }

    /** POST /Admin/LiveAppDecide (id, action = Approve|Reject, note) */
    public function LiveAppDecide_POST(): void
    {
        $this->requireAdminJson();
        $c = $this->db->GetCourse((int)input_int('id', 0));
        if (!$c || $c->AppStatus === '') json_response(['success' => false, 'message' => 'আবেদনটি পাওয়া যায়নি।']);
        $act = (string)input_str('action', '');
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        // Content Creator — প্লাটফর্ম ফি নেই; জন প্রতি ফি অ্যাডমিন এখানেই বসান
        if ($act === 'Approve' && $c->CreatorApp) {
            if ($c->AppStatus !== 'Pending') json_response(['success' => false, 'message' => 'এই আবেদন আগেই দেখা হয়ে গেছে।']);
            $price = trim((string)input_str('price', ''));
            if (!preg_match('/^\d{1,6}$/', $price) || (int)$price < 10) json_response(['success' => false, 'message' => 'আগে জন প্রতি ফি বসান — অন্তত ৳১০ (শুধু সংখ্যা)।']);
            $this->db->exec('UPDATE `Courses` SET `Price` = :p, `RegularPrice` = NULL WHERE `Id` = :i', ['p' => (int)$price, 'i' => $c->Id]);
            $this->db->SetLiveAppStatus($c->Id, 'Approved', $note);
            try { $this->db->CreateNotification((int)$c->TeacherId, 'আপনার লাইভ কোর্স Approve হয়েছে 🎉', '“' . $c->Title . '” এখন Course পেজে আছে, জন প্রতি ফি ' . taka((int)$price) . '। এখন লাইভ ক্লাসের তারিখ দিন — তারিখ দিলেই শিক্ষার্থীরা ভর্তি হতে পারবে।', 'success', '/Course/Build/' . $c->Id, 'fa-tower-broadcast'); } catch (Throwable $e) { }
            json_response(['success' => true, 'message' => 'Approve হয়েছে — জন প্রতি ফি ' . taka((int)$price) . ', কোর্সটা Course পেজে প্রকাশিত।']);
        }
        if ($act === 'Approve') {
            if ($c->AppStatus !== 'Paid') json_response(['success' => false, 'message' => $c->AppStatus === 'FeeSent' ? 'টিচার এখনো প্লাটফর্ম ফি দেননি — পেমেন্ট এলে তারপর Approve করুন।' : 'আগে প্লাটফর্ম ফি ঠিক করে পাঠান (ফি না নিলে 0)।']);
            $this->db->SetLiveAppStatus($c->Id, 'Approved', $note);
            try { $this->db->CreateNotification((int)$c->TeacherId, 'লাইভ ক্লাস Approve হয়েছে 🎉', '“' . $c->Title . '” এখন কোর্স পেজে প্রকাশিত — শিক্ষার্থীরা কিনতে পারবে। ক্লাসের সময় "ক্লাস শুরু করুন" থেকে লাইভে যান।', 'success', '/Course/LiveApply', 'fa-tower-broadcast'); } catch (Throwable $e) { }
            json_response(['success' => true, 'message' => 'Approve হয়েছে — লাইভ ক্লাস কোর্স পেজে প্রকাশিত।']);
        }
        if ($act !== 'Reject') json_response(['success' => false, 'message' => 'ভুল অনুরোধ।']);
        if ($c->AppStatus === 'Approved' && $this->db->CountCourseEnrollments($c->Id) > 0) json_response(['success' => false, 'message' => 'শিক্ষার্থী কিনে ফেলেছে — এখন বাতিল করা যাবে না। দরকার হলে Live Classes পেজ থেকে ব্লক করুন।']);
        $paid = $c->AppStatus === 'Paid' || ($c->AppStatus === 'Approved' && (int)$c->PlatformFee > 0);
        $this->db->SetLiveAppStatus($c->Id, 'Rejected', $note);
        try { $this->db->CreateNotification((int)$c->TeacherId, 'লাইভ ক্লাসের আবেদন গ্রহণ করা হয়নি', '“' . $c->Title . '”' . ($note !== '' ? " — কারণ: $note" : '') . ($paid ? ' · দেওয়া প্লাটফর্ম ফি ফেরতের বিষয়ে অ্যাডমিন যোগাযোগ করবেন।' : ' · চাইলে ঠিক করে আবার পাঠাতে পারেন।'), 'warning', $c->CreatorApp ? '/Creator/Live' : '/Course/LiveApply', 'fa-circle-xmark'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => 'আবেদন বাতিল হয়েছে' . ($paid ? ' — টিচার ফি দিয়েছিলেন, ফেরতের ব্যবস্থা করুন।' : '।')]);
    }

    /** GET /Admin/LiveRecordings — Content Creator দের লাইভ ক্লাসের রেকর্ডিং (নিজে থেকে আসে) */
    public function LiveRecordings(): void
    {
        $this->requireAdminPage();
        $this->view('LiveRecordings', $this->db->GetCreatorRecordings(input_bool('sync')), ['BbbReady' => bbb_ready()]);
    }

    /** POST /Admin/ReleaseRecording (id, lessons = "1,2", title, price) — বাছাই করা রেকর্ডিং রেকর্ডেড কোর্স হিসেবে Course পেজে */
    public function ReleaseRecording_POST(): void
    {
        $this->requireAdminJson();
        $c = $this->db->GetCourse((int)input_int('id', 0));
        if (!$c || !$c->CreatorApp) json_response(['success' => false, 'message' => 'লাইভ কোর্সটি পাওয়া যায়নি।']);
        $title = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('title', '')))), 0, 150);
        if (mb_strlen($title) < 3) json_response(['success' => false, 'message' => 'রেকর্ডেড কোর্সের নাম দিন।']);
        $price = trim((string)input_str('price', ''));
        if (!preg_match('/^\d{1,6}$/', $price)) json_response(['success' => false, 'message' => 'জন প্রতি দাম দিন (শুধু সংখ্যা, ফ্রি হলে 0)।']);
        $ids = array_map('intval', array_filter(explode(',', (string)input_str('lessons', '')), 'ctype_digit'));
        $had = (int)$this->db->scalar('SELECT COUNT(*) FROM `Courses` WHERE `FromCourseId` = :i', ['i' => $c->Id]) > 0;
        if (!$had && !array_filter($this->db->GetLessons($c->Id), fn($l) => $l->RecordingUrl && in_array($l->Id, $ids, true))) json_response(['success' => false, 'message' => 'অন্তত একটা তৈরি হওয়া রেকর্ডিং বাছাই করুন।']);
        [$rid, $n] = $this->db->ReleaseRecordings($c, $ids, $title, (int)$price, (int)current_user_id());
        try {
            if (!$had) $this->db->CreateNotification((int)$c->TeacherId, 'আপনার রেকর্ডেড ক্লাস Course পেজে 🎬', "“{$title}” এখন Course পেজে আছে — নতুন শিক্ষার্থীরা কিনে দেখতে পারবে।", 'success', '/Course/Details/' . $rid, 'fa-circle-play');
            elseif ($n) foreach ($this->db->GetEnrolledUserIds($rid) as $uid) $this->db->CreateNotification($uid, 'নতুন ক্লাস যোগ হয়েছে 🎬', "“{$title}” কোর্সে {$n}টা নতুন ক্লাস এসেছে।", 'info', '/Course/Learn/' . $rid, 'fa-circle-play');
        } catch (Throwable $e) { }
        json_response(['success' => true, 'id' => $rid, 'message' => $had ? 'আপডেট হয়েছে' . ($n ? ' — ' . bn_num($n) . 'টা নতুন ক্লাস যোগ হয়েছে।' : '।') : 'রেকর্ডেড কোর্স Course পেজে ছাড়া হয়েছে।']);
    }

    /** POST /Admin/ToggleCourse (id, hidden) — অ্যাডমিন কোর্স লুকায় / আবার দেখায় */
    public function ToggleCourse_POST(): void
    {
        $this->requireAdminJson();
        $c = $this->db->GetCourse((int)input_int('id', 0));
        if (!$c) json_response(['success' => false, 'message' => 'কোর্সটি পাওয়া যায়নি।']);
        $h = input_bool('hidden');
        $this->db->SetCourseHidden($c->Id, $h);
        if ($h) { try { $this->db->CreateNotification((int)$c->TeacherId, 'কোর্স লুকানো হয়েছে', "অ্যাডমিন “{$c->Title}” কোর্সটি Course পেজ থেকে লুকিয়েছেন — বিস্তারিত জানতে Helpdesk এ যোগাযোগ করুন।", 'warning', '/Course/Manage', 'fa-eye-slash'); } catch (Throwable $e) { } }
        json_response(['success' => true, 'message' => $h ? 'কোর্স লুকানো হয়েছে — Course পেজে দেখাবে না (কেনা শিক্ষার্থীরা ক্লাস করতে পারবে)।' : 'কোর্স আবার দেখাচ্ছে।']);
    }

    /** GET /Admin/CourseView/{id} — একটা কোর্সের সব কিছু: টিচার, দাম, ক্লাস, অ্যাসাইনমেন্ট, কুইজ, কে কে কিনেছে */
    public function CourseView(): void
    {
        $this->requireAdminPage();
        $c = $this->db->GetCourse((int)input_int('id', 0));
        if (!$c) not_found('কোর্সটি পাওয়া যায়নি।');
        $pend = [];
        try { $pend = $this->db->all("SELECT p.*, u.`FullName`, u.`UserName`, u.`MobileNumber` FROM `PaymentRequests` p LEFT JOIN `Users` u ON u.`Id` = p.`UserId` WHERE p.`CourseId` = :c AND p.`Audience` = 'Course' AND p.`Status` = 'Pending' ORDER BY p.`Id` DESC", ['c' => $c->Id]); } catch (Throwable $e) { }
        $this->view('CourseView', $c, ['Lessons' => $this->db->GetLessons($c->Id), 'Tasks' => $this->db->GetTasks($c->Id), 'Students' => $this->db->GetCourseStudentsAdmin($c->Id), 'Pending' => $pend]);
    }

    /** POST /Admin/BlockCourse (id, blocked, reason) — কোর্স পুরো বন্ধ: কেউ কিনতে / দেখতে পারবে না, টিচার এডিট করতে পারবে না */
    public function BlockCourse_POST(): void
    {
        $this->requireAdminJson();
        $c = $this->db->GetCourse((int)input_int('id', 0));
        if (!$c) json_response(['success' => false, 'message' => 'কোর্সটি পাওয়া যায়নি।']);
        $b = input_bool('blocked');
        $reason = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('reason', '')))), 0, 300);
        $this->db->SetCourseBlocked($c->Id, $b, $reason);
        $kl = $c->KindLabel;
        try {
            if ($b) {
                $this->db->CreateNotification((int)$c->TeacherId, $kl . ' ব্লক করা হয়েছে', "অ্যাডমিন আপনার “{$c->Title}” {$kl}টি ব্লক করেছেন।" . ($reason !== '' ? " কারণ: $reason" : '') . ' বিস্তারিত জানতে Helpdesk এ যোগাযোগ করুন।', 'warning', '/Course/Manage', 'fa-ban');
                foreach ($this->db->GetEnrolledUserIds($c->Id) as $uid) $this->db->CreateNotification($uid, $kl . ' সাময়িক বন্ধ', "“{$c->Title}” {$kl}টি অ্যাডমিন সাময়িকভাবে বন্ধ করেছেন। বিস্তারিত জানতে Helpdesk এ যোগাযোগ করুন।", 'warning', '/Course/My', 'fa-ban');
            } else {
                $this->db->CreateNotification((int)$c->TeacherId, $kl . ' আবার চালু', "আপনার “{$c->Title}” {$kl}টি অ্যাডমিন আবার চালু করেছেন।", 'success', '/Course/Manage', 'fa-circle-check');
                foreach ($this->db->GetEnrolledUserIds($c->Id) as $uid) $this->db->CreateNotification($uid, $kl . ' আবার চালু', "“{$c->Title}” {$kl}টি আবার চালু হয়েছে — ক্লাস করতে পারবেন।", 'success', '/Course/Learn/' . $c->Id, 'fa-circle-check');
            }
        } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => $b ? $kl . ' ব্লক হয়েছে — কেউ কিনতে বা দেখতে পারবে না, টিচার এডিট করতে পারবে না।' : $kl . ' আবার চালু হয়েছে।']);
    }

    /** POST /Admin/AddCoursePayout (teacherId, amount, method, note) — টিচারকে তার ভাগের টাকা পাঠানোর রেকর্ড */
    public function AddCoursePayout_POST(): void
    {
        $this->requireAdminJson();
        $tid = (int)input_int('teacherId', 0);
        $row = null;
        $kind = input_str('kind', '') === 'live' ? 'live' : 'course';
        foreach ($this->db->GetCourseLedger($kind) as $r) if ((int)$r->TeacherId === $tid) $row = $r;
        if (!$row) json_response(['success' => false, 'message' => 'টিচার পাওয়া যায়নি।']);
        $amt = (int)input_int('amount', 0);
        if ($amt <= 0) json_response(['success' => false, 'message' => 'টাকার পরিমাণ দিন।']);
        if ($amt > $row->Due) json_response(['success' => false, 'message' => 'বাকি আছে ' . taka($row->Due) . ' — এর বেশি দেওয়া যাবে না।']);
        $method = mb_substr(trim(strip_tags((string)input_str('method', ''))), 0, 40);
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        $this->db->AddCoursePayout($tid, $amt, $method, $note, (int)current_user_id(), $kind);
        try { $this->db->CreateNotification($tid, 'কোর্সের টাকা পাঠানো হয়েছে 💸', 'আপনার কোর্স বিক্রির ভাগ থেকে ' . taka($amt) . ($method !== '' ? " ($method)" : '') . ' পাঠানো হয়েছে।' . ($note !== '' ? ' ' . $note : ''), 'success', '/Course/Earnings', 'fa-money-bill-transfer'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => taka($amt) . ' পাঠানো হিসেবে রেকর্ড হয়েছে — টিচার নোটিফিকেশন পাবে।']);
    }

    /** POST /Admin/SaveCourseSettings (pct) — কোর্সের দামের কত % অ্যাডমিন রাখবে (এরপরের বিক্রি থেকে) */
    /** POST /Admin/SavePublishFee (feeCourse, feeLive) — ফাঁকা = টিচাররা প্রকাশ করতে পারবে না, 0 = ফ্রি */
    public function SavePublishFee_POST(): void
    {
        $this->requireAdminJson();
        if (!admin_is_super()) json_response(['success' => false, 'message' => 'এটা শুধু Super Admin বদলাতে পারেন।']);
        $out = [];
        foreach (['feeCourse' => 'course_fee_course', 'feeLive' => 'course_fee_live'] as $in => $key) {
            $v = trim((string)input_str($in, ''));
            if ($v !== '' && (!ctype_digit($v) || (int)$v > 100000)) json_response(['success' => false, 'message' => 'ফি সঠিক সংখ্যা দিন (অথবা ফাঁকা রাখুন)।']);
            $out[$key] = $v === '' ? '' : (string)(int)$v;
        }
        $this->db->SaveSiteContent($out);
        json_response(['success' => true, 'message' => 'সেভ হয়েছে।']);
    }

    public function SaveCourseSettings_POST(): void
    {
        $this->requireAdminJson();
        if (!admin_is_super()) json_response(['success' => false, 'message' => 'এটা শুধু Super Admin বদলাতে পারেন।']);
        $p = (int)input_int('pct', -1);
        if ($p < 0 || $p > 100) json_response(['success' => false, 'message' => '০ থেকে ১০০ এর মধ্যে দিন।']);
        $this->db->SaveSiteContent(['course_admin_pct' => (string)$p]);
        json_response(['success' => true, 'message' => "সেভ হয়েছে — এখন থেকে প্রতিটা বিক্রির {$p}% অ্যাডমিন, " . (100 - $p) . '% টিচার।']);
    }

    // ============================================================
    // ===== লাইভ ক্লাস সার্ভার (BigBlueButton) — শুধু Super Admin =====
    // ============================================================
    /** GET /Admin/LiveSettings */
    public function LiveSettings(): void
    {
        $this->requireAdminPage();
        $c = $this->db->GetSiteContent(['bbb_url' => 'https://live.mashtermoshai.com/bigbluebutton/', 'bbb_secret' => '']);
        $sec = trim((string)$c['bbb_secret']);
        $this->view(null, null, ['Url' => $c['bbb_url'], 'HasSecret' => $sec !== '', 'Hint' => $sec !== '' ? '••••' . substr($sec, -4) : '']);
    }

    /** POST /Admin/SaveLiveSettings (url, secret — খালি রাখলে আগেরটাই থাকে) */
    public function SaveLiveSettings_POST(): void
    {
        $this->requireAdminJson();
        $url = trim((string)input_str('url', ''));
        if (!preg_match('#^https://[a-z0-9.-]+(:\d+)?(/[^\s]*)?$#i', $url) || mb_strlen($url) > 200) json_response(['success' => false, 'message' => 'সার্ভারের ঠিকানা https:// দিয়ে দিন — যেমন https://live.mashtermoshai.com/bigbluebutton/']);
        $v = ['bbb_url' => $url];
        $sec = trim((string)input_str('secret', ''));
        if (input_bool('clear')) $v['bbb_secret'] = '';
        elseif ($sec !== '') {
            if (!preg_match('/^[A-Za-z0-9]{16,128}$/', $sec)) json_response(['success' => false, 'message' => 'Secret টা ঠিক নেই — শুধু ইংরেজি অক্ষর আর সংখ্যা (সার্ভারে `sudo bbb-conf --secret` চালালে দেখায়)।']);
            $v['bbb_secret'] = $sec;
        }
        $this->db->SaveSiteContent($v);
        json_response(['success' => true, 'message' => 'সেভ হয়েছে। এখন "সংযোগ পরীক্ষা" চাপুন।']);
    }

    /** POST /Admin/TestLiveServer — সার্ভারে যোগাযোগ হয় কিনা আর secret ঠিক কিনা */
    public function TestLiveServer_POST(): void
    {
        $this->requireAdminJson();
        if (!bbb_ready()) json_response(['success' => false, 'message' => 'আগে সার্ভারের ঠিকানা আর secret সেভ করুন।']);
        $err = null;
        $x = bbb_call('getMeetings', [], $err);
        if (!$x || (string)$x->returncode !== 'SUCCESS') json_response(['success' => false, 'message' => $err ?: 'সংযোগ হয়নি।']);
        $n = isset($x->meetings->meeting) ? count($x->meetings->meeting) : 0;
        json_response(['success' => true, 'message' => "সংযোগ ঠিক আছে ✅ — এখন {$n}টা মিটিং চলছে।"]);
    }

    // ============================================================
    // ===== Telegram নোটিফিকেশন (শুধু Super Admin) =====
    // ============================================================
    /** GET /Admin/Telegram */
    public function Telegram(): void
    {
        $this->requireAdminPage();
        $s = tg_settings(true);
        $bot = null;
        if ($s['token'] !== '') { $err = null; $me = tg_call($s['token'], 'getMe', [], $err, 5); $bot = $me ? ['user' => (string)($me['username'] ?? ''), 'name' => (string)($me['first_name'] ?? '')] : ['error' => $err]; }
        $this->view(null, null, ['S' => $s, 'Bot' => $bot, 'Hint' => $s['token'] !== '' ? '••••' . substr($s['token'], -4) : '']);
    }

    // ===================== ফ্রি চ্যাট ও লাইভ ক্লাস (টিচার ↔ শিক্ষার্থী জোড়া) =====================
    /** GET /Admin/ChatFree — অ্যাডমিন যে জোড়াগুলোকে প্যাকেজ ছাড়া চ্যাট আর লাইভ ক্লাসের অনুমতি দিয়েছেন */
    public function ChatFree(): void
    {
        $this->requireAdminPage();
        $this->view(null, null, ['Pairs' => $this->db->GetChatFreePairs()]);
    }

    /** GET /Admin/ChatFreeFind?q=&role=Teacher|User — নাম / ইউজারনেম / ইমেইল / মোবাইল / Teacher ID দিয়ে খোঁজা */
    public function ChatFreeFind(): void
    {
        $this->requireAdminJson();
        $q = trim((string)input_str('q', ''));
        $role = input_str('role', 'User') === 'Teacher' ? 'Teacher' : 'User';
        if (mb_strlen($q) < 2) json_response(['success' => true, 'users' => []]);
        if ($role === 'Teacher' && preg_match('/^\s*(?:tch)?\s*-?\s*(\d{4,})\s*$/i', $q, $m)) {
            $rows = $this->db->all("SELECT u.`Id`, u.`FullName`, u.`UserName`, u.`Email`, u.`ProfileImageLink` FROM `Users` u JOIN `TeacherRequests` r ON r.`UserId` = u.`Id` WHERE u.`Role` = 'Teacher' AND r.`Id` = :r LIMIT 5", ['r' => (int)$m[1] - 1000]);
        } else {
            $like = '%' . ltrim($q, '@') . '%';
            $rows = $this->db->all("SELECT `Id`, `FullName`, `UserName`, `Email`, `ProfileImageLink` FROM `Users` WHERE `Role` = :role AND (`FullName` LIKE :a OR `UserName` LIKE :b OR `Email` LIKE :c OR `MobileNumber` LIKE :d OR CAST(`Id` AS CHAR) = :id) ORDER BY `Id` DESC LIMIT 12",
                ['role' => $role, 'a' => $like, 'b' => $like, 'c' => $like, 'd' => $like, 'id' => $q]);
        }
        json_response(['success' => true, 'users' => array_map(function ($u) use ($role) {
            $n = !is_blank($u->FullName) ? (string)$u->FullName : (string)$u->UserName;
            return ['id' => (int)$u->Id, 'name' => $n, 'user' => (string)$u->UserName, 'email' => (string)$u->Email, 'code' => $role === 'Teacher' ? teacher_code((int)$u->Id) : '', 'photo' => (string)($u->ProfileImageLink ?? ''), 'initials' => initials($n, 'U')];
        }, $rows)]);
    }

    /** POST /Admin/ChatFreeAdd (teacherId, studentId, note) — জোড়া যোগ + দুজনের মধ্যে চ্যাট খুলে দেওয়া */
    public function ChatFreeAdd_POST(): void
    {
        $this->requireAdminJson();
        $tid = input_int('teacherId', 0); $sid = input_int('studentId', 0);
        $t = $tid ? $this->db->GetUserById($tid) : null; $s = $sid ? $this->db->GetUserById($sid) : null;
        if (!$t || $t->Role !== 'Teacher') json_response(['success' => false, 'message' => 'টিচার বাছাই করুন।']);
        if (!$s || $s->Role !== 'User') json_response(['success' => false, 'message' => 'শিক্ষার্থী বাছাই করুন।']);
        $note = mb_substr(trim((string)input_str('note', '')), 0, 200);
        if (!$this->db->AddChatFree($tid, $sid, $note, current_user_id())) json_response(['success' => false, 'message' => 'এই জোড়া আগে থেকেই যোগ করা আছে।']);
        $key = $this->db->OpenDirectChat($sid, $tid);
        $tn = !is_blank($t->FullName) ? $t->FullName : $t->UserName; $sn = !is_blank($s->FullName) ? $s->FullName : $s->UserName;
        try {
            $this->db->CreateNotification($tid, 'ফ্রি চ্যাট চালু 🎉', "মাষ্টার মশাই আপনাকে {$sn} এর সাথে প্যাকেজ ছাড়াই চ্যাট আর লাইভ ক্লাস করার সুযোগ দিয়েছে।", 'success', '/Chat?c=' . $key, 'fa-handshake');
            $this->db->CreateNotification($sid, 'ফ্রি চ্যাট চালু 🎉', "মাষ্টার মশাই আপনাকে {$tn} এর সাথে ফ্রি চ্যাট আর লাইভ ক্লাসের সুযোগ দিয়েছে।", 'success', '/Chat?c=' . $key, 'fa-handshake');
        } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => 'যোগ হয়েছে — দুজনের চ্যাট খুলে দেওয়া হয়েছে।']);
    }

    /** POST /Admin/ChatFreeRemove (id) — ফ্রি সুবিধা বন্ধ (চ্যাটের মেসেজ থাকে, আবার প্যাকেজের নিয়ম চালু হয়) */
    public function ChatFreeRemove_POST(): void
    {
        $this->requireAdminJson();
        $this->db->RemoveChatFree(input_int('id', 0));
        json_response(['success' => true]);
    }

    /** POST /Admin/SaveTelegram (token) — যাচাই করে সেভ, সাথে যারা START চেপেছে তাদের খুঁজে যোগ */
    public function SaveTelegram_POST(): void
    {
        $this->requireAdminJson();
        $tok = trim((string)input_str('token', ''));
        if ($tok === '') json_response(['success' => false, 'message' => 'BotFather এর দেওয়া token টা দিন।']);
        $err = null;
        $me = tg_call($tok, 'getMe', [], $err);
        if (!$me) json_response(['success' => false, 'message' => $err ?: 'Token যাচাই করা যায়নি।']);
        $old = tg_settings(true);
        $this->db->SaveSiteContent(['tg_token' => $tok] + ($old['token'] !== $tok ? ['tg_chats' => '[]'] : []));
        tg_settings(true);
        [$added, $total] = $this->tgFindChats($tok);
        json_response(['success' => true, 'message' => '@' . ($me['username'] ?? '') . ' যুক্ত হয়েছে। ' . ($total ? "{$total}টা চ্যাটে নোটিফিকেশন যাবে।" : 'এখন মোবাইলে বটে ঢুকে START চাপুন, তারপর "চ্যাট খুঁজুন" চাপুন।')]);
    }

    /** বটে যারা START চেপেছে / যে গ্রুপে বট আছে — সেগুলো তালিকায় যোগ। [নতুন, মোট] */
    private function tgFindChats(string $tok): array
    {
        $err = null;
        $ups = tg_call($tok, 'getUpdates', ['limit' => 100, 'timeout' => 0], $err) ?: [];
        $chats = [];
        foreach (tg_settings(true)['chats'] as $c) $chats[(string)$c['id']] = $c;
        $added = 0;
        foreach ((array)$ups as $u) {
            $m = $u['message'] ?? $u['my_chat_member'] ?? $u['channel_post'] ?? null;
            $c = $m['chat'] ?? null;
            if (!$c || !isset($c['id'])) continue;
            $id = (string)$c['id'];
            if (isset($chats[$id])) continue;
            $name = trim(($c['title'] ?? '') ?: (($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')));
            $chats[$id] = ['id' => $id, 'name' => mb_substr($name !== '' ? $name : $id, 0, 60), 'type' => (string)($c['type'] ?? '')];
            $added++;
        }
        $this->db->SaveSiteContent(['tg_chats' => json_encode(array_values($chats), JSON_UNESCAPED_UNICODE)]);
        tg_settings(true);
        if ($added) foreach (array_slice(array_values($chats), -$added) as $c) tg_call($tok, 'sendMessage', ['chat_id' => $c['id'], 'text' => "✅ মাষ্টার মশাই এর অ্যাডমিন নোটিফিকেশন চালু হয়েছে — নতুন পেমেন্ট, Verification ইত্যাদি এখানে আসবে।"], $err, 5);
        return [$added, count($chats)];
    }

    /** POST /Admin/TelegramFindChats */
    public function TelegramFindChats_POST(): void
    {
        $this->requireAdminJson();
        $s = tg_settings(true);
        if ($s['token'] === '') json_response(['success' => false, 'message' => 'আগে token সেভ করুন।']);
        [$added, $total] = $this->tgFindChats($s['token']);
        json_response(['success' => true, 'message' => $added ? "{$added}টা নতুন চ্যাট যোগ হয়েছে (মোট {$total})।" : ($total ? 'নতুন কোনো চ্যাট নেই।' : 'কোনো চ্যাট পাওয়া যায়নি — মোবাইলে বটে ঢুকে START চাপুন বা কিছু লিখে পাঠান, তারপর আবার চাপুন।')]);
    }

    /** POST /Admin/TelegramRemoveChat (id) */
    public function TelegramRemoveChat_POST(): void
    {
        $this->requireAdminJson();
        $id = (string)input_str('id', '');
        $chats = array_values(array_filter(tg_settings(true)['chats'], fn($c) => (string)$c['id'] !== $id));
        $this->db->SaveSiteContent(['tg_chats' => json_encode($chats, JSON_UNESCAPED_UNICODE)]);
        json_response(['success' => true, 'message' => 'সরানো হয়েছে।']);
    }

    /** POST /Admin/TelegramTest */
    public function TelegramTest_POST(): void
    {
        $this->requireAdminJson();
        $s = tg_settings(true);
        if (!$s['on']) json_response(['success' => false, 'message' => 'আগে token আর অন্তত একটা চ্যাট যোগ করুন।']);
        $ok = 0; $last = null;
        foreach ($s['chats'] as $c) { $err = null; if (tg_call($s['token'], 'sendMessage', ['chat_id' => (string)$c['id'], 'text' => tg_format('🔔 পরীক্ষামূলক মেসেজ', 'মাষ্টার মশাই অ্যাডমিন প্যানেল থেকে — এটা পেলে সব ঠিক আছে।', '/Admin/Dashboard'), 'parse_mode' => 'HTML', 'disable_web_page_preview' => true], $err)) $ok++; else $last = $err; }
        json_response(['success' => $ok > 0, 'message' => $ok ? "{$ok}টা চ্যাটে পাঠানো হয়েছে — মোবাইলে দেখুন।" : ($last ?: 'পাঠানো যায়নি।')]);
    }

    /** POST /Admin/TelegramDailyNow — আজকের ডেইলি রিপোর্ট এখনই (পরীক্ষা; রাত ১১টার রিপোর্ট আগের মতোই যাবে) */
    public function TelegramDailyNow_POST(): void
    {
        $this->requireAdminJson();
        $s = tg_settings(true);
        if (!$s['on']) json_response(['success' => false, 'message' => 'আগে token আর অন্তত একটা চ্যাট যোগ করুন।']);
        $day = (int)date('G') >= TG_DAILY_HOUR ? date('Y-m-d', strtotime('+1 day')) : date('Y-m-d');   // এখন পর্যন্ত চলমান দিনের হিসাব
        $ok = tg_send_all(tg_daily_text($day));
        json_response(['success' => $ok > 0, 'message' => $ok ? "{$ok}টা চ্যাটে রিপোর্ট পাঠানো হয়েছে — মোবাইলে দেখুন।" : 'পাঠানো যায়নি।']);
    }

    /** POST /Admin/SaveTelegramEvents (on[] = payment, verify ...) — কোন ঘটনাগুলো Telegram এ যাবে; clear=1 হলে token মুছে বন্ধ */
    public function SaveTelegramEvents_POST(): void
    {
        $this->requireAdminJson();
        if (input_bool('clear')) { $this->db->SaveSiteContent(['tg_token' => '', 'tg_chats' => '[]']); json_response(['success' => true, 'message' => 'Telegram নোটিফিকেশন বন্ধ করা হয়েছে।']); }
        $on = $_POST['on'] ?? [];
        $on = is_array($on) ? $on : [];
        $off = array_values(array_filter(array_keys(TG_EVENTS), fn($k) => !in_array($k, $on, true)));
        $this->db->SaveSiteContent(['tg_off' => json_encode($off)]);
        json_response(['success' => true, 'message' => 'সেভ হয়েছে।']);
    }

    // ============================================================
    // ===== META PIXEL & CONVERSIONS API (শুধু Super Admin) =====
    // ============================================================
    /** GET /Admin/MetaPixel */
    /** GET /Admin/Games — গেম চালু / বন্ধ আর আজকের হিসাব */
    public function Games(): void
    {
        $this->requireAdminPage();
        $day = date('Y-m-d'); $st = ['today' => 0, 'players' => 0, 'all' => 0, 'users' => 0]; $top = [];
        try {
            $this->db->EnsureGameTables();
            $st['today'] = (int)$this->db->scalar('SELECT COUNT(*) FROM `GameRounds` WHERE `PlayDay` = :d AND `Solved` = 1', ['d' => $day]);
            $st['players'] = (int)$this->db->scalar('SELECT COUNT(DISTINCT `UserId`) FROM `GameRounds` WHERE `PlayDay` = :d AND `Solved` = 1', ['d' => $day]);
            $st['all'] = (int)$this->db->scalar('SELECT COUNT(*) FROM `GameRounds` WHERE `Solved` = 1');
            $st['users'] = (int)$this->db->scalar('SELECT COUNT(DISTINCT `UserId`) FROM `GameRounds` WHERE `Solved` = 1');
            $top = $this->db->GameLeaderboard($day, 'all', 10);
        } catch (Throwable $e) { error_log('[Admin Games] ' . $e->getMessage()); }
        $this->view(null, null, ['On' => games_enabled(true), 'St' => $st, 'Top' => $top]);
    }

    /** POST /Admin/SaveGames — enabled=1|0 */
    public function SaveGames_POST(): void
    {
        $this->requireAdminJson();
        $on = input_bool('enabled');
        if (!$this->db->SaveSiteContent(['games_on' => $on ? '1' : '0'], $err)) json_response(['success' => false, 'message' => 'সেভ হয়নি: ' . $err]);
        json_response(['success' => true, 'on' => $on, 'message' => $on ? 'গেম চালু হয়েছে — নেভবারে "গেম" দেখা যাবে।' : 'গেম বন্ধ হয়েছে — নেভবার থেকে সরে গেছে, পেইজও খুলবে না।']);
    }

    public function MetaPixel(): void
    {
        $this->requireAdminPage();
        $c = px_settings(true);
        $tok = trim((string)$c['px_capi_token']);
        $this->view(null, null, [
            'S' => $c, 'HasToken' => $tok !== '', 'TokenHint' => $tok !== '' ? '••••' . substr($tok, -4) : '',
            'Events' => PIXEL_EVENTS, 'CurlOk' => function_exists('curl_init') || ini_get('allow_url_fopen'),
        ]);
    }

    /** POST /Admin/SaveMetaPixel */
    public function SaveMetaPixel_POST(): void
    {
        $this->requireAdminJson();
        $id = preg_replace('/\s+/', '', (string)input_str('pixelId', ''));
        $on = input_bool('enabled');
        if ($id !== '' && !preg_match('/^\d{6,20}$/', $id)) json_response(['success' => false, 'message' => 'Pixel ID শুধু সংখ্যা হবে (সাধারণত ১৫–১৬ ডিজিট)।']);
        if ($on && $id === '') json_response(['success' => false, 'message' => 'Pixel চালু করতে Pixel ID দিন।']);
        $test = trim((string)input_str('testCode', ''));
        if ($test !== '' && !preg_match('/^[A-Za-z0-9_\-]{3,40}$/', $test)) json_response(['success' => false, 'message' => 'Test event code ঠিক নেই (যেমন TEST12345)।']);
        $save = ['px_enabled' => $on ? '1' : '0', 'meta_pixel_id' => $id, 'px_test_code' => $test, 'px_adv_match' => input_bool('advMatch') ? '1' : '0'];
        $tok = trim((string)input_str('capiToken', ''));
        if (input_bool('clearToken')) $save['px_capi_token'] = '';
        elseif ($tok !== '') {
            if (!preg_match('/^[A-Za-z0-9_\-|]{40,600}$/', $tok)) json_response(['success' => false, 'message' => 'Access token ঠিক মনে হচ্ছে না — Events Manager থেকে পুরোটা কপি করে দিন।']);
            $save['px_capi_token'] = $tok;
        }
        $evs = (array)($_POST['events'] ?? []);
        foreach (PIXEL_EVENTS as $ev => $_) $save['px_ev_' . $ev] = in_array($ev, $evs, true) ? '1' : '0';
        // Google Analytics (GA4) আর Search Console — SEO এর জন্য
        $ga = strtoupper(preg_replace('/\s+/', '', (string)input_str('gaId', '')));
        if ($ga !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/', $ga)) json_response(['success' => false, 'message' => 'Google Analytics এর Measurement ID ঠিক নেই — G- দিয়ে শুরু হয় (যেমন G-AB12CD34EF)।']);
        $gsc = trim((string)input_str('gscVerify', ''));
        if (preg_match('/content=["\']([^"\']+)["\']/', $gsc, $m)) $gsc = $m[1];   // পুরো <meta ...> ট্যাগ পেস্ট করলেও কাজ করবে
        if ($gsc !== '' && !preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $gsc)) json_response(['success' => false, 'message' => 'Search Console এর যাচাই কোড ঠিক নেই — HTML tag এর content="..." অংশটা দিন।']);
        $gtm = strtoupper(preg_replace('/\s+/', '', (string)input_str('gtmId', '')));
        if (preg_match('/GTM-[A-Z0-9]+/', $gtm, $m)) $gtm = $m[0];   // পুরো কোড পেস্ট করলেও ID টা নেওয়া
        if ($gtm !== '' && !preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm)) json_response(['success' => false, 'message' => 'Google Tag Manager এর ID ঠিক নেই — GTM- দিয়ে শুরু হয় (যেমন GTM-MVQW65SL)।']);
        $save['ga_id'] = $ga; $save['gsc_verify'] = $gsc; $save['gtm_id'] = $gtm; $save['ga_in_gtm'] = input_bool('gaInGtm') ? '1' : '0';
        $this->db->SaveSiteContent($save);
        $c = px_settings(true);
        $n = count(array_filter(array_keys(PIXEL_EVENTS), fn($e) => ($c['px_ev_' . $e] ?? '1') !== '0'));
        json_response(['success' => true, 'message' => 'সেভ হয়েছে।', 'status' => [
            'active' => $c['px_enabled'] !== '0' && $c['meta_pixel_id'] !== '', 'pixel' => $c['meta_pixel_id'],
            'mode' => trim((string)$c['px_capi_token']) !== '' ? 'Browser + Server (CAPI)' : 'Browser only', 'events' => $n, 'total' => count(PIXEL_EVENTS),
            'tokenHint' => trim((string)$c['px_capi_token']) !== '' ? '••••' . substr(trim((string)$c['px_capi_token']), -4) : '',
        ]]);
    }

    /** POST /Admin/TestMetaPixel — সার্ভার থেকে একটা test PageView পাঠিয়ে Meta এর উত্তর দেখায় */
    public function TestMetaPixel_POST(): void
    {
        $this->requireAdminJson();
        $c = px_settings(true);
        if ($c['px_enabled'] === '0' || $c['meta_pixel_id'] === '') json_response(['success' => false, 'message' => 'আগে Pixel চালু করে Pixel ID সেভ করুন।']);
        if (trim((string)$c['px_capi_token']) === '') json_response(['success' => false, 'message' => 'সার্ভার টেস্টের জন্য Conversions API access token লাগবে। Token ছাড়া ব্রাউজার Pixel ঠিকই কাজ করে — Events Manager → Test Events এ সাইট খুলে দেখুন।']);
        $code = trim((string)$c['px_test_code']);
        $ev = ['event_name' => 'PageView', 'event_time' => time(), 'event_id' => 'test-' . bin2hex(random_bytes(6)), 'action_source' => 'website',
            'event_source_url' => site_public_url() . '/', 'user_data' => ['client_ip_address' => (string)($_SERVER['REMOTE_ADDR'] ?? ''), 'client_user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? 'MashterMoshai-Admin-Test')]];
        [$ok, $http, $res] = capi_send([$ev], $code);
        $j = json_decode($res, true);
        if ($ok) {
            $n = (int)($j['events_received'] ?? 0);
            json_response(['success' => true, 'message' => "Meta ইভেন্ট গ্রহণ করেছে (events_received: {$n})।" . ($code !== '' ? " Events Manager → Test Events এ \"{$code}\" দিয়ে দেখুন।" : ' Test event code দিলে Test Events ট্যাবে সাথে সাথে দেখা যায়।'), 'raw' => $j ?? $res]);
        }
        $msg = (string)($j['error']['error_user_msg'] ?? $j['error']['message'] ?? $res);
        json_response(['success' => false, 'message' => 'Meta ইভেন্ট নেয়নি' . ($http ? " (HTTP {$http})" : '') . ': ' . mb_substr($msg, 0, 300), 'raw' => $j ?? $res]);
    }

    /** POST /Admin/ProcessWithdrawal (id, status = Paid|Rejected, txn, note) */
    public function ProcessWithdrawal_POST(): void
    {
        $this->requireAdminJson();
        $w = $this->db->GetWithdrawal(input_int('id', 0));
        if (!$w) json_response(['success' => false, 'message' => 'আবেদনটি পাওয়া যায়নি।']);
        if ($w->Status !== 'Pending') json_response(['success' => false, 'message' => 'এই আবেদন আগেই প্রক্রিয়া করা হয়েছে।']);
        $status = (string)input_str('status', '');
        if (!in_array($status, ['Paid', 'Rejected'], true)) json_response(['success' => false, 'message' => 'Invalid status.']);
        $txn = mb_substr(trim((string)input_str('txn', '')), 0, 60); $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        if ($status === 'Rejected' && $note === '') json_response(['success' => false, 'message' => 'বাতিলের কারণ লিখুন — ইউজার দেখতে পাবে।']);
        $this->db->SetWithdrawalStatus((int)$w->Id, $status, $txn, $note, (int)current_user_id());
        $amt = (int)$w->Amount;
        if ($status === 'Paid') {
            $this->db->CreateNotification((int)$w->UserId, 'টাকা পাঠানো হয়েছে 💸', "আপনার ৳$amt {$w->Method} এ পাঠানো হয়েছে" . ($txn !== '' ? " (TxnID: $txn)" : '') . '।', 'success', '/Referral', 'fa-money-bill-transfer');
        } else {
            $this->db->CreateNotification((int)$w->UserId, 'উইথড্র আবেদন বাতিল', "৳$amt এর আবেদন বাতিল হয়েছে: $note — টাকা আবার ব্যালেন্সে ফেরত এসেছে।", 'warning', '/Referral', 'fa-circle-xmark');
        }
        json_response(['success' => true, 'message' => $status === 'Paid' ? 'Paid হিসেবে চিহ্নিত হয়েছে।' : 'আবেদন বাতিল হয়েছে — টাকা ইউজারের ব্যালেন্সে ফেরত গেছে।']);
    }

    /** POST /Admin/SetReferralStatus (id, status = Credited|Revoked) — ভুয়া রেফারেল বাতিল */
    public function SetReferralStatus_POST(): void
    {
        $this->requireAdminJson();
        $status = (string)input_str('status', '');
        if (!in_array($status, ['Credited', 'Revoked'], true)) json_response(['success' => false, 'message' => 'Invalid status.']);
        $this->db->SetReferralStatus(input_int('id', 0), $status);
        json_response(['success' => true, 'message' => $status === 'Revoked' ? 'রেফারেল বোনাস বাতিল হয়েছে।' : 'বোনাস আবার চালু হয়েছে।']);
    }

    /** POST /Admin/SaveKeyFeatures (kf_img_1..6, reset) — হোম পেজের Key Features কার্ডের ছবি (খালি = আইকন প্যানেল) */
    public function SaveKeyFeatures_POST(): void
    {
        $this->requireAdminJson();
        $vals = [];
        foreach (key_features_defaults() as $i => $d) {
            $img = input_bool('reset') ? $d[4] : trim((string)input_str('kf_img_' . $i, ''));
            if ($img !== '' && (mb_strlen($img) > 500 || !(preg_match('#^https?://[^\s"\'<>]+$#i', $img) || preg_match('#^/uploads/[A-Za-z0-9/_.-]+$#', $img)))) {
                json_response(['success' => false, 'message' => "{$d[0]} — ছবির লিংক ঠিক নেই। https:// দিয়ে শুরু হওয়া লিংক দিন অথবা ছবি আপলোড করুন।"]);
            }
            $vals['kf_img_' . $i] = $img;
        }
        $err = null;
        if (!$this->db->SaveSiteContent($vals, $err)) json_response(['success' => false, 'message' => 'সেভ করা যায়নি: ' . $err]);
        json_response(['success' => true, 'message' => input_bool('reset') ? 'Key Features এর ছবি ডিফল্টে ফেরত নেওয়া হয়েছে।' : 'Key Features এর ছবি সেভ হয়েছে।', 'images' => $vals]);
    }

    /** POST /Admin/SaveTuitionOptions (which = locations|classes|subjects, data = JSON, reset) — টিউশনের লোকেশন / ক্লাস / বিষয়ের তালিকা */
    public function SaveTuitionOptions_POST(): void
    {
        $this->requireAdminJson();
        $which = (string)input_str('which', '');
        if (!in_array($which, ['locations', 'classes', 'subjects'], true)) json_response(['success' => false, 'message' => 'ভুল অনুরোধ।']);
        $key = 'opt_' . $which;
        if (input_bool('reset')) {
            $this->db->SaveSiteContent([$key => '']);
            $def = ['locations' => default_bd_locations(), 'classes' => default_tuition_classes(), 'subjects' => default_tuition_subjects()][$which];
            json_response(['success' => true, 'message' => 'ডিফল্ট তালিকায় ফেরত নেওয়া হয়েছে।', 'data' => $def]);
        }
        $data = json_decode((string)input_str('data', ''), true);
        if (!is_array($data)) json_response(['success' => false, 'message' => 'তালিকা ঠিক নেই।']);
        $clean = function ($v) { return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v))), 0, 60); };
        $uniq = function (array $list) use ($clean) {
            $out = []; $seen = [];
            foreach ($list as $v) { $v = $clean($v); $k = mb_strtolower($v); if ($v !== '' && !isset($seen[$k])) { $seen[$k] = 1; $out[] = $v; } }
            return $out;
        };
        if ($which === 'locations') {
            $out = [];
            foreach ($data as $district => $areas) {
                $d = $clean($district);
                if ($d === '' || isset($out[$d])) continue;
                $out[$d] = $uniq(is_array($areas) ? $areas : []);
                if (count($out[$d]) > 200) $out[$d] = array_slice($out[$d], 0, 200);
            }
            if (!$out) json_response(['success' => false, 'message' => 'অন্তত একটা জেলা রাখুন।']);
            if (count($out) > 200) json_response(['success' => false, 'message' => 'অনেক বেশি জেলা।']);
        } else {
            $out = $uniq($data);
            if (!$out) json_response(['success' => false, 'message' => 'অন্তত একটা রাখুন।']);
            if (count($out) > 300) json_response(['success' => false, 'message' => 'অনেক বেশি আইটেম।']);
        }
        $err = null;
        if (!$this->db->SaveSiteContent([$key => json_encode($out, JSON_UNESCAPED_UNICODE)], $err)) json_response(['success' => false, 'message' => 'সেভ করা যায়নি: ' . $err]);
        json_response(['success' => true, 'message' => 'সেভ হয়েছে।', 'data' => $out]);
    }

    // ============================================================
    // ===== PACKAGES (Teacher Subscription / Student Tuition Post) =====
    // ============================================================
    /** GET /Admin/Packages */
    public function Packages(): void
    {
        $this->requireAdminPage();
        $this->db->rawPackagePrice = true;
        $this->view(null, $this->db->GetPackages(), ['Benefits' => package_benefits(), 'StudentFree' => $this->db->PaymentRules()['studentFree'] ?? false]);
    }

    /** POST /Admin/SavePackage — নতুন বা এডিট */
    public function SavePackage_POST(): void
    {
        $this->requireAdminJson();
        $this->db->rawPackagePrice = true;
        $clean = fn($v, $max) => mb_substr(trim(preg_replace('/[ \t]+/u', ' ', strip_tags((string)$v))), 0, $max);
        $aud = input_str('audience', '');
        $isApply = isset(Db::APPLY_AUDIENCES[$aud]);   // ৳২০ এর "১টা Apply" (শুধু এডিট করা যায়)
        if (!in_array($aud, Db::PACKAGE_AUDIENCES, true) && !$isApply) json_response(['success' => false, 'message' => 'ভুল প্যাকেজের ধরন।']);
        if ($isApply && (int)input_int('id', 0) <= 0) json_response(['success' => false, 'message' => '১টা Apply নতুন করে যোগ করা যায় না — আগেরটা Edit করুন।']);
        $name = $clean(input_str('name', ''), 80);
        if ($name === '') json_response(['success' => false, 'message' => 'প্যাকেজের নাম দিন।']);
        $price = input_str('price', '');
        if (!preg_match('/^\d{1,7}$/', trim((string)$price))) json_response(['success' => false, 'message' => 'সঠিক দাম দিন (শুধু সংখ্যা)।']);
        $price = (int)$price;
        $reg = trim((string)input_str('regularPrice', ''));
        if ($reg !== '' && !preg_match('/^\d{1,7}$/', $reg)) json_response(['success' => false, 'message' => 'নিয়মিত মূল্য শুধু সংখ্যা হবে।']);
        $reg = $reg === '' ? null : (int)$reg;
        if ($reg !== null && $reg <= $price) json_response(['success' => false, 'message' => 'নিয়মিত মূল্য অবশ্যই বর্তমান দামের চেয়ে বেশি হতে হবে (না হলে খালি রাখুন)।']);
        $months = max(0, min(120, (int)input_int('durationMonths', 0)));
        $limit = max(0, min(1000, (int)input_int('postLimit', 0)));
        if ($aud === 'Teacher' && $months < 1) json_response(['success' => false, 'message' => 'টিচার প্যাকেজের মেয়াদ (মাস) দিন।']);
        $features = implode("\n", array_slice(array_values(array_filter(array_map(fn($l) => $clean($l, 120), preg_split('/\r?\n/', (string)input_str('features', ''))))), 0, 15));
        $data = [
            'Audience' => $aud, 'Name' => $name, 'DurationMonths' => $isApply ? 0 : $months, 'PostLimit' => $isApply ? max(1, $limit) : ($aud === 'Student' ? $limit : 0),
            'Price' => $price, 'RegularPrice' => $reg, 'Badge' => $clean(input_str('badge', ''), 40),
            'Description' => $clean(input_str('description', ''), 300), 'Features' => $features,
            'IsActive' => input_bool('isActive', true) ? 1 : 0, 'IsFeatured' => input_bool('isFeatured') ? 1 : 0,
            'IsLive' => $aud === 'Teacher' && input_bool('isLive') ? 1 : 0,
        ];
        $id = (int)input_int('id', 0);
        if ($id > 0 && !$this->db->GetPackage($id)) json_response(['success' => false, 'message' => 'প্যাকেজ পাওয়া যায়নি।']);
        $id = $this->db->SavePackage($id, $data);
        json_response(['success' => true, 'message' => 'প্যাকেজ সেভ হয়েছে।', 'package' => $this->db->GetPackage($id)]);
    }

    /** POST /Admin/SavePackageBenefits — audience=Teacher|Student, data=[{i,t,d}] JSON, reset=true হলে ডিফল্ট */
    public function SavePackageBenefits_POST(): void
    {
        $this->requireAdminJson();
        $aud = input_str('audience', '');
        if (!in_array($aud, Db::PACKAGE_AUDIENCES, true)) json_response(['success' => false, 'message' => 'Invalid']);
        $key = $aud === 'Teacher' ? 'pkg_benefits_teacher' : 'pkg_benefits_student';
        if (input_bool('reset')) {
            $this->db->SaveSiteContent([$key => '']);
            json_response(['success' => true, 'list' => package_benefits()[$aud]]);
        }
        $raw = json_decode((string)input_str('data', '[]'), true);
        if (!is_array($raw)) json_response(['success' => false, 'message' => 'Invalid data']);
        $icons = package_benefit_icons();
        $clean = fn($v, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v))), 0, $max);
        $list = [];
        foreach (array_slice($raw, 0, 20) as $b) {
            if (!is_array($b)) continue;
            $t = $clean($b['t'] ?? '', 60);
            if ($t === '') continue;
            $list[] = ['i' => in_array($b['i'] ?? '', $icons, true) ? $b['i'] : 'fa-check', 't' => $t, 'd' => $clean($b['d'] ?? '', 250)];
        }
        $this->db->SaveSiteContent([$key => json_encode($list, JSON_UNESCAPED_UNICODE)]);
        json_response(['success' => true, 'list' => $list]);
    }

    /** POST /Admin/SetStudentPostFree (on) — শিক্ষার্থীদের Tuition পোস্ট ফ্রি / পেইড */
    public function SetStudentPostFree_POST(): void
    {
        $this->requireAdminJson();
        $this->db->SaveSiteContent(['pkg_student_free' => input_bool('on') ? '1' : '']);
        json_response(['success' => true, 'free' => $this->db->PaymentRules()['studentFree'] ?? false]);
    }

    public function DeletePackage_POST(): void
    {
        $this->requireAdminJson();
        $this->db->DeletePackage((int)input_int('id', 0));
        json_response(['success' => true]);
    }

    /** POST /Admin/TogglePackage — flag = active|featured */
    public function TogglePackage_POST(): void
    {
        $this->requireAdminJson();
        $this->db->rawPackagePrice = true;
        $id = (int)input_int('id', 0);
        if (!$this->db->GetPackage($id)) json_response(['success' => false, 'message' => 'প্যাকেজ পাওয়া যায়নি।']);
        $this->db->SetPackageFlag($id, input_str('flag') === 'featured' ? 'IsFeatured' : 'IsActive', input_bool('on'));
        json_response(['success' => true, 'package' => $this->db->GetPackage($id)]);
    }

    /** POST /Admin/ReorderPackages — audience + ids (কমা দিয়ে) */
    public function ReorderPackages_POST(): void
    {
        $this->requireAdminJson();
        $aud = input_str('audience', '');
        if (!in_array($aud, Db::PACKAGE_AUDIENCES, true)) json_response(['success' => false, 'message' => 'Invalid']);
        $ids = array_filter(array_map('intval', explode(',', (string)input_str('ids', ''))));
        $this->db->ReorderPackages($aud, $ids);
        json_response(['success' => true]);
    }

    // ============================================================
    // ===== ADMINS (শুধু Super Admin) — অ্যাডমিন যোগ, অনুমতি, চালু/বন্ধ, Activity Log =====
    // ============================================================
    /** GET /Admin/Admins */
    public function Admins(): void
    {
        $this->requireAdminPage();
        $this->view(null, $this->db->GetAdminList());
    }

    /** POST /Admin/SaveAdmin — id (0 = নতুন), fullName, email, password, isSuper, perms (কমা দিয়ে) */
    public function SaveAdmin_POST(): void
    {
        $this->requireAdminJson();
        $me = (int)current_user_id();
        $id = (int)input_int('id', 0);
        $super = input_bool('isSuper');
        $perms = array_values(array_intersect(array_filter(explode(',', (string)input_str('perms', ''))), array_keys(admin_permissions())));
        if (!$super && !$perms) json_response(['success' => false, 'message' => 'সাধারণ অ্যাডমিনের জন্য অন্তত একটা অংশে টিক দিন, অথবা Super Admin বানান।']);
        if ($id > 0) {
            $a = $this->db->GetAdminAccess($id);
            if ($a === null) json_response(['success' => false, 'message' => 'অ্যাডমিন পাওয়া যায়নি।']);
            if ($a['super'] && !$super && $this->db->CountActiveSuperAdmins($id) === 0) json_response(['success' => false, 'message' => 'অন্তত একজন Super Admin থাকতেই হবে।']);
            if ($id === $me && !$super) json_response(['success' => false, 'message' => 'নিজেকে Super Admin থেকে নামানো যাবে না — অন্য Super Admin কে দিয়ে করান।']);
            $this->db->SetAdminAccess($id, $super, $perms, $me);
            json_response(['success' => true, 'message' => 'অনুমতি সেভ হয়েছে।']);
        }
        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('fullName', '')))), 0, 80);
        $email = strtolower(trim((string)input_str('email', '')));
        $pw = (string)input_str('password', '');
        if ($name === '') json_response(['success' => false, 'message' => 'নাম লিখুন।', 'field' => 'fullName']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) json_response(['success' => false, 'message' => 'সঠিক ইমেইল দিন।', 'field' => 'email']);
        if (($pp = admin_password_problem($pw)) !== '') json_response(['success' => false, 'message' => $pp, 'field' => 'password']);
        $ex = $this->db->one("SELECT `Id`, `Role` FROM `Users` WHERE LOWER(`Email`) = LOWER(:e) ORDER BY `Id` LIMIT 1", ['e' => $email]);
        if ($ex && $ex->Role === 'Admin') json_response(['success' => false, 'message' => 'এই ইমেইলে আগে থেকেই একজন অ্যাডমিন আছেন।', 'field' => 'email']);
        try {
            [$newId, $was] = $this->db->CreateOrPromoteAdmin($name, $email, $pw);
            $this->db->SetAdminAccess($newId, $super, $perms, $me);
        } catch (Throwable $e) {
            error_log('[SaveAdmin] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'অ্যাডমিন বানানো যায়নি। আবার চেষ্টা করুন।']);
        }
        $u = $this->db->GetUserById($newId);
        json_response(['success' => true, 'message' => ($was ? 'আগের অ্যাকাউন্টটাকে ' : 'নতুন ') . ($super ? 'Super Admin' : 'Admin') . ' বানানো হয়েছে। লগইন: ' . $email . ' (অথবা username: ' . ($u->UserName ?? '') . ')']);
    }

    /** POST /Admin/AdminSetActive — id, on */
    public function AdminSetActive_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0); $on = input_bool('on');
        $a = $this->db->GetAdminAccess($id);
        if ($a === null) json_response(['success' => false, 'message' => 'অ্যাডমিন পাওয়া যায়নি।']);
        if ($id === (int)current_user_id()) json_response(['success' => false, 'message' => 'নিজেকে বন্ধ করা যাবে না।']);
        if (!$on && $a['super'] && $this->db->CountActiveSuperAdmins($id) === 0) json_response(['success' => false, 'message' => 'শেষ Super Admin কে বন্ধ করা যাবে না।']);
        $this->db->SetUserActive($id, $on);
        json_response(['success' => true, 'message' => $on ? 'অ্যাডমিন আবার চালু হয়েছে।' : 'অ্যাডমিন বন্ধ — সাথে সাথে লগআউট হয়ে গেছে, আর লগইন করতে পারবে না।']);
    }

    /** POST /Admin/RemoveAdmin — id (অ্যাকাউন্ট থাকে, শুধু অ্যাডমিন ক্ষমতা যায়) */
    public function RemoveAdmin_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        $a = $this->db->GetAdminAccess($id);
        if ($a === null) json_response(['success' => false, 'message' => 'অ্যাডমিন পাওয়া যায়নি।']);
        if ($id === (int)current_user_id()) json_response(['success' => false, 'message' => 'নিজেকে সরানো যাবে না — অন্য Super Admin কে দিয়ে করান।']);
        if ($a['super'] && $this->db->CountActiveSuperAdmins($id) === 0) json_response(['success' => false, 'message' => 'শেষ Super Admin কে সরানো যাবে না।']);
        $this->db->RemoveAdmin($id);
        json_response(['success' => true, 'message' => 'অ্যাডমিন থেকে সরানো হয়েছে (অ্যাকাউন্টটা এখন সাধারণ ইউজার)।']);
    }

    /** POST /Admin/ResetAdminPassword — id, password */
    public function ResetAdminPassword_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0); $pw = (string)input_str('password', '');
        if ($this->db->GetAdminAccess($id) === null) json_response(['success' => false, 'message' => 'অ্যাডমিন পাওয়া যায়নি।']);
        if (($pp = admin_password_problem($pw)) !== '') json_response(['success' => false, 'message' => $pp]);
        $this->db->UpdatePassword($id, $pw);
        json_response(['success' => true, 'message' => 'পাসওয়ার্ড বদলানো হয়েছে।']);
    }

    /** POST /Admin/UploadAdminPhoto — id, photo (ফাইল) — অ্যাডমিনের প্রোফাইল ছবি (Super Admin) */
    public function UploadAdminPhoto_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        $u = $this->db->GetUserById($id);
        if (!$u || $u->Role !== 'Admin') json_response(['success' => false, 'message' => 'অ্যাডমিন পাওয়া যায়নি।']);
        $file = upload_file('photo');
        if (!$file) json_response(['success' => false, 'message' => 'একটা ছবি বেছে নিন।']);
        $ext = strtolower('.' . pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::IMAGE_EXTS, true)) json_response(['success' => false, 'message' => 'শুধু JPG, PNG, GIF বা WEBP ছবি দেওয়া যাবে।']);
        if ($file['size'] > 5 * 1024 * 1024) json_response(['success' => false, 'message' => 'ছবি ৫MB এর কম হতে হবে।']);
        if (@getimagesize($file['tmp_name']) === false) json_response(['success' => false, 'message' => 'ফাইলটি সঠিক ছবি নয়।']);
        try { $url = save_upload($file, 'profiles', 'admin_' . $id . '_' . ticks(), $ext); }
        catch (Throwable $e) { json_response(['success' => false, 'message' => 'ছবি সেভ করা যায়নি।']); }
        $old = (string)($u->ProfileImageLink ?? '');
        $this->db->exec('UPDATE `Users` SET `ProfileImageLink` = :p WHERE `Id` = :i', ['p' => $url, 'i' => $id]);
        if ($old !== '' && str_starts_with($old, '/uploads/profiles/admin_')) delete_upload($old);
        if ($id === (int)current_user_id()) session_set('ProfileImageLink', $url);
        json_response(['success' => true, 'message' => 'প্রোফাইল ছবি আপডেট হয়েছে।', 'url' => $url]);
    }

    /** POST /Admin/RemoveAdminPhoto — id */
    public function RemoveAdminPhoto_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        $u = $this->db->GetUserById($id);
        if (!$u || $u->Role !== 'Admin') json_response(['success' => false, 'message' => 'অ্যাডমিন পাওয়া যায়নি।']);
        $old = (string)($u->ProfileImageLink ?? '');
        $this->db->exec('UPDATE `Users` SET `ProfileImageLink` = NULL WHERE `Id` = :i', ['i' => $id]);
        if ($old !== '' && str_starts_with($old, '/uploads/profiles/admin_')) delete_upload($old);
        if ($id === (int)current_user_id()) session_set('ProfileImageLink', '');
        json_response(['success' => true, 'message' => 'প্রোফাইল ছবি সরানো হয়েছে।']);
    }

    /** GET /Admin/ActivityLog?admin=&date=&page= */
    public function ActivityLog(): void
    {
        $this->requireAdminPage();
        $admin = (int)input_int('admin', 0); $date = (string)input_str('date', ''); $page = max(1, (int)input_int('page', 1)); $per = 50;
        $rows = $this->db->GetAdminActivity($admin, $per + 1, ($page - 1) * $per, $date);
        $this->view(null, array_slice($rows, 0, $per), ['Admins' => $this->db->GetAdminList(), 'Admin' => $admin, 'Date' => $date, 'Page' => $page, 'HasMore' => count($rows) > $per]);
    }

    // ============================================================
    // ===== EDUCATIONAL FEED (পোস্ট রিভিউ — Approve / Reject) =====
    // ============================================================
    /** GET /Admin/EduFeed?status=Pending|Approved|Rejected|all&page= */
    public function EduFeed(): void
    {
        $this->requireAdminPage();
        $status = (string)input_str('status', 'Pending');
        if (!in_array($status, ['Pending', 'Approved', 'Rejected', 'all'], true)) $status = 'Pending';
        $page = max(1, (int)input_int('page', 1));
        $per = 20;
        $counts = $this->db->CountEduPostsByStatus();
        $this->view(null, $this->db->GetEduPostsAdmin($status, $per, ($page - 1) * $per), [
            'Status' => $status, 'Counts' => $counts, 'Page' => $page, 'Pages' => max(1, (int)ceil(($counts[$status] ?? 0) / $per)),
        ]);
    }

    /** POST /Admin/ExtendPackage — userId, aud (Teacher|Student), days — শুধু Super Admin */
    public function ExtendPackage_POST(): void
    {
        $this->requireAdminJson();
        $u = $this->db->GetUserById((int)input_int('userId', 0));
        if (!$u || $u->Role === 'Admin') json_response(['success' => false, 'message' => 'ইউজার পাওয়া যায়নি।']);
        $aud = (string)input_str('aud', '');
        if (!in_array($aud, ['Teacher', 'Student'], true)) json_response(['success' => false, 'message' => 'কোন প্যাকেজ (টিচার / শিক্ষার্থী) বাছাই করুন।']);
        $days = (int)input_int('days', 0);
        if ($days < 1 || $days > 3650) json_response(['success' => false, 'message' => 'কত দিন বাড়াবেন লিখুন (১ — ৩৬৫০)।']);
        $end = $this->db->ExtendUserPackage((int)$u->Id, $aud, $days);
        $d = date('d M Y', strtotime($end));
        try { $this->db->CreateNotification((int)$u->Id, '🎁 প্যাকেজের মেয়াদ বেড়েছে', 'অ্যাডমিন আপনার ' . ($aud === 'Teacher' ? 'টিচার' : 'শিক্ষার্থী') . " প্যাকেজের মেয়াদ $days দিন বাড়িয়ে দিয়েছেন — এখন $d পর্যন্ত চালু।", 'success', '/Payment/My', 'fa-gift'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => ($aud === 'Teacher' ? 'টিচার' : 'শিক্ষার্থী') . " প্যাকেজ $days দিন বাড়ানো হয়েছে — এখন $d পর্যন্ত।"]);
    }

    /** POST /Admin/ChangeUserRole — userId, role (User|Teacher|Admin) — শুধু Super Admin (টিচার / শিক্ষার্থীর সুবিধা যাচাইয়ের জন্য) */
    public function ChangeUserRole_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('userId', 0);
        $u = $this->db->GetUserById($id);
        if (!$u) json_response(['success' => false, 'message' => 'ইউজার পাওয়া যায়নি।']);
        if ($id === (int)current_user_id()) json_response(['success' => false, 'message' => 'নিজের রোল নিজে বদলানো যায় না।']);
        $acc = $u->Role === 'Admin' ? $this->db->GetAdminAccess($id) : null;
        if ($acc && $acc['super']) json_response(['success' => false, 'message' => 'Super Admin এর রোল এখান থেকে বদলানো যায় না।']);
        $role = (string)input_str('role', '');
        if (!in_array($role, ['User', 'Student', 'Teacher', 'Admin', 'Instructor'], true)) json_response(['success' => false, 'message' => 'রোল বাছাই করুন।']);
        $cur = $u->Role === 'User' ? (is_instructor($id) ? 'Instructor' : (role_label('User', $id) === 'Student' ? 'Student' : 'User')) : (string)$u->Role;
        $bn = ['User' => 'ইউজার', 'Student' => 'স্টুডেন্ট', 'Teacher' => 'টিচার', 'Admin' => 'অ্যাডমিন', 'Instructor' => 'Instructor'][$role];
        // রোলের সাথে প্যাকেজ (টিচার / স্টুডেন্ট হলে) — days = 0 মানে প্যাকেজ না; premium = টিচারের লাইভ ক্লাস সহ Premium
        $days = (int)input_int('days', 0);
        $premium = $role === 'Teacher' && input_bool('premium');
        $givePkg = $days > 0 && in_array($role, ['Teacher', 'Student'], true);
        if ($days < 0 || $days > 3650) json_response(['success' => false, 'message' => 'প্যাকেজের মেয়াদ ১ — ৩৬৫০ দিনের মধ্যে দিন।']);
        if ($role === $cur && !$givePkg) json_response(['success' => false, 'message' => 'এই ইউজার আগে থেকেই ' . $bn . '। শুধু প্যাকেজ দিতে চাইলে প্যাকেজের মেয়াদ বাছাই করুন।']);
        if ($role !== $cur) {
            // স্টুডেন্ট = সাধারণ ইউজার + Approved Student Verification; ইউজার করলে স্টুডেন্ট অবস্থা তুলে নেওয়া হয়
            $this->db->SetUserRoleBySuper($id, $role === 'Student' ? 'User' : $role);
            if ($role === 'Student') {
                // এক অ্যাকাউন্ট = এক রোল: স্টুডেন্ট করলে চালু টিচার আবেদন (Become a Tutor) বাতিল, না হলে অ্যাকাউন্ট "টিচার" ধরা হয় আর Student Verification লুকানো থাকে
                try {
                    $this->db->exec("UPDATE `TeacherRequests` SET `Status` = 'Rejected' WHERE `UserId` = :u AND `Status` IN ('Pending', 'AwaitingPayment', 'Expired')", ['u' => $id]);
                    $tk = $this->db->GetKyc($id, 'teacher');
                    if ($tk && $tk->Status === 'Pending') $this->db->SetKycStatus($tk->Id, 'Rejected', 'অ্যাডমিন অ্যাকাউন্টটি স্টুডেন্ট করেছেন', (int)current_user_id());
                } catch (Throwable $e) { error_log('[ChangeUserRole student] ' . $e->getMessage()); }
                $this->db->SetStudentByAdmin($id, true, (int)current_user_id());
            }
            elseif ($role === 'User') $this->db->SetStudentByAdmin($id, false, (int)current_user_id());
        }
        $pkgTxt = null; $end = null;
        if ($givePkg) {
            $end = $this->db->ExtendUserPackage($id, $role === 'Teacher' ? 'Teacher' : 'Student', $days, $premium);
            $pkgTxt = ($role === 'Teacher' ? ($premium ? 'টিচার Premium (লাইভ ক্লাস সহ)' : 'টিচার প্যাকেজ') : 'শিক্ষার্থী প্যাকেজ') . ' · ' . $days . ' দিন';
        }
        $this->db->LogRoleChange($id, $cur, $role, $pkgTxt, $end, (int)current_user_id());
        $endBn = $end ? date('d M Y', strtotime($end)) : '';
        $msgUser = ($role !== $cur ? "অ্যাডমিন আপনার অ্যাকাউন্ট এখন $bn করেছেন।" : '') . ($pkgTxt ? " আপনাকে $pkgTxt দেওয়া হয়েছে — $endBn পর্যন্ত চালু।" : '')
            . ($role === 'Admin' && $role !== $cur ? ' আবার লগইন করলে অ্যাডমিন প্যানেল পাবেন।' : ($role === 'Instructor' && $role !== $cur ? ' এখন আপনার Edu Feed পোস্ট Approve ছাড়াই সাথে সাথে প্রকাশ হবে।' : ''));
        try { $this->db->CreateNotification($id, $role !== $cur ? 'আপনার অ্যাকাউন্টের রোল বদলেছে' : '🎁 প্যাকেজ দেওয়া হয়েছে', trim($msgUser), 'info', $role === 'Teacher' ? '/Teacher/TeacherDashboard' : '/Profile', 'fa-user-gear'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => ($role !== $cur ? "রোল বদলে $bn করা হয়েছে।" : '') . ($pkgTxt ? " $pkgTxt দেওয়া হয়েছে — $endBn পর্যন্ত।" : '')
            . ($role === 'Admin' && $role !== $cur ? ' Admins পেজ থেকে কোন কোন পেজের অনুমতি পাবে ঠিক করে দিন।' : '')]);
    }

    /** GET /Admin/PackageDetails — কে কোন প্যাকেজ কিনেছে (টিচার / শিক্ষার্থী) + মেয়াদ বাড়ানো (aud=all|Teacher|Student, st=all|active|expiring|expired, q=) */
    public function PackageDetails(): void
    {
        $this->requireAdminPage();
        $aud = (string)input_str('aud', 'all'); if (!in_array($aud, ['all', 'Teacher', 'Student'], true)) $aud = 'all';
        $st = (string)input_str('st', 'all'); if (!in_array($st, ['all', 'active', 'expiring', 'expired'], true)) $st = 'all';
        $q = mb_strtolower(trim((string)input_str('q', '')));
        $all = $this->db->GetSubscriptionOverview();
        $hist = $this->db->GetSubscriptionHistoryMap();
        $counts = ['all' => count($all), 'Teacher' => 0, 'Student' => 0];
        foreach ($all as $o) $counts[$o->Audience] = ($counts[$o->Audience] ?? 0) + 1;
        $rows = array_values(array_filter($all, function ($o) use ($aud, $st, $q) {
            if ($aud !== 'all' && $o->Audience !== $aud) return false;
            if ($st === 'active' && !in_array($o->State, ['active', 'expiring', 'credit'], true)) return false;
            if ($st !== 'all' && $st !== 'active' && $o->State !== $st) return false;
            if ($q !== '' && !str_contains(mb_strtolower($o->Name . ' ' . $o->UserName . ' #' . $o->UserId), $q)) return false;
            return true;
        }));
        foreach ($rows as $o) $o->History = $hist[$o->Audience . ':' . $o->UserId] ?? [];
        $this->view(null, $rows, ['Aud' => $aud, 'St' => $st, 'Q' => (string)input_str('q', ''), 'Counts' => $counts]);
    }

    /** GET /Admin/UserRoles — নাম / ইউজারনেম / ইমেইল দিয়ে খুঁজে রোল বদল (স্টুডেন্ট / টিচার / অ্যাডমিন / Instructor) */
    public function UserRoles(): void
    {
        $this->requireAdminPage();
        $q = trim((string)input_str('q', ''));
        $this->view(null, $q !== '' ? $this->db->SearchUsersForRole($q) : [], ['Q' => $q, 'Instructors' => $this->db->GetUsersByIds(array_keys(instructor_ids())), 'Changes' => $this->db->GetRoleChanges(200)]);
    }

    /** POST /Admin/ClearRoleHistory (id?) — "অ্যাডমিন যাদের রোল বদলেছে" তালিকা মোছা; রোল / প্যাকেজ বদলায় না */
    public function ClearRoleHistory_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        $this->db->DeleteRoleChanges($id > 0 ? $id : null);
        json_response(['success' => true, 'message' => $id > 0 ? 'লাইনটি মুছে ফেলা হয়েছে।' : 'সব ইতিহাস মুছে ফেলা হয়েছে।']);
    }

    /** POST /Admin/RoleUserSearch — q (Package Details থেকে কাউকে নতুন প্যাকেজ দেওয়ার জন্য) */
    public function RoleUserSearch_POST(): void
    {
        $this->requireAdminJson();
        $out = [];
        foreach ($this->db->SearchUsersForRole((string)input_str('q', ''), 10) as $u) {
            if ($u->Role === 'Admin') continue;
            $out[] = ['id' => (int)$u->Id, 'name' => $u->Name, 'userName' => (string)$u->UserName, 'role' => $u->RoleLabel];
        }
        json_response(['success' => true, 'users' => $out]);
    }

    /** GET /Admin/ProfilePosts — টিচার / শিক্ষার্থী নিজের প্রোফাইলে যা পোস্ট করে (role=all|Teacher|User, q=) */
    public function ProfilePosts(): void
    {
        $this->requireAdminPage();
        $role = (string)input_str('role', 'all');
        if (!in_array($role, ['all', 'Teacher', 'User'], true)) $role = 'all';
        $q = mb_substr(trim((string)input_str('q', '')), 0, 80);
        $page = max(1, (int)input_int('page', 1)); $per = 20; $total = 0;
        $posts = $this->db->GetProfilePostsAdmin($role, $q, $per, ($page - 1) * $per, $total);
        $counts = [];
        foreach (['all', 'Teacher', 'User'] as $r) { $n = 0; $this->db->GetProfilePostsAdmin($r, '', 1, 0, $n); $counts[$r] = $n; }
        $this->view(null, $posts, ['Role' => $role, 'Q' => $q, 'Page' => $page, 'Pages' => max(1, (int)ceil($total / $per)), 'Total' => $total, 'Counts' => $counts]);
    }

    /**
     * GET /Admin/PublicPosts — "পড়াতে চাই" (টিচারের) আর Tuition Circular (শিক্ষার্থীর) সব পোস্ট এক জায়গায়।
     * k=all|teach|circular, q= (নাম / ইউজারনেম / লেখা), c=1 হলে শুধু যোগাযোগের তথ্য থাকা পোস্ট
     */
    public function PublicPosts(): void
    {
        $this->requireAdminPage();
        $k = (string)input_str('k', 'all'); if (!in_array($k, ['all', 'teach', 'circular'], true)) $k = 'all';
        $q = mb_substr(trim((string)input_str('q', '')), 0, 80);
        $onlyContact = input_bool('c');
        $rows = [];
        try {
            foreach ($this->db->all('SELECT p.`Id`, p.`UserId`, p.`Content`, p.`ImageUrl`, p.`VideoUrl`, p.`LikeCount`, p.`CreatedAt`, u.`FullName`, u.`UserName`, u.`ProfileImageLink`, u.`Role`
                FROM `TeachWantedPosts` p LEFT JOIN `Users` u ON u.`Id` = p.`UserId` ORDER BY p.`Id` DESC LIMIT 3000') as $r) {
                $r->Kind = 'teach'; $r->Title = ''; $r->Tags = []; $rows[] = $r;
            }
        } catch (Throwable $e) { error_log('[PublicPosts teach] ' . $e->getMessage()); }
        try {
            foreach ($this->db->all('SELECT p.`Id`, p.`UserId`, p.`Content`, p.`ImageUrl`, p.`VideoUrl`, p.`LikeCount`, p.`CreatedAt`, p.`Title`, p.`PreferredArea`, p.`ClassLevel`, p.`Subjects`, p.`Budget`,
                    u.`FullName`, u.`UserName`, u.`ProfileImageLink`, u.`Role`
                FROM `TuitionCircularPosts` p LEFT JOIN `Users` u ON u.`Id` = p.`UserId` ORDER BY p.`Id` DESC LIMIT 3000') as $r) {
                $r->Kind = 'circular';
                $r->Tags = array_values(array_filter([(string)$r->PreferredArea, (string)$r->ClassLevel, (string)$r->Subjects, $r->Budget ? '৳' . $r->Budget : '']));
                $rows[] = $r;
            }
        } catch (Throwable $e) { error_log('[PublicPosts circular] ' . $e->getMessage()); }
        $counts = ['all' => 0, 'teach' => 0, 'circular' => 0, 'contact' => 0];
        foreach ($rows as $r) {
            $r->Contact = contact_info_error([(string)($r->Title ?? ''), (string)$r->Content, implode(' ', $r->Tags)]) !== null;
            $counts['all']++; $counts[$r->Kind]++; if ($r->Contact) $counts['contact']++;
        }
        $ql = mb_strtolower($q);
        $rows = array_values(array_filter($rows, fn($r) => ($k === 'all' || $r->Kind === $k) && (!$onlyContact || $r->Contact)
            && ($ql === '' || str_contains(mb_strtolower($r->FullName . ' ' . $r->UserName . ' #' . $r->UserId . ' ' . ($r->Title ?? '') . ' ' . $r->Content . ' ' . implode(' ', $r->Tags)), $ql))));
        usort($rows, fn($a, $b) => strcmp((string)$b->CreatedAt, (string)$a->CreatedAt));
        $page = max(1, (int)input_int('page', 1)); $per = 20; $total = count($rows);
        $this->view(null, array_slice($rows, ($page - 1) * $per, $per), ['K' => $k, 'Q' => $q, 'C' => $onlyContact, 'Page' => $page, 'Pages' => max(1, (int)ceil($total / $per)), 'Total' => $total, 'Counts' => $counts]);
    }

    /** POST /Admin/DeletePublicPost — kind=teach|circular, id */
    public function DeletePublicPost_POST(): void
    {
        $this->requireAdminJson();
        $kind = (string)input_str('kind', ''); $id = (int)input_int('id', 0);
        if ($kind === 'teach') {
            $img = $err = null;
            $owner = (int)($this->db->GetTeachWantedPostById($id)->UserId ?? 0);
            if (!$this->db->DeleteTeachWantedPost($id, (int)current_user_id(), true, $img, $err)) json_response(['success' => false, 'message' => $err ?: 'মুছা যায়নি।']);
            if ($img && str_starts_with($img, '/uploads/teach-posts/')) delete_upload('/uploads/teach-posts/' . basename($img));
            delete_upload($this->db->lastDeletedTeachVideo);
            if ($owner) { try { $this->db->CreateNotification($owner, 'Post Removed', 'আপনার একটি "পড়াতে চাই" পোস্ট অ্যাডমিন সরিয়ে দিয়েছেন।', 'warning', '/FindTutor', 'fa-trash'); } catch (Throwable $e) { } }
            json_response(['success' => true, 'message' => 'পোস্ট মুছে ফেলা হয়েছে।']);
        }
        if ($kind === 'circular') {
            $post = $this->db->GetTuitionCircularPostById($id);
            if (!$post) json_response(['success' => false, 'message' => 'পোস্টটি পাওয়া যায়নি।']);
            if (!$this->db->DeleteCircularPost($post->Id)) json_response(['success' => false, 'message' => 'মুছা যায়নি।']);
            delete_upload($post->ImageUrl ?? null); delete_upload($post->VideoUrl ?? null);
            try { $this->db->CreateNotification((int)$post->UserId, 'Post Removed', 'আপনার একটি Tuition Circular পোস্ট অ্যাডমিন সরিয়ে দিয়েছেন।', 'warning', '/Tuition/Circular', 'fa-trash'); } catch (Throwable $e) { }
            json_response(['success' => true, 'message' => 'পোস্ট মুছে ফেলা হয়েছে।']);
        }
        json_response(['success' => false, 'message' => 'ভুল পোস্ট।']);
    }

    /** POST /Admin/DeleteProfilePost — id */
    public function DeleteProfilePost_POST(): void
    {
        $this->requireAdminJson();
        $p = $this->db->GetProfilePostById((int)input_int('id', 0));
        if (!$p) json_response(['success' => false, 'message' => 'পোস্টটি পাওয়া যায়নি।']);
        $ok = $this->db->DeleteProfilePost($p->Id);
        if ($ok) {
            delete_upload($p->ImageUrl);
            if (!empty($p->Meta['file']['url'])) delete_upload((string)$p->Meta['file']['url']);
            try { $this->db->CreateNotification($p->UserId, 'Post Removed', 'আপনার একটি প্রোফাইল পোস্ট অ্যাডমিন সরিয়ে দিয়েছেন।', 'warning', '/Profile/Show/' . $p->UserId, 'fa-trash'); } catch (Throwable $e) { }
        }
        json_response(['success' => $ok, 'message' => $ok ? 'পোস্ট মুছে ফেলা হয়েছে।' : 'মুছা যায়নি।']);
    }

    /** POST /Admin/EduFeedStatus — id, status (Approved|Rejected|Pending), reason */
    public function EduFeedStatus_POST(): void
    {
        $this->requireAdminJson();
        $p = $this->db->GetEduPost((int)input_int('id', 0));
        if (!$p) json_response(['success' => false, 'message' => 'পোস্টটি পাওয়া যায়নি (মুছে ফেলা হয়ে থাকতে পারে)।']);
        $status = (string)input_str('status', '');
        if (!in_array($status, ['Approved', 'Rejected', 'Pending'], true)) json_response(['success' => false, 'message' => 'ভুল স্ট্যাটাস।']);
        $reason = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('reason', '')))), 0, 300);
        $this->db->SetEduPostStatus($p->Id, $status, $reason, (int)current_user_id());
        if ($status !== $p->Status && $p->UserId !== (int)current_user_id()) {
            if ($status === 'Approved') {
                $this->db->CreateNotification($p->UserId, 'পোস্ট Approve হয়েছে 🎉', 'আপনার Educational Feed পোস্টটি Approve হয়েছে — এখন সবাই দেখতে পাচ্ছে।', 'success', $p->Url, 'fa-circle-check');
            } elseif ($status === 'Rejected') {
                $this->db->CreateNotification($p->UserId, 'পোস্ট Approve হয়নি', 'আপনার Educational Feed পোস্টটি Approve করা হয়নি।' . ($reason !== '' ? ' কারণ: ' . $reason : ''), 'warning', '/Feed?tab=mine', 'fa-circle-xmark');
            }
        }
        $msg = ['Approved' => 'পোস্ট Approve হয়েছে — ফিডে দেখাচ্ছে।', 'Rejected' => 'পোস্ট Reject করা হয়েছে।', 'Pending' => 'পোস্ট আবার Pending-এ রাখা হয়েছে।'][$status];
        json_response(['success' => true, 'message' => $msg, 'counts' => $this->db->CountEduPostsByStatus()]);
    }

    // ============================================================
    // ===== CATEGORIES (Categories পেজের ক্যাটাগরি + গ্রুপ) =====
    // ============================================================
    /** GET /Admin/Categories */
    public function Categories(): void
    {
        $this->requireAdminPage();
        $this->view(null, $this->db->GetCategoryGroups(false));
    }

    /** GET /Admin/EditCategory/{id} — id না দিলে নতুন (?group=গ্রুপের id) */
    public function EditCategory(): void
    {
        $this->requireAdminPage();
        $groups = $this->db->GetCategoryGroups(false);
        if (!$groups) redirect('/Admin/Categories');
        $id = (int)input_str('id', '0');
        if ($id > 0) {
            $c = $this->db->GetCategory($id);
            if (!$c) not_found();
        } else {
            $gid = (int)input_int('group', 0);
            $g = null;
            foreach ($groups as $x) if ($x->Id === $gid) $g = $x;
            $g = $g ?? $groups[0];
            $c = obj(['Id' => 0, 'GroupId' => $g->Id, 'GroupName' => $g->Name, 'Name' => '', 'Slug' => '', 'Icon' => 'fa-book-open', 'ImageUrl' => '',
                'BannerUrl' => '', 'Highlights' => '', 'About' => '', 'WhyChoose' => '', 'MatchType' => 'subject', 'Keywords' => '', 'IsActive' => true, 'Url' => '']);
        }
        $this->view(null, $c, ['Groups' => $groups]);
    }

    /** POST /Admin/SaveCategory — নতুন বা এডিট */
    public function SaveCategory_POST(): void
    {
        $this->requireAdminJson();
        $line = fn($v, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v))), 0, $max);
        $text = fn($v, $max) => mb_substr(trim(preg_replace('/[ \t]+/u', ' ', str_replace(["\r\n", "\r"], "\n", strip_tags((string)$v)))), 0, $max);
        $id = (int)input_int('id', 0);
        if ($id > 0 && !$this->db->GetCategory($id)) json_response(['success' => false, 'message' => 'ক্যাটাগরি পাওয়া যায়নি।']);
        $gid = (int)input_int('groupId', 0);
        $group = null;
        foreach ($this->db->GetCategoryGroups(false) as $g) if ($g->Id === $gid) $group = $g;
        if (!$group) json_response(['success' => false, 'message' => 'গ্রুপ বেছে নিন।', 'field' => 'groupId']);
        $name = $line(input_str('name', ''), 60);
        if ($name === '') json_response(['success' => false, 'message' => 'ক্যাটাগরির নাম লিখুন।', 'field' => 'name']);
        $icon = strtolower(trim((string)input_str('icon', '')));
        if ($icon !== '' && !preg_match('/^fa-[a-z0-9-]{1,40}$/', $icon)) json_response(['success' => false, 'message' => 'আইকন "fa-" দিয়ে শুরু হতে হবে (যেমন fa-book-open)।', 'field' => 'icon']);
        $img = self::safeImageUrl((string)input_str('imageUrl', '')) ?? '';
        $banner = self::safeImageUrl((string)input_str('bannerUrl', '')) ?? '';
        $hl = array_slice(array_values(array_filter(array_map(fn($x) => $line($x, 120), explode("\n", str_replace("\r", '', (string)input_str('highlights', '')))), fn($x) => $x !== '')), 0, 8);
        $kw = array_slice(array_values(array_unique(array_filter(array_map(fn($x) => $line($x, 40), explode(',', (string)input_str('keywords', ''))), fn($x) => $x !== ''))), 0, 20);
        $about = $text(input_str('about', ''), 6000);
        $why = $text(input_str('whyChoose', ''), 4000);
        $match = input_str('matchType', '') === 'class' ? 'class' : 'subject';
        // ডিফল্ট লেখার সাথে হুবহু মিললে খালি রাখি — তাহলে নাম বদলালে ডিফল্ট লেখাও নিজে থেকে বদলাবে
        $def = category_default_texts($name, $group->Name);
        if ($about === trim($def['About'])) $about = '';
        if ($why === trim($def['WhyChoose'])) $why = '';
        if (implode("\n", $hl) === trim($def['Highlights'])) $hl = [];
        try {
            $newId = $this->db->SaveCategory($id, [
                'GroupId' => $gid, 'Name' => $name, 'Slug' => $line(input_str('slug', ''), 120), 'Icon' => $icon, 'ImageUrl' => $img, 'BannerUrl' => $banner,
                'Highlights' => implode("\n", $hl), 'About' => $about, 'WhyChoose' => $why, 'MatchType' => $match, 'Keywords' => implode(', ', $kw),
                'IsActive' => input_bool('isActive'),
            ]);
        } catch (Throwable $e) {
            error_log('[SaveCategory] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'সেভ করা যায়নি। আবার চেষ্টা করুন।']);
        }
        $c = $this->db->GetCategory($newId);
        json_response(['success' => true, 'message' => $id > 0 ? 'ক্যাটাগরি আপডেট হয়েছে!' : 'নতুন ক্যাটাগরি যোগ হয়েছে!', 'id' => $newId, 'slug' => $c->Slug, 'url' => $c->Url]);
    }

    /** POST /Admin/DeleteCategory — id */
    public function DeleteCategory_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        if (!$this->db->GetCategory($id)) json_response(['success' => false, 'message' => 'ক্যাটাগরি পাওয়া যায়নি।']);
        $this->db->DeleteCategory($id);
        json_response(['success' => true, 'message' => 'ক্যাটাগরি মুছে ফেলা হয়েছে।']);
    }

    /** POST /Admin/ToggleCategory — id, on */
    public function ToggleCategory_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        if (!$this->db->GetCategory($id)) json_response(['success' => false, 'message' => 'ক্যাটাগরি পাওয়া যায়নি।']);
        $this->db->SetCategoryActive($id, input_bool('on'));
        json_response(['success' => true]);
    }

    /** POST /Admin/ReorderCategories — groupId + ids (কমা দিয়ে) */
    public function ReorderCategories_POST(): void
    {
        $this->requireAdminJson();
        $ids = array_filter(array_map('intval', explode(',', (string)input_str('ids', ''))));
        $this->db->ReorderCategories((int)input_int('groupId', 0), $ids);
        json_response(['success' => true]);
    }

    /** POST /Admin/SaveCategoryGroup — id (0 = নতুন), name, isActive */
    public function SaveCategoryGroup_POST(): void
    {
        $this->requireAdminJson();
        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('name', '')))), 0, 60);
        if ($name === '') json_response(['success' => false, 'message' => 'গ্রুপের নাম লিখুন।']);
        $id = (int)input_int('id', 0);
        $exists = false;
        foreach ($this->db->GetCategoryGroups(false) as $g) {
            if ($g->Id === $id) $exists = true;
            if ($g->Id !== $id && mb_strtolower($g->Name) === mb_strtolower($name)) json_response(['success' => false, 'message' => 'এই নামে একটা গ্রুপ আগেই আছে।']);
        }
        if ($id > 0 && !$exists) json_response(['success' => false, 'message' => 'গ্রুপ পাওয়া যায়নি।']);
        $newId = $this->db->SaveCategoryGroup($id, $name, input_bool('isActive'));
        json_response(['success' => true, 'message' => $id > 0 ? 'গ্রুপ আপডেট হয়েছে।' : 'নতুন গ্রুপ যোগ হয়েছে।', 'id' => $newId]);
    }

    /** POST /Admin/DeleteCategoryGroup — id (ভেতরের সব ক্যাটাগরিও মুছে যায়) */
    public function DeleteCategoryGroup_POST(): void
    {
        $this->requireAdminJson();
        $this->db->DeleteCategoryGroup((int)input_int('id', 0));
        json_response(['success' => true, 'message' => 'গ্রুপ মুছে ফেলা হয়েছে।']);
    }

    /** POST /Admin/ReorderCategoryGroups — ids (কমা দিয়ে) */
    public function ReorderCategoryGroups_POST(): void
    {
        $this->requireAdminJson();
        $this->db->ReorderCategoryGroups(array_filter(array_map('intval', explode(',', (string)input_str('ids', '')))));
        json_response(['success' => true]);
    }

    /** POST /Admin/CategoryDefaultText — name, groupId → ডিফল্ট লেখা (Edit পেজের "ডিফল্ট লেখা বসান") */
    public function CategoryDefaultText_POST(): void
    {
        $this->requireAdminJson();
        $gname = '';
        foreach ($this->db->GetCategoryGroups(false) as $g) if ($g->Id === (int)input_int('groupId', 0)) $gname = $g->Name;
        $name = mb_substr(trim(strip_tags((string)input_str('name', ''))), 0, 60) ?: 'This Category';
        $d = category_default_texts($name, $gname);
        json_response(['success' => true, 'highlights' => $d['Highlights'], 'about' => $d['About'], 'whyChoose' => $d['WhyChoose']]);
    }

    /** POST /Admin/UploadCategoryImage — categoryImage (ফাইল) */
    public function UploadCategoryImage_POST(): void
    {
        $this->uploadImage('categoryImage', 'categories', 'cat_', self::IMAGE_EXTS, 5 * 1024 * 1024,
            'ছবি ৫MB এর কম হতে হবে।', 'শুধু JPG, PNG, GIF বা WEBP ছবি দেওয়া যাবে।', 'ছবি আপলোড হয়েছে!');
    }

    // ============================================================
    // ===== PAYMENTS (ম্যানুয়াল পেমেন্ট যাচাই) =====
    // ============================================================
    /** GET /Admin/Payments?status=Pending|Approved|Rejected|all */
    public function Payments(): void
    {
        $this->requireAdminPage();
        // আলাদা পেজ হয়ে গেছে — Teacher / Student / Course Payment Requests
        $for = (string)input_str('for', '');
        $map = ['Teacher' => 'TeacherPayments', 'Student' => 'StudentPayments', 'Course' => 'CoursePayments', 'Live' => 'LivePayments'];
        if (isset($map[$for])) redirect('/Admin/' . $map[$for] . (($st0 = (string)input_str('status', '')) !== '' ? '?status=' . rawurlencode($st0) : ''));
        $this->paymentsPage('all', 'সব পেমেন্ট', '/Admin/Payments');
    }

    /** GET /Admin/TeacherPayments — টিচার প্যাকেজের পেমেন্ট (নতুন টিচার আবেদন সহ) */
    public function TeacherPayments(): void { $this->requireAdminPage(); $this->paymentsPage('Teacher', 'Teacher Payment Requests', '/Admin/TeacherPayments'); }
    /** GET /Admin/StudentPayments — শিক্ষার্থী প্যাকেজের পেমেন্ট */
    public function StudentPayments(): void { $this->requireAdminPage(); $this->paymentsPage('Student', 'Student Payment Requests', '/Admin/StudentPayments'); }
    /** GET /Admin/CoursePayments — কোর্স কেনার পেমেন্ট */
    public function CoursePayments(): void { $this->requireAdminPage(); $this->paymentsPage('Course', 'Course Payment Requests', '/Admin/CoursePayments'); }
    public function LivePayments(): void { $this->requireAdminPage(); $this->paymentsPage('Live', 'Live Class Payment Requests', '/Admin/LivePayments'); }

    private function paymentsPage(string $for, string $title, string $base): void
    {
        // EPS এ পরিশোধ হয়ে আগের নিয়মে Pending থেকে যাওয়া পেমেন্ট — নিজে থেকে চালু (এখন EPS = সাথে সাথে চালু)
        payment_auto_approve_pending_eps();
        $st = input_str('status', 'all');
        if (!in_array($st, Db::PAYMENT_STATUSES, true)) $st = 'all';
        $km = []; try { $km = $this->db->CourseKindMap(); } catch (Throwable $e) { }
        $audOf = fn($x) => $x->Audience === 'LiveAccess' ? 'Live' : (in_array($x->Audience, ['Teacher', 'TApply'], true) ? 'Teacher' : (in_array($x->Audience, ['Course', 'Publish'], true) ? (($km[(int)($x->CourseId ?? 0)] ?? 'course') === 'live' ? 'Live' : 'Course') : 'Student'));
        $all = $this->db->GetPaymentRequests(null);
        $cnt = []; $stats = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0, 'Total' => 0, 'Revenue' => 0];
        foreach ($all as $x) {
            $a = $audOf($x);
            foreach (['all', $a] as $k) { $cnt[$k][$x->Status] = ($cnt[$k][$x->Status] ?? 0) + 1; $cnt[$k]['all'] = ($cnt[$k]['all'] ?? 0) + 1; }
            if ($for !== 'all' && $a !== $for) continue;
            if (isset($stats[$x->Status])) $stats[$x->Status]++;
            $stats['Total']++;
            if ($x->Status === 'Approved') $stats['Revenue'] += (int)$x->Amount;
        }
        $list = array_values(array_filter($all, fn($x) => ($st === 'all' || $x->Status === $st) && ($for === 'all' || $audOf($x) === $for)));
        foreach ($list as $x) $x->IsLiveClass = $audOf($x) === 'Live';
        // টিচার পেমেন্টের সাথে নতুন টিচার আবেদন থাকলে — আবেদন আর Teacher Verification এর অবস্থা
        $apps = [];
        $stu = [];
        foreach ($list as $x) if ($audOf($x) === 'Student') { try { $stu[(int)$x->Id] = $this->db->KycStatus((int)$x->UserId, 'student'); } catch (Throwable $e) { } }
        foreach ($list as $x) {
            if ($audOf($x) !== 'Teacher') continue;
            try {
                $tr = $this->db->GetTeacherRequestByPayment((int)$x->Id);
                if (!$tr) continue;
                $k = $this->db->GetKyc((int)$tr->UserId, 'teacher');
                $apps[(int)$x->Id] = ['req' => (string)$tr->Status, 'kyc' => $k ? (string)$k->Status : 'None'];
            } catch (Throwable $e) { }
        }
        $this->view('Payments', $list, ['Status' => $st, 'For' => $for, 'Counts' => $cnt, 'Stats' => $stats, 'PageTitle' => $title, 'Base' => $base, 'Locked' => $for !== 'all', 'Apps' => $apps, 'StuKyc' => $stu]);
    }

    /** GET /Admin/PaymentActivity?id= — পেমেন্টের পর ইউজার সাইটে কী কী করেছেন (Apply, রিকোয়েস্ট, চ্যাট, ক্লাস, পোস্ট...) — JSON {html} */
    public function PaymentActivity(): void
    {
        $this->requireAdminJson();
        $p = $this->db->GetPaymentRequest((int)input_int('id', 0));
        if (!$p) json_response(['success' => false, 'message' => 'পেমেন্টটি পাওয়া যায়নি।']);
        $uid = (int)$p->UserId;
        $from = (string)$p->CreatedAt;
        $sub = null; try { $sub = $this->db->one('SELECT * FROM `UserSubscriptions` WHERE `PaymentId` = :p ORDER BY `Id` DESC LIMIT 1', ['p' => (int)$p->Id]); } catch (Throwable $e) { }
        $to = $sub && !empty($sub->EndsAt) && strtotime((string)$sub->EndsAt) < time() ? (string)$sub->EndsAt : date('Y-m-d H:i:s');
        $W = ['u' => $uid, 'f' => $from, 't' => $to];
        $ev = [];   // [time, kind, icon, color, title, detail, link]
        $q = function (string $sql, array $pr = []) { try { return $this->db->all($sql, $pr); } catch (Throwable $e) { error_log('[pay activity] ' . $e->getMessage()); return []; } };
        $names = [];
        $nameOf = function (int $id) use (&$names, $q) {
            if ($id <= 0) return '—';
            if (!isset($names[$id])) { $r = $q('SELECT `FullName`, `UserName` FROM `Users` WHERE `Id` = :i', ['i' => $id]); $names[$id] = $r ? ((string)$r[0]->FullName ?: (string)$r[0]->UserName) : 'Deleted user'; }
            return $names[$id];
        };
        $short = fn($t, $n = 90) => mb_strimwidth(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$t))), 0, $n, '…');

        // ১) টিউশন সার্কুলারে Apply (টিচার)
        foreach ($q('SELECT a.`Id`, a.`CreatedAt`, a.`Status`, p.`Id` AS PostId, p.`UserId` AS OwnerId, p.`Title`, p.`ClassLevel`, p.`Subjects`, p.`PreferredArea`, p.`Content`
            FROM `TuitionCircularApplications` a LEFT JOIN `TuitionCircularPosts` p ON p.`Id` = a.`PostId`
            WHERE a.`TeacherId` = :u AND a.`CreatedAt` >= :f AND a.`CreatedAt` <= :t ORDER BY a.`Id`', $W) as $r) {
            $what = trim(implode(' · ', array_filter([(string)$r->Title, (string)$r->ClassLevel, (string)$r->Subjects, (string)$r->PreferredArea])), ' ·');
            $ev[] = [(string)$r->CreatedAt, 'apply', 'fa-paper-plane', '#0369A1', 'টিউশন পোস্টে Apply করেছেন', ($what !== '' ? $what : $short($r->Content)) . ' — পোস্টদাতা: ' . $nameOf((int)$r->OwnerId) . ' · অবস্থা: ' . $r->Status, '/Profile/Show/' . (int)$r->OwnerId];
        }
        // ২) টিচারকে সরাসরি রিকোয়েস্ট (শিক্ষার্থী) আর টিচারের কাছে আসা রিকোয়েস্ট
        try { $this->db->LastPendingRequestAt(0, 0); } catch (Throwable $e) { }   // StudentUserId / TeacherUserId কলাম নিশ্চিত
        foreach ($q('SELECT * FROM `TutorRequests` WHERE `StudentUserId` = :u AND `CreatedAt` >= :f AND `CreatedAt` <= :t ORDER BY `Id`', $W) as $r) {
            $tid = (int)($r->TeacherUserId ?? 0);
            $ev[] = [(string)$r->CreatedAt, 'apply', 'fa-user-plus', '#7E22CE', 'টিচারকে রিকোয়েস্ট পাঠিয়েছেন', 'টিচার: ' . ($tid ? $nameOf($tid) : ((string)$r->TutorName ?: 'যেকোনো টিচার')) . ' · ' . trim(implode(' · ', array_filter([(string)$r->StudentClass, (string)$r->RequiredSubject, (string)$r->PreferredArea])), ' ·') . ' · অবস্থা: ' . $r->Status, $tid ? '/Profile/Show/' . $tid : ''];
        }
        foreach ($q('SELECT * FROM `TutorRequests` WHERE `TeacherUserId` = :u AND `CreatedAt` >= :f AND `CreatedAt` <= :t ORDER BY `Id`', $W) as $r) {
            $sid = (int)($r->StudentUserId ?? 0);
            $ev[] = [(string)$r->CreatedAt, 'got', 'fa-inbox', '#64748B', 'শিক্ষার্থীর রিকোয়েস্ট পেয়েছেন', ($sid ? $nameOf($sid) : (string)$r->StudentName) . ' · ' . trim(implode(' · ', array_filter([(string)$r->StudentClass, (string)$r->RequiredSubject])), ' ·') . ' · অবস্থা: ' . $r->Status, $sid ? '/Profile/Show/' . $sid : ''];
        }
        // ৩) টিউশন সার্কুলারে নিজের পোস্ট (শিক্ষার্থী) + তাতে কতজন টিচার Apply করেছেন
        foreach ($q('SELECT p.*, (SELECT COUNT(*) FROM `TuitionCircularApplications` a WHERE a.`PostId` = p.`Id`) AS Apps FROM `TuitionCircularPosts` p WHERE p.`UserId` = :u AND p.`CreatedAt` >= :f AND p.`CreatedAt` <= :t ORDER BY p.`Id`', $W) as $r) {
            $what = trim(implode(' · ', array_filter([(string)($r->Title ?? ''), (string)$r->ClassLevel, (string)$r->Subjects, (string)$r->PreferredArea])), ' ·');
            $ev[] = [(string)$r->CreatedAt, 'post', 'fa-bullhorn', '#C2410C', 'টিউশন সার্কুলারে পোস্ট দিয়েছেন', ($what !== '' ? $what : $short($r->Content)) . ' · ' . (int)$r->Apps . ' জন টিচার Apply করেছেন · ' . (int)($r->ViewCount ?? 0) . ' ভিউ', ''];
        }
        // ৪) নতুন চ্যাট শুরু
        foreach ($q('SELECT * FROM `ChatDirect` WHERE (`StudentId` = :u OR `TeacherId` = :u2) AND `CreatedAt` >= :f AND `CreatedAt` <= :t ORDER BY `Id`', $W + ['u2' => $uid]) as $r) {
            $other = (int)$r->StudentId === $uid ? (int)$r->TeacherId : (int)$r->StudentId;
            $ev[] = [(string)$r->CreatedAt, 'chat', 'fa-comments', '#0E9F6E', 'নতুন চ্যাট শুরু', 'সাথে: ' . $nameOf($other), '/Profile/Show/' . $other];
        }
        // ৫) কোন চ্যাটে কয়টা মেসেজ পাঠিয়েছেন
        $msgTotal = 0;
        foreach ($q('SELECT `Kind`, `AppId`, COUNT(*) AS N, MAX(`CreatedAt`) AS LastAt FROM `ChatMessages` WHERE `SenderId` = :u AND `CreatedAt` >= :f AND `CreatedAt` <= :t GROUP BY `Kind`, `AppId`', $W) as $r) {
            $msgTotal += (int)$r->N; $with = '';
            $k = (string)$r->Kind; $a = (int)$r->AppId;
            if ($k === 'dir') { $d = $q('SELECT `TeacherId`, `StudentId` FROM `ChatDirect` WHERE `Id` = :i', ['i' => $a]); if ($d) $with = $nameOf((int)$d[0]->StudentId === $uid ? (int)$d[0]->TeacherId : (int)$d[0]->StudentId); }
            elseif ($k === 'app') { $d = $q('SELECT a.`TeacherId`, p.`UserId` FROM `TuitionCircularApplications` a LEFT JOIN `TuitionCircularPosts` p ON p.`Id` = a.`PostId` WHERE a.`Id` = :i', ['i' => $a]); if ($d) $with = $nameOf((int)$d[0]->TeacherId === $uid ? (int)$d[0]->UserId : (int)$d[0]->TeacherId); }
            elseif ($k === 'req') { $d = $q('SELECT `TeacherUserId`, `StudentUserId` FROM `TutorRequests` WHERE `Id` = :i', ['i' => $a]); if ($d) $with = $nameOf((int)$d[0]->StudentUserId === $uid ? (int)$d[0]->TeacherUserId : (int)$d[0]->StudentUserId); }
            elseif ($k === 'grp') { $d = $q('SELECT `Name` FROM `ChatGroups` WHERE `Id` = :i', ['i' => $a]); if ($d) $with = 'গ্রুপ: ' . $d[0]->Name; }
            $ev[] = [(string)$r->LastAt, 'msg', 'fa-message', '#0E9F6E', (int)$r->N . 'টা মেসেজ পাঠিয়েছেন', 'চ্যাট: ' . ($with !== '' ? $with : '—') . ' · শেষ মেসেজের সময়', ''];
        }
        // ৬) অনলাইন / লাইভ ক্লাস নিয়েছেন (টিচার)
        foreach ($q('SELECT * FROM `ChatClasses` WHERE `TeacherId` = :u AND `CreatedAt` >= :f AND `CreatedAt` <= :t ORDER BY `Id`', $W) as $r) {
            $ev[] = [(string)$r->CreatedAt, 'class', 'fa-video', '#DC2626', 'অনলাইন ক্লাস সেট করেছেন', $r->Title . ' · ' . $r->Platform . ' · ক্লাসের সময়: ' . date('d M Y, h:i A', strtotime((string)$r->StartsAt)) . ' · ' . $r->Status, ''];
        }
        // ৭) যে টিচারদের প্রোফাইল দেখেছেন / কারা তার প্রোফাইল দেখেছেন
        $pv = $q('SELECT v.`ProfileUserId`, MAX(v.`LastViewedAt`) AS At, SUM(v.`Hits`) AS H FROM `ProfileViews` v JOIN `Users` u ON u.`Id` = v.`ProfileUserId` AND u.`Role` = \'Teacher\'
            WHERE v.`ViewerId` = :u AND v.`LastViewedAt` >= :f AND v.`LastViewedAt` <= :t GROUP BY v.`ProfileUserId` ORDER BY At DESC LIMIT 40', $W);
        foreach ($pv as $r) $ev[] = [(string)$r->At, 'view', 'fa-eye', '#475569', 'টিচারের প্রোফাইল দেখেছেন', $nameOf((int)$r->ProfileUserId) . ((int)$r->H > 1 ? ' · ' . (int)$r->H . ' বার' : ''), '/Profile/Show/' . (int)$r->ProfileUserId];
        $seen = $q('SELECT COUNT(DISTINCT `ViewerId`) AS N FROM `ProfileViews` WHERE `ProfileUserId` = :u AND `LastViewedAt` >= :f AND `LastViewedAt` <= :t', $W);
        // ৮) Student Wanted পোস্ট, Edu Feed পোস্ট, কোর্সে ভর্তি, নিজের স্টুডেন্ট যোগ
        foreach ($q('SELECT * FROM `TeachWantedPosts` WHERE `UserId` = :u AND `CreatedAt` >= :f AND `CreatedAt` <= :t ORDER BY `Id`', $W) as $r) $ev[] = [(string)$r->CreatedAt, 'post', 'fa-bullhorn', '#C2410C', 'Student Wanted পোস্ট দিয়েছেন', $short($r->Content), ''];
        foreach ($q('SELECT * FROM `EduPosts` WHERE `UserId` = :u AND `CreatedAt` >= :f AND `CreatedAt` <= :t ORDER BY `Id`', $W) as $r) $ev[] = [(string)$r->CreatedAt, 'post', 'fa-newspaper', '#C2410C', 'Edu Feed এ পোস্ট দিয়েছেন', $short($r->Content) . ' · ' . $r->Status, $r->Status === 'Approved' ? '/Feed/Post/' . (int)$r->Id : ''];
        foreach ($q('SELECT e.`CreatedAt`, c.`Title` FROM `CourseEnrollments` e LEFT JOIN `Courses` c ON c.`Id` = e.`CourseId` WHERE e.`UserId` = :u AND e.`CreatedAt` >= :f AND e.`CreatedAt` <= :t', $W) as $r) $ev[] = [(string)$r->CreatedAt, 'course', 'fa-graduation-cap', '#1A6FD8', 'কোর্সে ভর্তি হয়েছেন', (string)$r->Title, ''];
        foreach ($q('SELECT * FROM `TeacherStudents` WHERE `TeacherId` = :u AND `CreatedAt` >= :f AND `CreatedAt` <= :t ORDER BY `Id`', $W) as $r) $ev[] = [(string)$r->CreatedAt, 'class', 'fa-user-graduate', '#1A6FD8', 'নিজের স্টুডেন্ট যোগ করেছেন', trim($r->Name . ' · ' . ($r->ClassLevel ?? '') . ' · ' . ($r->Subject ?? ''), ' ·'), ''];

        usort($ev, fn($a, $b) => strcmp($a[0], $b[0]));
        // ৳২০ এর "১টা Apply" — পেমেন্টের পরের প্রথম Apply টা এই টাকায় হয়েছে
        $isApply = isset(Db::APPLY_AUDIENCES[$p->Audience]);
        if ($isApply && $sub && (int)$sub->PostsUsed > 0) foreach ($ev as $i => $x) if ($x[1] === 'apply') { $ev[$i][7] = true; break; }
        $cnt = ['apply' => 0, 'post' => 0, 'chat' => 0, 'class' => 0, 'view' => 0];
        foreach ($ev as $x) if (isset($cnt[$x[1]])) $cnt[$x[1]]++;
        ob_start();
        partial('Admin/_PayActivity', ['p' => $p, 'sub' => $sub, 'from' => $from, 'to' => $to, 'ev' => array_reverse($ev), 'cnt' => $cnt, 'msgs' => $msgTotal, 'seenBy' => $seen ? (int)$seen[0]->N : 0, 'isApply' => $isApply]);
        json_response(['success' => true, 'html' => ob_get_clean()]);
    }

    /** POST /Admin/ApprovePayment (id, note?) */
    public function ApprovePayment_POST(): void
    {
        $this->requireAdminJson();
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        // Verification Approve না হলেও পেমেন্ট Accept করা যায় — প্যাকেজ সাথে সাথে চালু (২৯ ডিসেম্বর ২০২৬ থেকে)
        try { $p = $this->db->ApprovePayment((int)input_int('id', 0), (int)current_user_id(), $note); }
        catch (Throwable $e) { error_log('[approve payment] ' . $e->getMessage()); $p = null; }
        if (!$p) json_response(['success' => false, 'message' => 'পেমেন্টটি আগেই যাচাই করা হয়েছে বা পাওয়া যায়নি।']);
        if ($p->Audience === 'LiveAccess') {
            require_once APP_ROOT . '/app/core/payment_auto.php';
            live_access_paid($p);
            json_response(['success' => true, 'payment' => $p, 'message' => 'Accept হয়েছে — টিচারের চ্যাট থেকে লাইভ ক্লাস চালু হয়ে গেছে।']);
        }
        if ($p->Audience === 'Publish') {
            $c = $this->db->GetCourse((int)$p->CourseId);
            if ($c && $c->AppStatus !== '') {
                require_once APP_ROOT . '/app/core/payment_auto.php';
                live_app_fee_paid($c, $p);
                json_response(['success' => true, 'payment' => $p, 'message' => 'Accept হয়েছে — প্লাটফর্ম ফি পরিশোধ হিসেবে ধরা হয়েছে। এখন "Live Class আবেদন" পেজ থেকে ক্লাসটা Approve করুন।']);
            }
            $kl = $c && $c->Kind === 'live' ? 'লাইভ ক্লাস' : 'কোর্স';
            try { $this->db->CreateNotification((int)$p->UserId, $kl . ' প্রকাশ হয়েছে 🎉', 'প্রকাশ ফি এর পেমেন্ট Accept হয়েছে — “' . ($c->Title ?? '') . '” এখন সবাই দেখতে ও কিনতে পারবে।', 'success', '/Course/Build/' . (int)$p->CourseId, 'fa-rocket'); } catch (Throwable $e) { }
            json_response(['success' => true, 'payment' => $p, 'message' => 'Accept হয়েছে — টিচারের ' . $kl . ' প্রকাশ হয়ে গেছে।']);
        }
        // কোর্স কেনা — শিক্ষার্থী ভর্তি হয়ে গেছে; টিচারকে বিক্রির খবর
        if (!empty($p->CourseId)) {
            $c = $this->db->GetCourse((int)$p->CourseId);
            $e = $this->db->GetEnrollment((int)$p->CourseId, (int)$p->UserId);
            try {
                $this->db->CreateNotification((int)$p->UserId, 'কোর্স খুলে গেছে 🎉', "“" . ($c->Title ?? $p->PackageName) . "” কোর্সে আপনি ভর্তি হয়েছেন — এখনই ক্লাস শুরু করুন।", 'success', '/Course/Learn/' . (int)$p->CourseId, 'fa-graduation-cap');
                if ($c && $e && ($c->TeacherRole ?? '') !== 'Admin') $this->db->CreateNotification((int)$c->TeacherId, 'নতুন কোর্স বিক্রি 💰', ($p->FullName ?: 'একজন শিক্ষার্থী') . " “{$c->Title}” কিনেছেন — আপনার ভাগ " . taka((int)$e->TeacherShare) . '।', 'success', '/Course/Earnings', 'fa-sack-dollar');
            } catch (Throwable $ex) { }
            json_response(['success' => true, 'message' => 'Accept হয়েছে — শিক্ষার্থী কোর্সে ভর্তি হয়েছেন।' . ($e ? ' (টিচার ' . taka((int)$e->TeacherShare) . ' · অ্যাডমিন ' . taka((int)$e->AdminShare) . ')' : ''), 'payment' => $p]);
        }
        if (isset(Db::APPLY_AUDIENCES[$p->Audience])) {
            $left = $this->db->GetApplyCredits((int)$p->UserId, $p->Audience);
            $msg = $p->Audience === 'TApply'
                ? 'আপনার ৳' . (int)$p->Amount . ' এর পেমেন্ট Accept হয়েছে — এখন Tuition Circular এর যেকোনো ' . bn_num($left) . 'টা পোস্টে Apply করতে পারবেন।'
                : 'আপনার ৳' . (int)$p->Amount . ' এর পেমেন্ট Accept হয়েছে — এখন "পড়াতে চাই" পেইজে যেকোনো ' . bn_num($left) . 'জন টিচারের পোস্টে Apply করতে পারবেন।';
            $this->db->CreateNotification($p->UserId, 'Payment Accepted', $msg, 'success', $p->Audience === 'TApply' ? '/Tuition/Circular' : '/FindTutor#postFeed', 'fa-circle-check');
            json_response(['success' => true, 'payment' => $p, 'message' => 'Payment accepted — ১টা Apply চালু হয়েছে।']);
        }
        if ($p->Audience === 'Teacher') {
            $sub = $this->db->GetActiveTeacherSubscription($p->UserId);
            $msg = "আপনার “{$p->PackageName}” Subscription (" . taka($p->Amount) . ") চালু হয়েছে" . ($sub ? ' — ' . date('d M Y', strtotime($sub->EndsAt)) . ' পর্যন্ত।' : '।');
        } else {
            $msg = "আপনার “{$p->PackageName}” প্যাকেজ (" . taka($p->Amount) . ") চালু হয়েছে — এখন Tuition Circular-এ পোস্ট করতে পারবেন।";
        }
        $extra = '';
        // মেয়াদ শেষ হয়ে ইউজার হয়ে যাওয়া টিচার রিনিউ করলে — পেমেন্ট Accept করলেই আবার টিচার
        if ($p->Audience === 'Teacher') {
            $u = $this->db->GetUserById((int)$p->UserId);
            $tr = $u && $u->Role === 'User' ? $this->db->GetLatestTeacherRequest((int)$p->UserId) : null;
            if ($tr && $tr->Status === 'Pending' && (int)($tr->PaymentId ?? 0) === (int)$p->Id) {
                $hadBefore = (int)$this->db->scalar("SELECT COUNT(*) FROM `UserSubscriptions` WHERE `UserId` = :u AND `Audience` = 'Teacher' AND (`PaymentId` IS NULL OR `PaymentId` <> :p)", ['u' => (int)$p->UserId, 'p' => (int)$p->Id]) > 0;
                if ($hadBefore) {
                    $this->db->UpdateTeacherRequest((int)$tr->Id, 'Approved', 'রিনিউ — পেমেন্ট Accept');
                    $this->db->MakeUserTeacher((int)$p->UserId);
                    $msg .= ' আপনার টিচার অ্যাকাউন্ট আবার চালু হয়েছে।';
                    $extra = ' — টিচার অ্যাকাউন্টও আবার চালু হয়েছে (রিনিউ)।';
                } elseif ($this->db->FinalizeTeacherIfReady((int)$tr->Id)) {
                    $msg .= ' আপনার টিচার আবেদন Approve হয়েছে — এখন আপনি টিচার! 🎓';
                    $extra = ' — Teacher Verification আগেই Approve ছিল, তাই ইউজার এখন টিচার।';
                    try { $this->db->CreateNotification((int)$p->UserId, "🎓 You're now a Teacher!", 'অভিনন্দন! আপনার টিচার আবেদন Approve হয়েছে — Teacher Dashboard থেকে শুরু করুন।', 'success', '/Teacher/TeacherDashboard', 'fa-chalkboard-teacher'); } catch (Throwable $e) { }
                } else {
                    $extra = ' — এখন Verification পেজে আবেদনকারীর তথ্য দেখে Approve করুন, তাহলেই টিচার হয়ে যাবেন।';
                }
            }
        }
        $this->db->CreateNotification($p->UserId, 'Payment Accepted', $msg, 'success', '/Payment/My', 'fa-circle-check');
        json_response(['success' => true, 'payment' => $p, 'message' => 'Payment accepted' . $extra]);
    }

    /** POST /Admin/RejectPayment (id, note) */
    public function RejectPayment_POST(): void
    {
        $this->requireAdminJson();
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        if ($note === '') json_response(['success' => false, 'message' => 'Reject করার কারণ লিখুন — ইউজার এটা দেখতে পাবে।']);
        $p = $this->db->RejectPayment((int)input_int('id', 0), (int)current_user_id(), $note);
        if (!$p) json_response(['success' => false, 'message' => 'পেমেন্টটি আগেই যাচাই করা হয়েছে বা পাওয়া যায়নি।']);
        $this->db->CreateNotification($p->UserId, 'Payment Rejected', "“{$p->PackageName}” প্যাকেজের পেমেন্ট গ্রহণ করা হয়নি: $note", 'warning', '/Payment/My', 'fa-circle-xmark');
        json_response(['success' => true, 'payment' => $p]);
    }

    /** POST /Admin/DeletePayment (id) — শুধু Rejected পেমেন্ট মুছে ফেলা যায় */
    public function DeletePayment_POST(): void
    {
        $this->requireAdminJson();
        $p = $this->db->GetPaymentRequest((int)input_int('id', 0));
        if (!$p || $p->Status !== 'Rejected') json_response(['success' => false, 'message' => 'শুধু Rejected পেমেন্ট মুছে ফেলা যায়।']);
        delete_upload($this->db->DeletePaymentRequest($p->Id));
        json_response(['success' => true]);
    }

    /** POST /Admin/DeletePayments (ids = 1,2,3) — বাছাই করা পেমেন্টের হিস্টোরি মুছে ফেলা (রিসিট সহ); চালু প্যাকেজ / কোর্সে ভর্তি বন্ধ হয় না */
    public function DeletePayments_POST(): void
    {
        $this->requireAdminJson();
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', (string)input_str('ids', '')))))), 0, 500);
        if (!$ids) json_response(['success' => false, 'message' => 'কোনো পেমেন্ট বাছাই করা হয়নি।']);
        $n = 0;
        foreach ($ids as $id) {
            try { $r = $this->db->DeletePaymentRequest($id); if ($r !== null) { $n++; if ($r !== '') delete_upload($r); } }
            catch (Throwable $e) { error_log('[delete payments] ' . $e->getMessage()); }
        }
        json_response(['success' => $n > 0, 'deleted' => $n, 'message' => $n ? "{$n}টা পেমেন্ট মুছে ফেলা হয়েছে।" : 'মুছে ফেলা যায়নি।']);
    }

    /** GET /Admin/PaymentMethods */
    public function PaymentMethods(): void
    {
        $this->requireAdminPage();
        $this->view(null, $this->db->GetPaymentMethods(), ['Rules' => $this->db->PaymentRules()]);
    }

    private function paymentImage(string $field, string $prefix): ?string
    {
        $f = upload_file($field);
        if (!$f) return null;
        $ext = strtolower('.' . pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['.jpg', '.jpeg', '.png', '.webp', '.gif'], true)) json_response(['success' => false, 'message' => 'শুধু JPG, PNG, WEBP বা GIF ছবি দেওয়া যাবে।']);
        if ($f['size'] > 3 * 1024 * 1024) json_response(['success' => false, 'message' => 'ছবি ৩ MB এর কম হতে হবে।']);
        if (@getimagesize($f['tmp_name']) === false) json_response(['success' => false, 'message' => 'ছবিটি সঠিক নয়।']);
        return save_upload($f, 'payments/assets', $prefix . '_' . ticks(), $ext === '.jpeg' ? '.jpg' : $ext);
    }

    private static function safeImageUrl(string $u): ?string
    {
        $u = trim($u);
        if ($u === '') return null;
        if (str_starts_with($u, '/uploads/') || preg_match('~^https://[^\s"<>]+$~i', $u)) return mb_substr($u, 0, 500);
        json_response(['success' => false, 'message' => 'ছবির লিংক https:// দিয়ে শুরু হতে হবে।']);
        return null;
    }

    /** POST /Admin/SavePaymentMethod — id, name, kind, color, txnRequired, instructions, isActive, logo(file) / logoUrl / removeLogo */
    public function SavePaymentMethod_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        $old = $id ? $this->db->GetPaymentMethod($id) : null;
        if ($id && !$old) json_response(['success' => false, 'message' => 'মেথড পাওয়া যায়নি।']);
        $name = mb_substr(trim(strip_tags((string)input_str('name', ''))), 0, 40);
        if ($name === '') json_response(['success' => false, 'message' => 'মেথডের নাম দিন (যেমন: bKash)।']);
        $kind = input_str('kind', 'other');
        $color = (string)input_str('color', '#475569');
        $d = [
            'Name' => $name, 'Kind' => in_array($kind, Db::PAYMENT_KINDS, true) ? $kind : 'other',
            'Color' => preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : '#475569',
            'TxnRequired' => input_bool('txnRequired') ? 1 : 0, 'IsActive' => input_bool('isActive', true) ? 1 : 0,
            'Instructions' => mb_substr(trim(strip_tags((string)input_str('instructions', ''))), 0, 1000),
        ];
        $up = $this->paymentImage('logo', 'logo');
        if ($up !== null) $d['LogoUrl'] = $up;
        elseif (input_bool('removeLogo')) $d['LogoUrl'] = null;
        elseif (($lu = (string)input_str('logoUrl', '')) !== '' && $lu !== ($old->LogoUrl ?? '')) $d['LogoUrl'] = self::safeImageUrl($lu);
        elseif (!$id) $d['LogoUrl'] = null;
        if ($old && array_key_exists('LogoUrl', $d) && $old->LogoUrl !== $d['LogoUrl']) delete_upload($old->LogoUrl);
        $id = $this->db->SavePaymentMethod($id, $d);
        json_response(['success' => true, 'message' => 'সেভ হয়েছে।']);
    }

    public function DeletePaymentMethod_POST(): void
    {
        $this->requireAdminJson();
        foreach ($this->db->DeletePaymentMethod((int)input_int('id', 0)) as $f) delete_upload($f);
        json_response(['success' => true]);
    }

    public function MovePaymentMethod_POST(): void
    {
        $this->requireAdminJson();
        $this->db->MovePaymentMethod((int)input_int('id', 0), (int)input_int('dir', 1));
        json_response(['success' => true]);
    }

    /** POST /Admin/SavePaymentAccount — id, methodId, title, accountName, accountNumber, bankName, branch, routingNumber, accountType, isActive, qr(file) / qrUrl / removeQr */
    // ============================================================
    // ===== এক ডিভাইসে লগইন — নতুন ডিভাইসের অনুরোধ, চালু ডিভাইস লগআউট =====
    // ============================================================
    /** GET /Admin/Devices?st=Pending|Active|all&q= */
    public function Devices(): void
    {
        $this->requireAdminPage();
        $st = (string)input_str('st', 'Active'); if (!in_array($st, ['Active', 'all'], true)) $st = 'Active';
        $q = mb_substr(trim((string)input_str('q', '')), 0, 60);
        $this->view(null, $this->db->GetDevicesAdmin($st, $q), ['St' => $st, 'Q' => $q, 'Max' => $this->db->DeviceMax()]);
    }

    /** POST /Admin/ApproveDevice (id) — নতুন ডিভাইস চালু, আগের ডিভাইস লগআউট */
    public function ApproveDevice_POST(): void
    {
        $this->requireAdminJson();
        $d = $this->db->ApproveDevice(input_int('id', 0), (int)current_user_id());
        if (!$d) json_response(['success' => false, 'message' => 'অনুরোধটি পাওয়া যায়নি বা আগেই সিদ্ধান্ত হয়েছে।']);
        $out = implode(', ', array_map(fn($x) => (string)$x->Label, $d->Revoked ?? []));
        $this->db->CreateNotification((int)$d->UserId, 'নতুন ডিভাইস চালু হয়েছে', "আপনার অনুরোধ Accept হয়েছে — এখন {$d->Label} থেকে লগইন করতে পারবেন।" . ($out !== '' ? " $out থেকে লগআউট করা হয়েছে।" : ''), 'success', '/Account/Login', 'fa-mobile-screen');
        json_response(['success' => true, 'message' => 'Accept হয়েছে — নতুন ডিভাইস চালু' . ($out !== '' ? ", লগআউট হয়েছে: $out" : '') . '।']);
    }

    /** POST /Admin/RejectDevice (id) */
    public function RejectDevice_POST(): void
    {
        $this->requireAdminJson();
        $d = $this->db->RejectDevice(input_int('id', 0), (int)current_user_id());
        if (!$d) json_response(['success' => false, 'message' => 'অনুরোধটি পাওয়া যায়নি বা আগেই সিদ্ধান্ত হয়েছে।']);
        json_response(['success' => true, 'message' => 'অনুরোধ বাতিল করা হয়েছে — আগের ডিভাইস চালু থাকবে।']);
    }

    /** POST /Admin/RevokeDevice (id) — চালু ডিভাইস থেকে লগআউট */
    public function RevokeDevice_POST(): void
    {
        $this->requireAdminJson();
        $d = $this->db->RevokeDevice(input_int('id', 0), (int)current_user_id());
        if (!$d) json_response(['success' => false, 'message' => 'ডিভাইসটি পাওয়া যায়নি বা আগেই লগআউট করা হয়েছে।']);
        json_response(['success' => true, 'message' => 'লগআউট করা হয়েছে — এরপর যে ডিভাইসে লগইন করবেন সেটাই চালু হবে।']);
    }

    /** POST /Admin/SaveDeviceLock (on) — এক ডিভাইসের নিয়ম চালু / বন্ধ */
    public function SaveDeviceLock_POST(): void
    {
        $this->requireAdminJson();
        $on = input_bool('on');
        $this->db->SaveSiteContent(['dev_lock' => $on ? '1' : '0']);
        json_response(['success' => true, 'message' => $on ? 'চালু — শিক্ষার্থী আর টিচার একবারে একটা ডিভাইসেই লগইন থাকতে পারবেন।' : 'বন্ধ — যেকোনো ডিভাইসে লগইন করা যাবে।']);
    }

    /** POST /Admin/SaveDeviceMax (on) — চালু = শিক্ষার্থী / টিচার একসাথে ২টা ডিভাইসে লগইন (অনুমতি ছাড়া), বন্ধ = ১টা */
    public function SaveDeviceMax_POST(): void
    {
        $this->requireAdminJson();
        $on = input_bool('on');
        $this->db->SaveSiteContent(['dev_max' => $on ? '2' : '1']);
        json_response(['success' => true, 'message' => $on ? 'চালু — অনুমতি ছাড়াই ২টা ডিভাইসে লগইন করা যাবে (মোবাইল, পিসি, ল্যাপটপ যেকোনো)। ৩য় ডিভাইসে লগইন বা অনুরোধ — কোনোটাই করা যাবে না।' : 'বন্ধ — কোনো সীমা নেই, যত খুশি ডিভাইসে লগইন করা যাবে।']);
    }

    /** POST /Admin/SaveDeviceAuto (on) — নতুন ডিভাইসের অনুরোধ অটো Approve চালু / বন্ধ */
    public function SaveDeviceAuto_POST(): void
    {
        $this->requireAdminJson();
        $on = input_bool('on');
        $this->db->SaveSiteContent(['dev_auto' => $on ? '1' : '0']);
        json_response(['success' => true, 'message' => $on ? 'চালু — নতুন ডিভাইসের অনুরোধ দিলেই নিজে থেকে Approve হবে, আগের ডিভাইস লগআউট হয়ে যাবে।' : 'বন্ধ — আগের মতো অ্যাডমিন Accept করলে তবেই নতুন ডিভাইস চালু হবে।']);
    }

    /** Subscriptions রিপোর্টের ফিল্টার (aud, st, from, to) পড়া */
    private function subFilters(): array
    {
        $aud = (string)input_str('aud', 'all'); if (!in_array($aud, ['all', 'Teacher', 'Student'], true)) $aud = 'all';
        $st = (string)input_str('st', 'all'); if (!in_array($st, ['all', 'Approved', 'Pending', 'Rejected', 'never'], true)) $st = 'all';
        $d = function (string $k): ?string { $v = trim((string)input_str($k, '')); $x = DateTime::createFromFormat('!Y-m-d', $v); return $x && $x->format('Y-m-d') === $v ? $v : null; };
        $from = $d('from'); $to = $d('to');
        if ($from && $to && $from > $to) [$from, $to] = [$to, $from];
        return [$aud, $st, $from, $to];
    }

    /**
     * GET /Admin/Subscriptions?aud=all|Teacher|Student&st=all|Approved|Pending|Rejected|never&from=Y-m-d&to=Y-m-d
     * কে কোন প্যাকেজ কিনেছে / অপেক্ষমাণ / বাতিল / এখনো কেনেনি — তারিখ অনুযায়ী, মেয়াদ সহ
     */
    public function Subscriptions(): void
    {
        $this->requireAdminPage();
        [$aud, $st, $from, $to] = $this->subFilters();
        $all = $this->db->GetSubscriptionOverview();
        $stats = [];
        foreach (['Teacher', 'Student'] as $a) {
            $l = array_filter($all, fn($o) => $o->Audience === $a);
            $stats[$a] = ['users' => count($l), 'active' => count(array_filter($l, fn($o) => in_array($o->State, ['active', 'expiring', 'credit'], true))),
                'expiring' => count(array_filter($l, fn($o) => $o->State === 'expiring')), 'revenue' => array_sum(array_map(fn($o) => $o->Total, $l))];
        }
        // এই তারিখের মধ্যে সব পেমেন্ট — সারাংশ আর দিনভিত্তিক হিসাব (স্ট্যাটাস ফিল্টার ছাড়া)
        $range = $this->db->GetPurchaseReport($aud, 'all', $from, $to);
        $sum = ['Approved' => [0, 0], 'Pending' => [0, 0], 'Rejected' => [0, 0]];
        $daily = [];
        foreach ($range as $r) {
            if (!isset($sum[$r->Status])) continue;
            $sum[$r->Status][0]++; $sum[$r->Status][1] += $r->Amount;
            $day = substr($r->Date, 0, 10);
            $daily[$day] ??= ['Approved' => [0, 0], 'Pending' => [0, 0], 'Rejected' => [0, 0]];
            $daily[$day][$r->Status][0]++; $daily[$day][$r->Status][1] += $r->Amount;
        }
        krsort($daily);
        $list = $st === 'never' ? $this->db->GetNeverBoughtUsers($aud, $from, $to) : ($st === 'all' ? $range : array_values(array_filter($range, fn($r) => $r->Status === $st)));
        $this->view(null, $list, ['Stats' => $stats, 'Aud' => $aud, 'St' => $st, 'From' => $from, 'To' => $to, 'Sum' => $sum, 'Daily' => $daily,
            'NeverCount' => count($this->db->GetNeverBoughtUsers($aud, $from, $to)), 'AlertDays' => $this->db->SubAlertDays()]);
    }

    /** GET /Admin/SubscriptionsCsv?(একই ফিল্টার) — Excel এ খোলা যায় এমন CSV (UTF-8, বাংলা ঠিক থাকে) */
    public function SubscriptionsCsv(): void
    {
        $this->requireAdminPage();
        [$aud, $st, $from, $to] = $this->subFilters();
        $audBn = ['Teacher' => 'Teacher', 'Student' => 'Student'];
        $stBn = ['Approved' => 'Approved (কিনেছে)', 'Pending' => 'Pending (অপেক্ষমাণ)', 'Rejected' => 'Rejected (বাতিল)'];
        $name = 'subscriptions_' . ($st === 'never' ? 'not-bought' : strtolower($st)) . '_' . ($aud === 'all' ? 'all' : strtolower($aud)) . '_' . ($from ?: 'start') . '_to_' . ($to ?: date('Y-m-d')) . '.csv';
        $safe = fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;   // Excel formula injection থেকে রক্ষা
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // BOM — Excel এ বাংলা ঠিকমতো দেখায়
        if ($st === 'never') {
            fputcsv($out, ['#', 'Name', 'Username', 'Type', 'Phone', 'Email', 'Account Created', 'Last Login', 'Pending Payments', 'Rejected Payments']);
            foreach ($this->db->GetNeverBoughtUsers($aud, $from, $to) as $i => $u) {
                fputcsv($out, array_map($safe, [$i + 1, $u->Name, $u->UserName, $audBn[$u->Audience], $u->Phone, $u->Email, fmt_date($u->Joined, 'Y-m-d H:i'), $u->LastLogin ? fmt_date($u->LastLogin, 'Y-m-d H:i') : 'Never', $u->Pending, $u->Rejected]));
            }
        } else {
            fputcsv($out, ['#', 'Payment Date', 'Name', 'Username', 'Type', 'Phone', 'Package', 'Amount (BDT)', 'Duration (Months)', 'Duration (Days)', 'Status', 'Method', 'Transaction ID', 'Starts', 'Ends', 'Days Left', 'User Total Bought (BDT)']);
            $rows = $this->db->GetPurchaseReport($aud, $st === 'all' ? 'all' : $st, $from, $to);
            $tot = 0;
            foreach ($rows as $i => $r) {
                if ($r->Status === 'Approved') $tot += $r->Amount;
                fputcsv($out, array_map($safe, [$i + 1, fmt_date($r->Date, 'Y-m-d H:i'), $r->Name, $r->UserName, $audBn[$r->Audience] ?? $r->Audience, $r->Phone, $r->Package, $r->Amount, $r->Months, $r->Days,
                    $stBn[$r->Status] ?? $r->Status, $r->Method, $r->Txn, $r->StartsAt ? fmt_date($r->StartsAt, 'Y-m-d') : '', $r->EndsAt ? fmt_date($r->EndsAt, 'Y-m-d') : '',
                    $r->DaysLeft === null ? '' : max(0, $r->DaysLeft), $r->UserTotal]));
            }
            fputcsv($out, []);
            fputcsv($out, ['', 'Total rows', count($rows), '', '', '', 'Approved total (BDT)', $tot]);
        }
        fclose($out);
        exit;
    }

    /** POST /Admin/SaveSubAlertDays (days) — মেয়াদ শেষের কত দিন আগে থেকে সতর্ক করা হবে */
    public function SaveSubAlertDays_POST(): void
    {
        $this->requireAdminJson();
        $d = input_int('days', 0);
        if ($d < 1 || $d > 30) json_response(['success' => false, 'message' => '১ থেকে ৩০ দিনের মধ্যে দিন।']);
        $this->db->SaveSiteContent(['sub_alert_days' => (string)$d]);
        json_response(['success' => true, 'message' => "সেভ হয়েছে — এখন থেকে মেয়াদ শেষের {$d} দিন আগে থেকে টিচার আর শিক্ষার্থীকে সতর্ক করা হবে।"]);
    }

    /** POST /Admin/SaveAgentNumbers (num[{methodId}], on[{methodId}]) — bKash / Nagad / Rocket / Upay এর এজেন্ট নম্বর */
    public function SaveAgentNumbers_POST(): void
    {
        $this->requireAdminJson();
        $nums = (array)($_POST['num'] ?? []); $ons = (array)($_POST['on'] ?? []);
        $bn = ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'];
        $save = [];
        foreach ($this->db->GetPaymentMethods() as $m) {
            if ($m->Kind !== 'agent' || !array_key_exists((string)$m->Id, $nums)) continue;
            $n = preg_replace('/\D/', '', strtr((string)$nums[(string)$m->Id], $bn));
            if (str_starts_with($n, '880')) $n = substr($n, 2);
            if (!preg_match('/^01[3-9]\d{8}$/', $n)) json_response(['success' => false, 'message' => "{$m->Name} এর এজেন্ট নম্বর সঠিক নয় — ১১ ডিজিটের নম্বর দিন (যেমন 01791619101)।", 'methodId' => $m->Id]);
            $save[$m->Id] = [$n, !empty($ons[(string)$m->Id])];
        }
        if (!$save) json_response(['success' => false, 'message' => 'কোনো এজেন্ট মেথড পাওয়া যায়নি।']);
        foreach ($save as $mid => [$n, $on]) $this->db->SetAgentNumber((int)$mid, $n, $on);
        json_response(['success' => true, 'message' => 'এজেন্ট নম্বর সেভ হয়েছে — পেমেন্ট পেজে এখনই নতুন নম্বর দেখাবে।']);
    }

    public function SavePaymentAccount_POST(): void
    {
        $this->requireAdminJson();
        $id = (int)input_int('id', 0);
        $old = $id ? $this->db->GetPaymentAccount($id) : null;
        if ($id && !$old) json_response(['success' => false, 'message' => 'অ্যাকাউন্ট পাওয়া যায়নি।']);
        $mid = $old ? $old->MethodId : (int)input_int('methodId', 0);
        if (!$this->db->GetPaymentMethod($mid)) json_response(['success' => false, 'message' => 'মেথড পাওয়া যায়নি।']);
        $c = fn($k, $max) => mb_substr(trim(strip_tags((string)input_str($k, ''))), 0, $max);
        $d = [
            'MethodId' => $mid, 'Title' => $c('title', 80), 'AccountName' => $c('accountName', 100), 'AccountNumber' => $c('accountNumber', 40), 'MobileNumber' => $c('mobileNumber', 20),
            'BankName' => $c('bankName', 100), 'Branch' => $c('branch', 100), 'RoutingNumber' => $c('routingNumber', 20), 'AccountType' => $c('accountType', 40),
            'IsActive' => input_bool('isActive', true) ? 1 : 0,
        ];
        if ($d['Title'] === '') json_response(['success' => false, 'message' => 'অ্যাকাউন্টের নাম/শিরোনাম দিন (যেমন: Pubali Bank — Mirpur Branch)।']);
        $up = $this->paymentImage('qr', 'qr');
        if ($up !== null) $d['QrImageUrl'] = $up;
        elseif (input_bool('removeQr')) $d['QrImageUrl'] = null;
        elseif (($qu = (string)input_str('qrUrl', '')) !== '' && $qu !== ($old->QrImageUrl ?? '')) $d['QrImageUrl'] = self::safeImageUrl($qu);
        elseif (!$id) $d['QrImageUrl'] = null;
        if ($d['AccountNumber'] === '' && empty($d['QrImageUrl']) && !($old && !array_key_exists('QrImageUrl', $d) && $old->QrImageUrl))
            json_response(['success' => false, 'message' => 'অ্যাকাউন্ট নম্বর অথবা QR ছবি — অন্তত একটা দিন।']);
        if ($old && array_key_exists('QrImageUrl', $d) && $old->QrImageUrl !== $d['QrImageUrl']) delete_upload($old->QrImageUrl);
        $this->db->SavePaymentAccount($id, $d);
        json_response(['success' => true, 'message' => 'সেভ হয়েছে।']);
    }

    public function DeletePaymentAccount_POST(): void
    {
        $this->requireAdminJson();
        delete_upload($this->db->DeletePaymentAccount((int)input_int('id', 0)));
        json_response(['success' => true]);
    }

    /** POST /Admin/SavePaymentRules — teacher, student (পেমেন্ট বাধ্যতামূলক কিনা) */
    public function SavePaymentRules_POST(): void
    {
        $this->requireAdminJson();
        $this->db->SaveSiteContent(['pay_enforce_teacher' => input_bool('teacher') ? '1' : '', 'pay_enforce_student' => input_bool('student') ? '1' : '']);
        json_response(['success' => true, 'rules' => $this->db->PaymentRules()]);
    }

    public function UploadLogo_POST(): void
    {
        $prefix = input_str('target', 'navbar') === 'footer' ? 'footer' : 'navbar';
        $this->uploadImage('logoImage', 'logos', $prefix . '_logo_', array_merge(self::IMAGE_EXTS, ['.svg']), 3 * 1024 * 1024,
            'Logo size must be less than 3MB.', 'Only JPG, PNG, GIF, WEBP, or SVG are allowed.', 'Logo uploaded!');
    }

    // ============================================================
    // ===== TUITION CIRCULAR MANAGEMENT =====
    // ============================================================
    public function TuitionPosts(): void
    {
        $this->requireAdminPage();
        try {
            $posts = $this->db->GetAllTuitionPostsWithApplications();
            // শিক্ষার্থীদের "টিচার দরকার" পোস্ট (টিউশন সার্কুলার) — দেখা আর মুছে ফেলা
            $tab = input_str('tab', '') === 'students' ? 'students' : 'official';
            $sq = mb_substr(trim((string)input_str('q', '')), 0, 80); $spage = max(1, (int)input_int('page', 1)); $sper = 20;
            $stu = []; $stuTotal = 0;
            try {
                $this->db->EnsureCircularExtras();
                $stuTotal = (int)$this->db->scalar('SELECT COUNT(*) FROM `TuitionCircularPosts`');
                if ($tab === 'students') {
                    $w = ''; $prm = [];
                    if ($sq !== '') { $w = ' WHERE (p.`Title` LIKE :q1 OR p.`Content` LIKE :q2 OR p.`PreferredArea` LIKE :q3 OR u.`FullName` LIKE :q4 OR u.`UserName` LIKE :q5)'; foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) $prm[$k] = '%' . $sq . '%'; }
                    $stuFound = (int)$this->db->scalar('SELECT COUNT(*) FROM `TuitionCircularPosts` p LEFT JOIN `Users` u ON u.`Id` = p.`UserId`' . $w, $prm);
                    $stu = $this->db->all('SELECT p.`Id`, p.`UserId`, p.`Title`, p.`Content`, p.`PreferredArea`, p.`ClassLevel`, p.`Subjects`, p.`Budget`, p.`CreatedAt`, u.`FullName`, u.`UserName`, u.`Role`
                        FROM `TuitionCircularPosts` p LEFT JOIN `Users` u ON u.`Id` = p.`UserId`' . $w . ' ORDER BY p.`Id` DESC LIMIT ' . $sper . ' OFFSET ' . (($spage - 1) * $sper), $prm);
                }
            } catch (Throwable $e) { error_log('[TuitionPosts students] ' . $e->getMessage()); }
            $this->view(null, $posts, [
                'Tab' => $tab, 'StudentPosts' => $stu, 'StudentTotal' => $stuTotal, 'SQ' => $sq, 'SPage' => $spage,
                'SPages' => max(1, (int)ceil(($stuFound ?? 0) / $sper)), 'SFound' => $stuFound ?? 0,
                'TotalPosts' => count($posts),
                'OpenPosts' => count(array_filter($posts, fn($p) => $p->Status === 'Open')),
                'TotalApplications' => $this->db->CountTuitionApplications(),
                'PendingApplications' => $this->db->CountTuitionApplications('Pending'),
            ]);
        } catch (Throwable $e) {
            tempdata_set('Error', 'Unable to load tuition posts. Details: ' . $e->getMessage());
            $this->view(null, [], ['TotalPosts' => 0, 'OpenPosts' => 0, 'TotalApplications' => 0, 'PendingApplications' => 0]);
        }
    }

    private function emptyTuitionPost(): Obj
    {
        return obj(['Id' => 0, 'Title' => '', 'StudentGender' => null, 'StudentClass' => null, 'Subjects' => null,
            'DaysPerWeek' => null, 'PreferredTime' => null, 'Salary' => null, 'Area' => null, 'MediaFee' => null,
            'TuitionCode' => null, 'SpecialNote' => null, 'TutorGenderPreference' => null, 'Status' => 'Open',
            'ShowOnHome' => false, 'PostedDate' => now(), 'UpdatedAt' => null, 'Applications' => []]);
    }

    private function tuitionPostFromForm(): Obj
    {
        $m = $this->emptyTuitionPost();
        $m->Id = input_int('Id', 0);
        foreach (['Title', 'StudentGender', 'StudentClass', 'Subjects', 'DaysPerWeek', 'PreferredTime', 'Salary', 'Area',
                     'MediaFee', 'TuitionCode', 'SpecialNote', 'TutorGenderPreference', 'Status'] as $f) {
            $v = input_str($f);
            $m->$f = ($v === null || trim($v) === '') ? null : trim($v);
        }
        $m->Title = $m->Title ?? '';
        if (has_input('ShowOnHome')) $m->ShowOnHome = input_bool('ShowOnHome');
        return $m;
    }

    /** ফর্ম ভ্যালিডেশন (TuitionPost এর DataAnnotations) */
    private function validateTuitionPost(Obj $m): array
    {
        $errors = [];
        if (trim($m->Title) === '') $errors['Title'] = 'Title is required';
        if (is_blank($m->SpecialNote)) $errors['SpecialNote'] = 'পোস্টের বিস্তারিত লিখুন';
        elseif (mb_strlen($m->SpecialNote) > 4000) $errors['SpecialNote'] = 'বিস্তারিত সর্বোচ্চ ৪০০০ অক্ষর';
        $limits = ['Title' => 300, 'StudentGender' => 100, 'StudentClass' => 200, 'Subjects' => 300, 'DaysPerWeek' => 50,
            'PreferredTime' => 200, 'Salary' => 100, 'Area' => 300, 'MediaFee' => 200, 'TuitionCode' => 50,
            'TutorGenderPreference' => 50, 'Status' => 20];
        foreach ($limits as $f => $max) {
            if ($m->$f !== null && mb_strlen($m->$f) > $max) $errors[$f] = "The field $f must be a string with a maximum length of $max.";
        }
        return $errors;
    }

    public function AddTuitionPost(): void
    {
        $this->requireAdminPage();
        $this->view(null, $this->emptyTuitionPost());
    }

    public function AddTuitionPost_POST(): void
    {
        $this->requireAdminPage();
        $m = $this->tuitionPostFromForm();
        if ($errors = $this->validateTuitionPost($m)) {
            $GLOBALS['__ModelErrors'] = $errors;
            $this->view('AddTuitionPost', $m);
        }
        try {
            $m->PostedDate = now();
            $m->Status = is_blank($m->Status) ? 'Open' : $m->Status;
            if (is_blank($m->TuitionCode)) $m->TuitionCode = $this->makeTuitionCode($m->Area);
            $this->db->CreateTuitionPost($m);
            tempdata_set('Success', 'Tuition post added successfully!');
            $this->redirectToAction('TuitionPosts');
        } catch (Throwable $e) {
            $this->view('AddTuitionPost', $m, ['Error' => 'Failed to add tuition post: ' . $e->getMessage()]);
        }
    }

    public function EditTuitionPost(): void
    {
        $this->requireAdminPage();
        $p = $this->db->GetTuitionPostById(input_int('id', 0), true);
        if (!$p) {
            tempdata_set('Error', 'Tuition post not found.');
            $this->redirectToAction('TuitionPosts');
        }
        // পুরোনো লম্বা ফর্মের তথ্য লেখার বক্সে বসিয়ে দেওয়া — সেভ করলে সব এক লেখায় থাকবে, কিছু হারাবে না
        $extra = [];
        foreach (['TutorGenderPreference' => '👨‍🏫 টিচার', 'StudentGender' => '🧑‍🎓 শিক্ষার্থী', 'StudentClass' => '🎓 ক্লাস', 'Subjects' => '📚 বিষয়',
                     'Area' => '📍 এলাকা', 'DaysPerWeek' => '📅 সপ্তাহে', 'PreferredTime' => '⏰ সময়', 'Salary' => '💰 বেতন', 'MediaFee' => '🧾 মিডিয়া ফি'] as $f => $lb) {
            if (!is_blank($p->$f)) $extra[] = $lb . ': ' . ($f === 'Salary' && preg_match('/^[\d,\s]+$/', (string)$p->$f) ? '৳' . trim((string)$p->$f) : trim((string)$p->$f));
        }
        if ($extra) $p->SpecialNote = trim(implode("\n", $extra) . (is_blank($p->SpecialNote) ? '' : "\n\n" . trim((string)$p->SpecialNote)));
        $this->view(null, $p);
    }

    public function EditTuitionPost_POST(): void
    {
        $this->requireAdminPage();
        $m = $this->tuitionPostFromForm();
        if ($errors = $this->validateTuitionPost($m)) {
            $GLOBALS['__ModelErrors'] = $errors;
            $this->view('EditTuitionPost', $m);
        }
        try {
            $existing = $this->db->GetTuitionPostById($m->Id);
            if (!$existing) {
                tempdata_set('Error', 'Tuition post not found.');
                $this->redirectToAction('TuitionPosts');
            }
            if (is_blank($m->Status)) $m->Status = $existing->Status;
            $this->db->UpdateTuitionPost($m);
            tempdata_set('Success', 'Tuition post updated successfully!');
            $this->redirectToAction('TuitionPosts');
        } catch (Throwable $e) {
            $this->view('EditTuitionPost', $m, ['Error' => 'Failed to update tuition post: ' . $e->getMessage()]);
        }
    }

    public function ToggleTuitionStatus_POST(): void
    {
        $this->requireAdminJson();
        try {
            $p = $this->db->GetTuitionPostById(input_int('id', 0));
            if (!$p) json_response(['success' => false, 'message' => 'Post not found']);
            $new = $p->Status === 'Open' ? 'Closed' : 'Open';
            $this->db->SetTuitionPostStatus($p->Id, $new);
            json_response(['success' => true, 'message' => "Tuition marked as $new", 'newStatus' => $new]);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function ToggleShowOnHome_POST(): void
    {
        $this->requireAdminJson();
        try {
            $p = $this->db->GetTuitionPostById(input_int('id', 0));
            if (!$p) json_response(['success' => false, 'message' => 'Post not found']);
            $show = !$p->ShowOnHome;
            $this->db->ToggleShowOnHome($p->Id, $show);
            json_response(['success' => true, 'message' => $show ? 'Added to Home Page' : 'Removed from Home Page', 'isShowing' => $show]);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function DeleteTuitionPost_POST(): void
    {
        $this->requireAdminJson();
        try {
            if (!$this->db->GetTuitionPostById(input_int('id', 0))) json_response(['success' => false, 'message' => 'Post not found']);
            $this->db->DeleteTuitionPost(input_int('id', 0));
            json_response(['success' => true, 'message' => 'Tuition post deleted successfully.']);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    // ============================================================
    // ===== TUITION APPLICATIONS MANAGEMENT =====
    // ============================================================
    public function TuitionApplications(): void
    {
        $this->requireAdminPage();
        $status = input_str('status', 'all') ?: 'all';
        try {
            $apps = $this->db->GetTuitionApplications($status);
            $postId = input_int('postId', null);
            if ($postId !== null) $apps = array_values(array_filter($apps, fn($a) => $a->TuitionPostId === $postId));
            $this->view(null, $apps, [
                'CurrentStatus' => $status,
                'TotalCount' => $this->db->CountTuitionApplications(),
                'PendingCount' => $this->db->CountTuitionApplications('Pending'),
                'ShortlistedCount' => $this->db->CountTuitionApplications('Shortlisted'),
                'SelectedCount' => $this->db->CountTuitionApplications('Selected'),
            ]);
        } catch (Throwable $e) {
            tempdata_set('Error', 'Unable to load applications. Details: ' . $e->getMessage());
            $this->view(null, [], ['CurrentStatus' => $status, 'TotalCount' => 0, 'PendingCount' => 0, 'ShortlistedCount' => 0, 'SelectedCount' => 0]);
        }
    }

    public function UpdateApplicationStatus_POST(): void
    {
        $this->requireAdminJson();
        try {
            $status = input_str('status');
            if (!in_array($status, ['Pending', 'Shortlisted', 'Selected', 'Rejected'], true)) json_response(['success' => false, 'message' => 'Invalid status.']);
            $id = input_int('id', 0);
            if (!$this->db->GetTuitionApplicationById($id)) json_response(['success' => false, 'message' => 'Application not found.']);
            $this->db->UpdateApplicationStatus($id, $status, input_str('adminNote'));
            json_response(['success' => true, 'message' => 'Application status updated successfully.']);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function DeleteTuitionApplication_POST(): void
    {
        $this->requireAdminJson();
        try {
            if (!$this->db->DeleteTuitionApplication(input_int('id', 0))) json_response(['success' => false, 'message' => 'Application not found.']);
            json_response(['success' => true, 'message' => 'Application deleted.']);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}
