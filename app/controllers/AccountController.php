<?php
class AccountController extends Controller
{
    /** GET /Account/Login */
    public function Login(): void
    {
        if (session_get('UserName') !== null) $this->redirectToAction('Index', 'Home');
        // লগইন থাকা অবস্থায় Suspend হলে এখানে পাঠানো হয় — তথ্যটা একবার দেখানো হয়
        $susp = $_SESSION['__suspension'] ?? null;
        unset($_SESSION['__suspension']);
        $this->view(null, null, ['ReturnUrl' => input_str('returnUrl'), 'Suspension' => $susp]);
    }

    /** POST /Account/Login */
    public function Login_POST(): void
    {
        $username = trim((string)input_str('username', ''));
        $password = (string)input_str('password', '');
        $returnUrl = input_str('returnUrl');

        $user = ($username !== '' && $password !== '') ? $this->db->AuthenticateUser($username, $password) : null;
        if ($user && $user->Role !== 'Admin' && ($susp = $this->db->GetActiveSuspension((int)$user->Id))) {
            // ✅ পাসওয়ার্ড ঠিক, কিন্তু অ্যাকাউন্ট Suspend করা — লগইন হবে না, কারণ ও সময় দেখাবে
            $this->view('Login', null, ['Suspension' => suspension_info($susp), 'ReturnUrl' => $returnUrl]);
        }
        if ($user && $user->Role !== 'Admin' && !$this->db->IsEmailVerified((int)$user->Id)) {
            // ✅ পাসওয়ার্ড ঠিক, কিন্তু ইমেইল ভেরিফাই হয়নি — নতুন কোড পাঠিয়ে ভেরিফাই পেজে
            session_set('verify_uid', (int)$user->Id);
            $err = null;
            if ($this->sendOtp((int)$user->Id, $err)) tempdata_set('Success', t('লগইনের আগে ইমেইল ভেরিফাই করুন — আপনার ইমেইলে নতুন কোড পাঠানো হয়েছে।', 'Please verify your email before logging in — a new code has been sent to your email.'));
            else tempdata_set('Error', t('লগইনের আগে ইমেইল ভেরিফাই করুন। ', 'Please verify your email before logging in. ') . $err);
            $this->redirectToAction('VerifyEmail');
        }
        if ($user && device_lock_applies($user->Role)) {
            // ✅ এক ডিভাইসে লগইন — অন্য ডিভাইসে চালু থাকলে অ্যাডমিনের অনুমতি লাগবে
            $st = $this->db->CheckLoginDevice((int)$user->Id, device_hash(), device_label(), client_ip());
            if ($st !== 'ok') { session_set('dev_uid', (int)$user->Id); $this->redirectToAction('Device'); }
        }
        if ($user) {
            $this->db->UpdateLastLogin((int)$user->Id);
            login_session_set($user);
            // লগইন সবসময় সেভ থাকে — নিজে লগআউট না করা পর্যন্ত (অটো লগআউট হয় না)
            remember_forget();
            remember_issue((int)$user->Id);

            // শিক্ষার্থী / টিচার — রোল না বাছলে আগে বাছাই; বাছলে কিন্তু ফর্ম জমা না দিলে সেই ফর্মে (ড্যাশবোর্ড আসে Approve হলে)
            if ($user->Role === 'User' && account_track((int)$user->Id) === null) {
                $ir = $this->db->GetIntendedRole((int)$user->Id);
                if ($ir === null) redirect('/Account/ChooseRole' . (!is_blank($returnUrl) && is_local_url($returnUrl) ? '?next=' . rawurlencode($returnUrl) : ''));
                if (is_blank($returnUrl) || !is_local_url($returnUrl)) redirect($ir === 'teacher' ? '/Teacher/RequestForm' : '/Kyc/Student');
            }
            if (!is_blank($returnUrl) && is_local_url($returnUrl)) redirect($returnUrl);
            if ($user->Role === 'Admin') $this->redirectToAction('Dashboard', 'Admin');
            $this->redirectToAction('Index', 'Home');
        }

        if ($this->db->LoginAmbiguous) $this->view('Login', null, ['Error' => t('এই ইউজারনেমে একাধিক অ্যাকাউন্ট আছে — দয়া করে ইউজারনেমের বদলে আপনার Gmail দিয়ে লগইন করুন।', 'More than one account uses this username — please log in with your Gmail instead.'), 'ReturnUrl' => $returnUrl]);
        $this->view('Login', null, ['Error' => t('Username/Email অথবা পাসওয়ার্ড ভুল।', 'Wrong username/email or password.'), 'ReturnUrl' => $returnUrl]);
    }

