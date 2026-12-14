<?php
/** Content Creator প্রোগ্রাম — /Creator (অফারের পেজ + আবেদন) */
class CreatorController extends Controller
{
    public const TYPES = CREATOR_TYPES;
    public const FREQ = CREATOR_FREQ;

    /** সাবস্ক্রাইবার কিনা: টিচারের চালু Subscription অথবা শিক্ষার্থীর চালু প্যাকেজ */
    private function isSubscriber(int $uid): bool
    {
        if ($uid <= 0) return false;
        try { if ($this->db->GetActiveTeacherSubscription($uid)) return true; } catch (Throwable $e) { }
        try { if (student_has_package($uid)) return true; } catch (Throwable $e) { }
        return false;
    }

    /** GET /Creator */
    public function Index(): void
    {
        $uid = current_user_id() ?? 0;
        $app = null;
        if ($uid > 0) { try { $app = $this->db->GetCreatorApp($uid); } catch (Throwable $e) { error_log('[creator] ' . $e->getMessage()); } }
        $this->view(null, $app, ['LoggedIn' => $uid > 0, 'Subscriber' => $this->isSubscriber($uid), 'IsAdmin' => is_admin()]);
    }

    /** POST /Creator/Apply — subject, types[], frequency, link, about */
    public function Apply_POST(): void
    {
        $uid = current_user_id() ?? 0;
        if ($uid <= 0) json_response(['success' => false, 'message' => 'আবেদন করতে আগে লগইন করুন।']);
        if (!$this->isSubscriber($uid)) json_response(['success' => false, 'message' => 'এই সুযোগ শুধু সাবস্ক্রাইবারদের জন্য — আগে একটা প্যাকেজ নিন।']);
        $old = $this->db->GetCreatorApp($uid);
        if ($old && in_array($old->Status, ['Pending', 'Approved'], true))
            json_response(['success' => false, 'message' => $old->Status === 'Pending' ? 'আপনার আবেদন যাচাইয়ের অপেক্ষায় আছে।' : 'আপনি ইতিমধ্যে Content Creator।']);

        $subject = trim(preg_replace('/\s+/u', ' ', (string)input_str('subject', '')));
        $types = array_values(array_intersect(array_keys(self::TYPES), (array)($_POST['types'] ?? [])));
        $freq = (string)input_str('frequency', '');
        $link = trim((string)input_str('link', ''));
        $about = trim((string)input_str('about', ''));
        $err = [];
        if (mb_strlen($subject) < 2 || mb_strlen($subject) > 150) $err[] = 'কোন বিষয়ে কনটেন্ট বানাবেন লিখুন।';
        if (!$types) $err[] = 'কী ধরনের কনটেন্ট বানাবেন, অন্তত একটা বাছাই করুন।';
        if (!isset(self::FREQ[$freq])) $err[] = 'সপ্তাহে কয়টা কনটেন্ট দিতে পারবেন বাছাই করুন।';
        if ($link !== '' && (mb_strlen($link) > 300 || !preg_match('~^https?://\S+$~i', $link))) $err[] = 'নমুনা লিংকটা ঠিক নেই (https:// দিয়ে শুরু হবে)।';
        if (mb_strlen($about) < 20) $err[] = 'নিজের সম্পর্কে অন্তত এক-দুই লাইন লিখুন।';
        if (mb_strlen($about) > 1000) $err[] = 'নিজের সম্পর্কে ১০০০ অক্ষরের মধ্যে লিখুন।';
        if ($err) json_response(['success' => false, 'message' => implode(' ', $err)]);

        $this->db->CreateCreatorApp($uid, ['subject' => $subject, 'types' => implode(',', $types), 'frequency' => $freq, 'link' => $link, 'about' => $about]);
        try { $this->db->CreateNotification($uid, 'Content Creator আবেদন জমা হয়েছে', 'আপনার আবেদন আমরা পেয়েছি। যাচাই করে শিগগিরই জানানো হবে।', 'info', '/Creator', 'fa-photo-film'); } catch (Throwable $e) { }
        json_response(['success' => true, 'message' => 'আবেদন জমা হয়েছে! যাচাই করে আমরা আপনাকে জানাব।']);
    }
}
