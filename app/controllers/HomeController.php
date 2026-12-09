<?php
class HomeController extends Controller
{
    /** নতুন হিরোর ডান পাশের ছবি (শিক্ষক-শিক্ষার্থী) */
    public const HERO_IMAGE = 'https://i.ibb.co.com/tMC8kk2L/Teacher-and-Student-Study-Session.png';

    public function Index(): void
    {
        // নতুন হিরো ডিজাইন: একবারই হিরো ছবিটা নতুন ইলাস্ট্রেশনে বদলে দেওয়া হয় (পরে অ্যাডমিন Settings → Home Page → Hero Images থেকে বদলাতে পারবেন)
        try {
            if (($this->db->GetSiteContent(['hero_v2' => ''])['hero_v2'] ?? '') === '') {
                $hs = $this->db->GetSiteSettings();
                $hs->HeroImageUrls = self::HERO_IMAGE;
                if ($this->db->SaveSiteSettings($hs)) $this->db->SaveSiteContent(['hero_v2' => '1']);
            }
        } catch (Throwable $e) { error_log('[hero_v2] ' . $e->getMessage()); }
        try {
            $settings = $this->db->GetSiteSettings();
            $homeTuitions = $this->db->GetHomePageTuitionPosts(3);
        } catch (Throwable $e) {
            $settings = new SiteSettings();
            $homeTuitions = [];
        }
        // হোম পেজের নতুন সেকশন — প্রতিটা আলাদা try, যাতে একটায় সমস্যা হলে পুরো পেজ না ভাঙে
        $homeCats = [];
        try {
            // প্রত্যেক গ্রুপ থেকে পালা করে নিয়ে ৮টা ক্যাটাগরি (যাতে বিভিন্ন ধরনের দেখায়)
            $activeGroups = $this->db->GetCategoryGroups(true);
            // অ্যাডমিন বাছাই করে দিলে সেগুলোই (ক্রম অনুযায়ী, শুধু চালু থাকা গুলো)
            $picked = function_exists('home_category_ids') ? home_category_ids() : [];
            if ($picked) {
                $byId = [];
                foreach ($activeGroups as $g) foreach ($g->Categories as $c) $byId[$c->Id] = $c;
                foreach ($picked as $pid) if (isset($byId[$pid])) $homeCats[] = $byId[$pid];
            }
            $lists = $homeCats ? [] : array_values(array_filter(array_map(fn($g) => $g->Categories, $activeGroups)));
            $seenNames = [];
            for ($i = 0; count($homeCats) < 8 && $lists; $i++) {
                $any = false;
                foreach ($lists as $l) {
                    if (!isset($l[$i])) continue;
                    $any = true;
                    $key = mb_strtolower($l[$i]->Name);   // একই নাম দুই গ্রুপে থাকলে একবারই
                    if (isset($seenNames[$key])) continue;
                    $seenNames[$key] = true; $homeCats[] = $l[$i];
                    if (count($homeCats) >= 8) break;
                }
                if (!$any) break;
            }
        } catch (Throwable $e) { error_log('[Home categories] ' . $e->getMessage()); }
        $homeFeed = [];
        try { $homeFeed = $this->db->GetEduFeed(null, null, 3); } catch (Throwable $e) { error_log('[Home feed] ' . $e->getMessage()); }
        $homePkgs = ['Teacher' => [], 'Student' => []];
        $studentFree = false;
        try {
            $homePkgs = ['Teacher' => $this->db->GetPackages('Teacher', true), 'Student' => $this->db->GetPackages('Student', true)];
            $studentFree = (bool)($this->db->PaymentRules()['studentFree'] ?? false);
        } catch (Throwable $e) { error_log('[Home packages] ' . $e->getMessage()); }

        $this->view(null, null, ['SiteSettings' => $settings, 'HomeTuitions' => $homeTuitions,
            'HomeCategories' => $homeCats, 'HomeFeed' => $homeFeed, 'HomePackages' => $homePkgs, 'StudentFree' => $studentFree]);
    }

    /** /Home/Counts — প্রোমো পেজের জন্য শুধু মোট সংখ্যা (হোম পেজের একই হিসাব), কারো ব্যক্তিগত তথ্য না */
    public function Counts(): void
    {
        $n = ['all' => 0, 'tch' => 0, 'stu' => 0];
        try {
            foreach (db()->all("SELECT `Role`, COUNT(*) AS N FROM `Users` GROUP BY `Role`") as $r) {
                $n['all'] += (int)$r->N;
                if ($r->Role === 'Teacher') $n['tch'] += (int)$r->N;
                elseif ($r->Role !== 'Admin') $n['stu'] += (int)$r->N;
            }
        } catch (Throwable $e) { error_log('[home counts] ' . $e->getMessage()); http_response_code(503); }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Access-Control-Allow-Origin: *');
            header('Cache-Control: public, max-age=300');
            header('X-Robots-Tag: noindex');
        }
        echo json_encode($n);
        exit;
    }

    public function Privacy(): void { $this->view(); }

    /** শর্তাবলি (Terms of Service) */
    public function Terms(): void { $this->view(); }

    /** রিফান্ড নীতি (Refund Policy) */
    public function Refund(): void { $this->view(); }

    // আগে এই দুইটা Privacy পেজই দেখাত (একই লেখা দুই ঠিকানায় — SEO তে খারাপ) — এখন সঠিক পেজে পাঠায়
    public function About(): void { header('Location: /', true, 301); exit; }

    public function Contact(): void { header('Location: /Helpdesk/Contact', true, 301); exit; }

    public function Error(): void
    {
        header('Cache-Control: no-store, no-cache');
        $this->view('Shared/Error', obj(['RequestId' => bin2hex(random_bytes(4))]));
    }
}