    /** GET /Account/ChooseRole — আপনি শিক্ষার্থী না টিচার (পুরোনো ইউজার / রোল বদলাতে চাইলে) */
    public function ChooseRole(): void
    {
        $uid = current_user_id();
        if ($uid === null) $this->redirectToAction('Login', 'Account', ['returnUrl' => '/Account/ChooseRole']);
        if (current_role() !== 'User') redirect('/');
        $this->view('ChooseRole', null, ['Current' => $this->db->GetIntendedRole((int)$uid), 'Track' => account_track((int)$uid), 'Next' => (string)input_str('next', '')]);
    }

    /** POST /Account/ChooseRole (role=student|teacher) — ফর্ম জমা দেওয়ার আগ পর্যন্ত নিজে বদলানো যায় */
    public function ChooseRole_POST(): void
    {
        $uid = current_user_id();
        if ($uid === null) $this->redirectToAction('Login', 'Account');
        if (current_role() !== 'User') redirect('/');
        $role = (string)input_str('role', '');
        $track = account_track((int)$uid);
        if ($track !== null) {
            tempdata_set('Error', $track === 'teacher' ? 'আপনি টিচার হওয়ার ফর্ম জমা দিয়েছেন — রোল বদলাতে Helpdesk-এ অ্যাডমিনের সাথে যোগাযোগ করুন।' : 'আপনি Student Verification ফর্ম জমা দিয়েছেন — রোল বদলাতে Helpdesk-এ অ্যাডমিনের সাথে যোগাযোগ করুন।');
            redirect('/Account/ChooseRole');
        }
        if (!in_array($role, ['student', 'teacher'], true)) { tempdata_set('Error', 'শিক্ষার্থী অথবা টিচার — একটা বাছাই করুন।'); redirect('/Account/ChooseRole'); }
        $this->db->SetIntendedRole((int)$uid, $role);
        $next = (string)input_str('next', '');
        if ($next !== '' && is_local_url($next) && !str_contains($next, 'ChooseRole')) redirect($next);
        redirect($role === 'teacher' ? '/Teacher/RequestForm' : '/Kyc/Student');
    }

    /** GET /Account/Register */
    public function Register(): void
    {
        if (session_get('UserName') !== null) $this->redirectToAction('Index', 'Home');
        // returnUrl সহ এলে (যেমন /Creator) মনে রাখি — ইমেইল ভেরিফাইয়ের পর লগইন করলে সেই পেজেই ফিরবে
        $ru = input_str('returnUrl');
        if (is_local_url($ru)) session_set('signup_return', $ru); else unset($_SESSION['signup_return']);
        $this->view(null, null, ['ReturnUrl' => (string)(session_get('signup_return') ?? '')]);
    }

