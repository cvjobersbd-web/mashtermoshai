<?php
require_once __DIR__ . '/KycController.php';
class TeacherController extends Controller
{
    private const REQUEST_FIELDS = ['FullName', 'Email', 'MobileNumber', 'Education', 'Institution', 'SubjectExpertise',
        'Experience', 'TeachingStyle', 'AvailableDays', 'PreferredTime', 'HourlyRate', 'CvLink', 'WhyTeach'];

    /** GET /Teacher/RequestForm */
    public function RequestForm(): void
    {
        if (session_get('UserName') === null || (current_user_id() ?? 0) === 0) {
            redirect('/Account/Login?returnUrl=' . rawurlencode('/Teacher/RequestForm'));
        }
        $userId = current_user_id() ?? 0;

        $status = $this->db->GetUserTeacherRequestStatus($userId);
        if (account_track($userId) === 'student') { tempdata_set('Info', ONE_ROLE_MSG_STUDENT); redirect('/Profile/Show?tab=profile#ab-tutor'); }
        if ($status === 'Expired') {
            tempdata_set('Info', 'আপনার টিচার প্যাকেজের মেয়াদ শেষ হয়েছে — প্যাকেজ রিনিউ করলেই আবার টিচার হয়ে যাবেন (আগের সব তথ্য রাখা আছে)।');
            redirect('/Package?for=teacher&apply=1');
        }
        // যাচাই বাকি থাকা আবেদন এডিট (?edit=1) — জমা দেওয়া সব তথ্য আর ছবি নিয়ে একই ফর্ম খোলে, শুধু ভুলটা ঠিক করলেই হয়
        $editing = input_bool('edit') && in_array($status, ['Pending', 'AwaitingPayment'], true);
        if ($editing) {
            $model = $this->modelFromLatest($userId);
            $details = $this->db->FillTeacherDetailsFromProfile($userId, $this->db->GetTeacherDetails($userId));
            $draft = $this->applyDraft($userId, $model, $details);
            $this->view(null, $model, ['Details' => $details, 'Edit' => true] + $draft);
            return;
        }
        // আবেদন যাচাই বাকি — Approve এর আগে ভুল ID কার্ড / NID এর ছবি বদলানোর পেজে নিয়ে যাওয়া
        if (in_array($status, ['Pending', 'AwaitingPayment'], true) && $this->db->KycStatus($userId, 'teacher') === 'Pending') redirect('/Kyc/Teacher');
        if ($status === 'AwaitingPayment') {
            tempdata_set('Info', 'আপনার ফর্ম জমা আছে — অ্যাডমিন যাচাই করছেন। টিচার প্যাকেজ কিনলে Tutor List এ আপনার ছবি, সম্পূর্ণ তথ্য আর যোগাযোগ চালু থাকবে।');
            redirect('/Package?for=teacher&apply=1');
        }
        if ($status === 'Pending') {
            tempdata_set('Info', 'You have already submitted a teacher request. Please wait for admin approval.');
            $this->redirectToAction('Index', 'Profile');
        } elseif ($status === 'Approved') {
            tempdata_set('Info', 'You are already a teacher!');
            $this->redirectToAction('TeacherDashboard');
        }

        // আগের আবেদন বাতিল (Rejected) হলে আগে দেওয়া সব তথ্য বসানো থাকে — আবার শুরু থেকে লিখতে হয় না
        $model = $this->modelFromLatest($userId, $status === 'Rejected');
        $details = $this->db->FillTeacherDetailsFromProfile($userId, $this->db->GetTeacherDetails($userId));
        $draft = $this->applyDraft($userId, $model, $details);
        $this->view(null, $model, ['Details' => $details] + $draft);
    }

    /** ডিটেইলস ফর্ম (td[...]) পরিষ্কার করে + বাধ্যতামূলক ঘরগুলো যাচাই — ভুল থাকলে বার্তার তালিকা */
    private function readDetails(array &$errors): array
    {
        $raw = $_POST['td'] ?? [];
        $d = Db::cleanTeacherDetails(is_array($raw) ? $raw : []);
        $d['whyHire'] = '';   // "কেন আপনাকে নেবে" এখন Preface এর সাথে একই ঘরে
        $need = ['university' => 'University / College', 'livingCity' => 'Living City', 'subjects' => 'Subjects',
            'classes' => 'Classes', 'methods' => 'Tutoring Method', 'days' => 'Availability Days', 'experienceYears' => 'Tutoring Experience',
            'expectedSalary' => 'Expected Salary', 'gender' => 'Gender'];
        foreach ($need as $k => $label) if ($d[$k] === '' || $d[$k] === []) $errors[] = "$label দিন।";
        if ($d['expectedSalary'] !== '' && !preg_match('/^\d[\d,]*$/', $d['expectedSalary'])) $errors[] = 'Expected Salary শুধু সংখ্যায় দিন (যেমন 5000)।';
        self::checkEducation($d, $errors);
        return $d;
    }

