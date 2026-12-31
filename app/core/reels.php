<?php
/**
 * রিল — Content Creator এর ভিডিও (১০ মিনিট পর্যন্ত) সরাসরি এই সার্ভারে জমা হয়।
 * ব্রাউজার ৮ MB টুকরায় পাঠায়, তাই PHP এর আপলোড সীমা (64MB) লাগে না, আর নেট কেটে গেলে যেখানে থেমেছে সেখান থেকে চলে।
 * চলমান আপলোড: app/storage/reels (ওয়েব থেকে খোলা যায় না) → পোস্ট হলে uploads/reels/{id}.mp4, কভার {id}.jpg
 */
const REEL_MAX_SIZE = 1073741824;          // একটা রিল সর্বোচ্চ ১ GB
const REEL_MAX_SECONDS = 630;              // ১০ মিনিট (+ একটু ছাড়)
const REEL_TOTAL_MAX = 37580963840;        // সব রিল মিলিয়ে ৩৫ GB — হোস্টিংয়ের বাকি জায়গা মূল সাইটের জন্য খালি থাকে
const REEL_CHUNK = 8388608;
const REEL_PER_DAY = 5;

function reel_dir(bool $public): string
{
    $d = APP_ROOT . ($public ? '/uploads/reels' : '/app/storage/reels');
    if (!is_dir($d)) {
        @mkdir($d, $public ? 0755 : 0750, true);
        if (!$public && !is_file(APP_ROOT . '/app/storage/.htaccess')) @file_put_contents(APP_ROOT . '/app/storage/.htaccess', "Require all denied\n");
    }
    return $d;
}

function reel_id_ok(string $id, ?int $userId = null): bool
{
    return (bool)preg_match('/^(\d{1,10})_[0-9a-f]{32}\z/', $id, $m) && ($userId === null || (int)$m[1] === $userId);
}

function reel_media_url(string $id, string $ext = 'mp4'): string { return '/uploads/reels/' . $id . '.' . $ext; }

/** Approved Content Creator (অথবা অ্যাডমিন) রিল দিতে পারে */
function can_post_reel(?int $userId): bool
{
    if ($userId === null) return false;
    if (is_admin()) return true;
    try { $a = db()->GetCreatorApp($userId); } catch (Throwable $e) { return false; }
    return $a !== null && $a->Status === 'Approved';
}

/** চলমান আপলোডের ফাইল — নামেই মোট সাইজ থাকে: {id}.{size} */
function reel_part(string $id): ?string
{
    return reel_id_ok($id) ? (glob(reel_dir(false) . '/' . $id . '.*')[0] ?? null) : null;
}

function reel_part_size(string $part): int { return (int)substr(strrchr($part, '.'), 1); }

/** নতুন আপলোড শুরু → id, জায়গা না থাকলে null */
function reel_start(int $userId, int $size): ?string
{
    $dir = reel_dir(false); $used = 0;
    foreach (glob($dir . '/*') ?: [] as $f) {
        // এই ইউজারের আগের অসমাপ্ত আপলোড আর ২৪ ঘণ্টার পুরোনোগুলো বাদ
        if (str_starts_with(basename($f), $userId . '_') || filemtime($f) < time() - 86400) @unlink($f);
        else $used += reel_part_size($f);
    }
    foreach (glob(reel_dir(true) . '/*') ?: [] as $f) $used += (int)filesize($f);
    if ($used + $size > REEL_TOTAL_MAX) return null;
    $id = $userId . '_' . bin2hex(random_bytes(16));
    return @touch("$dir/$id.$size") ? $id : null;
}

/** একটা টুকরা যোগ → এখন পর্যন্ত কত বাইট এসেছে ($off না মিললে কিছু লেখা হয় না); লেখা না গেলে null */
function reel_append(string $part, int $off, string $chunkFile): ?int
{
    $f = @fopen($part, 'r+b');
    if (!$f || !flock($f, LOCK_EX)) return null;
    $have = (int)fstat($f)['size']; $n = (int)filesize($chunkFile);
    if ($off !== $have || $have + $n > reel_part_size($part)) { fclose($f); return $have; }
    fseek($f, $have);
    $in = fopen($chunkFile, 'rb');
    $w = stream_copy_to_stream($in, $f);
    fclose($in);
    $ok = fflush($f) && $w === $n;
    if (!$ok) ftruncate($f, $have);
    fclose($f);
    return $ok ? $have + $n : null;
}