    /** POST /Account/Register */
    public function Register_POST(): void
    {
        $username = trim((string)input_str('username', ''));
        $password = (string)input_str('password', '');
        $confirm = (string)input_str('confirmPassword', '');
        $fullName = trim((string)input_str('fullName', ''));
        $email = (string)input_str('email', '');

        $fail = fn(string $msg) => $this->view('Register', null, ['Error' => $msg]);

        if ($username === '' || $fullName === '') $fail(t('সব ঘর পূরণ করুন।', 'All fields are required.'));
        if ($password !== $confirm) $fail(t('দুইটা পাসওয়ার্ড মেলেনি।', 'Passwords do not match'));
        if (strlen($password) < 6) $fail(t('পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।', 'Password must be at least 6 characters'));
        if (trim($email) === '') $fail(t('ইমেইল দিন।', 'Email is required.'));
        $email = trim($email);
        if (!str_ends_with($email, '@gmail.com')) $fail(t('ইমেইলের শেষে @gmail.com থাকতে হবে (ছোট হাতের অক্ষরে)।', 'Email must end with @gmail.com (all lowercase).'));
        if (!preg_match('/^[A-Za-z0-9._%+-]+@gmail\.com$/', $email)) $fail(t('সঠিক Gmail দিন (যেমন yourname@gmail.com)।', 'Please enter a valid Gmail address (e.g. yourname@gmail.com).'));
        // ✅ ইউজারনেম একাধিক জনের একই হতে পারে (একই নামের অনেক মানুষ) — কিন্তু একটা Gmail এ একটাই অ্যাকাউন্ট
        // মোবাইল নম্বর (বাধ্যতামূলক) — এক নম্বরে একটাই অ্যাকাউন্ট
        $mobile = phone_digits((string)input_str('mobile', ''));
        if (!preg_match('/^01[3-9]\d{8}$/', $mobile)) $fail(t('সঠিক মোবাইল নম্বর দিন (০১ দিয়ে শুরু, ১১ ডিজিট — যেমন 01712345678)।', 'Enter a valid mobile number (11 digits starting with 01, e.g. 01712345678).'));
        if ($this->db->MobileTaken($mobile)) $fail(t('এই মোবাইল নম্বর দিয়ে আগেই একটা অ্যাকাউন্ট খোলা আছে — একটা নম্বরে একটাই অ্যাকাউন্ট খোলা যায়।', 'An account already exists with this mobile number — one number can have only one account.'));
        // শিক্ষার্থী না টিচার (বাধ্যতামূলক)
        $signupRole = (string)input_str('signupRole', '');
        if (!in_array($signupRole, ['student', 'teacher'], true)) $fail(t('আপনি শিক্ষার্থী না টিচার — একটা বাছাই করুন।', 'Please choose whether you are a student or a teacher.'));
        if ($this->db->EmailExists($email)) $fail(t('এই Gmail দিয়ে আগেই একটা অ্যাকাউন্ট খোলা আছে — একটা Gmail দিয়ে একটাই অ্যাকাউন্ট খোলা যায়। পাসওয়ার্ড ভুলে গেলে "পাসওয়ার্ড ভুলে গেছেন?" চাপুন।', 'An account already exists with this Gmail — one Gmail can have only one account. Forgot your password? Use "Forgot password".'));
        $this->db->AllowDuplicateUsernames();

        // কোথা থেকে জেনেছেন (Facebook, YouTube ...) — ঐচ্ছিক, শুধু তালিকা থেকে
        $how = null;
        $howKey = (string)input_str('howHeard', '');
        if ($howKey !== '') $how = $this->db->CleanReference($howKey);

        // রেফারেল / পার্টনার কোড (ঐচ্ছিক) — এজেন্সির কোড হলে পার্টনার, MMxxxxxx হলে ইউজার রেফারেল
        $typed = strtoupper(trim((string)input_str('refCode', '')));
        $partner = null; $pVia = 'link'; $pSrc = 'direct'; $userRef = '';
        $pend = partner_pending();
        if ($typed !== '') {
            if (($partner = $this->db->GetPartnerByCode($typed)) !== null) {
                if ($pend && $pend[0] === strtoupper((string)$partner->Code)) $pSrc = $pend[1];   // লিংক থেকে এসে কোডটাই দিয়েছেন
                else { $pVia = 'code'; $pSrc = 'code'; }
            } elseif (preg_match('/^MM[A-Z0-9]{6}$/', $typed) && $this->db->GetUserIdByReferralCode($typed)) {
                $userRef = $typed;
            } else {
                $fail(t('রেফারেন্স কোডটি সঠিক নয় — আবার দেখে লিখুন, অথবা ঘরটি খালি রাখুন।', 'The reference code is not correct — check it again or leave it empty.'));
            }
        } elseif ($pend && ($partner = $this->db->GetPartnerByCode($pend[0])) !== null) {
            $pSrc = $pend[1];
        }

        try {
            if ($this->db->RegisterUser(obj(['UserName' => $username, 'Password' => $password, 'FullName' => $fullName, 'Email' => $email, 'MobileNumber' => $mobile]))) {
                $newId = (int)$this->db->scalar('SELECT `Id` FROM `Users` WHERE LOWER(`Email`) = LOWER(:e) ORDER BY `Id` DESC LIMIT 1', ['e' => $email]);
                if ($newId) { try { $this->db->SetIntendedRole($newId, $signupRole); } catch (Throwable $e) { error_log('[signupRole] ' . $e->getMessage()); } }
                $code = $userRef !== '' ? $userRef : (string)($_SESSION['ref_code'] ?? ($_COOKIE['mm_ref'] ?? ''));
                if (!preg_match('/^MM[A-Z0-9]{6}$/', $code)) $code = '';
                if ($newId && $how) { try { $this->db->SetUserHowHeard($newId, $how[0], $how[1]); } catch (Throwable $e) { error_log('[howHeard] ' . $e->getMessage()); } }
                if ($newId && $partner) { $this->db->RecordPartnerSignup($newId, (int)$partner->Id, $pVia, $pSrc); partner_forget(); }
                unset($_SESSION['ref_code']);
                if (!headers_sent()) setcookie('mm_ref', '', ['expires' => time() - 3600, 'path' => '/']);

                // রেফারেল সাইনআপের সময়ই রেকর্ড হয় (অ্যাডমিন দেখতে পান কে কার লিংকে এসেছে) — বোনাস যায় প্যাকেজ কিনলে
                $rsrc = $userRef !== '' ? 'code' : (string)($_SESSION['ref_src'] ?? ($_COOKIE['mm_ref_src'] ?? 'link'));
                unset($_SESSION['ref_src']);
                if (!headers_sent()) setcookie('mm_ref_src', '', ['expires' => time() - 3600, 'path' => '/']);
                if ($newId && $code !== '') $this->creditReferral($code, $newId, $fullName, $rsrc);
                if ($newId) {
                    // SMTP সেট না থাকলেও Mailer সার্ভারের mail() দিয়ে পাঠানোর চেষ্টা করে
                    // ✅ ইমেইল ভেরিফিকেশন: OTP না দেওয়া পর্যন্ত লগইন হবে না
                    $this->db->MarkEmailUnverified($newId);
                    session_set('verify_uid', $newId);
                    $err = null;
                    if ($this->sendOtp($newId, $err)) tempdata_set('Success', t('আপনার ইমেইলে ৬ ডিজিটের একটা কোড পাঠানো হয়েছে।', 'A 6-digit code has been sent to your email.'));
                    else tempdata_set('Error', $err);
                    $this->redirectToAction('VerifyEmail');
                }
                // (নতুন আইডি পাওয়া না গেলে — হওয়ার কথা না)
                pixel_track('CompleteRegistration', ['status' => true, 'content_name' => 'Signup']);
                tempdata_set('Success', t('রেজিস্ট্রেশন সফল হয়েছে! এখন লগইন করুন।', 'Registration successful! Please login.'));
                $this->redirectToAction('Login');
            }
        } catch (Throwable $e) {
            $fail($e->getMessage());
        }
        $fail('Registration failed. Please try again.');
    }

