<?php
/**
 * Student Verification (পরিচয় যাচাই)
 *  GET  /Kyc                → নিজের রোল অনুযায়ী Student / Teacher ফর্মে পাঠায়
 *  GET  /Kyc/Student        → শিক্ষার্থীর ফর্ম (Play থেকে University) / অবস্থা
 *  POST /Kyc/Student        → জমা (multipart, JSON উত্তর)
 *  GET  /Kyc/Teacher        → পুরোনো টিচারদের NID + WhatsApp (নতুন আবেদনকারীরা "Become a Tutor" ফর্মেই দেয়)
 *  POST /Kyc/Teacher
 *  GET  /Kyc/File/{id}?side=front|back → ID / NID এর ছবি — শুধু অ্যাডমিন (Student Verification অনুমতি) বা নিজে
 */
class KycController extends Controller
{
    private function fail(string $m, ?string $field = null): void { json_response(['success' => false, 'message' => $m] + ($field ? ['field' => $field] : [])); }

    private function me(bool $json = false): int
    {
        $id = current_user_id();
        if ($id === null) { if ($json) $this->fail('আগে লগইন করুন।'); redirect('/Account/Login?returnUrl=' . rawurlencode((string)($_SERVER['REQUEST_URI'] ?? '/Kyc'))); }
        return $id;
    }

    /** 01XXXXXXXXX — +88 / স্পেস / ড্যাশ বাদ দিয়ে; ভুল হলে null */
    public static function cleanMobile(string $v): ?string
    {
        $v = preg_replace('/[^\d]/', '', strtr(trim($v), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));
        if (str_starts_with($v, '880')) $v = substr($v, 2);
        return preg_match('/^01[3-9]\d{8}$/', $v) ? $v : null;
    }

