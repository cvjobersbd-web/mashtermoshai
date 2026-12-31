<?php
/** Content Creator প্রোগ্রাম — /Creator (অফারের পেজ + আবেদন)। অ্যাকাউন্ট থাকলেই আবেদন করা যায়, প্যাকেজ লাগে না */
class CreatorController extends Controller
{
    public const TYPES = CREATOR_TYPES;
    public const FREQ = CREATOR_FREQ;

    /** GET /Creator */
    public function Index(): void
    {
        $uid = current_user_id() ?? 0;
        $app = null;
        if ($uid > 0) { try { $app = $this->db->GetCreatorApp($uid); } catch (Throwable $e) { error_log('[creator] ' . $e->getMessage()); } }
        $this->view(null, $app, ['LoggedIn' => $uid > 0, 'IsAdmin' => is_admin()]);
    }

    /** POST /Creator/Apply — subject, types[], frequency, link, about */
    public function Apply_POST(): void
    {
        $uid = current_user_id() ?? 0;
        if ($uid <= 0) json_response(['success' => false, 'message' => 'আবেদন করতে আগে লগইন করুন।']);
        $old = $this->db->GetCreatorApp($uid);
        if ($old && in_array($old->Status, ['Pending', 'Approved'], true))
            json_response(['success' => false, 'message' => $old->Status === 'Pending' ? 'আপনার আবেদন যাচাইয়ের অপেক্ষায় আছে।' : 'আপনি ইতিমধ্যে Content Creator।']);

        $subject = trim(preg_replace('/\s+/u', ' ', (string)input_str('subject', '')));
        $types = ['reels', 'live', 'recorded'];   // প্রোগ্রামের নিয়ম: প্রতিদিন রিল, সপ্তাহে ৩ লাইভ, ৪ রেকর্ডেড
        $freq = 'rule';
        $agree = (string)input_str('agree', '') === '1';
        $link = trim((string)input_str('link', ''));
        $about = trim((string)input_str('about', ''));
        $err = [];
        if (mb_strlen($subject) < 2 || mb_strlen($subject) > 150) $err[] = 'কোন বিষয়ে কনটেন্ট বানাবেন লিখুন।';
        if (!$agree) $err[] = 'প্রতি সপ্তাহের কনটেন্টের নিয়ম মানতে পারবেন — এই ঘরে টিক দিন।';
        if ($link !== '' && (mb_strlen($link) > 300 || !preg_match('~^https?://\S+$~i', $link))) $err[] = 'নমুনা লিংকটা ঠিক নেই (https:// দিয়ে শুরু হবে)।';
        if (mb_strlen($about) < 20) $err[] = 'নিজের সম্পর্কে অন্তত এক-দুই লাইন লিখুন।';
        if (mb_strlen($about) > 1000) $err[] = 'নিজের সম্পর্কে ১০০০ অক্ষরের মধ্যে লিখুন।';
        if ($err) json_response(['success' => false, 'message' => implode(' ', $err)]);

        $this->db->CreateCreatorApp($uid, ['subject' => $subject, 'types' => implode(',', $types), 'frequency' => $freq, 'link' => $link, 'about' => $about]);
        try { $this->db->CreateNotification($uid, 'Content Creator আবেদন জমা হয়েছে', 'আপনার আবেদন আমরা পেয়েছি। যাচাই করে শিগগিরই জানানো হবে।', 'info', '/Creator', 'fa-photo-film'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => 'আবেদন জমা হয়েছে! যাচাই করে আমরা আপনাকে জানাব।']);
    }

    /** GET /Creator/Live?id= — লাইভ কোর্সের আবেদন (Approved Creator) + আমার লাইভ কোর্সগুলো */
    public function Live(): void
    {
        $uid = current_user_id() ?? 0;
        if ($uid <= 0) redirect('/Account/Login?returnUrl=' . rawurlencode('/Creator/Live'));
        if (!can_post_reel($uid)) redirect('/Creator');
        $id = (int)input_int('id', 0);
        $edit = $id ? $this->db->GetCourse($id) : null;
        if ($id && (!$edit || !$edit->CreatorApp || (int)$edit->TeacherId !== $uid || !in_array($edit->AppStatus, ['Pending', 'Rejected'], true))) redirect('/Creator/Live');
        $this->view(null, $edit, ['Apps' => $this->db->GetCreatorLives($uid), 'Week' => $this->db->CreatorLiveWeek($uid)]);
    }

    /** POST /Creator/Live (id, title, description, maxStudents, classMin) */
    public function Live_POST(): void
    {
        $fail = fn(string $m, string $f = '') => json_response(['success' => false, 'message' => $m, 'field' => $f]);
        $uid = current_user_id() ?? 0;
        if ($uid <= 0) $fail('আগে লগইন করুন।');
        if (!can_post_reel($uid)) $fail('লাইভ কোর্সের আবেদন করতে পারেন শুধু Approved Content Creator রা।');
        $id = (int)input_int('id', 0);
        if ($id) {
            $c = $this->db->GetCourse($id);
            if (!$c || !$c->CreatorApp || (int)$c->TeacherId !== $uid) $fail('আবেদনটি পাওয়া যায়নি।');
            if (!in_array($c->AppStatus, ['Pending', 'Rejected'], true)) $fail('Approve হওয়ার পর আবেদন বদলানো যায় না।');
        } elseif (count(array_filter($this->db->GetCreatorLives($uid), fn($a) => $a->AppStatus === 'Pending')) >= 3) {
            $fail('আপনার ৩টা আবেদন যাচাইয়ের অপেক্ষায় আছে — অ্যাডমিন দেখার পর নতুন আবেদন করুন।');
        }
        $title = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)input_str('title', '')))), 0, 150);
        if (mb_strlen($title) < 5) $fail('কী নিয়ে ক্লাস করাবেন লিখুন (অন্তত ৫ অক্ষর)।', 'title');
        $desc = trim(preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", strip_tags((string)input_str('description', '')))));
        if (mb_strlen($desc) > 4000) $fail('বিবরণ ৪০০০ অক্ষরের মধ্যে লিখুন।', 'description');
        $max = (int)input_int('maxStudents', 0);
        if ($max < 1 || $max > 500) $fail('কতজন স্টুডেন্ট থাকবে — ১ থেকে ৫০০ এর মধ্যে দিন।', 'maxStudents');
        $min = (int)input_int('classMin', 0);
        if ($min < 30 || $min > 300) $fail('লাইভ ক্লাস কত ঘণ্টার হবে বাছাই করুন।', 'classMin');
        $this->db->SaveCreatorLive($id, $uid, ['Title' => $title, 'Description' => $desc !== '' ? '<p>' . nl2br(e($desc), false) . '</p>' : null, 'MaxStudents' => $max, 'ClassMin' => $min]);
        $who = (string)(session_get('UserFullName') ?: session_get('UserName'));
        foreach ($this->db->GetAdmins() as $a) { try { $this->db->CreateNotification((int)$a->Id, '📡 Content Creator এর লাইভ কোর্সের আবেদন', "$who “{$title}” নিয়ে লাইভ কোর্স করাতে চান — দেখে জন প্রতি ফি বসিয়ে Approve করুন।", 'info', '/Admin/LiveApps?s=Pending', 'fa-tower-broadcast'); } catch (Throwable $e) { } }
        json_response(['success' => true, 'message' => 'আবেদন অ্যাডমিনের কাছে পাঠানো হয়েছে!', 'redirect' => '/Creator/Live?sent=1']);
    }
}