    /** POST /Account/Logout */
    public function Logout_POST(): void
    {
        // এই ডিভাইসের জায়গা খালি — লগআউট করে অন্য ডিভাইসে লগইন করা যাবে
        if (($lu = current_user_id()) !== null) $this->db->ReleaseDevice((int)$lu, device_hash());
        remember_forget();
        session_clear();
        $this->redirectToAction('Login');
    }

    /** GET /Account/Logout — লিংক থেকে লগআউট করলেও কাজ করবে */
    public function Logout(): void
    {
        // এই ডিভাইসের জায়গা খালি — লগআউট করে অন্য ডিভাইসে লগইন করা যাবে
        if (($lu = current_user_id()) !== null) $this->db->ReleaseDevice((int)$lu, device_hash());
        remember_forget();
        session_clear();
        $this->redirectToAction('Login');
    }

    // ============================================================
    // ===== FORGOT / RESET PASSWORD =====
    // ============================================================
    private const RESET_SENT_MSG = 'এই তথ্যের সাথে কোনো অ্যাকাউন্ট থাকলে, তার রেজিস্টার করা ইমেইলে পাসওয়ার্ড রিসেটের লিংক পাঠানো হয়েছে। ইনবক্স চেক করুন — লিংকটা ৩০ মিনিট কাজ করবে।';

    /** GET /Account/ForgotPassword */
    public function ForgotPassword(): void
    {
        if (session_get('UserName') !== null) $this->redirectToAction('Index', 'Home');
        $this->view();
    }