    private static function txt(string $k, int $max = 120): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str($k, '')))), 0, $max);
    }

    public function Index(): void
    {
        $this->me();
        if (is_admin()) redirect('/Admin/Kyc');
        redirect(session_get('UserRole') === 'Teacher' ? '/Kyc/Teacher' : '/Kyc/Student');
    }

    // ============================================================ শিক্ষার্থী
    public function Student(): void
    {
        $me = $this->me();
        if (is_admin()) redirect('/Admin/Kyc');
        $this->view(null, $this->db->GetKyc($me, 'student'), ['Classes' => Db::KYC_CLASSES, 'Districts' => Db::KYC_DISTRICTS, 'Boards' => Db::KYC_BOARDS,
            'Edit' => input_bool('edit'), 'Next' => $this->safeNext(), 'TeacherAcc' => account_track($me) === 'teacher',
            'Upd' => $this->db->GetKyc($me, Db::KYC_UPD_KIND['student']), 'Draft' => self::restoreDraftSession($this->db, $me, 'student')]);
    }

    private function safeNext(): string
    {
        $n = (string)input_str('next', '');
        return preg_match('#^/[A-Za-z0-9/_\-?=&%.]*$#', $n) && !str_starts_with($n, '//') ? $n : '';
    }

    public function Student_POST(): void
    {
        $me = $this->me(true);
        if (is_admin()) $this->fail('অ্যাডমিন অ্যাকাউন্টের Student Verification লাগে না।');
        if (account_track($me) === 'teacher') $this->fail(ONE_ROLE_MSG_TEACHER);
        $old = $this->db->GetKyc($me, 'student');
        // Approve এর পরে বদল — আলাদা "পরিবর্তনের অনুরোধ", অ্যাডমিন দেখে Approve করলে চালু (ততক্ষণ আগেরটাই চালু)
        $upd = $old && $old->Status === 'Approved' ? $this->db->GetKyc($me, Db::KYC_UPD_KIND['student']) : null;
        $updPending = $upd && $upd->Status === 'Pending' ? $upd : null;

        $d = [];
        $need = ['fullName' => ['আপনার পুরো নাম', 80], 'fatherName' => ['বাবার নাম', 80],
            'permanentAddress' => ['গ্রামের বাড়ির ঠিকানা (স্থায়ী)', 200], 'presentAddress' => ['বর্তমান ঠিকানা', 200], 'institution' => ['স্কুল / কলেজ / বিশ্ববিদ্যালয়ের নাম', 120]];
        foreach ($need as $k => [$label, $max]) { $d[$k] = self::txt($k, $max); if (mb_strlen($d[$k]) < 2) $this->fail("$label দিন।", $k); }
        $d['motherName'] = self::txt('motherName', 80);   // ঐচ্ছিক
        $d['district'] = (string)input_str('district', '');
        if (!in_array($d['district'], Db::KYC_DISTRICTS, true)) $this->fail('জেলা বাছাই করুন।', 'district');
        $d['classLevel'] = (string)input_str('classLevel', '');
        if (!isset(Db::KYC_CLASSES[$d['classLevel']])) $this->fail('কোন ক্লাসে পড়েন বাছাই করুন।', 'classLevel');
        $d['group'] = in_array($g = (string)input_str('group', ''), ['Science', 'Commerce', 'Arts', 'Other'], true) ? $g : '';

        // মোবাইল: বাবা / মায়ের অন্তত একটা বাধ্যতামূলক, নিজের ঐচ্ছিক
        foreach (['fatherMobile' => 'বাবার', 'motherMobile' => 'মায়ের', 'mobile' => 'নিজের'] as $k => $who) {
            $raw = trim((string)input_str($k, ''));
            $d[$k] = $raw === '' ? '' : (self::cleanMobile($raw) ?? $this->fail("$who মোবাইল নম্বর ঠিক নেই — 01XXXXXXXXX (১১ ডিজিট) লিখুন।", $k));
        }
        // নিজের মোবাইল নম্বর — একটা নম্বরে একটাই অ্যাকাউন্ট (বাবা-মায়ের নম্বর ভাইবোনের একই হতে পারে, তাই সেটা দেখা হয় না)
        if ($d['mobile'] !== '' && $this->db->MobileTaken($d['mobile'], (int)$me)) $this->fail('এই মোবাইল নম্বর দিয়ে আরেকটি অ্যাকাউন্ট আছে — একটা মোবাইল নম্বরে একটাই অ্যাকাউন্ট খোলা যায়।', 'mobile');
        if ($d['fatherMobile'] === '' && $d['motherMobile'] === '') $this->fail('বাবা অথবা মায়ের মোবাইল নম্বর দিন।', 'fatherMobile');
        // WhatsApp — বাধ্যতামূলক (অ্যাডমিন এক চাপে WhatsApp এ যোগাযোগ করতে পারেন)
        $wa = trim((string)input_str('whatsapp', ''));
        if ($wa === '') $this->fail('WhatsApp নম্বর দিন — অ্যাডমিন দরকারে এই নম্বরে যোগাযোগ করবেন।', 'whatsapp');
        $d['whatsapp'] = self::cleanMobile($wa) ?? $this->fail('WhatsApp নম্বর ঠিক নেই — 01XXXXXXXXX (১১ ডিজিট) লিখুন।', 'whatsapp');

        // SSC / HSC — ক্লাস অনুযায়ী; Running হলে সাল / রেজাল্ট লাগে না
        foreach (['ssc' => 'SSC', 'hsc' => 'HSC'] as $ex => $EX) {
            [$show, $runOk] = Db::kycExamRule($d['classLevel'], $ex);
            if (!$show) { $d[$ex] = null; continue; }
            $st = (string)input_str($ex . 'Status', '');
            if ($st === 'running') {
                if (!$runOk) $this->fail("আপনার ক্লাস অনুযায়ী $EX পাস করা থাকার কথা — $EX এর সাল আর রেজাল্ট দিন।", $ex);
                $d[$ex] = ['status' => 'running']; continue;
            }
            if ($st !== 'passed') $this->fail("$EX: পাস করেছেন নাকি এখন পড়ছেন (Running) বাছাই করুন।", $ex);
            $yr = (int)input_int($ex . 'Year', 0);
            if ($yr < 1980 || $yr > (int)date('Y')) $this->fail("$EX পাসের সাল ঠিক করে দিন।", $ex);
            $gpa = trim((string)input_str($ex . 'Gpa', ''));
            if (!preg_match('/^[0-5](\.\d{1,2})?$/', $gpa) || (float)$gpa > 5) $this->fail("$EX এর রেজাল্ট (GPA ০.০০–৫.০০) দিন — যেমন 4.50", $ex);
            $board = (string)input_str($ex . 'Board', '');
            $d[$ex] = ['status' => 'passed', 'year' => $yr, 'gpa' => number_format((float)$gpa, 2), 'board' => in_array($board, Db::KYC_BOARDS, true) ? $board : ''];
        }
        if (!empty($d['ssc']['year']) && !empty($d['hsc']['year']) && $d['hsc']['year'] <= $d['ssc']['year']) $this->fail('HSC এর সাল SSC এর পরে হওয়ার কথা — সাল দুটো দেখে দিন।', 'hsc');

        if ($old && $old->Status === 'Approved') {
            $src = $updPending ?: $old;
            [$front, $back] = $this->images($me, 'stid', $src);
            $this->saveUpdate($me, 'student', $old, $updPending, $d, $front, $back);
        }
        [$front, $back] = $this->images($me, 'stid', $old);
        // যাচাই বাকি থাকা অবস্থায় এডিট — একই ফর্ম আপডেট (আবার শুরু থেকে জমা লাগে না)
        if ($old && $old->Status === 'Pending') {
            if (!$this->db->UpdatePendingKyc($old->Id, $d, $front, $back)) {
                foreach ([$front, $back] as $n) if ($n !== $old->FileFront && $n !== $old->FileBack) kyc_delete_file($n);
                $this->fail('আপনার ফর্ম এইমাত্র অ্যাডমিন দেখে ফেলেছেন — পেজটা রিফ্রেশ করুন।');
            }
            foreach ([$old->FileFront, $old->FileBack] as $n) if ($n && !in_array($n, [$front, $back], true)) kyc_delete_file($n);
            self::clearFormDraft($this->db, $me, 'student', [$front, $back]);
            $who = (string)(session_get('UserFullName') ?: session_get('UserName'));
            foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '✏️ Student Verification আপডেট', "$who যাচাই বাকি থাকা অবস্থায় Student Verification ফর্ম এডিট করেছেন।", 'info', '/Admin/Kyc?k=student', 'fa-pen-to-square'); } catch (Throwable $e) { } }
            json_response(['success' => true, 'id' => $old->Id, 'message' => 'ফর্ম আপডেট হয়েছে! অ্যাডমিন নতুন তথ্য দেখে Approve করবেন।', 'redirect' => '/Kyc/Student' . ($this->safeNext() !== '' ? '?next=' . rawurlencode($this->safeNext()) : '')]);
        }
        $id = $this->db->SaveKyc($me, 'student', $d, $front, $back);
        self::clearFormDraft($this->db, $me, 'student', [$front, $back]);
        if (!is_blank($d['mobile']) && is_blank($this->db->GetUserById($me)->MobileNumber ?? '')) { try { $this->db->exec('UPDATE `Users` SET `MobileNumber` = :m WHERE `Id` = :u', ['m' => $d['mobile'], 'u' => $me]); } catch (Throwable $e) { } }
        $who = (string)(session_get('UserFullName') ?: session_get('UserName'));
        foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '🪪 নতুন Student Verification (শিক্ষার্থী)', "$who Student Verification ফর্ম জমা দিয়েছেন — যাচাই করে Approve করুন।", 'info', '/Admin/Kyc?k=student', 'fa-id-card'); } catch (Throwable $e) { } }
        json_response(['success' => true, 'id' => $id, 'message' => 'ফর্ম জমা হয়েছে! অ্যাডমিন যাচাই করে Approve করলে নোটিফিকেশন পাবেন।', 'redirect' => '/Kyc/Student' . (($n = $this->safeNext()) !== '' ? '?next=' . rawurlencode($n) : '')]);
    }

    /** Approve করা Verification এর পরিবর্তন জমা / আগের যাচাই বাকি পরিবর্তন আপডেট — অ্যাডমিনকে নোটিফিকেশন (JSON উত্তর দিয়ে শেষ) */
    private function saveUpdate(int $me, string $kind, Obj $approved, ?Obj $updPending, array $d, string $front, string $back): void
    {
        $files = array_filter([$front, $back, $d['nidFront'] ?? null, $d['nidBack'] ?? null]);
        $d['baseId'] = $approved->Id;
        if ($updPending) {
            if (!$this->db->UpdatePendingKyc($updPending->Id, $d, $front, $back)) $this->fail('অ্যাডমিন এইমাত্র আপনার পরিবর্তন দেখে ফেলেছেন — পেজটা রিফ্রেশ করুন।');
            $prev = [$updPending->FileFront, $updPending->FileBack, $updPending->D['nidFront'] ?? null, $updPending->D['nidBack'] ?? null];
            $baseFiles = [$approved->FileFront, $approved->FileBack, $approved->D['nidFront'] ?? null, $approved->D['nidBack'] ?? null];
            foreach ($prev as $n) if ($n && !in_array($n, $files, true) && !in_array($n, $baseFiles, true)) kyc_delete_file($n);
        } else {
            $this->db->SaveKyc($me, Db::KYC_UPD_KIND[$kind], $d, $front, $back);
        }
        $isT = $kind === 'teacher';
        if (!$isT) self::clearFormDraft($this->db, $me, 'student', $files);
        $who = (string)(session_get('UserFullName') ?: session_get('UserName'));
        foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '✏️ ' . ($isT ? 'Teacher' : 'Student') . ' Verification এ পরিবর্তন', "$who Approve হওয়া " . ($isT ? 'Teacher' : 'Student') . ' Verification এর তথ্য বদলাতে চান — দেখে Approve / Reject করুন।', 'info', '/Admin/Kyc?k=' . $kind, 'fa-pen-to-square'); } catch (Throwable $e) { } }
        json_response(['success' => true, 'message' => 'পরিবর্তন অ্যাডমিনের কাছে পাঠানো হয়েছে! অ্যাডমিন দেখে Approve করলে নতুন তথ্য চালু হবে — ততক্ষণ আগের তথ্যই থাকবে।', 'redirect' => $isT ? '/Kyc/Teacher' : '/Kyc/Student']);
    }

    /** সামনে + পেছনের ছবি — আবার জমা দেওয়ার সময় নতুন না দিলে আগেরটাই থাকে */
    private function images(int $me, string $tag, ?Obj $old): array
    {
        $out = []; $drafts = [];
        foreach (['Front' => 'সামনের', 'Back' => 'পেছনের'] as $side => $bn) {
            $f = upload_file('file' . $side);
            $prop = 'File' . $side;
            if (!$f && ($dn = self::draftName($me, 'stu' . $side))) { $out[] = $dn; $drafts[] = $dn; continue; }   // আগে বাছাই করে রাখা খসড়া ছবি
            if (!$f && $old && kyc_file_path($old->$prop)) { $out[] = (string)$old->$prop; continue; }
            $err = null;
            $name = kyc_store_image($f, $me, $tag . strtolower($side), $err);
            if (!$name) { foreach ($out as $n) if ((!$old || ($n !== $old->FileFront && $n !== $old->FileBack)) && !in_array($n, $drafts, true)) kyc_delete_file($n); $this->fail("$bn ছবি: " . $err, 'file' . $side); }
            $out[] = $name;
        }
        return $out;
    }

    // ============================================================ টিচার (পুরোনো টিচার / আবার জমা)
    public function Teacher(): void
    {
        $me = $this->me();
        if (is_admin()) redirect('/Admin/Kyc?k=teacher');
        $this->view(null, $this->db->GetKyc($me, 'teacher'), ['User' => $this->db->GetUserById($me), 'Edit' => input_bool('edit'),
            'Upd' => $this->db->GetKyc($me, Db::KYC_UPD_KIND['teacher'])]);
    }

    /** NID + WhatsApp + মোবাইল যাচাই — RequestForm থেকেও ব্যবহার হয়। [data, front, back] */
    /** Become a Tutor ফর্মের ছবির ঘর => ফাইলের নামের ট্যাগ */
    public const DRAFT_FIELDS = ['kycUniFront' => 'unifront', 'kycUniBack' => 'uniback', 'kycFileFront' => 'nidfront', 'kycFileBack' => 'nidback'];

    /**
     * Become a Tutor ফর্মে অন্য কোনো ঘরে ভুল থাকলে আবার ছবি আপলোড করতে না হয় — আপলোড হওয়া ছবি সাথে সাথে
     * ব্যক্তিগত ফোল্ডারে (storage/kyc) রেখে সেশনে খসড়া হিসেবে মনে রাখা। ছবিতেই সমস্যা থাকলে সেই বার্তা $errors এ।
     */
    public static function stashDrafts(int $me, array &$errors): void
    {
        $dr = $_SESSION['kycDraft'] ?? null;
        if (!is_array($dr) || (int)($dr['_u'] ?? 0) !== $me) $dr = ['_u' => $me];
        $bn = ['kycUniFront' => 'Academic ID Card এর সামনের', 'kycUniBack' => 'Academic ID Card এর পেছনের', 'kycFileFront' => 'NID / জন্ম নিবন্ধনের প্রথম', 'kycFileBack' => 'NID / জন্ম নিবন্ধনের দ্বিতীয়'];
        foreach (self::DRAFT_FIELDS as $field => $tag) {
            $f = upload_file($field);
            if (!$f) continue;
            $err = null;
            $name = kyc_store_image($f, $me, $tag, $err);
            if (!$name) { $errors[] = $bn[$field] . ' ছবি: ' . $err; continue; }
            if (!empty($dr[$field]) && $dr[$field] !== $name) kyc_delete_file($dr[$field]);   // একই ঘরে নতুন ছবি দিলে আগের খসড়া মুছে
            $dr[$field] = $name;
        }
        foreach (self::DRAFT_FIELDS as $field => $tag) unset($_FILES[$field]);   // এরপর খসড়া থেকেই পড়া হয়
        $_SESSION['kycDraft'] = $dr;
    }

    /** খসড়া ছবির নাম (শুধু নিজের) */
    public static function draftName(int $me, string $field): ?string
    {
        $dr = $_SESSION['kycDraft'] ?? null;
        $n = is_array($dr) && (int)($dr['_u'] ?? 0) === $me ? ($dr[$field] ?? null) : null;
        return kyc_file_path($n) ? (string)$n : null;
    }

    /** আবেদন জমা হলে খসড়া ভুলে যাওয়া — $unused = যে খসড়া ছবি কাজে লাগেনি (মুছে দেওয়া হয়) */
    public static function forgetDrafts(int $me, array $used): void
    {
        foreach (array_keys(self::DRAFT_FIELDS) as $field) { $n = self::draftName($me, $field); if ($n && !in_array($n, $used, true)) kyc_delete_file($n); }
        unset($_SESSION['kycDraft']);
    }

    // ============================================================ অর্ধেক পূরণ করা ফর্ম মনে রাখা (খসড়া) — আবার এলে সেখান থেকেই
    /** ফর্ম => খসড়ার নাম (FormDrafts.Form) */
    public const DRAFT_FORMS = ['student' => 'kyc_student', 'teacher' => 'teacher_req'];
    /** শিক্ষার্থীর ID কার্ডের খসড়া ছবি (ঘর => ফাইলের ট্যাগ) */
    public const STU_DRAFT_FIELDS = ['stuFront' => 'stidfront', 'stuBack' => 'stidback'];

    public static function allDraftFields(): array { return self::DRAFT_FIELDS + self::STU_DRAFT_FIELDS; }
    private static function formFields(string $form): array { return $form === 'student' ? self::STU_DRAFT_FIELDS : self::DRAFT_FIELDS; }

    /** আগের সেশনে আপলোড করা খসড়া ছবি (ডাটাবেসে মনে রাখা) সেশনে ফিরিয়ে আনা — এরপর ফর্ম আগের মতোই খসড়া থেকে পড়ে */
    public static function restoreDraftSession(Db $db, int $me, string $form): ?array
    {
        $dr = $db->GetFormDraft($me, self::DRAFT_FORMS[$form] ?? '');
        if (!$dr) return null;
        $ses = $_SESSION['kycDraft'] ?? null;
        if (!is_array($ses) || (int)($ses['_u'] ?? 0) !== $me) $ses = ['_u' => $me];
        foreach (self::formFields($form) as $field => $tag) {
            $n = $dr['files'][$field] ?? null;
            if (empty($ses[$field]) && $n && kyc_file_path($n)) $ses[$field] = $n;
        }
        $_SESSION['kycDraft'] = $ses;
        return $dr;
    }

    /** সফলভাবে জমা হলে খসড়া মুছে ফেলা ($used = যে ছবিগুলো আসল ফর্মে চলে গেছে, সেগুলো মুছবে না) */
    public static function clearFormDraft(Db $db, int $me, string $form, array $used = []): void
    {
        $dr = $db->GetFormDraft($me, self::DRAFT_FORMS[$form] ?? '');
        foreach (self::formFields($form) as $field => $tag) {
            foreach ([self::draftName($me, $field), $dr['files'][$field] ?? null] as $n) if ($n && !in_array($n, $used, true)) kyc_delete_file($n);
            if (isset($_SESSION['kycDraft'][$field])) unset($_SESSION['kycDraft'][$field]);
        }
        $db->DeleteFormDraft($me, self::DRAFT_FORMS[$form] ?? '');
    }

    /** POST /Kyc/SaveDraft (form = student|teacher, data = ফর্মের ঘরগুলো) — লেখার সাথে সাথে নিজে নিজে সেভ */
    public function SaveDraft_POST(): void
    {
        $me = $this->me(true);
        $form = (string)input_str('form', '');
        if (!isset(self::DRAFT_FORMS[$form])) $this->fail('ভুল অনুরোধ।');
        $data = (string)($_POST['data'] ?? '');
        if (strlen($data) > 60000) $this->fail('খসড়া অনেক বড়।');
        $this->db->SaveFormDraft($me, self::DRAFT_FORMS[$form], $data);
        json_response(['success' => true]);
    }

    /** POST /Kyc/DraftFile (form, field, file) — ছবি বাছাই করলেই আপলোড, পরে এলে আবার দিতে হয় না */
    public function DraftFile_POST(): void
    {
        $me = $this->me(true);
        $form = (string)input_str('form', '');
        $field = (string)input_str('field', '');
        $fields = isset(self::DRAFT_FORMS[$form]) ? self::formFields($form) : [];
        if (!isset($fields[$field])) $this->fail('ভুল অনুরোধ।');
        $err = null;
        $name = kyc_store_image(upload_file('file'), $me, $fields[$field], $err);
        if (!$name) $this->fail('ছবি: ' . $err, $field);
        $ses = $_SESSION['kycDraft'] ?? null;
        if (!is_array($ses) || (int)($ses['_u'] ?? 0) !== $me) $ses = ['_u' => $me];
        $dr = $this->db->GetFormDraft($me, self::DRAFT_FORMS[$form]);
        $files = $dr['files'] ?? [];
        foreach (array_unique(array_filter([$ses[$field] ?? null, $files[$field] ?? null])) as $oldN) if ($oldN !== $name) kyc_delete_file($oldN);   // একই ঘরের আগের খসড়া ছবি
        $ses[$field] = $files[$field] = $name;
        $_SESSION['kycDraft'] = $ses;
        $this->db->SaveFormDraft($me, self::DRAFT_FORMS[$form], null, $files);
        json_response(['success' => true]);
    }

    /** POST /Kyc/DiscardDraft (form) — "নতুন করে শুরু করুন" */
    public function DiscardDraft_POST(): void
    {
        $me = $this->me(true);
        $form = (string)input_str('form', '');
        if (!isset(self::DRAFT_FORMS[$form])) $this->fail('ভুল অনুরোধ।');
        self::clearFormDraft($this->db, $me, $form);
        json_response(['success' => true]);
    }

    /** GET /Kyc/Draft?f=kycUniFront — নিজের খসড়া ছবি দেখা (ফর্মে আগের আপলোডের প্রিভিউ) */
    public function Draft(): void
    {
        $me = $this->me();
        $field = (string)input_str('f', '');
        $path = isset(self::allDraftFields()[$field]) ? kyc_file_path(self::draftName($me, $field)) : null;
        if (!$path) not_found('পাওয়া যায়নি।');
        $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex');
        readfile($path);
        exit;
    }

    public static function readTeacherKyc(Db $db, int $me, ?Obj $old, callable $fail, bool $useDraft = false): array
    {
        $d = [];
        $d['mobile'] = self::cleanMobile((string)input_str('kycMobile', '')) ?? $fail('মোবাইল নম্বর ঠিক নেই — 01XXXXXXXXX (১১ ডিজিট) লিখুন।', 'kycMobile');
        if ($db->MobileTaken($d['mobile'], $me)) $fail('এই মোবাইল নম্বর দিয়ে আরেকটি অ্যাকাউন্ট আছে — একটা মোবাইল নম্বরে একটাই অ্যাকাউন্ট খোলা যায়।', 'kycMobile');
        $d['whatsapp'] = self::cleanMobile((string)input_str('kycWhatsapp', '')) ?? $fail('WhatsApp নম্বর ঠিক নেই — 01XXXXXXXXX (১১ ডিজিট) লিখুন।', 'kycWhatsapp');
        $uni = trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('kycUniversity', ''))));
        if ($uni === '') { $td = $_POST['td'] ?? []; $uni = is_array($td) ? trim(strip_tags((string)($td['university'] ?? ''))) : ''; }
        if (mb_strlen($uni) < 2) $fail('কোন শিক্ষা প্রতিষ্ঠানে (বিশ্ববিদ্যালয় / কলেজ / স্কুল) পড়ছেন বা পড়েছেন সেটা লিখুন।', 'kycUniversity');
        $d['university'] = mb_substr($uni, 0, 150);
        $nid = preg_replace('/\D/', '', (string)input_str('kycNid', ''));
        if ($nid !== '' && !in_array(strlen($nid), [10, 13, 17], true)) $fail('NID নম্বর ১০, ১৩ বা ১৭ ডিজিটের হয় — দেখে লিখুন (না দিলেও চলবে)।', 'kycNid');
        $d['nid'] = $nid;
        $d['uniCard'] = 1;
        $oldD = $old && !empty($old->D['uniCard']) ? $old->D : null;   // আগের জমা নতুন ধরনের হলে তার ছবি আবার ব্যবহার করা যায়
        // NID না থাকলে জন্ম নিবন্ধন সনদ (Birth Certificate) — এক পাতা হলে দ্বিতীয় ছবি লাগে না
        $it = (string)input_str('kycIdType', '');
        $d['idType'] = $it === 'birth' || ($it === '' && ($oldD['idType'] ?? '') === 'birth') ? 'birth' : 'nid';
        $isBirth = $d['idType'] === 'birth';
        $draft = fn(string $field) => $useDraft ? self::draftName($me, $field) : null;
        $new = [];
        $cleanup = function () use (&$new) { foreach ($new as $n) kyc_delete_file($n); };
        // বিশ্ববিদ্যালয়ের ID কার্ড — বাধ্যতামূলক
        $uniFiles = [];
        foreach (['Front' => 'Academic ID Card এর সামনের', 'Back' => 'Academic ID Card এর পেছনের'] as $side => $bn) {
            $f = upload_file('kycUni' . $side);
            $prop = 'File' . $side;
            if (!$f && ($dn = $draft('kycUni' . $side))) { $uniFiles[] = $dn; continue; }
            if (!$f && $oldD && kyc_file_path($old->$prop)) { $uniFiles[] = (string)$old->$prop; continue; }
            $err = null;
            $name = kyc_store_image($f, $me, 'uni' . strtolower($side), $err);
            if (!$name) { $cleanup(); $fail("$bn ছবি: " . $err, 'kycUni' . $side); }
            $uniFiles[] = $new[] = $name;
        }
        // NID কার্ডের ছবি — বাধ্যতামূলক (সামনে + পেছনে) · জন্ম নিবন্ধন হলে প্রথম পাতা বাধ্যতামূলক, দ্বিতীয়টা ঐচ্ছিক
        $idBn = $isBirth ? ['Front' => 'জন্ম নিবন্ধন সনদের', 'Back' => 'জন্ম নিবন্ধন সনদের দ্বিতীয়'] : ['Front' => 'NID এর সামনের', 'Back' => 'NID এর পেছনের'];
        foreach ($idBn as $side => $bn) {
            $key = 'nid' . $side;
            $f = upload_file('kycFile' . $side);
            if (!$f) {
                $d[$key] = ($dn = $draft('kycFile' . $side)) ? $dn : ($oldD && kyc_file_path($oldD[$key] ?? null) ? (string)$oldD[$key] : '');
                if ($d[$key] === '' && !($isBirth && $side === 'Back')) { $cleanup(); $fail($isBirth ? 'জন্ম নিবন্ধন সনদের (Birth Certificate) ছবি দিন।' : "$bn ছবি দিন — NID কার্ডের সামনে আর পেছনে দুটো ছবিই লাগবে।", 'kycFile' . $side); }
                continue;
            }
            $err = null;
            $name = kyc_store_image($f, $me, 'nid' . strtolower($side), $err);
            if (!$name) { $cleanup(); $fail("$bn ছবি: " . $err, 'kycFile' . $side); }
            $d[$key] = $new[] = $name;
        }
        return [$d, $uniFiles[0], $uniFiles[1]];
    }

    public function Teacher_POST(): void
    {
        $me = $this->me(true);
        if (is_admin()) $this->fail('অ্যাডমিন অ্যাকাউন্টের Teacher Verification লাগে না।');
        $old = $this->db->GetKyc($me, 'teacher');
        if ($old && $old->Status === 'Approved') {
            // Approve এর পরে বদল — আলাদা "পরিবর্তনের অনুরোধ" (আগের Approve আর ব্লু টিক থাকে)
            $upd = $this->db->GetKyc($me, Db::KYC_UPD_KIND['teacher']);
            $updPending = $upd && $upd->Status === 'Pending' ? $upd : null;
            [$d, $front, $back] = self::readTeacherKyc($this->db, $me, $updPending ?: $old, fn($m, $f = null) => $this->fail($m, $f));
            $this->saveUpdate($me, 'teacher', $old, $updPending, $d, $front, $back);
        }
        [$d, $front, $back] = self::readTeacherKyc($this->db, $me, $old, fn($m, $f = null) => $this->fail($m, $f));
        // যাচাই বাকি — Approve এর আগে ভুল ছবি (যেমন ID কার্ডের জায়গায় NID) বদলানো যায়: একই আবেদন আপডেট, পুরোনো বাদ পড়া ছবি মুছে যায়
        if ($old && $old->Status === 'Pending') {
            $keep = array_filter([$front, $back, $d['nidFront'] ?? '', $d['nidBack'] ?? '']);
            if (!$this->db->UpdatePendingKyc($old->Id, $d, $front, $back)) {
                foreach ([$front, $back, $d['nidFront'] ?? '', $d['nidBack'] ?? ''] as $n) if ($n && !in_array($n, [$old->FileFront, $old->FileBack, $old->D['nidFront'] ?? '', $old->D['nidBack'] ?? ''], true)) kyc_delete_file($n);
                $this->fail('আপনার আবেদন এইমাত্র অ্যাডমিন দেখে ফেলেছেন — পেজটা রিফ্রেশ করুন।');
            }
            foreach ([$old->FileFront, $old->FileBack, $old->D['nidFront'] ?? '', $old->D['nidBack'] ?? ''] as $n) if ($n && !in_array($n, $keep, true)) kyc_delete_file($n);
            $who = (string)(session_get('UserFullName') ?: session_get('UserName'));
            foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '✏️ Teacher Verification আপডেট', "$who যাচাই বাকি থাকা অবস্থায় তার তথ্য / ID কার্ডের ছবি বদলেছেন — Teacher Verification দেখে Approve করুন।", 'info', '/Admin/Kyc?k=teacher', 'fa-id-card'); } catch (Throwable $e) { } }
            json_response(['success' => true, 'message' => 'আপডেট হয়েছে! অ্যাডমিন নতুন ছবি দেখে Approve করবেন।', 'redirect' => '/Kyc/Teacher']);
        }
        // চালু টিচার আবেদন থাকলে তার সাথে জুড়ে দেওয়া (প্রত্যাখ্যাত Teacher Verification আবার জমা)
        $tr = $this->db->GetLatestTeacherRequest($me);
        $trId = $tr && in_array($tr->Status, ['Pending', 'AwaitingPayment'], true) ? (int)$tr->Id : null;
        $this->db->SaveKyc($me, 'teacher', $d, $front, $back, $trId);
        $who = (string)(session_get('UserFullName') ?: session_get('UserName'));
        foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '🪪 নতুন Teacher Verification (টিচার)', "$who টিচারের Teacher Verification (NID + WhatsApp) জমা দিয়েছেন — যাচাই করে Approve করুন।", 'info', '/Admin/Kyc?k=teacher', 'fa-id-card'); } catch (Throwable $e) { } }
        json_response(['success' => true, 'message' => 'জমা হয়েছে! অ্যাডমিন যাচাই করে Approve করলে নোটিফিকেশন পাবেন।', 'redirect' => '/Kyc/Teacher']);
    }

    // ============================================================ ছবি দেখা (ব্যক্তিগত)
    public function File(): void
    {
        $me = $this->me();
        $k = $this->db->GetKycById((int)input_int('id', 0));
        if (!$k) not_found('পাওয়া যায়নি।');
        $ok = $k->UserId === $me || (is_admin() && admin_can(admin_action_rule('Kyc')));
        if (!$ok) not_found('পাওয়া যায়নি।');
        $side = (string)input_str('side', 'front');
        $name = ['front' => $k->FileFront, 'back' => $k->FileBack, 'nidfront' => $k->D['nidFront'] ?? null, 'nidback' => $k->D['nidBack'] ?? null][$side] ?? $k->FileFront;
        $path = kyc_file_path($name);
        if (!$path) not_found('ছবিটা পাওয়া যায়নি।');
        $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex');
        readfile($path);
        exit;
    }
}