/** MP4 / MOV এর ভেতরের তথ্য [w, h, dur] — সঠিক ভিডিও না হলে null */
function reel_probe(string $file): ?array
{
    $f = fopen($file, 'rb'); $end = (int)filesize($file); $moov = null; $first = true;
    for ($pos = 0; $pos + 8 <= $end;) {
        fseek($f, $pos); $h = (string)fread($f, 16);
        if (strlen($h) < 8) break;
        $len = unpack('N', $h)[1]; $type = substr($h, 4, 4); $hd = 8;
        if ($first && !in_array($type, ['ftyp', 'moov', 'mdat', 'wide', 'free', 'skip'], true)) break;
        $first = false;
        if ($len === 1 && strlen($h) === 16) { $len = unpack('J', substr($h, 8))[1]; $hd = 16; } elseif ($len === 0) $len = $end - $pos;
        if ($len < $hd || $pos + $len > $end) break;
        if ($type === 'moov') { if ($len <= 33554432) { fseek($f, $pos + $hd); $moov = (string)stream_get_contents($f, $len - $hd); } break; }
        $pos += $len;
    }
    fclose($f);
    if ($moov === null) return null;
    $boxes = function (string $b): array {
        $out = [];
        for ($p = 0, $n = strlen($b); $p + 8 <= $n;) {
            $l = unpack('N', $b, $p)[1]; if ($l < 8 || $p + $l > $n) break;
            $out[] = [substr($b, $p + 4, 4), substr($b, $p + 8, $l - 8)]; $p += $l;
        }
        return $out;
    };
    $dur = 0.0; $w = $h = 0;
    foreach ($boxes($moov) as [$t, $b]) {
        if ($t === 'mvhd' && strlen($b) >= 32) {
            $v1 = ord($b[0]) === 1;
            $ts = unpack('N', $b, $v1 ? 20 : 12)[1]; $d = $v1 ? unpack('J', $b, 24)[1] : unpack('N', $b, 16)[1];
            if ($ts > 0) $dur = $d / $ts;
        } elseif ($t === 'trak' && !$w) {
            $tk = null; $isVideo = false;
            foreach ($boxes($b) as [$t2, $b2]) {
                if ($t2 === 'tkhd') $tk = $b2;
                if ($t2 === 'mdia') foreach ($boxes($b2) as [$t3, $b3]) if ($t3 === 'hdlr' && substr($b3, 8, 4) === 'vide') $isVideo = true;
            }
            if ($isVideo && $tk !== null && strlen($tk) >= 84) {
                $m = strlen($tk) - 44;   // শেষ ৪৪ বাইট: ঘোরানোর matrix (36) + চওড়া (4) + উঁচু (4)
                $w = unpack('N', $tk, $m + 36)[1] >> 16; $h = unpack('N', $tk, $m + 40)[1] >> 16;
                if (unpack('N', $tk, $m)[1] === 0 && unpack('N', $tk, $m + 4)[1] !== 0) [$w, $h] = [$h, $w];   // ফোন ঘোরানো ভিডিও
            }
        }
    }
    return $w > 0 && $h > 0 ? ['w' => $w, 'h' => $h, 'dur' => $dur] : null;
}

/** আপলোড শেষ → যাচাই করে uploads/reels এ রাখা। @return array|string [w, h] অথবা সমস্যার বার্তা */
function reel_publish(string $id): array|string
{
    $part = reel_part($id);
    if ($part === null) return is_file(reel_dir(true) . "/$id.mp4") ? 'এই রিলটি আগেই পোস্ট হয়েছে — My Posts এ দেখুন।' : 'রিলটি পাওয়া যায়নি — আবার আপলোড করুন।';
    clearstatcache(true, $part);
    if ((int)filesize($part) !== reel_part_size($part)) return 'আপলোড শেষ হয়নি — আবার চেষ্টা করুন।';
    $v = reel_probe($part);
    if (!$v) { @unlink($part); return 'ফাইলটি সঠিক ভিডিও নয় — অন্য MP4 বা MOV ভিডিও দিন।'; }
    if ($v['dur'] > REEL_MAX_SECONDS) { @unlink($part); return 'রিল সর্বোচ্চ ১০ মিনিটের হতে পারে।'; }
    $dest = reel_dir(true) . "/$id.mp4";
    if (!@rename($part, $dest)) return 'ভিডিও সেভ করা যায়নি — আবার চেষ্টা করুন।';
    @chmod($dest, 0644);
    return $v;
}

function reel_delete(string $id): void
{
    if (reel_id_ok($id)) foreach (['mp4', 'jpg'] as $x) delete_upload(reel_media_url($id, $x));
}