    /** POST /Account/ForgotPassword */
    public function ForgotPassword_POST(): void
    {
        $v = trim((string)input_str('email', ''));
        if ($v === '' || mb_strlen($v) > 200) $this->view('ForgotPassword', null, ['Error' => t('আপনার ইমেইল অথবা Username দিন।', 'Enter your email or username.'), 'Value' => $v]);

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if ($this->db->CountRecentResets(null, $ip, 60) >= 10) {
            $this->view('ForgotPassword', null, ['Error' => t('অনেকবার চেষ্টা করা হয়েছে। ১ ঘণ্টা পর আবার চেষ্টা করুন।', 'Too many attempts. Please try again after 1 hour.'), 'Value' => $v]);
        }

        $mailer = Mailer::fromSettings();
        $failed = null;
        foreach ($this->db->FindUsersForReset($v) as $u) {
            if ($this->db->CountRecentResets((int)$u->Id, null, 60) >= 3) continue;   // এক অ্যাকাউন্টে ঘণ্টায় সর্বোচ্চ ৩টা মেইল
            $token = $this->db->CreatePasswordReset((int)$u->Id, $ip);
            $link = site_public_url() . '/Account/ResetPassword?token=' . $token;
            $name = (string)($u->FullName ?: $u->UserName);
            $site = site_settings()->GetSafeSiteName();
            $html = Mailer::template('পাসওয়ার্ড রিসেট করুন',
                '<p>হ্যালো <b>' . e($name) . '</b>,</p><p>আপনার <b>' . e($site) . '</b> অ্যাকাউন্টের (Username: <b>' . e($u->UserName) . '</b>) পাসওয়ার্ড রিসেট করার অনুরোধ পেয়েছি। নিচের বাটনে ক্লিক করে নতুন পাসওয়ার্ড সেট করুন।</p>',
                'নতুন পাসওয়ার্ড সেট করুন', $link,
                'লিংকটা ৩০ মিনিট পর্যন্ত কাজ করবে এবং একবারই ব্যবহার করা যাবে। আপনি অনুরোধ না করে থাকলে এই ইমেইলটা উপেক্ষা করুন — আপনার পাসওয়ার্ড বদলাবে না।');
            $text = "হ্যালো $name,\n\n$site অ্যাকাউন্টের (Username: {$u->UserName}) পাসওয়ার্ড রিসেট করতে এই লিংকটা খুলুন (৩০ মিনিট কাজ করবে):\n$link\n\nআপনি অনুরোধ না করে থাকলে এই ইমেইলটা উপেক্ষা করুন।";
            $err = null;
            if (!$mailer->send((string)$u->Email, $name, "$site — পাসওয়ার্ড রিসেট", $html, $text, $err)) {
                $failed = $err;
                error_log('[ForgotPassword] mail to user#' . $u->Id . ' failed: ' . $err);
            }
        }
        if ($failed !== null) {
            // ইমেইল পাঠানো যায়নি (SMTP সেট করা নেই/ভুল) — ইউজারকে সাধারণ বার্তা, আসল কারণ লগে
            $this->view('ForgotPassword', null, ['Error' => t('এই মুহূর্তে ইমেইল পাঠানো যাচ্ছে না। কিছুক্ষণ পর চেষ্টা করুন অথবা Helpdesk এ যোগাযোগ করুন।', 'Email cannot be sent right now. Please try again later or contact the Helpdesk.'), 'Value' => $v]);
        }
        tempdata_set('Success', t(self::RESET_SENT_MSG, 'If an account exists with this information, a password reset link has been sent to its registered email. Check your inbox — the link works for 30 minutes.'));
        $this->redirectToAction('ForgotPassword');
    }

    /** GET /Account/ResetPassword?token=... */
    public function ResetPassword(): void
    {
        $token = (string)input_str('token', '');
        $r = $this->db->GetValidPasswordReset($token);
        $this->view(null, null, ['Token' => $token, 'Valid' => $r !== null, 'UserName' => $r->UserName ?? null]);
    }

    /** POST /Account/ResetPassword */
    public function ResetPassword_POST(): void
    {
        $token = (string)input_str('token', '');
        $pw = (string)input_str('password', '');
        $confirm = (string)input_str('confirmPassword', '');
        $r = $this->db->GetValidPasswordReset($token);
        if (!$r) $this->view('ResetPassword', null, ['Token' => $token, 'Valid' => false]);
        $back = fn(string $msg) => $this->view('ResetPassword', null, ['Token' => $token, 'Valid' => true, 'UserName' => $r->UserName, 'Error' => $msg]);
        if (strlen($pw) < 6) $back('পাসওয়ার্ড অন্তত ৬ অক্ষরের হতে হবে।');
        if (strlen($pw) > 128) $back('পাসওয়ার্ড খুব বড়।');
        if ($pw !== $confirm) $back('দুইটা পাসওয়ার্ড মেলেনি।');
        if (!$this->db->CompletePasswordReset((int)$r->ResetId, (int)$r->UserId, $pw)) {
            $this->view('ResetPassword', null, ['Token' => $token, 'Valid' => false]);
        }
        if (!$this->db->IsEmailVerified((int)$r->UserId)) {   // ইমেইলের লিংক খুলেছে = ইমেইল তারই
            $ref = $this->db->MarkEmailVerified((int)$r->UserId);
            if ($ref !== '') $this->creditReferral($ref, (int)$r->UserId, (string)($r->FullName ?: $r->UserName));
        }
        try { $this->db->CreateNotification((int)$r->UserId, 'Password Changed 🔒', 'আপনার পাসওয়ার্ড ইমেইল লিংকের মাধ্যমে পরিবর্তন করা হয়েছে। আপনি না করে থাকলে এখনই Helpdesk এ জানান।', 'warning', '/Helpdesk', 'fa-key'); } catch (Throwable $e) { }
        tempdata_set('Success', t('পাসওয়ার্ড পরিবর্তন হয়েছে! এখন নতুন পাসওয়ার্ড দিয়ে লগইন করুন।', 'Password changed! Now log in with your new password.'));
        $this->redirectToAction('Login');
    }

