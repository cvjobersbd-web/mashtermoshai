<?php
/**
 * ঠিকানার লেখা থেকে জেলা বের করা (অ্যাডমিন → জেলাভিত্তিক শিক্ষার্থী)।
 * ক্রম: জেলার নাম (বাংলা/ইংরেজি/পুরোনো বানান) → শহরের পরিচিত এলাকা (Mirpur, Uttara …) → উপজেলার নাম।
 * একাধিক জেলার নাম থাকলে বিভাগের নাম (যেমন "…Dinajpur, Rangpur") বাদ দিয়ে প্রথমটা নেওয়া হয়।
 */

const DG_DIVISIONS = ['Dhaka', 'Chattogram', 'Khulna', 'Rajshahi', 'Barishal', 'Sylhet', 'Rangpur', 'Mymensingh'];

function dg_norm(string $s): string
{
    $s = mb_strtolower($s);
    $s = strtr($s, ['ী' => 'ি', 'ূ' => 'ু', 'ড়' => 'ড়', 'য়' => 'য়', '’' => "'", '`' => "'"]);
    $s = preg_replace('/(?<=[a-z])g[ao]n?j\b/u', 'ganj', $s);   // munshigonj / munsigoj → munshiganj
    return preg_replace('/\s+/u', ' ', $s);
}

/** @return array{0: array, 1: array, 2: array} [জেলার নাম, এলাকা, উপজেলা] — প্রতিটা [needle => district] */
function dg_index(): array
{
    static $ix = null;
    if ($ix !== null) return $ix;
    $dist = []; $area = []; $upa = [];
    $alias = ['Chattogram' => ['chittagong', 'ctg', 'চট্টগ্রাম'], 'Cumilla' => ['comilla'], 'Barishal' => ['barisal', 'বরিশাল'], 'Jashore' => ['jessore', 'যশোর'],
        'Bogura' => ['bogra', 'বগুড়া'], "Cox's Bazar" => ['coxs bazar', 'cox bazar', 'coxsbazar', 'cox’s bazar'], 'Chapainawabganj' => ['chapai nawabganj', 'chapainababganj', 'chapai'],
        'Jhalokathi' => ['jhalokati', 'jhalakathi'], 'Netrokona' => ['netrakona'], 'Moulvibazar' => ['maulvibazar', 'moulvi bazar', 'moulovibazar'],
        'Kishoreganj' => ['kishorganj'], 'Brahmanbaria' => ['b.baria', 'brahmmanbaria'], 'Khagrachhari' => ['khagrachari'], 'Narsingdi' => ['narsindi', 'norsingdi'],
        'Lakshmipur' => ['laksmipur'], 'Panchagarh' => ['panchagar'], 'Thakurgaon' => ['thakurgao', 'ঠাকুরগাও'], 'Sirajganj' => ['shirajganj'], 'Habiganj' => ['hobiganj'],
        'Shariatpur' => ['sariatpur'], 'Gopalganj' => ['gopalgonj'], 'Chuadanga' => ['chuadanga'], 'Rangamati' => ['rangamati'], 'Dhaka' => ['ঢাকা']];
    foreach (bd_upazilas() as $d => $info) {
        $dist[dg_norm($d)] = $d;
        if (!empty($info['bn'])) $dist[dg_norm($info['bn'])] = $d;
        foreach ($alias[$d] ?? [] as $a) $dist[dg_norm($a)] = $d;
    }
    // শহরের এলাকা (সাইটের লোকেশন তালিকা + ঢাকার আরও কিছু পরিচিত এলাকা)
    $more = ['Dhaka' => ['Azimpur', 'Hazaribagh', 'Hazaribag', 'Kellarmor', 'Dholairpar', 'Kamrangirchar', 'Pallabi', 'Kafrul', 'Cantonment', 'Shahbag', 'Nilkhet',
        'Mugda', 'Demra', 'Shantinagar', 'Moghbazar', 'Mogbazar', 'Lalmatia', 'Kalabagan', 'Gendaria', 'Sutrapur', 'Bangshal', 'Chawkbazar Dhaka', 'Paltan', 'Segunbagicha',
        'Kakrail', 'Ramna', 'Eskaton', 'Kawran Bazar', 'Karwan Bazar', 'Panthapath', 'Agargaon', 'Sher-e-Bangla Nagar', 'Adabor', 'Shekhertek', 'Baridhara', 'Niketon',
        'Aftabnagar', 'Merul', 'Beraid', 'Dakshinkhan', 'Uttarkhan', 'Turag', 'Ashkona', 'Kuril', 'Notun Bazar', 'Shahjadpur', 'Mohammadpur', 'Jigatola', 'Kathalbagan',
        'Lalbag', 'Basabo', 'Sabujbagh', 'Shahjahanpur', 'Goran', 'Mohanagar', 'Rayer Bazar', 'Shankar', 'Dhaka University', 'Dhaka College', 'Kamalapur', 'Arambagh',
        'Fakirapool', 'Siddheswari', 'Wari', 'Tikatuli', 'Narinda', 'Postogola', 'Shyampur', 'Kadamtali', 'Matuail', 'Sarulia', 'Konapara', 'Dhamrai'],
        'Chattogram' => ['Kalurghat', 'Bayezid', 'Oxygen', 'Hathazari', 'Sitakunda', 'Raozan']];
    $amb = [];
    $add = function (array &$map, string $name, string $d) use (&$amb) {
        $k = dg_norm(trim(preg_replace('/\s*\(.*\)$/', '', $name)));
        if (mb_strlen($k) < 4 || str_contains($k, 'sadar') || str_contains($k, 'সদর')) return;
        if (isset($map[$k]) && $map[$k] !== $d) $amb[$k] = true;
        $map[$k] = $d;
    };
    foreach (tuition_options()['locations'] as $d => $areas) foreach ((array)$areas as $a) $add($area, (string)$a, $d);
    foreach ($more as $d => $list) foreach ($list as $a) $add($area, $a, $d);
    foreach (bd_upazilas() as $d => $info) foreach ($info['up'] ?? [] as $u) { $add($upa, (string)$u[0], $d); if (!empty($u[1])) $add($upa, (string)$u[1], $d); }
    foreach ($amb as $k => $_) { unset($area[$k], $upa[$k]); }
    foreach ($area as $k => $_) unset($upa[$k]);          // একই নাম এলাকা আর উপজেলা দুই জায়গায় → এলাকাই ধরা
    foreach ($dist as $k => $_) { unset($area[$k], $upa[$k]); }
    return $ix = [$dist, $area, $upa];
}