    /**
     * Educational Information বাধ্যতামূলক — শেষ না হলে Running:
     *  SSC সবসময় (পড়ছে হলে Running) · SSC পাস হলে HSC (পাস / Running) · Graduation ঐচ্ছিক (দিলে পাস / Running / কত বর্ষ) · Masters ঐচ্ছিক
     */
    public static function checkEducation(array &$d, array &$errors): void
    {
        // রেজাল্ট সহজ করে পড়া: "GPA 5", "5.00", "৫", "GPA-4.5", "4,50" → সংখ্যাটুকু রাখা
        foreach ($d as $key => $val) {
            if (!is_string($val) || !str_ends_with((string)$key, 'Result') || trim($val) === '') continue;
            $v = strtr($val, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9', ',' => '.']);
            if (preg_match('/\d+(?:\.\d+)?/', $v, $m)) {
                $n = (float)$m[0];
                $d[$key] = rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
            }
        }
        $run = fn($y) => strcasecmp(trim((string)$y), 'Running') === 0;
        $isYear = fn($y) => (bool)preg_match('/^(19|20)\d{2}$/', trim((string)$y));
        $gpaOk = fn($g, $max) => preg_match('/^\d(\.\d{1,2})?$/', trim((string)$g)) && (float)$g <= $max;
        $need = function (string $k, string $lbl, float $max, bool $yearIsStudy = false) use (&$d, &$errors, $run, $isYear, $gpaOk): string {
            $y = trim((string)($d[$k . 'Year'] ?? ''));
            if ($y === '') { $errors[] = "$lbl: পাসের সাল দিন — এখন পড়লে Running বাছাই করুন।"; return 'bad'; }
            if (trim((string)($d[$k . 'Institute'] ?? '')) === '') $errors[] = "$lbl: প্রতিষ্ঠানের (Institute) নাম দিন।";
            if ($run($y) || ($yearIsStudy && !$isYear($y))) { $d[$k . 'Result'] = ''; return 'running'; }
            if (!$isYear($y)) { $errors[] = "$lbl: সাল ঠিক নেই।"; return 'bad'; }
            if (!$gpaOk($d[$k . 'Result'] ?? '', $max)) $errors[] = "$lbl: রেজাল্ট (" . ($max > 4.5 ? 'GPA ০–৫' : 'CGPA ০–৪') . ') দিন।';
            return 'passed';
        };
        $clear = function (array $ks) use (&$d) { foreach ($ks as $k) foreach (['Year', 'Result'] as $c) if (array_key_exists($k . $c, $d)) $d[$k . $c] = ''; };
        $ssc = $need('ssc', 'SSC', 5);
        if ($ssc === 'running') { $clear(['hsc', 'grad', 'post']); return; }
        if ($ssc === 'bad') return;
        $dip = (bool)preg_match('/diploma|ডিপ্লোমা/i', (string)($d['hscTitle'] ?? ''));   // SSC এর পর ডিপ্লোমা — CGPA ৪ এর মধ্যে
        $hsc = $need('hsc', $dip ? 'Diploma' : 'HSC', $dip ? 4 : 5);
        if ($hsc === 'running') { $clear(['grad', 'post']); return; }
        if ($hsc === 'bad') return;
        if (trim((string)($d['gradYear'] ?? '')) === '') { $clear(['post']); return; }   // Graduation ঐচ্ছিক (পড়লে Running / কত বর্ষ)
        $grad = $need('grad', 'Graduation / Diploma', 5, true);
        if ($grad !== 'passed') { $clear(['post']); return; }
        if (trim((string)($d['postYear'] ?? '')) !== '') $need('post', 'Postgraduate / Masters', 5, true);
    }

    /**
     * অর্ধেক পূরণ করে চলে গেলে — আগের খসড়া (লেখা + ছবি) ফর্মে বসানো। ['Draft' => সময়, 'DraftKyc' => [...]] অথবা []
     */
    private function applyDraft(int $userId, Obj $model, array &$details): array
    {
        $dr = KycController::restoreDraftSession($this->db, $userId, 'teacher');
        if (!$dr || ($dr['data'] === '' && !$dr['files'])) return [];
        $a = [];
        parse_str($dr['data'], $a);
        if (!empty($a['td']) && is_array($a['td'])) $details = Db::cleanTeacherDetails($a['td']);
        foreach (['Education', 'CvLink', 'TeachingStyle'] as $f) if (isset($a[$f]) && is_string($a[$f])) $model->$f = mb_substr(trim($a[$f]), 0, 500);
        $kyc = [];
        foreach (['kycMobile' => 'mobile', 'kycWhatsapp' => 'whatsapp', 'kycUniversity' => 'university', 'kycNid' => 'nid', 'kycIdType' => 'idType'] as $in => $k)
            if (isset($a[$in]) && is_string($a[$in])) $kyc[$k] = mb_substr(trim($a[$in]), 0, 150);
        return ['Draft' => $dr['at'], 'DraftKyc' => $kyc];
    }

    /** ফর্মের মডেল — $fromLatest হলে সর্বশেষ আবেদনের তথ্য বসানো, নইলে প্রোফাইলের মিল থাকা তথ্য */
    private function modelFromLatest(int $userId, bool $fromLatest = true): Obj
    {
        $user = $this->db->GetUserById($userId);
        $model = obj(array_fill_keys(self::REQUEST_FIELDS, ''));
        $model->Id = 0;
        $model->UserId = $userId;
        $model->FullName = $user->FullName ?? '';
        $model->Email = $user->Email ?? '';
        $model->MobileNumber = $user->MobileNumber ?? '';
        $model->Status = 'Pending';
        // প্রোফাইলের About এ আগে দেওয়া মিল থাকা তথ্য ফর্মে অটো বসে যায় (চাইলে বদলানো যায়)
        $model->Education = (string)($user->ExamDegreeTitle ?? '');
        $model->CvLink = (string)($user->CvLink ?? '');
        $tr = $fromLatest ? $this->db->GetLatestTeacherRequest($userId) : null;
        if ($tr) foreach (['Education', 'CvLink', 'TeachingStyle'] as $f) if (!is_blank($tr->$f ?? null)) $model->$f = (string)$tr->$f;
        return $model;
    }

    /** POST /Teacher/RequestForm */
    public function RequestForm_POST(): void
    {
        if (session_get('UserName') === null) $this->redirectToAction('Login', 'Account');
        $userId = current_user_id() ?? 0;
        $user = $this->db->GetUserById($userId);

        $model = obj();
        foreach (self::REQUEST_FIELDS as $f) $model->$f = trim((string)input_str($f, ''));
        $model->UserId = $userId;   // নিরাপত্তার জন্য সেশন থেকে নেওয়া
        $model->FullName = (string)($user->FullName ?? $model->FullName);
        $model->Email = (string)($user->Email ?? $model->Email);
        $model->MobileNumber = (string)($user->MobileNumber ?? $model->MobileNumber);
        $model->Id = 0;
        $model->Status = 'Pending';

        $errors = [];
        // আপলোড করা ID কার্ডের ছবি আগে রেখে দেওয়া — অন্য ঘরে ভুল থাকলে আবার আপলোড করতে হয় না
        if ($userId > 0) KycController::stashDrafts($userId, $errors);
        $d = $this->readDetails($errors);
        // পুরোনো ঘরগুলো ডিটেইলস থেকে (অ্যাডমিনের Teacher Requests পেজ আর Find Tutor এ আগের মতোই দেখায়)
        $model->Institution = $d['university'];
        $model->SubjectExpertise = implode(', ', $d['subjects']);
        $model->Experience = $d['experienceYears'];
        $model->HourlyRate = $d['expectedSalary'];
        $model->AvailableDays = implode(', ', $d['days']);
        $model->PreferredTime = $d['timeFrom'] !== '' && $d['timeTo'] !== '' ? date('h:i A', strtotime($d['timeFrom'])) . ' - ' . date('h:i A', strtotime($d['timeTo'])) : '';
        $model->WhyTeach = mb_substr($d['preface'], 0, 1500);
        if ($model->Education === '') $errors[] = 'Highest Education দিন।';
        if ($model->CvLink !== '' && !preg_match('#^https?://#i', $model->CvLink)) $errors[] = 'CV Link https:// দিয়ে শুরু হতে হবে।';
        $curStatus = $this->db->GetUserTeacherRequestStatus($userId);
        $editing = input_bool('edit') && in_array($curStatus, ['Pending', 'AwaitingPayment'], true);
        if (!$editing && in_array($curStatus, ['Pending', 'AwaitingPayment', 'Approved'], true)) $errors[] = 'আপনার আগের আবেদন এখনো চালু আছে।';
        if (account_track($userId) === 'student') $errors[] = ONE_ROLE_MSG_STUDENT;

        $viewBag = ['Details' => $d, 'Edit' => $editing];
        // Teacher Verification — মোবাইল, WhatsApp, NID এর ছবি (সামনে + পেছনে)
        $kyc = null;
        if (!$errors) {
            try {
                $oldKyc = $this->db->GetKyc($userId, 'teacher');
                if (!($editing && $oldKyc && $oldKyc->Status === 'Approved')) $kyc = KycController::readTeacherKyc($this->db, $userId, $oldKyc && $oldKyc->Status !== 'Approved' ? $oldKyc : null, function ($m) { throw new InvalidArgumentException($m); }, true);
                if ($kyc) $model->MobileNumber = $kyc[0]['mobile'];
            } catch (InvalidArgumentException $e) { $errors[] = $e->getMessage(); }
        }
        // যাচাই বাকি থাকা আবেদন এডিট — নতুন আবেদন না, একই আবেদন আর একই Teacher Verification আপডেট
        if (!$errors && $editing) {
            $tr = $this->db->GetLatestTeacherRequest($userId);
            $oldKyc = $this->db->GetKyc($userId, 'teacher');
            if ($tr && $this->db->UpdatePendingTeacherRequest((int)$tr->Id, $model)) {
                $this->db->SaveTeacherDetails($userId, $d);
                if ($kyc) {
                    try {
                        $files = [$kyc[1], $kyc[2], $kyc[0]['nidFront'] ?? '', $kyc[0]['nidBack'] ?? ''];
                        if ($oldKyc && $oldKyc->Status === 'Pending' && $this->db->UpdatePendingKyc($oldKyc->Id, $kyc[0], $kyc[1], $kyc[2])) {
                            foreach ([$oldKyc->FileFront, $oldKyc->FileBack, $oldKyc->D['nidFront'] ?? '', $oldKyc->D['nidBack'] ?? ''] as $n) if ($n && !in_array($n, $files, true)) kyc_delete_file($n);
                        } elseif (!$oldKyc || $oldKyc->Status !== 'Approved') {
                            $this->db->SaveKyc($userId, 'teacher', $kyc[0], $kyc[1], $kyc[2], (int)$tr->Id);
                        }
                        KycController::forgetDrafts($userId, $files);
                    } catch (Throwable $e) { error_log('[teacher kyc edit] ' . $e->getMessage()); }
                }
                try {
                    if ($model->Education !== '') $this->db->exec('UPDATE `Users` SET `ExamDegreeTitle` = :v WHERE `Id` = :u', ['v' => mb_substr($model->Education, 0, 120), 'u' => $userId]);
                    if ($model->CvLink !== '') $this->db->exec('UPDATE `Users` SET `CvLink` = :v WHERE `Id` = :u', ['v' => mb_substr($model->CvLink, 0, 300), 'u' => $userId]);
                } catch (Throwable $e) { }
                $who = (string)($user->FullName ?? '') ?: (string)session_get('UserName');
                foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '✏️ টিচার আবেদন আপডেট', "$who যাচাই বাকি থাকা অবস্থায় Become a Tutor ফর্ম এডিট করেছেন।", 'info', '/Admin/Kyc?k=teacher', 'fa-pen-to-square'); } catch (Throwable $e) { } }
                KycController::clearFormDraft($this->db, $userId, 'teacher', $kyc ? array_filter([$kyc[1], $kyc[2], $kyc[0]['nidFront'] ?? '', $kyc[0]['nidBack'] ?? '']) : []);
                tempdata_set('Success', 'ফর্ম আপডেট হয়েছে! অ্যাডমিন নতুন তথ্য দেখে Approve করবেন।');
                redirect('/Profile/Show?tab=profile#ab-tutor');
            }
            $errors[] = 'আপনার আবেদন এইমাত্র অ্যাডমিন দেখে ফেলেছেন — পেজটা রিফ্রেশ করুন।';
        }
        if (!$errors) {
            $model->RequestDate = now();
            $err = null;
            if ($this->db->CreateTeacherRequest($model, $err)) {
                $this->db->SaveTeacherDetails($userId, $d);
                KycController::clearFormDraft($this->db, $userId, 'teacher', $kyc ? array_filter([$kyc[1], $kyc[2], $kyc[0]['nidFront'] ?? '', $kyc[0]['nidBack'] ?? '']) : []);
                if ($kyc) {
                    try {
                        $this->db->SaveKyc($userId, 'teacher', $kyc[0], $kyc[1], $kyc[2], (int)$model->Id ?: null);
                        KycController::forgetDrafts($userId, [$kyc[1], $kyc[2], $kyc[0]['nidFront'] ?? '', $kyc[0]['nidBack'] ?? '']);
                        if (is_blank($user->MobileNumber ?? '')) $this->db->exec('UPDATE `Users` SET `MobileNumber` = :m WHERE `Id` = :u', ['m' => $kyc[0]['mobile'], 'u' => $userId]);
                    } catch (Throwable $e) { error_log('[teacher kyc] ' . $e->getMessage()); }
                }
                // ফর্মের মিল থাকা তথ্য প্রোফাইলের About এ (Highest Education → Degree / Exam, CV Link)
                try {
                    if ($model->Education !== '') $this->db->exec('UPDATE `Users` SET `ExamDegreeTitle` = :v WHERE `Id` = :u', ['v' => mb_substr($model->Education, 0, 120), 'u' => $userId]);
                    if ($model->CvLink !== '') $this->db->exec('UPDATE `Users` SET `CvLink` = :v WHERE `Id` = :u', ['v' => mb_substr($model->CvLink, 0, 300), 'u' => $userId]);
                } catch (Throwable $e) { error_log('[teacher profile sync] ' . $e->getMessage()); }
                $who = (string)($user->FullName ?? '') ?: (string)session_get('UserName');
                foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '🎓 নতুন টিচার আবেদন', "$who Become a Tutor ফর্ম জমা দিয়েছেন (শিক্ষা প্রতিষ্ঠান: " . ($kyc[0]['university'] ?? '') . ') — Teacher Verification দেখে Approve করুন।', 'info', '/Admin/Kyc?k=teacher', 'fa-chalkboard-teacher'); } catch (Throwable $e) { } }
                // টিচার প্যাকেজ থাকলে: আগে প্যাকেজ কিনে পেমেন্ট, তারপর আবেদন অ্যাডমিনের কাছে যায়
                if ($this->db->TeacherApplyNeedsPayment()) {
                    $this->db->SetTeacherRequestState((int)$model->Id, 'AwaitingPayment');
                    tempdata_set('Success', 'ফর্ম জমা হয়েছে! অ্যাডমিন Verification Approve করলেই আপনি টিচার। এখন টিচার প্যাকেজ কিনে রাখলে Tutor List এ আপনার ছবি, সম্পূর্ণ তথ্য আর যোগাযোগ চালু থাকবে।');
                    redirect('/Package?for=teacher&apply=1');
                }
                tempdata_set('Success', 'Your teacher request has been submitted successfully! Please wait for admin approval.');
                $this->view(null, $model, $viewBag);
            }
            $viewBag['Error'] = is_blank($err) ? 'Failed to submit request. Please try again.' : "Failed to submit request. Database error: $err";
        } else {
            $viewBag['Error'] = 'অনুগ্রহ করে ঠিক করুন: ' . implode(' ', $errors);
        }
        $this->view(null, $model, $viewBag);
    }

    /** GET /Teacher/EditDetails — অনুমোদিত টিচার নিজের Tutor Details (ডিটেইলস পেজের তথ্য) বদলায় */
    public function EditDetails(): void
    {
        $me = current_user_id();
        if ($me === null) redirect('/Account/Login?returnUrl=' . rawurlencode('/Teacher/EditDetails'));
        if (current_role() !== 'Teacher') redirect('/Teacher/RequestForm');
        $this->view(null, null, ['Details' => $this->db->GetTeacherDetails((int)$me)]);
    }

    /** POST /Teacher/EditDetails */
    public function EditDetails_POST(): void
    {
        $me = current_user_id();
        if ($me === null || current_role() !== 'Teacher') redirect('/Account/Login');
        $errors = [];
        $d = $this->readDetails($errors);
        if ($errors) { $this->view('EditDetails', null, ['Details' => $d, 'Error' => 'অনুগ্রহ করে ঠিক করুন: ' . implode(' ', $errors)]); return; }
        $this->db->SaveTeacherDetails((int)$me, $d);
        tempdata_set('Success', 'Tutor Details সেভ হয়েছে।');
        redirect('/Tutors/Profile/' . (int)$me);
    }

    /** GET /Teacher/TeacherDashboard */
    public function TeacherDashboard(): void
    {
        if (session_get('UserName') === null) $this->redirectToAction('Login', 'Account');
        $userId = current_user_id() ?? 0;
        if ($userId === 0) $this->redirectToAction('Login', 'Account');

        $user = $this->db->GetUserById($userId);
        if (!$user || $user->Role !== 'Teacher') {
            tempdata_set('Error', 'You are not authorized to view this page.');
            $this->redirectToAction('Index', 'Profile');
        }

        $apps = $this->db->GetUserTuitionApplications($userId);
        $count = fn($s) => count(array_filter($apps, fn($a) => $a->Status === $s));

        $model = obj([
            'Id' => $user->Id,
            'FullName' => $user->FullName,
            'Email' => $user->Email,
            'MobileNumber' => $user->MobileNumber ?? '',
            'SubjectExpertise' => 'Not specified',
            'Experience' => 'Not specified',
            'ProfileImageLink' => $user->ProfileImageLink ?? '',
            'Rating' => 0,
            'TuitionApplications' => $apps,
            'TotalApplications' => count($apps),
            'PendingApplications' => $count('Pending'),
            'ShortlistedApplications' => $count('Shortlisted'),
            'SelectedApplications' => $count('Selected'),
            'RejectedApplications' => $count('Rejected'),
            'Stats' => $this->db->GetTeacherDashboardStats($userId),
            'PostStats' => $this->db->GetTeacherPostStats($userId),
            'TutorRequests' => $this->db->GetTeacherRequestsFor($userId, (string)$user->FullName),
            'CircularApplications' => $this->db->GetCircularApplicationsByTeacher($userId),
            'MyReview' => $this->db->GetReviewByUser($userId),
        ]);
        $this->view(null, $model);
    }

    /** POST /Teacher/UpdateDirectRequest — টিচার নিজের কাছে আসা রিকোয়েস্ট Accept / Reject করে (Accept = স্টুডেন্টের সাথে চ্যাট খোলে) */
    public function UpdateDirectRequest_POST(): void
    {
        $me = current_user_id();
        if ($me === null || current_role() !== 'Teacher') json_response(['success' => false, 'message' => 'শুধু টিচার এটা করতে পারবেন।']);
        $status = (string)input_str('status', '');
        if (!in_array($status, ['Accepted', 'Rejected', 'Pending'], true)) json_response(['success' => false, 'message' => 'Invalid status.']);
        if (!teacher_profile_open((int)$me)) json_response(['success' => false, 'needPackage' => '/Package?for=teacher', 'message' => 'টিউশন রিকোয়েস্ট দেখতে আর গ্রহণ করতে আগে টিচার প্যাকেজ কিনুন।']);
        $user = $this->db->GetUserById((int)$me);
        $r = $this->db->TeacherDecideRequest(input_int('id', 0), (int)$me, (string)($user->FullName ?? ''), $status);
        if (!$r) json_response(['success' => false, 'message' => 'রিকোয়েস্টটি পাওয়া যায়নি।']);
        $sid = (int)($r->StudentUserId ?? 0);
        $tname = (string)($user->FullName ?? 'Teacher');
        if ($sid > 0 && $status === 'Accepted') {
            $this->db->CreateNotification($sid, 'Request Accepted 🎉', "$tname আপনার রিকোয়েস্ট গ্রহণ করেছেন। এখন Messages থেকে সরাসরি চ্যাট করতে পারবেন।", 'success', '/Chat?c=r' . (int)$r->Id, 'fa-comments');
        } elseif ($sid > 0 && $status === 'Rejected') {
            $this->db->CreateNotification($sid, 'Request Not Accepted', "$tname এবার আপনার রিকোয়েস্টটি গ্রহণ করতে পারেননি। Find Tutor থেকে অন্য টিচার খুঁজে দেখুন।", 'warning', '/FindTutor', 'fa-times-circle');
        }
        json_response(['success' => true, 'status' => $status, 'chat' => $status === 'Accepted' && $sid > 0 ? '/Chat?c=r' . (int)$r->Id : null]);
    }
}