    // ============================================================
    // ===== EMAIL VERIFICATION (সাইনআপের পর OTP) =====
    // ============================================================
    private const OTP_COOLDOWN = 60;   // সেকেন্ড — আবার কোড পাঠানোর আগে অপেক্ষা

    /** রেফারেল রেকর্ড (বোনাস পরে — প্যাকেজ কিনলে) + রেফারারকে জানানো */
    private function creditReferral(string $code, int $newId, string $fullName, string $src = 'link'): void
    {
        $refId = $this->db->CreditReferral($code, $newId, (string)($_SERVER['REMOTE_ADDR'] ?? ''), $src);
        if ($refId) {
            $bonus = $this->db->ReferralBonusFor($refId);
            $this->db->CreateNotification($refId, 'নতুন রেফারেল 👋', "{$fullName} আপনার রেফারেল লিংক দিয়ে সাইনআপ করেছেন।" . ($bonus > 0 ? " উনি প্যাকেজ কিনলে আপনি ৳{$bonus} বোনাস পাবেন।" : ''), 'info', '/Referral', 'fa-user-plus');
        }
    }

    /** ইমেইলে OTP পাঠায়। ১ মিনিটে একবার, ঘণ্টায় সর্বোচ্চ ৬টা। ব্যর্থ হলে $err এ বাংলা কারণ */
    private function sendOtp(int $uid, ?string &$err): bool
    {
        $since = $this->db->SecondsSinceLastOtp($uid);
        if ($since !== null && $since < self::OTP_COOLDOWN) { $err = 'আগের কোডটা কয়েক সেকেন্ড আগে পাঠানো হয়েছে। ' . (self::OTP_COOLDOWN - $since) . ' সেকেন্ড পর আবার চাইতে পারবেন।'; return false; }
        if ($this->db->CountRecentOtps($uid, 60) >= 6) { $err = 'অনেকবার কোড চাওয়া হয়েছে। ১ ঘণ্টা পর আবার চেষ্টা করুন।'; return false; }
        $u = $this->db->GetUserById($uid);
        if (!$u || is_blank($u->Email)) { $err = 'অ্যাকাউন্টে কোনো ইমেইল নেই। Helpdesk এ যোগাযোগ করুন।'; return false; }
        $code = $this->db->CreateEmailOtp($uid, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $name = (string)($u->FullName ?: $u->UserName);
        $site = site_settings()->GetSafeSiteName();
        $min = Db::OTP_MINUTES;
        $html = Mailer::template('ইমেইল ভেরিফিকেশন কোড',
            '<p>হ্যালো <b>' . e($name) . '</b>,</p><p><b>' . e($site) . '</b> এ সাইনআপ করার জন্য ধন্যবাদ! আপনার ইমেইল ভেরিফাই করতে নিচের কোডটা দিন:</p>'
            . '<p style="text-align:center;margin:22px 0"><span style="display:inline-block;font-size:32px;font-weight:700;letter-spacing:10px;padding:12px 22px;border-radius:12px;background:#E6FAFF;color:#0B1F44;border:1px solid #9BE7FA;font-family:Consolas,monospace">' . $code . '</span></p>',
            null, null,
            "কোডটা {$min} মিনিট কাজ করবে। কাউকে এই কোড বলবেন না — আমরা কখনো কোড চাই না। আপনি সাইনআপ না করে থাকলে এই ইমেইলটা উপেক্ষা করুন।");
        $text = "হ্যালো {$name},\n\n{$site} — আপনার ইমেইল ভেরিফিকেশন কোড: {$code}\n\nকোডটা {$min} মিনিট কাজ করবে। কাউকে এই কোড বলবেন না।";
        $mErr = null;
        if (!Mailer::fromSettings()->send((string)$u->Email, $name, "{$site} — ভেরিফিকেশন কোড {$code}", $html, $text, $mErr)) {
            error_log('[VerifyEmail] mail to user#' . $uid . ' failed: ' . $mErr);
            $err = 'এই মুহূর্তে ইমেইল পাঠানো যাচ্ছে না। একটু পর "আবার কোড পাঠান" চাপুন অথবা Helpdesk এ যোগাযোগ করুন।';
            return false;
        }
        return true;
    }

    private static function maskEmail(string $email): string
    {
        [$a, $d] = array_pad(explode('@', $email, 2), 2, '');
        $keep = mb_substr($a, 0, min(2, mb_strlen($a)));
        return $keep . str_repeat('•', max(2, mb_strlen($a) - mb_strlen($keep))) . ($d !== '' ? '@' . $d : '');
    }

    /** সেশনে থাকা ভেরিফাই-বাকি ইউজার (না থাকলে লগইনে পাঠায়) */
    private function pendingVerifyUser(): Obj
    {
        $uid = (int)(session_get('verify_uid') ?? 0);
        $u = $uid ? $this->db->GetUserById($uid) : null;
        if (!$u || $this->db->IsEmailVerified($uid)) {
            unset($_SESSION['verify_uid']);
            $this->redirectToAction('Login');
        }
        return $u;
    }

    private function verifyView(Obj $u, ?string $error = null): void
    {
        $since = $this->db->SecondsSinceLastOtp((int)$u->Id);
        $this->view('VerifyEmail', null, [
            'Email' => (string)$u->Email, 'Error' => $error,   // পুরো ইমেইল — ভুল ইমেইল দিলে ইউজার যেন বুঝতে পারে (পেজটা শুধু সঠিক পাসওয়ার্ড/রেজিস্ট্রেশনের পর খোলে)
            'Wait' => $since === null ? 0 : max(0, self::OTP_COOLDOWN - $since), 'Minutes' => Db::OTP_MINUTES,
        ]);
    }

    /** GET /Account/VerifyEmail */
    public function VerifyEmail(): void
    {
        if (session_get('UserName') !== null) $this->redirectToAction('Index', 'Home');
        $this->verifyView($this->pendingVerifyUser());
    }

    /** POST /Account/VerifyEmail — কোড যাচাই */
    public function VerifyEmail_POST(): void
    {
        $u = $this->pendingVerifyUser();
        $code = preg_replace('/\D/', '', strtr((string)input_str('code', ''), ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']));
        $res = $this->db->CheckEmailOtp((int)$u->Id, $code);
        if ($res === 'wrong') $this->verifyView($u, 'কোডটা ভুল হয়েছে। ইমেইলে পাঠানো ৬ ডিজিটের কোডটা আবার দেখে দিন।');
        if ($res === 'locked') $this->verifyView($u, 'অনেকবার ভুল কোড দেওয়া হয়েছে। "আবার কোড পাঠান" চেপে নতুন কোড নিন।');
        if ($res === 'expired') $this->verifyView($u, 'কোডের মেয়াদ শেষ। "আবার কোড পাঠান" চেপে নতুন কোড নিন।');

        $ref = $this->db->MarkEmailVerified((int)$u->Id);
        if ($ref !== '') $this->creditReferral($ref, (int)$u->Id, (string)($u->FullName ?: $u->UserName));
        unset($_SESSION['verify_uid']);
        pixel_track('CompleteRegistration', ['status' => true, 'content_name' => 'Email Verified Signup']);
        tempdata_set('Success', t('ইমেইল ভেরিফাই হয়েছে! এখন আপনার Username/Email আর পাসওয়ার্ড দিয়ে লগইন করুন।', 'Email verified! Now log in with your username/email and password.'));
        $ru = session_get('signup_return');
        unset($_SESSION['signup_return']);
        $this->redirectToAction('Login', null, is_local_url($ru) ? ['returnUrl' => $ru] : []);
    }

    /** POST /Account/ResendOtp */
    public function ResendOtp_POST(): void
    {
        $u = $this->pendingVerifyUser();
        $err = null;
        if ($this->sendOtp((int)$u->Id, $err)) tempdata_set('Success', 'নতুন কোড পাঠানো হয়েছে। আগের কোডটা আর কাজ করবে না।');
        else tempdata_set('Error', $err);
        $this->redirectToAction('VerifyEmail');
    }

    // ============================================================
    // ===== এক ডিভাইসে লগইন — নতুন ডিভাইসের জন্য অ্যাডমিনের কাছে অনুরোধ =====
    // ============================================================
    private function deviceUser(): Obj
    {
        $uid = (int)(session_get('dev_uid') ?? 0);
        $u = $uid ? $this->db->GetUserById($uid) : null;
        if (!$u || !device_lock_applies($u->Role)) { unset($_SESSION['dev_uid']); $this->redirectToAction('Login'); }
        return $u;
    }

    /** GET /Account/Device */
    public function Device(): void
    {
        if (session_get('UserName') !== null) $this->redirectToAction('Index', 'Home');
        $u = $this->deviceUser();
        $st = $this->db->CheckLoginDevice((int)$u->Id, device_hash(), device_label(), client_ip());
        $auto = $this->db->DeviceAutoOn();
        // অটো Approve চালু হওয়ার আগে পাঠানো অনুরোধও এখন নিজে থেকে Approve
        if ($st === 'pending' && $auto && $this->autoApproveThisDevice((int)$u->Id)) $st = 'ok';
        if ($st === 'ok') {
            unset($_SESSION['dev_uid']);
            tempdata_set('Success', 'এই ডিভাইস চালু করা হয়েছে — এখন লগইন করুন।');
            $this->redirectToAction('Login');
        }
        $acts = $this->db->GetActiveDevices((int)$u->Id); $act = $acts ? end($acts) : null;
        $this->view(null, null, ['State' => $st, 'Name' => (string)($u->FullName ?: $u->UserName), 'This' => device_label(), 'Auto' => $auto, 'Max' => $this->db->DeviceMax(),
            'Other' => implode(' ও ', array_map(fn($x) => (string)$x->Label, $acts)), 'OtherSeen' => $act ? (string)($act->LastSeenAt ?: $act->CreatedAt) : '',
            'Devs' => array_map(fn($x) => ['label' => (string)$x->Label, 'seen' => (string)($x->LastSeenAt ?: $x->CreatedAt)], $acts)]);
    }

    /** এই ডিভাইসের অপেক্ষায় থাকা অনুরোধ অটো Approve — আগের ডিভাইস লগআউট */
    private function autoApproveThisDevice(int $userId): bool
    {
        $id = (int)$this->db->scalar("SELECT `Id` FROM `UserDevices` WHERE `UserId` = :u AND `DeviceHash` = :h AND `Status` = 'Pending' ORDER BY `Id` DESC LIMIT 1", ['u' => $userId, 'h' => device_hash()]);
        return $id > 0 && $this->db->AutoApproveDevice($id) !== null;
    }

    /** POST /Account/Device (note) — অ্যাডমিনের কাছে অনুরোধ */
    public function Device_POST(): void
    {
        $u = $this->deviceUser();
        if ($this->db->DeviceMax() > 1) $this->redirectToAction('Device');   // ২টা ডিভাইসের নিয়মে ৩য় ডিভাইসের অনুরোধ নেই
        $note = mb_substr(trim(strip_tags((string)input_str('note', ''))), 0, 300);
        $reqId = $this->db->RequestDevice((int)$u->Id, device_hash(), device_label(), client_ip(), $note);
        // ✅ অটো Approve চালু — অ্যাডমিনের অপেক্ষা ছাড়াই এই ডিভাইস চালু, আগের ডিভাইস লগআউট
        if ($this->db->DeviceAutoOn() && $this->db->AutoApproveDevice($reqId)) {
            unset($_SESSION['dev_uid']);
            tempdata_set('Success', $this->db->DeviceMax() > 1 ? 'এই ডিভাইস চালু হয়েছে — সবচেয়ে পুরোনো ডিভাইস থেকে লগআউট করা হয়েছে। এখন লগইন করুন।' : 'এই ডিভাইস চালু হয়েছে — আগের ডিভাইস থেকে লগআউট করা হয়েছে। এখন লগইন করুন।');
            $this->redirectToAction('Login');
        }
        $name = (string)($u->FullName ?: $u->UserName);
        notify_actor((int)$u->Id);
            foreach ($this->db->GetAdmins() as $a) {
            $this->db->CreateNotification((int)$a->Id, '📱 নতুন ডিভাইসে লগইনের অনুরোধ', "$name ({$u->Role}) " . device_label() . ' থেকে লগইন করতে চান' . ($note !== '' ? " — \"$note\"" : '') . '।', 'info', '/Admin/Devices', 'fa-mobile-screen');
        }
        tempdata_set('Success', 'অনুরোধ পাঠানো হয়েছে। অ্যাডমিন Accept করলে এই ডিভাইস থেকে লগইন করতে পারবেন — আগের ডিভাইস থেকে তখন লগআউট হয়ে যাবে।');
        $this->redirectToAction('Device');
    }
}