/** লেখায় needle কোথায় আছে (ইংরেজি হলে পুরো শব্দ মিলতে হবে) — না থাকলে -1 */
function dg_pos(string $hay, string $needle): int
{
    if (preg_match('/^[\x20-\x7e]+$/', $needle)) {
        if (preg_match('/(?<![a-z])' . preg_quote($needle, '/') . '(?![a-z])/u', $hay, $m, PREG_OFFSET_CAPTURE)) return (int)$m[0][1];
        return -1;
    }
    $p = mb_strpos($hay, $needle);
    return $p === false ? -1 : (int)$p;
}

/** ঠিকানার লেখা → জেলার নাম (Dhaka, Dinajpur …) বা '' */
function guess_district(string $text): string
{
    $t = dg_norm(trim($text));
    if ($t === '') return '';
    [$dist, $area, $upa] = dg_index();
    $hits = [];
    foreach ($dist as $k => $d) { $p = dg_pos($t, $k); if ($p >= 0 && (!isset($hits[$d]) || $p < $hits[$d])) $hits[$d] = $p; }
    if ($hits) {
        if (count($hits) > 1) {
            $nonDiv = array_diff_key($hits, array_flip(DG_DIVISIONS));
            if ($nonDiv) $hits = $nonDiv;
        }
        asort($hits);
        return (string)array_key_first($hits);
    }
    foreach ([$area, $upa] as $map) {
        $best = ''; $bp = PHP_INT_MAX;
        foreach ($map as $k => $d) { $p = dg_pos($t, $k); if ($p >= 0 && $p < $bp) { $bp = $p; $best = $d; } }
        if ($best !== '') return $best;
    }
    return '';
}
