<?php
/**
 * চ্যাট (মেসেঞ্জারের মতো) — বাঁয়ে চ্যাটের তালিকা, ডানে কথোপকথন।
 * মেসেজগুলো JS দিয়ে textContent হিসেবে বসে, তাই কারো লেখা HTML/স্ক্রিপ্ট হিসেবে চলে না।
 */
$threads = is_array($Model) ? $Model : [];
$cur = $ViewBag->Current;
$closed = !empty($ViewBag->Closed);
$ViewData['Title'] = 'Messages';
$ViewData['FullTitle'] = ($cur ? $cur->OtherName . ' — ' : '') . 'Messages | মাষ্টার মশাই';
$ViewData['Robots'] = 'noindex, nofollow';
$role = current_role();
$isSuper = !empty($ViewBag->IsSuper);
$adminChat = $cur && !empty($cur->AdminChat);
$locked = $cur && !empty($cur->Locked);
$lockKind = $cur ? (string)($cur->LockKind ?? '') : '';   // 'teacher' | 'student' | ''
$studentBlock = $ViewBag->StudentBlock ?? null;            // [message, link, linkText] — শিক্ষার্থী এখন পাঠাতে পারবে না
$freeLeft = $ViewBag->FreeLeft ?? null;                    // প্যাকেজ ছাড়া আর কয়টা মেসেজ
$card = $ViewBag->Card ?? null;
$livePkg = !empty($ViewBag->LivePkg);
$liveReq = $ViewBag->LiveReq ?? null;                      // অ্যাডমিনের কাছে চলমান লাইভ ক্লাসের রিকোয়েস্ট
$liveMin = (int)($ViewBag->LiveMin ?? 0);                  // অনুমতিতে কত মিনিট বাকি
$livePrem = !empty($ViewBag->LivePrem);
$teacherPkg = !empty($ViewBag->TeacherPkg);
$canFind = !empty($ViewBag->CanFind);
$curSub = '';
if ($cur && $cur->Kind !== 'grp') $curSub = $card && ($card['code'] ?? '') !== '' ? 'Teacher ID: ' . $card['code'] : (($cur->OtherUser ?? '') !== '' ? '@' . $cur->OtherUser : '');
?>
<style>
    .ch { background: #fff; padding: 0; }
    .ch-wrap { max-width: none; margin: 0; padding: 0; }
    .ch-box { display: grid; grid-template-columns: 330px minmax(0, 1fr) 300px; height: calc(100vh - 80px); height: calc(100dvh - 80px); min-height: 520px; background: #fff; border: none; border-top: 1px solid #E1E8F0; border-radius: 0; overflow: hidden; box-shadow: none; }
    /* ===== তালিকা ===== */
    .ch-list { border-right: 1px solid #EAEFF5; display: flex; flex-direction: column; min-height: 0; }
    .ch-lh { padding: 18px 18px 12px; }
    .ch-lh h1 { margin: 0; font-size: 22px; font-weight: 800; color: #0F172A; font-family: var(--font-heading); }
    .ch-lh p { margin: 4px 0 0; font-size: 12.5px; color: #64748B; }
    .ch-threads { flex: 1; overflow-y: auto; padding: 4px 8px 10px; }
    .ch-t { display: flex; gap: 11px; align-items: center; padding: 10px; border-radius: 12px; text-decoration: none; color: inherit; position: relative; }
    .ch-t:hover { background: #F3F7FB; }
    .ch-t.on { background: #E6F9FF; }
    .ch-av { width: 48px; height: 48px; border-radius: 50%; flex-shrink: 0; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, #08224A, #0A5A86); color: #fff; font-weight: 700; font-size: 16px; }
    .ch-av img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .ch-av.sm { width: 40px; height: 40px; font-size: 14px; }
    .ch-tm { min-width: 0; flex: 1; }
    .ch-tn { display: flex; gap: 6px; align-items: baseline; }
    .ch-tn b { font-size: 14.5px; color: #0F172A; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ch-tn small { margin-left: auto; font-size: 11.5px; color: #6B7280; white-space: nowrap; }
    .ch-tl { font-size: 13px; color: #64748B; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
    .ch-t.unread .ch-tl { color: #0F172A; font-weight: 700; }
    .ch-t .dot { width: 20px; height: 20px; border-radius: 10px; background: #00CFFF; color: #08224A; font-size: 11px; font-weight: 800; display: none; align-items: center; justify-content: center; flex-shrink: 0; padding: 0 6px; }
    .ch-t.unread .dot { display: inline-flex; }
    .ch-tr { font-size: 10.5px; font-weight: 700; color: #0369A1; background: #E0F2FE; border-radius: 6px; padding: 0 6px; }
    .ch-none { padding: 30px 22px; text-align: center; color: #64748B; font-size: 14px; line-height: 1.6; }
    .ch-none i { font-size: 40px; color: #B9E9F7; display: block; margin-bottom: 12px; }
    .ch-none a { color: #0284C7; font-weight: 700; }
    /* ===== কথোপকথন ===== */
    .ch-main { display: flex; flex-direction: column; min-height: 0; min-width: 0; }
    .ch-mh { display: flex; align-items: center; gap: 12px; padding: 12px 18px; border-bottom: 1px solid #EAEFF5; }
    .ch-back { display: none; width: 38px; height: 38px; border-radius: 50%; align-items: center; justify-content: center; color: #0F172A; text-decoration: none; flex-shrink: 0; }
    .ch-back:hover { background: #F1F5F9; }
    .ch-mh .who { min-width: 0; flex: 1; }
    .ch-mh .who a { font-weight: 800; color: #0F172A; text-decoration: none; font-size: 16px; }
    .ch-mh .who a:hover { text-decoration: underline; }
    .ch-mh .who div { font-size: 12.5px; color: #64748B; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ch-mh .prof { margin-left: auto; height: 36px; padding: 0 14px; border-radius: 10px; border: 1px solid #DCE5EF; color: #0F172A; text-decoration: none; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px; white-space: nowrap; }
    .ch-mh .prof:hover { background: #F1F5F9; }
    .ch-msgs { flex: 1; overflow-y: auto; padding: 18px 18px 8px; background: #F7FAFD; display: flex; flex-direction: column; gap: 3px; }
    .ch-older { align-self: center; margin-bottom: 10px; border: 1px solid #DCE5EF; background: #fff; border-radius: 999px; padding: 6px 14px; font-size: 12.5px; font-weight: 700; color: #334155; cursor: pointer; font-family: inherit; }
    .ch-day { align-self: center; font-size: 11.5px; font-weight: 700; color: #64748B; background: #EEF2F7; border-radius: 999px; padding: 3px 12px; margin: 12px 0 8px; }
    .ch-intro { align-self: center; text-align: center; max-width: 420px; font-size: 13px; color: #64748B; background: #fff; border: 1px dashed #CFE3F0; border-radius: 14px; padding: 14px 16px; margin: 6px 0 12px; line-height: 1.6; }
    .ch-intro b { color: #0F172A; }
    .ch-m { max-width: min(72%, 560px); display: flex; flex-direction: column; }
    .ch-m .bb { padding: 9px 13px; border-radius: 18px; font-size: 14.5px; line-height: 1.45; white-space: pre-wrap; word-wrap: break-word; overflow-wrap: anywhere; }
    .ch-m .bb a { color: inherit; text-decoration: underline; font-weight: 600; }
    .ch-m .tm { font-size: 10.5px; color: #6B7280; margin: 2px 8px 6px; }
    .ch-m.them { align-self: flex-start; }
    .ch-m.them .bb { background: #fff; color: #0F172A; border: 1px solid #E5ECF3; border-bottom-left-radius: 6px; }
    .ch-m.me { align-self: flex-end; align-items: flex-end; }
    .ch-m.me .bb { background: #00CFFF; color: #08224A; border-bottom-right-radius: 6px; }
    .ch-m.me .bb a { color: #fff; }
    .ch-m.pending .bb { opacity: .6; }
    .ch-m.failed .bb { background: #FEE2E2; color: #991B1B; }
    .ch-seen { align-self: flex-end; font-size: 11px; color: #64748B; margin: -2px 8px 4px; }
    .ch-form { display: flex; gap: 10px; align-items: flex-end; padding: 12px 14px; border-top: 1px solid #EAEFF5; background: #fff; }
    .ch-form textarea { flex: 1; resize: none; border: 1px solid #DCE5EF; border-radius: 20px; padding: 10px 16px; font-size: 14.5px; font-family: inherit; line-height: 1.4; max-height: 140px; outline: none; background: #F6F9FC; color: #0F172A; }
    .ch-form textarea:focus { border-color: #00CFFF; background: #fff; }
    .ch-form button { width: 44px; height: 44px; border-radius: 50%; border: none; background: #00CFFF; color: #08224A; font-size: 17px; cursor: pointer; flex-shrink: 0; transition: background .2s; }
    .ch-form button:hover { background: #00B5E0; }
    .ch-form button:disabled { opacity: .5; cursor: default; }
    .ch-closed { margin: auto; text-align: center; max-width: 420px; padding: 30px 20px; color: #64748B; font-size: 14.5px; line-height: 1.65; }
    .ch-closed i { font-size: 44px; color: #CBD5E1; display: block; margin-bottom: 12px; }
    .ch-closed b { color: #0F172A; }
    .ch-closedbar { background: #FEF3C7; color: #92400E; font-size: 13.5px; font-weight: 600; padding: 12px 16px; text-align: center; border-top: 1px solid #FDE68A; }
    /* ===== অনলাইন ক্লাস ===== */
    .ch-mh .cls-btn { height: 36px; padding: 0 14px; border-radius: 10px; border: none; background: #00CFFF; color: #08224A; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; font-family: inherit; white-space: nowrap; }
    .ch-mh .cls-btn:hover { background: #00B5E0; }
    .ch-mh .cls-btn + .prof { margin-left: 0; }
    .ch-next { display: flex; align-items: center; gap: 12px; padding: 10px 18px; background: #E6F9FF; border-bottom: 1px solid #C9F0FB; font-size: 13.5px; color: #0F172A; }
    .ch-next[hidden] { display: none; }
    .ch-next i.ic { color: #0277B6; font-size: 18px; }
    .ch-next .tx { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ch-next .tx b { font-weight: 800; }
    .ch-next .live { color: #DC2626; font-weight: 800; }
    .ch-join { display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 16px; border-radius: 9px; background: #00CFFF; color: #08224A !important; font-weight: 800; font-size: 13px; text-decoration: none; white-space: nowrap; }
    .ch-join:hover { background: #00B5E0; }
    .ch-join.live { background: #16A34A; } .ch-join.live:hover { background: #15803D; }
    .ch-cc { width: min(360px, 100%); border-radius: 16px; overflow: hidden; border: 1px solid #CFEFFA; background: #fff; box-shadow: 0 4px 14px rgba(15,27,45,.06); }
    .ch-m.me .ch-cc { border-color: #9BE7FA; }
    .ch-cc .hd { display: flex; align-items: center; gap: 10px; padding: 12px 14px; background: linear-gradient(120deg, #08224A, #0A5A86 60%, #00CFFF); color: #fff; }
    .ch-cc .hd i { font-size: 20px; }
    .ch-cc .hd b { display: block; font-size: 14.5px; line-height: 1.3; }
    .ch-cc .hd small { font-size: 11.5px; opacity: .85; }
    .ch-cc .bd { padding: 12px 14px; font-size: 13.5px; color: #334155; display: grid; gap: 6px; }
    .ch-cc .bd i { width: 18px; color: #0277B6; }
    .ch-cc .st { font-weight: 800; font-size: 12px; }
    .ch-cc .st.soon { color: #D97706; } .ch-cc .st.live { color: #16A34A; } .ch-cc .st.end { color: #64748B; } .ch-cc .st.cx { color: #DC2626; } .ch-cc .st.up { color: #0284C7; }
    .ch-cc .ft { display: flex; gap: 8px; padding: 0 14px 14px; }
    .ch-cc .ft .ch-join { flex: 1; justify-content: center; }
    .ch-cc .ft .cx-btn { height: 34px; padding: 0 12px; border-radius: 9px; border: 1px solid #FECACA; background: #fff; color: #DC2626; font-weight: 700; font-size: 12.5px; cursor: pointer; font-family: inherit; }
    .ch-cc.cancelled .hd { background: #94A3B8; }
    .ch-cc.cancelled b { text-decoration: line-through; }
    .pn-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: linear-gradient(135deg, #ECFEFF, #F0F9FF); border: 1px solid #A5F3FC; color: #0E4A62; border-radius: 12px; padding: 10px 12px; font-size: 13px; line-height: 1.5; margin: 10px 0; }
    .pn-bar[hidden] { display: none; }
    .pn-bar > i { color: #0891B2; font-size: 17px; animation: pnRing 2.4s ease-in-out infinite; }
    .pn-bar .pn-tx { flex: 1 1 180px; min-width: 0; }
    .pn-bar .pn-acts { display: flex; gap: 6px; margin-left: auto; }
    .pn-bar button { height: 32px; padding: 0 12px; border-radius: 8px; border: none; font-weight: 800; font-size: 13px; cursor: pointer; font-family: inherit; }
    .pn-bar .pn-on { background: #00CFFF; color: #08224A; } .pn-bar .pn-on:disabled { opacity: .6; }
    .pn-bar .pn-x { background: transparent; color: #64748B; }
    .pn-bar.on { background: #F0FDF4; border-color: #BBF7D0; color: #166534; } .pn-bar.on > i { color: #16A34A; animation: none; }
    .pn-bar.warn { background: #FFFBEB; border-color: #FDE68A; color: #92400E; } .pn-bar.warn > i { color: #D97706; animation: none; }
    .ch-mh + .ch-next + .pn-bar, .pn-bar[data-pn="cur"] { margin: 8px 12px 0; }
    @keyframes pnRing { 0%, 70%, 100% { transform: rotate(0); } 75% { transform: rotate(14deg); } 85% { transform: rotate(-12deg); } 95% { transform: rotate(6deg); } }
    .ch-dlg { position: fixed; inset: 0; z-index: 2000; background: rgba(15,23,42,.5); display: none; align-items: center; justify-content: center; padding: 16px; }
    .ch-dlg.open { display: flex; }
    .ch-dlg form { background: #fff; border-radius: 18px; width: min(460px, 100%); max-height: 92vh; overflow-y: auto; padding: 20px; box-shadow: 0 20px 60px rgba(0,0,0,.25); }
    .ch-dlg h3 { margin: 0 0 4px; font-size: 19px; font-weight: 800; color: #0F172A; display: flex; align-items: center; gap: 9px; }
    .ch-dlg h3 i { color: #0277B6; }
    .ch-dlg p.sub { margin: 0 0 16px; font-size: 13px; color: #64748B; }
    .ch-dlg label { display: block; font-size: 13px; font-weight: 700; color: #334155; margin: 12px 0 6px; }
    .ch-dlg input, .ch-dlg select { width: 100%; height: 44px; border: 1px solid #DCE5EF; border-radius: 10px; padding: 0 12px; font-size: 14.5px; font-family: inherit; color: #0F172A; outline: none; background: #fff; }
    .ch-dlg input:focus, .ch-dlg select:focus { border-color: #00CFFF; box-shadow: 0 0 0 3px rgba(0,207,255,.15); }
    .ch-dlg textarea { width: 100%; border: 1px solid #DCE5EF; border-radius: 10px; padding: 10px 12px; font-size: 14.5px; font-family: inherit; color: #0F172A; outline: none; resize: vertical; min-height: 96px; box-sizing: border-box; }
    .ch-dlg textarea:focus { border-color: #00CFFF; box-shadow: 0 0 0 3px rgba(0,207,255,.15); }
    .ch-dlg .lr-box { border-radius: 10px; padding: 10px 12px; line-height: 1.6; } .ch-dlg .lr-box.f { background: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; } .ch-dlg .lr-box.p { background: #EFF6FF; color: #1E40AF; border: 1px solid #BFDBFE; }
    .ch-dlg .lr-left { background: #F0FDF4; color: #166534; border: 1px solid #BBF7D0; border-radius: 10px; padding: 9px 12px; line-height: 1.6; }
    .ch-dlg .lr-mine { background: #F8FAFC; border-radius: 10px; padding: 10px 12px; font-size: 13.5px; color: #334155; white-space: pre-wrap; max-height: 140px; overflow: auto; } .ch-dlg .lr-mine small { display: block; color: #64748B; font-weight: 700; margin-bottom: 3px; }
    .ch-dlg .acts a.ok { flex: 1; height: 44px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; gap: 7px; text-decoration: none; font-weight: 800; background: #00CFFF; color: #08224A; }
    .ch-dlg .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .ch-dlg .hint { font-size: 12px; color: #64748B; margin-top: 5px; }
    .ch-dlg .err { color: #DC2626; font-size: 13px; font-weight: 600; margin-top: 12px; min-height: 1px; }
    .ch-dlg .acts { display: flex; gap: 10px; margin-top: 18px; }
    .ch-dlg .acts button { flex: 1; height: 44px; border-radius: 10px; border: none; font-weight: 800; font-size: 14.5px; cursor: pointer; font-family: inherit; }
    .ch-dlg .acts .ok { background: #00CFFF; color: #08224A; } .ch-dlg .acts .ok:hover { background: #00B5E0; } .ch-dlg .acts .ok:disabled { opacity: .6; }
    .ch-dlg .acts .no { background: #F1F5F9; color: #334155; }
    /* ===== খোঁজা + ফিল্টার ===== */
    .ch-srch { position: relative; margin-top: 12px; }
    .ch-srch i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #6B7280; font-size: 13px; }
    .ch-srch input { width: 100%; height: 40px; border: 1px solid #E2E8F0; border-radius: 12px; padding: 0 12px 0 36px; font-size: 13.5px; font-family: inherit; background: #F6F9FC; outline: none; color: #0F172A; }
    .ch-srch input:focus { border-color: #00CFFF; background: #fff; }
    .ch-chips { display: flex; gap: 6px; margin-top: 10px; flex-wrap: wrap; }
    .ch-chips button { height: 30px; padding: 0 12px; border-radius: 999px; border: 1px solid #E2E8F0; background: #fff; color: #475569; font-size: 12.5px; font-weight: 700; cursor: pointer; font-family: inherit; }
    .ch-chips button.on { background: #0F172A; border-color: #0F172A; color: #fff; }
    .ch-t.hide { display: none; }
    .ch-ts, .ch-tl { display: block; }
    .ch-ts { font-size: 11.5px; color: #0284C7; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ch-t.locked .ch-tl { color: #B45309; font-weight: 600; }
    .tf-box { margin-top: 10px; }
    .tf-h { font-size: 12px; font-weight: 800; color: #64748B; margin: 4px 2px 6px; }
    .tf-row { display: flex; align-items: center; gap: 10px; padding: 8px; border: 1px solid #EEF2F7; border-radius: 12px; margin-bottom: 6px; background: #fff; }
    .tf-row .ch-av { width: 38px; height: 38px; font-size: 13px; }
    .tf-row .nm { flex: 1; min-width: 0; } .tf-row .nm b { display: block; font-size: 13.5px; color: #0F172A; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tf-row .nm small { font-size: 11.5px; color: #64748B; }
    .tf-row button { height: 32px; padding: 0 12px; border-radius: 9px; border: none; background: #00CFFF; color: #08224A; font-weight: 800; font-size: 12.5px; cursor: pointer; font-family: inherit; white-space: nowrap; }
    .tf-row button:disabled { background: #CBD5E1; cursor: default; }
    .tf-none { font-size: 12.5px; color: #6B7280; padding: 4px 2px 8px; }
    .tf-hint { margin-top: 10px; font-size: 12.5px; color: #92400E; background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 10px; padding: 8px 10px; line-height: 1.5; }
    .tf-hint a { color: #B45309; font-weight: 800; }
    /* ===== প্যাকেজ ছাড়া টিচার — লক ===== */
    .ch-m.lk .bb { filter: blur(5px); user-select: none; pointer-events: none; color: #334155; }
    .ch-lock { position: sticky; bottom: 0; align-self: center; margin: 14px 0 4px; text-align: center; background: #fff; border: 1px solid #FDE68A; border-radius: 16px; padding: 16px 18px; max-width: 380px; box-shadow: 0 8px 24px rgba(15,27,45,.08); }
    .ch-lock i { font-size: 26px; color: #F59E0B; display: block; margin-bottom: 6px; }
    .ch-lock b { display: block; color: #0F172A; font-size: 15px; margin-bottom: 4px; }
    .ch-lock p { margin: 0 0 12px; font-size: 13px; color: #64748B; line-height: 1.55; }
    .ch-buy { display: inline-flex; align-items: center; gap: 7px; height: 40px; padding: 0 18px; border-radius: 10px; background: #F59E0B; color: #fff !important; font-weight: 800; font-size: 14px; text-decoration: none; }
    .ch-buy:hover { background: #D97706; }
    .ch-lockbar { display: flex; align-items: center; gap: 10px; justify-content: center; flex-wrap: wrap; padding: 12px 14px; border-top: 1px solid #FDE68A; background: #FFFBEB; color: #92400E; font-size: 13.5px; font-weight: 600; }
    .ch-free { font-size: 12.5px; color: #92400E; background: #FFFBEB; border-top: 1px solid #FDE68A; padding: 7px 16px; }
    .ch-free a { color: #B45309; font-weight: 700; }
    .ch-m .bb + .tm a.ch-fix { display: inline-block; margin-left: 6px; color: #B45309; font-weight: 700; text-decoration: underline; }
    .ch-note { font-size: 11.5px; color: #6B7280; padding: 0 16px 8px; background: #fff; }
    .ch-note i { color: #F59E0B; }
    /* ===== ডান পাশের প্রোফাইল কার্ড ===== */
    .ch-info { border-left: 1px solid #EAEFF5; overflow-y: auto; padding: 22px 18px; background: #fff; }
    .ch-info .pc { text-align: center; }
    .ch-info .ch-av { width: 92px; height: 92px; font-size: 30px; margin: 0 auto 12px; box-shadow: 0 0 0 4px #E6F9FF; }
    .ch-info h2 { margin: 0; font-size: 17px; font-weight: 800; color: #0F172A; }
    .ch-info .cd { font-size: 12.5px; color: #0284C7; font-weight: 700; margin-top: 3px; }
    .ch-info .un { font-size: 12.5px; color: #64748B; margin-top: 2px; }
    .ch-info .rt { margin-top: 8px; font-size: 13px; color: #334155; font-weight: 700; } .ch-info .rt i { color: #F59E0B; }
    .ch-info dl { margin: 18px 0 0; text-align: left; display: grid; gap: 10px; }
    .ch-info dt { font-size: 11.5px; font-weight: 800; color: #6B7280; text-transform: uppercase; letter-spacing: .3px; }
    .ch-info dd { margin: 2px 0 0; font-size: 13.5px; color: #0F172A; line-height: 1.45; }
    .ch-info .vp { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 18px; height: 42px; border-radius: 11px; background: #0F172A; color: #fff; text-decoration: none; font-weight: 800; font-size: 14px; }
    .ch-info .vp:hover { background: #1E293B; }
    .ch-info .sf { margin-top: 16px; font-size: 12px; color: #64748B; background: #F8FAFC; border-radius: 10px; padding: 10px 12px; line-height: 1.5; text-align: left; }
    .ch-info .sf i { color: #16A34A; }
    .ch-box.no-info { grid-template-columns: 340px minmax(0, 1fr); } .ch-box.no-info .ch-info { display: none; }
    @media (min-width: 1600px) { .ch-box { grid-template-columns: 360px minmax(0, 1fr) 340px; } }
    @media (max-width: 1200px) { .ch-box { grid-template-columns: 320px minmax(0, 1fr); } .ch-info { display: none; } }
    /* ===== গ্রুপ ===== */
    .ch-lh .grp-new { margin-top: 10px; width: 100%; height: 38px; border-radius: 10px; border: 1.5px dashed #9BE7FA; background: #F0FCFF; color: #0369A1; font-weight: 800; font-size: 13.5px; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; justify-content: center; gap: 7px; }
    .ch-lh .grp-new:hover { background: #E0F7FE; }
    .ch-av.grp { background: linear-gradient(135deg, #7C3AED, #0EA5E9); }
    .ch-m .from { font-size: 11.5px; font-weight: 700; color: #7C3AED; margin: 0 10px 2px; }
    .ch-mh .mem-btn { height: 36px; padding: 0 12px; border-radius: 10px; border: 1px solid #DCE5EF; background: #fff; color: #334155; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; font-family: inherit; white-space: nowrap; }
    .gp-list { max-height: 280px; overflow-y: auto; border: 1px solid #E5ECF3; border-radius: 12px; margin-top: 6px; }
    .gp-row { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-top: 1px solid #F1F5F9; cursor: pointer; }
    .gp-row:first-child { border-top: none; }
    .ch-dlg label.gp-row { display: flex; margin: 0; font-size: 14px; font-weight: 600; }
    .ch-dlg .gp-row input[type=checkbox] { width: 18px; height: 18px; padding: 0; }
    .gp-row input[type=checkbox] { width: 18px; height: 18px; flex-shrink: 0; accent-color: #00CFFF; }
    .gp-row .ch-av { width: 34px; height: 34px; font-size: 12px; }
    .gp-row b { flex: 1; font-size: 14px; color: #0F172A; font-weight: 600; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .gp-row small { font-size: 11px; font-weight: 800; color: #0369A1; background: #E0F2FE; padding: 2px 8px; border-radius: 999px; }
    .gp-row .rm { border: none; background: #FEE2E2; color: #B91C1C; border-radius: 8px; height: 30px; padding: 0 10px; font-weight: 700; font-size: 12px; cursor: pointer; font-family: inherit; }
    .gp-empty { padding: 14px; text-align: center; color: #6B7280; font-size: 13px; }
    .gp-sec { font-size: 12.5px; font-weight: 800; color: #64748B; margin: 16px 0 4px; text-transform: uppercase; letter-spacing: .3px; }
    .gp-danger { margin-top: 16px; width: 100%; height: 40px; border-radius: 10px; border: 1px solid #FECACA; background: #fff; color: #B91C1C; font-weight: 700; cursor: pointer; font-family: inherit; }
    .gp-rename { display: flex; gap: 8px; } .gp-rename input { flex: 1; } .gp-rename button { height: 44px; padding: 0 14px; border-radius: 10px; border: none; background: #0F172A; color: #fff; font-weight: 700; cursor: pointer; font-family: inherit; }
    @media (max-width: 1023px) { body:has(.bnav) .ch-box { height: calc(100vh - 80px - 60px); height: calc(100dvh - 80px - 60px - env(safe-area-inset-bottom)); } }
    @media (max-width: 860px) {
        .ch { padding: 0; }
        .ch-wrap { padding: 0; }
        .ch-box, .ch-box.no-info { grid-template-columns: minmax(0, 1fr); border-radius: 0; border: none; height: calc(100vh - 80px); height: calc(100dvh - 80px); min-height: 0; }
        body:has(.bnav) .ch-box { height: calc(100vh - 80px - 60px); height: calc(100dvh - 80px - 60px - env(safe-area-inset-bottom)); }   /* নিচের মোবাইল মেনু বারের উপরে শেষ */
        .ch-box.has-cur .ch-list { display: none; }
        .ch-box:not(.has-cur) .ch-main { display: none; }
        .ch-back { display: inline-flex; }
        .ch-m { max-width: 84%; }
        .ch-mh { padding: 10px 10px; gap: 8px; }
        .ch-mh .prof span, .ch-mh .cls-btn span { display: none; }
        .ch-mh .cls-btn { padding: 0 12px; }
        .ch-next { padding: 9px 10px; gap: 8px; font-size: 13px; }
        .ch-mh .prof { padding: 0 11px; }
        .ch-msgs { padding: 14px 10px 6px; }
        .ch-form { padding: 10px; }
    }
    .sa-box { margin-top: 10px; background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 12px; padding: 10px; }
    .sa-h { font-size: 12.5px; font-weight: 800; color: #92400E; margin-bottom: 7px; } .sa-h i { color: #F59E0B; }
    .sa-box input { width: 100%; border: 1px solid #E2E8F0; border-radius: 9px; padding: 8px 10px; font-size: 13.5px; }
    .sa-res { display: flex; flex-direction: column; gap: 4px; margin-top: 6px; max-height: 240px; overflow-y: auto; }
    .sa-res button { display: flex; align-items: center; gap: 9px; border: 1px solid #F1F5F9; background: #fff; border-radius: 10px; padding: 6px 8px; text-align: left; cursor: pointer; font-size: 13px; }
    .sa-res button:hover { border-color: #00B5E0; background: #F0FBFF; }
    .sa-res .ch-av { width: 32px; height: 32px; font-size: 12px; flex-shrink: 0; }
    .sa-res small { display: block; color: #64748B; font-size: 11.5px; }
    .sa-res .none { font-size: 12.5px; color: #6B7280; padding: 4px 2px; }
</style>

<div class="ch">
    <div class="ch-wrap">
        <div class="ch-box<?= ($cur || $closed) ? ' has-cur' : '' ?><?= (!$cur || ($adminChat && !$isSuper)) ? ' no-info' : '' ?>" id="chBox">
            <aside class="ch-list">
                <div class="ch-lh">
                    <h1>Messages</h1>
                    <p><?= $isSuper ? 'যেকোনো টিচার বা শিক্ষার্থীকে খুঁজে চ্যাট খুলুন — তারপর উপরের <b>লাইভ ক্লাস</b> বাটন দিয়ে ক্লাস পাঠান। প্যাকেজ লাগবে না।' : ($role === 'Teacher' ? 'স্টুডেন্ট আপনার অ্যাপ্লিকেশন Accept করলে বা আপনার প্রোফাইল থেকে চ্যাট শুরু করলে এখানে চ্যাট খোলে।' : 'উপরের ঘরে নাম, ইউজারনেম, ইমেইল বা Teacher ID লিখে যেকোনো টিচারকে খুঁজে মেসেজ দিন।') ?></p>
                    <div class="pn-bar" data-pn="list" hidden><i class="fas fa-bell"></i><span class="pn-tx">মোবাইলে মেসেজের নোটিফিকেশন পেতে চালু করুন — সাইট বন্ধ থাকলেও WhatsApp এর মতো জানতে পারবেন।</span><span class="pn-acts"><button type="button" class="pn-on" data-pn-on>চালু করুন</button><button type="button" class="pn-x" data-pn-x aria-label="পরে">পরে</button></span></div>
                    <div class="ch-srch"><i class="fas fa-search"></i><input type="search" id="chSearch" placeholder="<?= $canFind ? 'চ্যাট বা টিচার খুঁজুন — নাম, ইউজারনেম, ইমেইল, Teacher ID' : 'চ্যাট খুঁজুন...' ?>" autocomplete="off" aria-label="খুঁজুন" /></div>
                    <div class="ch-chips" id="chChips"><button type="button" class="on" data-f="all">সব</button><button type="button" data-f="unread">না-পড়া</button><button type="button" data-f="dir">সরাসরি</button><button type="button" data-f="grp">গ্রুপ</button></div>
                    <?php if ($canFind): ?><div class="tf-box" id="tfBox" hidden><div class="tf-h">টিচার খুঁজে পাওয়া গেছে</div><div id="tfRes"></div></div>
                        <form method="post" action="/Chat/Start" id="tfForm" hidden><?= csrf_field() ?><input type="hidden" name="teacherId" id="tfId" /><input type="hidden" name="from" value="chat" /></form>
                    <?php elseif ($role === 'User'): ?><div class="tf-hint"><i class="fas fa-crown"></i> নাম / ইউজারনেম / ইমেইল / Teacher ID দিয়ে যেকোনো টিচারকে খুঁজে মেসেজ দিতে <a href="/Package?for=student">শিক্ষার্থী প্যাকেজ নিন</a>।</div><?php endif; ?>
                    <?php if ($role === 'Teacher'): ?><button type="button" class="grp-new" id="grpNewBtn"<?= $teacherPkg ? '' : ' data-pkg="group"' ?>><i class="fas fa-users"></i> নতুন গ্রুপ তৈরি করুন</button><?php endif; ?>
                    <?php if ($isSuper): ?>
                        <div class="sa-box">
                            <div class="sa-h"><i class="fas fa-crown"></i> Super Admin — লাইভ ক্লাস প্র্যাকটিস</div>
                            <input type="search" id="saFind" placeholder="নাম / ইউজারনেম / ইমেইল / মোবাইল দিয়ে খুঁজুন" autocomplete="off" />
                            <div class="sa-res" id="saRes"></div>
                            <form method="post" action="/Chat/AdminStart" id="saForm" hidden><?= csrf_field() ?><input type="hidden" name="userId" id="saUser" /></form>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="ch-threads" id="chThreads">
                    <?php if (!$threads): ?>
                        <div class="ch-none">
                            <i class="fas fa-comments"></i>
                            এখনো কোনো চ্যাট নেই।<br>
                            <?php if ($isSuper): ?>
                                উপরের ঘরে ইউজার খুঁজে চ্যাট শুরু করুন।
                            <?php elseif ($role === 'Teacher'): ?>
                                <a href="/Tuition/Circular">Tuition Circular</a> থেকে স্টুডেন্টের পোস্টে Apply করুন — স্টুডেন্ট Accept করলে এখানে কথা বলতে পারবেন।
                            <?php else: ?>
                                <a href="/Tuition/Circular?post=1">টিউশন পোস্ট দিন</a> — টিচাররা Apply করবে। <a href="/User/Dashboard?section=applications">Applications</a> থেকে পছন্দের টিচারকে Accept করলে এখানে কথা বলতে পারবেন।
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($threads as $t): ?>
                            <a class="ch-t<?= $cur && $cur->Key === $t->Key ? ' on' : '' ?><?= $t->Unread ? ' unread' : '' ?><?= !empty($t->Locked) ? ' locked' : '' ?>" href="/Chat?c=<?= e($t->Key) ?>" data-id="<?= e($t->Key) ?>" data-kind="<?= e($t->Kind) ?>">
                                <span class="ch-av<?= $t->Kind === 'grp' ? ' grp' : '' ?>"><?= $t->Kind === 'grp' ? '<i class="fas fa-users"></i>' : e($t->Initials) ?><?php if ($t->OtherPhoto !== ''): ?><img src="<?= e($t->OtherPhoto) ?>" alt="<?= e(($t->Name ?? 'চ্যাট') . ' এর ছবি') ?>" onerror="this.remove()" /><?php endif; ?></span>
                                <span class="ch-tm">
                                    <span class="ch-tn"><b><?= e($t->OtherName) ?></b> <span class="ch-tr"><?= e($t->OtherRole) ?></span><small><?= e(time_ago($t->LastAt)) ?></small></span>
                                    <?php $sub = $t->Kind === 'grp' ? '' : (($t->Code ?? '') !== '' ? 'Teacher ID: ' . $t->Code : (($t->OtherUser ?? '') !== '' ? '@' . $t->OtherUser : '')); if ($sub !== ''): ?><span class="ch-ts"><?= e($sub) ?></span><?php endif; ?>
                                    <span class="ch-tl"><?= $t->LastBody !== '' ? ($t->LastMine ? 'আপনি: ' : '') . e(str_preview($t->LastBody, 70)) : e($t->Topic !== '' ? $t->Topic : 'চ্যাট শুরু করুন') ?></span>
                                </span>
                                <span class="dot"><?= (int)$t->Unread ?></span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </aside>

            <section class="ch-main">
                <?php if ($cur): ?>
                    <header class="ch-mh">
                        <a class="ch-back" href="/Chat" aria-label="সব চ্যাট"><i class="fas fa-arrow-left"></i></a>
                        <?php $isGrp = $cur->Kind === 'grp'; ?>
                        <span class="ch-av sm<?= $isGrp ? ' grp' : '' ?>"><?= $isGrp ? '<i class="fas fa-users"></i>' : e($cur->Initials) ?><?php if ($cur->OtherPhoto !== ''): ?><img src="<?= e($cur->OtherPhoto) ?>" alt="<?= e(($cur->Name ?? 'চ্যাট') . ' এর ছবি') ?>" onerror="this.remove()" /><?php endif; ?></span>
                        <div class="who">
                            <?php if ($isGrp): ?><b id="grpTitle"><?= e($cur->OtherName) ?></b><?php elseif ($adminChat && !$isSuper): ?><b><?= e($cur->OtherName) ?></b><?php else: ?><a href="/Profile/Show/<?= (int)$cur->OtherId ?>"><?= e($cur->OtherName) ?></a><?php endif; ?>
                            <div><?= $isGrp ? 'গ্রুপ' : e($curSub !== '' ? $curSub : $cur->OtherRole) ?><?= $cur->Topic !== '' ? ' · ' . e($cur->Topic) : '' ?></div>
                        </div>
                        <?php if (!empty($ViewBag->IsTeacher)): ?><button type="button" class="cls-btn" id="chClsBtn"<?= $livePkg ? '' : ' data-livereq="1"' ?> title="সাইট থেকেই লাইভ ক্লাস সেট করুন"><i class="fas fa-video"></i><span>লাইভ ক্লাস</span></button><?php endif; ?>
                        <?php if ($isGrp): ?><button type="button" class="mem-btn" id="grpMemBtn"><i class="fas fa-users"></i><span>সদস্য</span></button>
                        <?php elseif (!($adminChat && !$isSuper)): ?><a class="prof" href="/Profile/Show/<?= (int)$cur->OtherId ?>"><i class="fas fa-user"></i><span>প্রোফাইল</span></a><?php endif; ?>
                    </header>
                    <div class="ch-next" id="chNext" hidden></div>
                    <div class="pn-bar" data-pn="cur" hidden><i class="fas fa-bell"></i><span class="pn-tx">মোবাইলে মেসেজের নোটিফিকেশন পেতে চালু করুন — সাইট বন্ধ থাকলেও WhatsApp এর মতো জানতে পারবেন।</span><span class="pn-acts"><button type="button" class="pn-on" data-pn-on>চালু করুন</button><button type="button" class="pn-x" data-pn-x aria-label="পরে">পরে</button></span></div>
                    <div class="ch-msgs" id="chMsgs" aria-live="polite">
                        <div class="ch-intro">
                            <?php if ($cur->Kind === 'grp'): ?><b><?= e($cur->OtherName) ?></b> গ্রুপ — <?= !empty($ViewBag->IsTeacher) ? 'এখানে মেসেজ দিলে গ্রুপের সব স্টুডেন্ট পাবে।' : 'টিচার এখানে ক্লাসের মেসেজ আর অনলাইন ক্লাসের লিংক দেবেন।' ?><br>
                            <?php elseif ($adminChat): ?><?= $isSuper ? '<b>' . e($cur->OtherName) . '</b> এর সাথে চ্যাট (Super Admin) — উপরের <b>লাইভ ক্লাস</b> বাটন দিয়ে প্যাকেজ ছাড়াই লাইভ ক্লাস পাঠাতে পারবেন।<br>' : '<b>মাষ্টার মশাই অ্যাডমিন</b> এর সাথে চ্যাট — অ্যাডমিন লাইভ ক্লাস পাঠালে এখানে <b>Join Class</b> বাটন আসবে।<br>' ?>
                            <?php elseif ($cur->Kind === 'dir'): ?><b><?= e($cur->OtherName) ?></b> এর সাথে সরাসরি চ্যাট — <?= $role === 'Teacher' ? 'শিক্ষার্থী আপনার প্রোফাইল থেকে চ্যাট শুরু করেছেন।' : 'টিউশনের বিষয়, সময় আর বেতন নিয়ে কথা বলুন।' ?><br>
                            <?php else: ?><b><?= e($cur->OtherName) ?></b> এর সাথে আপনার টিউশন ঠিক হয়েছে<?= $cur->Topic !== '' ? ' (' . e($cur->Topic) . ')' : '' ?>।<br><?php endif; ?>
                            <?php if (!$adminChat): ?><?= !empty($ViewBag->IsTeacher) ? 'উপরের <b>লাইভ ক্লাস</b> বাটন দিয়ে সাইট থেকেই ক্লাস সেট করুন (প্রথমবার অ্যাডমিনের কাছে রিকোয়েস্ট পাঠাতে হয়) — স্টুডেন্ট Join বাটন পাবে।' : 'টিচার লাইভ ক্লাস সেট করলে এখানে <b>Join Class</b> বাটন আসবে।' ?> কেউ খারাপ আচরণ করলে <a href="/Helpdesk">Helpdesk</a> এ জানান।<?php endif; ?>
                        </div>
                    </div>
                    <div class="ch-closedbar" id="chClosedBar" hidden><i class="fas fa-lock"></i> এই চ্যাটটি বন্ধ হয়ে গেছে — অ্যাপ্লিকেশনটি আর Accepted নেই।</div>
                    <?php if ($lockKind === 'teacher'): ?>
                    <div class="ch-lockbar"><i class="fas fa-lock"></i> চ্যাট করতে টিচার প্যাকেজ লাগবে। <a class="ch-buy" href="/Package?for=teacher"><i class="fas fa-crown"></i> প্যাকেজ কিনুন</a></div>
                    <?php elseif ($studentBlock): ?>
                    <div class="ch-lockbar"><i class="fas fa-lock"></i> <?= e($studentBlock[0]) ?> <a class="ch-buy" href="<?= e($studentBlock[1]) ?>"><i class="fas <?= str_starts_with((string)$studentBlock[1], '/Kyc') ? 'fa-id-card' : 'fa-crown' ?>"></i> <?= e(rtrim((string)$studentBlock[2], ' →')) ?></a></div>
                    <?php else: ?>
                    <form class="ch-form" id="chForm" autocomplete="off">
                        <textarea id="chText" rows="1" maxlength="2000" placeholder="মেসেজ লিখুন..." aria-label="মেসেজ লিখুন"></textarea>
                        <button type="submit" id="chSend" aria-label="পাঠান"><i class="fas fa-paper-plane"></i></button>
                    </form>
                    <?php if ($lockKind === 'student' && $freeLeft !== null): ?><div class="ch-free" id="chFree"><i class="fas fa-gift"></i> প্যাকেজ ছাড়া এই টিচারকে আরও <b data-free><?= bn_num((int)$freeLeft) ?></b>টা মেসেজ পাঠাতে পারবেন। টিচারের উত্তর দেখতে <a href="<?= e(student_package_url()) ?>">প্যাকেজ কিনুন</a>।</div><?php endif; ?>
                    <?php if (!$adminChat): ?><div class="ch-note"><i class="fas fa-shield-halved"></i> নিরাপত্তার জন্য মোবাইল নম্বর, ইমেইল, লিংক, সোশ্যাল মিডিয়া, Zoom / Meet দেওয়া যাবে না।</div><?php endif; ?>
                    <?php endif; ?>
 <?php if (!empty($ViewBag->IsTeacher) && $livePkg): ?>
                    <div class="ch-dlg" id="chDlg" role="dialog" aria-modal="true" aria-labelledby="chDlgT">
                        <form id="chClsForm" autocomplete="off" novalidate>
                            <h3 id="chDlgT"><i class="fas fa-video"></i> লাইভ ক্লাস সেট করুন</h3>
                            <?php if (empty($ViewBag->LiveOk) && $isSuper): ?>
                                <p class="sub" style="color:#92400E;background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;padding:10px 12px;"><i class="fas fa-tower-broadcast"></i> লাইভ ক্লাসের সার্ভার (BigBlueButton) এখনো চালু নেই — সার্ভার চালু হলে এখান থেকেই লাইভ ক্লাস চলবে।</p>
                            <?php elseif (empty($ViewBag->LiveOk)): ?>
                                <p class="sub" style="color:#92400E;background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;padding:10px 12px;"><i class="fas fa-tower-broadcast"></i> লাইভ ক্লাসের সার্ভার এখনো চালু হয়নি — এখন ক্লাসের সময়সূচি রাখতে পারবেন। সার্ভার চালু হলে এখান থেকেই লাইভ শুরু করা যাবে।</p>
                            <?php else: ?>
                                <p class="sub">মাষ্টার মশাই এর নিজের লাইভ ক্লাস — আলাদা কোনো অ্যাপ লাগবে না। সময় হলে কার্ডের <b>লাইভ শুরু করুন</b> চাপুন, <?= e($cur->OtherName) ?> <b>Join Class</b> চেপে যোগ দেবে।</p>
                            <?php endif; ?>
                            <?php if (!$livePrem && $liveMin > 0 && !$isSuper): ?><p class="sub lr-left"><i class="fas fa-clock"></i> আপনার লাইভ ক্লাসের সময় বাকি: <b><?= e(bn_num(intdiv($liveMin, 60))) ?> ঘণ্টা<?= $liveMin % 60 ? ' ' . e(bn_num($liveMin % 60)) . ' মিনিট' : '' ?></b> — ক্লাস সেট করলে সেই সময়টা কাটা যাবে, বাতিল করলে ফেরত। <a href="#" data-livereq="1">আরও সময় চান?</a></p><?php endif; ?>
                            <label for="clsTitle">বিষয় / শিরোনাম</label>
                            <input id="clsTitle" name="title" maxlength="150" placeholder="<?= e($cur->Topic !== '' ? $cur->Topic . ' ক্লাস' : 'যেমন: Math — Algebra') ?>" />
                            <div class="row2">
                                <div><label for="clsDate">তারিখ *</label><input id="clsDate" name="date" type="date" required /></div>
                                <div><label for="clsTime">সময় *</label><input id="clsTime" name="time" type="time" required /></div>
                            </div>
                            <label for="clsDur">কতক্ষণ</label>
                            <select id="clsDur" name="duration"><option value="30">৩০ মিনিট</option><option value="45">৪৫ মিনিট</option><option value="60" selected>১ ঘণ্টা</option><option value="90">১.৫ ঘণ্টা</option><option value="120">২ ঘণ্টা</option></select>
                            <div class="err" id="clsErr"></div>
                            <div class="acts"><button type="button" class="no" id="clsNo">বাতিল</button><button type="submit" class="ok" id="clsOk"><i class="fas fa-paper-plane"></i> ক্লাস পাঠান</button></div>
                        </form>
                    </div>
                    <?php endif; ?>
                <?php elseif ($closed): ?>
                    <header class="ch-mh"><a class="ch-back" href="/Chat" aria-label="সব চ্যাট"><i class="fas fa-arrow-left"></i></a><div class="who"><b>Messages</b></div></header>
                    <div class="ch-closed">
                        <i class="fas fa-lock"></i>
                        <b>এই চ্যাটটি এখন বন্ধ।</b><br>
                        অ্যাপ্লিকেশনটি Reject করা হয়েছে বা আর Accepted নেই — তাই এখানে আর কথা বলা যাবে না।
                    </div>
                <?php else: ?>
                    <div class="ch-closed">
                        <i class="fas fa-comment-dots" style="color:#B9E9F7;"></i>
                        <?= $threads ? '<b>বাঁ পাশ থেকে একটা চ্যাট বেছে নিন।</b>' : '<b>এখনো কোনো চ্যাট নেই।</b><br>টিউশন ঠিক হলে (অ্যাপ্লিকেশন Accept হলে) এখানে টিচার আর স্টুডেন্ট কথা বলতে পারবেন।' ?>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="ch-info" aria-label="প্রোফাইল">
                <?php if ($cur && $cur->Kind !== 'grp' && !($adminChat && !$isSuper)): ?>
                    <div class="pc">
                        <span class="ch-av"><?= e($cur->Initials) ?><?php if ($cur->OtherPhoto !== ''): ?><img src="<?= e($cur->OtherPhoto) ?>" alt="<?= e($cur->OtherName . ' এর ছবি') ?>" onerror="this.remove()" /><?php endif; ?></span>
                        <h2><?= e($cur->OtherName) ?></h2>
                        <?php if ($card && ($card['code'] ?? '') !== ''): ?><div class="cd">Teacher ID: <?= e($card['code']) ?></div><?php endif; ?>
                        <?php if ($card && ($card['user'] ?? '') !== ''): ?><div class="un">@<?= e($card['user']) ?></div><?php endif; ?>
                        <?php if ($card && !empty($card['rating'])): ?><div class="rt"><i class="fas fa-star"></i> <?= e(number_format($card['rating'][0], 1)) ?> <span style="color:#6B7280;font-weight:600;">(<?= (int)$card['rating'][1] ?> রিভিউ)</span></div><?php elseif ($cur->OtherRole === 'Teacher'): ?><div class="rt" style="color:#6B7280;font-weight:600;"><i class="far fa-star"></i> এখনো রিভিউ নেই</div><?php endif; ?>
                    </div>
                    <?php if ($card && !empty($card['rows'])): ?><dl><?php foreach ($card['rows'] as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
                    <a class="vp" href="/Profile/Show/<?= (int)$cur->OtherId ?>"><i class="fas fa-user"></i> View Profile</a>
                    <div class="sf"><i class="fas fa-shield-halved"></i> নিরাপত্তার জন্য সব কথা মাষ্টার মশাই এর চ্যাটেই রাখুন। কেউ নম্বর বা বাইরের লিংক চাইলে <a href="/Helpdesk">Helpdesk</a> এ জানান।</div>
                <?php elseif ($cur && $cur->Kind === 'grp'): ?>
                    <div class="pc"><span class="ch-av grp"><i class="fas fa-users"></i></span><h2><?= e($cur->OtherName) ?></h2><div class="un">গ্রুপ চ্যাট</div></div>
                    <div class="sf"><i class="fas fa-circle-info" style="color:#0284C7"></i> গ্রুপে মেসেজ দিলে সব সদস্য পায়। টিচার এখান থেকে সবাইকে একসাথে লাইভ ক্লাসে ডাকতে পারেন।</div>
                <?php else: ?>
                    <div class="sf" style="margin-top:0"><i class="fas fa-comments" style="color:#00A8D6"></i> একটা চ্যাট খুললে এখানে তার প্রোফাইলের তথ্য দেখাবে।</div>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</div>

<?php if ($role === 'Teacher'): ?>
<div class="ch-dlg" id="lrDlg" role="dialog" aria-modal="true" aria-labelledby="lrDlgT">
    <form id="lrForm" autocomplete="off" novalidate>
        <h3 id="lrDlgT"><i class="fas fa-video"></i> লাইভ ক্লাসের রিকোয়েস্ট</h3>
        <?php if ($liveReq && $liveReq->Status === 'FeeSent'): ?>
            <p class="sub lr-box f"><i class="fas fa-receipt"></i> অ্যাডমিন আপনার <b><?= e(bn_num($liveReq->Hours)) ?> ঘণ্টা</b> লাইভ ক্লাসের রিকোয়েস্ট দেখে প্লাটফর্ম ফি পাঠিয়েছেন: <b><?= e(taka((int)$liveReq->Fee)) ?></b>। EPS এ পেমেন্ট করলেই সাথে সাথে চালু হবে।</p>
            <div class="acts"><button type="button" class="no" data-close>পরে</button><a class="ok lr-pay" href="/Payment/Checkout?liveaccess=<?= (int)$liveReq->Id ?>"><i class="fas fa-credit-card"></i> <?= e(taka((int)$liveReq->Fee)) ?> পেমেন্ট করুন</a></div>
        <?php elseif ($liveReq): ?>
            <p class="sub lr-box p"><i class="fas fa-hourglass-half"></i> আপনার <b><?= e(bn_num($liveReq->Hours)) ?> ঘণ্টা</b> লাইভ ক্লাসের রিকোয়েস্ট অ্যাডমিন দেখছেন। অ্যাডমিন প্লাটফর্ম ফি পাঠালে নোটিফিকেশন পাবেন — তখন EPS এ পেমেন্ট করলেই লাইভ ক্লাস চালু।</p>
            <div class="lr-mine"><small>আপনি লিখেছেন:</small><?= e($liveReq->Reason) ?></div>
            <div class="acts"><button type="button" class="no" data-close>ঠিক আছে</button></div>
        <?php else: ?>
            <p class="sub">চ্যাট থেকে লাইভ ক্লাস নিতে অ্যাডমিনের অনুমতি লাগে। নিচে লিখুন কেন লাইভ ক্লাস নিচ্ছেন আর কত ঘণ্টা লাগবে — অ্যাডমিন দেখে <b>প্লাটফর্ম ফি</b> পাঠাবেন, আপনি EPS এ দিলেই চালু।</p>
            <label for="lrReason">কেন লাইভ ক্লাস নিচ্ছেন? *</label>
            <textarea id="lrReason" name="reason" rows="4" maxlength="1500" placeholder="যেমন: আমার ৫ জন স্টুডেন্টকে সপ্তাহে ৩ দিন অনলাইনে Math পড়াতে চাই, কারণ তারা দূরে থাকে..."></textarea>
            <label for="lrHours">কত ঘণ্টা লাইভ ক্লাস নেবেন? *</label>
            <input id="lrHours" name="hours" type="number" min="1" max="200" inputmode="numeric" placeholder="যেমন 10" />
            <div class="hint">মোট কত ঘণ্টা — যেমন ১ ঘণ্টা করে ১০টা ক্লাস = ১০ ঘণ্টা</div>
            <div class="err" id="lrErr"></div>
            <div class="acts"><button type="button" class="no" data-close>বাতিল</button><button type="submit" class="ok" id="lrOk"><i class="fas fa-paper-plane"></i> রিকোয়েস্ট পাঠান</button></div>
        <?php endif; ?>
    </form>
</div>
<?php endif; ?>

<?php if ($role === 'Teacher' && (!$livePkg || !$teacherPkg)): ?>
<div class="ch-dlg" id="pkgDlg" role="dialog" aria-modal="true" aria-labelledby="pkgDlgT">
    <form onsubmit="return false" style="text-align:center">
        <i class="fas fa-crown" style="font-size:38px;color:#F59E0B;margin:6px 0 10px;display:block"></i>
        <h3 id="pkgDlgT" style="justify-content:center">প্যাকেজ কিনুন</h3>
        <p class="sub" id="pkgDlgTx" style="margin-top:6px;line-height:1.6"></p>
        <div class="acts"><button type="button" class="no" data-close>পরে</button><a class="ok" href="/Package?for=teacher" style="flex:1;height:44px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;gap:7px;text-decoration:none;background:#F59E0B;color:#fff;font-weight:800;"><i class="fas fa-crown"></i> প্যাকেজ দেখুন</a></div>
    </form>
</div>
<?php endif; ?>

<?php if ($role === 'Teacher'): $contacts = $ViewBag->Contacts ?? []; ?>
<div class="ch-dlg" id="grpDlg" role="dialog" aria-modal="true" aria-labelledby="grpDlgT">
    <form id="grpForm" autocomplete="off" novalidate>
        <h3 id="grpDlgT"><i class="fas fa-users"></i> নতুন গ্রুপ</h3>
        <p class="sub">আপনার স্টুডেন্টদের নিয়ে গ্রুপ বানান — এক মেসেজে সবাইকে জানাতে আর একসাথে অনলাইন ক্লাসের লিংক দিতে পারবেন।</p>
        <label for="grpName">গ্রুপের নাম *</label>
        <input id="grpName" name="name" maxlength="80" placeholder="যেমন: HSC Physics ব্যাচ — সন্ধ্যা ৬টা" required />
        <label>স্টুডেন্ট বাছাই করুন *</label>
        <div class="gp-list">
            <?php if (!$contacts): ?><div class="gp-empty">এখনো কোনো স্টুডেন্টের সাথে চ্যাট নেই — স্টুডেন্ট আপনার অ্যাপ্লিকেশন Accept করলে বা চ্যাট শুরু করলে এখানে আসবে।</div><?php endif; ?>
            <?php foreach ($contacts as $c): ?>
                <label class="gp-row"><input type="checkbox" name="members[]" value="<?= (int)$c->Id ?>" />
                    <span class="ch-av"><?= e($c->Initials) ?><?php if ($c->Photo !== ''): ?><img src="<?= e($c->Photo) ?>" alt="<?= e($c->Name . ' এর প্রোফাইল ছবি') ?>" onerror="this.remove()" /><?php endif; ?></span><b><?= e($c->Name) ?></b></label>
            <?php endforeach; ?>
        </div>
        <div class="err" id="grpErr"></div>
        <div class="acts"><button type="button" class="no" data-close>বাতিল</button><button type="submit" class="ok" id="grpOk"<?= $contacts ? '' : ' disabled' ?>><i class="fas fa-check"></i> গ্রুপ তৈরি করুন</button></div>
    </form>
</div>
<?php endif; ?>
<?php if ($cur && $cur->Kind === 'grp'): ?>
<div class="ch-dlg" id="memDlg" role="dialog" aria-modal="true" aria-labelledby="memDlgT">
    <form id="memForm" autocomplete="off" novalidate>
        <h3 id="memDlgT"><i class="fas fa-users"></i> গ্রুপের সদস্য</h3>
        <div id="memBody"><div class="gp-empty">লোড হচ্ছে...</div></div>
        <div class="err" id="memErr"></div>
        <div class="acts"><button type="button" class="no" data-close>বন্ধ করুন</button></div>
    </form>
</div>
<?php endif; ?>

<?php section_start('Scripts'); ?>
<?php if ($isSuper): ?>
<script>
(function () {
    // Super Admin — ইউজার খুঁজে চ্যাট খোলা
    var f = document.getElementById('saFind'), res = document.getElementById('saRes'), tm = null, seq = 0;
    if (!f) return;
    var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    f.addEventListener('input', function () {
        clearTimeout(tm);
        var q = f.value.trim();
        if (q.length < 2) { res.innerHTML = ''; return; }
        tm = setTimeout(function () {
            var my = ++seq;
            fetch('/Chat/AdminFind?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
                if (my !== seq) return;
                var u = (d && d.users) || [];
                res.innerHTML = u.length ? u.map(function (x) {
                    return '<button type="button" data-id="' + x.id + '"><span class="ch-av">' + esc(x.initials) + (x.photo ? '<img src="' + esc(x.photo) + '" alt="" onerror="this.remove()" />' : '') + '</span><span><b>' + esc(x.name) + '</b><small>@' + esc(x.user) + ' · ' + esc(x.role) + '</small></span></button>';
                }).join('') : '<div class="none">কাউকে পাওয়া যায়নি।</div>';
            }).catch(function () { res.innerHTML = '<div class="none">খোঁজা যায়নি — আবার চেষ্টা করুন।</div>'; });
        }, 250);
    });
    res.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-id]'); if (!b) return;
        document.getElementById('saUser').value = b.dataset.id; document.getElementById('saForm').submit();
    });
})();
</script>
<?php endif; ?>
<script>
(function () {
    var token = function () { var i = document.querySelector('input[name="__RequestVerificationToken"]'); return i ? i.value : ''; };
    var threadsBox = document.getElementById('chThreads');
    var CUR = <?= js($cur ? $cur->Key : '') ?>;

    // ===== তালিকা রিফ্রেশ (নতুন মেসেজ / নতুন চ্যাট) =====
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function drawThreads(list) {
        if (!list.length) return;
        threadsBox.innerHTML = list.map(function (t) {
            var cls = 'ch-t' + (t.id === CUR ? ' on' : '') + (t.unread && t.id !== CUR ? ' unread' : '') + (t.locked ? ' locked' : '');
            var av = t.group ? '<span class="ch-av grp"><i class="fas fa-users"></i></span>' : '<span class="ch-av">' + esc(t.initials) + (t.photo ? '<img src="' + esc(t.photo) + '" alt="' + esc((t.name || 'চ্যাট') + ' এর ছবি') + '" onerror="this.remove()" />' : '') + '</span>';
            var last = t.last ? (t.lastMine ? 'আপনি: ' : '') + esc(t.last) : esc(t.topic || 'চ্যাট শুরু করুন');
            return '<a class="' + cls + '" href="/Chat?c=' + encodeURIComponent(t.id) + '" data-id="' + esc(t.id) + '" data-kind="' + esc(t.kind || '') + '">' + av + '<span class="ch-tm"><span class="ch-tn"><b>' + esc(t.name) + '</b> <span class="ch-tr">' + esc(t.role)
                + '</span><small>' + esc(t.ago) + '</small></span>' + (t.sub ? '<span class="ch-ts">' + esc(t.sub) + '</span>' : '') + '<span class="ch-tl">' + last + '</span></span><span class="dot">' + (t.unread || 0) + '</span></a>';
        }).join('');
        applyFilter();
    }

    // ===== খোঁজা + ফিল্টার (তালিকার ভিতরে) =====
    var sIn = document.getElementById('chSearch'), chips = document.getElementById('chChips'), FILTER = 'all';
    function applyFilter() {
        var q = sIn ? sIn.value.trim().toLowerCase() : '';
        threadsBox.querySelectorAll('.ch-t').forEach(function (a) {
            var k = a.getAttribute('data-kind'), ok = true;
            if (FILTER === 'unread') ok = a.classList.contains('unread');
            else if (FILTER === 'grp') ok = k === 'grp';
            else if (FILTER === 'dir') ok = k !== 'grp';
            if (ok && q) ok = a.textContent.toLowerCase().indexOf(q) !== -1;
            a.classList.toggle('hide', !ok);
        });
    }
    if (chips) chips.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-f]'); if (!b) return;
        chips.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); }); FILTER = b.getAttribute('data-f'); applyFilter();
    });
    // প্যাকেজ নেওয়া শিক্ষার্থী: টিচার খোঁজা (নাম / ইউজারনেম / ইমেইল / Teacher ID)
    var tfBox = document.getElementById('tfBox'), tfRes = document.getElementById('tfRes'), tfTm = null, tfSeq = 0;
    if (sIn) sIn.addEventListener('input', function () {
        applyFilter();
        if (!tfBox) return;
        clearTimeout(tfTm);
        var q = sIn.value.trim();
        if (q.length < 2) { tfBox.hidden = true; tfRes.innerHTML = ''; return; }
        tfTm = setTimeout(async function () {
            var my = ++tfSeq;
            try {
                var r = await (await fetch('/Chat/FindTeacher?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
                if (my !== tfSeq) return;
                if (!r.success) { tfRes.innerHTML = '<div class="tf-none">' + esc(r.message || 'খোঁজা যায়নি') + '</div>'; tfBox.hidden = false; return; }
                tfRes.innerHTML = r.teachers.length ? r.teachers.map(function (x) {
                    return '<div class="tf-row"><span class="ch-av">' + esc(x.initials) + (x.photo ? '<img src="' + esc(x.photo) + '" alt="" onerror="this.remove()" />' : '') + '</span><span class="nm"><b>' + esc(x.name) + '</b><small>' + esc(x.code ? x.code + ' · ' : '') + '@' + esc(x.user) + '</small></span>'
                        + (x.open ? '<button type="button" data-tid="' + x.id + '"><i class="fas fa-comment"></i> মেসেজ দিন</button>' : '<button type="button" disabled title="এই টিচারের প্রোফাইল এখন চালু নেই">বন্ধ</button>') + '</div>';
                }).join('') : '<div class="tf-none">এই নামে / আইডিতে কোনো টিচার পাওয়া যায়নি।</div>';
                tfBox.hidden = false;
            } catch (e) { }
        }, 300);
    });
    if (tfRes) tfRes.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-tid]'); if (!b) return;
        document.getElementById('tfId').value = b.getAttribute('data-tid'); document.getElementById('tfForm').submit();
    });
    // লাইভ ক্লাসের অনুমতি নেই / আরও সময় চাই: অ্যাডমিনের কাছে রিকোয়েস্ট (কারণ + কত ঘণ্টা)
    var lrDlg = document.getElementById('lrDlg');
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-livereq]'); if (!b || !lrDlg) return;
        e.preventDefault(); e.stopImmediatePropagation();
        document.querySelectorAll('.ch-dlg.open').forEach(function (d) { d.classList.remove('open'); });
        lrDlg.classList.add('open'); var f = document.getElementById('lrReason'); if (f) f.focus();
    }, true);
    var lrForm = document.getElementById('lrForm');
    if (lrForm && document.getElementById('lrOk')) lrForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        var err = document.getElementById('lrErr'), ok = document.getElementById('lrOk');
        var reason = lrForm.reason.value.trim(), hours = parseInt(lrForm.hours.value, 10);
        if (reason.length < 10) { err.textContent = 'কেন লাইভ ক্লাস নিচ্ছেন — একটু বিস্তারিত লিখুন।'; lrForm.reason.focus(); return; }
        if (!(hours >= 1 && hours <= 200)) { err.textContent = 'কত ঘণ্টা — ১ থেকে ২০০ এর মধ্যে দিন।'; lrForm.hours.focus(); return; }
        ok.disabled = true; err.textContent = '';
        try {
            var fd = new FormData(); fd.append('reason', reason); fd.append('hours', hours);
            fd.append('__RequestVerificationToken', document.querySelector('input[name="__RequestVerificationToken"]').value);
            var r = await (await fetch('/Chat/LiveRequest', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
            if (!r.success) { err.textContent = r.message || 'পাঠানো যায়নি।'; return; }
            lrForm.innerHTML = '';
            var box = document.createElement('div'); box.style.textAlign = 'center';
            box.innerHTML = '<i class="fas fa-circle-check" style="font-size:42px;color:#16A34A;display:block;margin:6px 0 10px"></i>';
            var p = document.createElement('p'); p.className = 'sub'; p.style.lineHeight = '1.6'; p.textContent = r.message; box.appendChild(p);
            var c = document.createElement('div'); c.className = 'acts'; c.innerHTML = '<button type="button" class="no">ঠিক আছে</button>';
            c.firstChild.addEventListener('click', function () { location.reload(); }); box.appendChild(c); lrForm.appendChild(box);
        } catch (er) { err.textContent = 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।'; }
        finally { ok.disabled = false; }
    });
    // প্যাকেজ ছাড়া টিচার: লাইভ ক্লাস / গ্রুপ বাটন চাপলে "প্যাকেজ কিনুন"
    var pkgDlg = document.getElementById('pkgDlg');
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-pkg]'); if (!b || !pkgDlg) return;
        e.preventDefault(); e.stopImmediatePropagation();
        document.getElementById('pkgDlgTx').innerHTML = b.getAttribute('data-pkg') === 'live'
            ? '<b>লাইভ ক্লাস</b> নিতে আলাদা <b>লাইভ ক্লাসের প্যাকেজ</b> লাগবে। সাধারণ প্যাকেজে শুধু চ্যাটে পড়ানোর বিষয় আর বেতন নিয়ে কথা বলা যায়।'
            : 'স্টুডেন্টদের নিয়ে <b>গ্রুপ</b> বানাতে টিচার প্যাকেজ লাগবে।';
        pkgDlg.classList.add('open');
    }, true);
    async function refreshThreads() {
        if (document.hidden) return;
        try { var r = await (await fetch('/Chat/Threads', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json(); if (r.success) drawThreads(r.threads); } catch (e) { }
    }
    setInterval(refreshThreads, 15000);

    // ===== গ্রুপ: তৈরি / সদস্য =====
    function gpost(url, fd) { fd.append('__RequestVerificationToken', token()); return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); }
    document.querySelectorAll('.ch-dlg [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('.ch-dlg').classList.remove('open'); }); });
    document.querySelectorAll('.ch-dlg').forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.classList.remove('open'); }); });
    var gNew = document.getElementById('grpNewBtn'), gDlg = document.getElementById('grpDlg');
    if (gNew && gDlg) {
        gNew.addEventListener('click', function () { gDlg.classList.add('open'); document.getElementById('grpName').focus(); });
        document.getElementById('grpForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var f = e.target, err = document.getElementById('grpErr'), ok = document.getElementById('grpOk');
            if (!f.name.value.trim()) { err.textContent = 'গ্রুপের নাম দিন।'; f.name.focus(); return; }
            if (!f.querySelector('input[name="members[]"]:checked')) { err.textContent = 'অন্তত একজন স্টুডেন্ট বাছাই করুন।'; return; }
            ok.disabled = true; err.textContent = '';
            try { var r = await gpost('/Chat/GroupCreate', new FormData(f)); if (!r.success) { err.textContent = r.message || 'তৈরি করা যায়নি।'; ok.disabled = false; return; } location.href = r.redirect; }
            catch (x) { err.textContent = 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।'; ok.disabled = false; }
        });
    }
    var mBtn = document.getElementById('grpMemBtn'), mDlg = document.getElementById('memDlg');
    if (mBtn && mDlg) {
        var mBody = document.getElementById('memBody'), mErr = document.getElementById('memErr');
        var av = function (u) { return '<span class="ch-av">' + esc(u.initials) + (u.photo ? '<img src="' + esc(u.photo) + '" alt="' + esc((u.name || 'সদস্য') + ' এর প্রোফাইল ছবি') + '" onerror="this.remove()" />' : '') + '</span>'; };
        var loadMembers = async function () {
            mErr.textContent = '';
            var r = await (await fetch('/Chat/GroupInfo?c=' + encodeURIComponent(CUR), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
            if (!r.success) { mBody.innerHTML = '<div class="gp-empty">' + esc(r.message || 'পাওয়া যায়নি') + '</div>'; return; }
            var h = '';
            if (r.owner) h += '<div class="gp-sec">গ্রুপের নাম</div><div class="gp-rename"><input id="gpNameIn" maxlength="80" value="' + esc(r.name) + '" /><button type="button" id="gpRename">Save</button></div>';
            h += '<div class="gp-sec">সদস্য (' + r.members.length + ')</div><div class="gp-list">' + r.members.map(function (u) {
                return '<div class="gp-row">' + av(u) + '<b>' + esc(u.name) + '</b>' + (u.teacher ? '<small>Teacher</small>' : (r.owner ? '<button type="button" class="rm" data-rm="' + u.id + '">সরান</button>' : '')) + '</div>';
            }).join('') + '</div>';
            if (r.owner) {
                h += '<div class="gp-sec">আরো স্টুডেন্ট যোগ করুন</div><div class="gp-list">' + (r.canAdd.length ? r.canAdd.map(function (u) {
                    return '<label class="gp-row"><input type="checkbox" name="add" value="' + u.id + '" />' + av(u) + '<b>' + esc(u.name) + '</b></label>';
                }).join('') : '<div class="gp-empty">আপনার সব স্টুডেন্ট এই গ্রুপে আছে।</div>') + '</div>';
                if (r.canAdd.length) h += '<div class="acts" style="margin-top:10px;"><button type="button" class="ok" id="gpAdd"><i class="fas fa-user-plus"></i> যোগ করুন</button></div>';
                h += '<button type="button" class="gp-danger" id="gpDel"><i class="fas fa-trash"></i> গ্রুপ মুছে দিন</button>';
            }
            mBody.innerHTML = h;
        };
        mBtn.addEventListener('click', function () { mDlg.classList.add('open'); loadMembers(); });
        mBody.addEventListener('click', async function (e) {
            var fd = new FormData(); fd.append('c', CUR); var r = null;
            try {
                if (e.target.closest('#gpRename')) { fd.append('name', document.getElementById('gpNameIn').value); r = await gpost('/Chat/GroupRename', fd); if (r.success) document.getElementById('grpTitle').textContent = document.getElementById('gpNameIn').value.trim(); }
                else if (e.target.closest('[data-rm]')) { if (!confirm('এই স্টুডেন্টকে গ্রুপ থেকে সরাবেন?')) return; fd.append('userId', e.target.closest('[data-rm]').getAttribute('data-rm')); r = await gpost('/Chat/GroupRemove', fd); }
                else if (e.target.closest('#gpAdd')) { mBody.querySelectorAll('input[name="add"]:checked').forEach(function (c) { fd.append('members[]', c.value); }); r = await gpost('/Chat/GroupAdd', fd); }
                else if (e.target.closest('#gpDel')) { if (!confirm('গ্রুপটি আর এর সব মেসেজ মুছে যাবে। নিশ্চিত?')) return; r = await gpost('/Chat/GroupDelete', fd); if (r.success) { location.href = r.redirect; return; } }
                else return;
                if (!r.success) { mErr.textContent = r.message || 'হয়নি।'; return; }
                loadMembers();
            } catch (x) { mErr.textContent = 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।'; }
        });
    }

    if (!CUR) return;

    // ===== কথোপকথন =====
    var box = document.getElementById('chMsgs'), form = document.getElementById('chForm'), ta = document.getElementById('chText'), send = document.getElementById('chSend');
    var closedBar = document.getElementById('chClosedBar');
    var lastId = 0, firstId = 0, lastDay = '', seenUpTo = <?= (int)$ViewBag->SeenUpTo ?>, seen = {}, closed = false, busy = false;

    function dayLabel(d) {
        var t = new Date(), y = new Date(Date.now() - 864e5);
        var f = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
        if (d === f(t)) return 'আজ'; if (d === f(y)) return 'গতকাল';
        var p = d.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }
    // লেখা শুধু টেক্সট হিসেবে বসে — কোনো লিংক ক্লিকযোগ্য হয় না
    function fill(el, text) { el.textContent = String(text); }
    var LOCK_KIND = <?= js($lockKind) ?>, FREE_LEFT = <?= js($freeLeft) ?>;
    // প্যাকেজ ছাড়া শিক্ষার্থী: টিচারের উত্তরের জায়গায় এই নমুনা লেখা ঝাপসা করে দেখায় (আসল লেখা সার্ভার পাঠায় না)
    var DUMMY_T = ['ওয়ালাইকুম আসসালাম, জি আমি পড়াতে পারব', 'সপ্তাহে ৩ দিন পড়াতে পারব, বিকেলে সময় আছে', 'আগে একদিন ডেমো ক্লাস নিতে পারি', 'বেতনটা আলোচনা করে ঠিক করা যাবে'];
    var LOCKED = <?= js($locked) ?>, DUMMY = ['আসসালামু আলাইকুম স্যার, আমার জন্য টিউশন খুঁজছি', 'সপ্তাহে কয়দিন পড়াতে পারবেন আর বেতন কত?', 'ক্লাস ৯ এর ম্যাথ আর ফিজিক্স', 'আপনি কি কাল থেকে শুরু করতে পারবেন?'];
    // ===== অনলাইন ক্লাস =====
    var CLASSES = {}, IS_TEACHER = <?= js(!empty($ViewBag->IsTeacher)) ?>, nextBar = document.getElementById('chNext');
    var PICON = { 'Zoom': 'fas fa-video', 'Google Meet': 'fas fa-video', 'Microsoft Teams': 'fas fa-users', 'মাষ্টার মশাই লাইভ': 'fas fa-tower-broadcast' };
    function clsState(c) {
        if (c.status === 'Cancelled') return ['cx', 'বাতিল করা হয়েছে'];
        var now = Date.now(), s = Date.parse(c.start), e = Date.parse(c.end);
        if (now >= e) return ['end', 'ক্লাস শেষ'];
        if (now >= s) return ['live', '● এখন চলছে'];
        if (s - now <= 15 * 60000) return ['soon', 'কিছুক্ষণের মধ্যে শুরু হবে'];
        return ['up', 'আসন্ন ক্লাস'];
    }
    function setClasses(list) { (list || []).forEach(function (c) { CLASSES[c.id] = c; }); drawCards(); drawNext(); }
    function drawCards() { box.querySelectorAll('.ch-cc[data-cls]').forEach(function (el) { var c = CLASSES[el.getAttribute('data-cls')]; if (c) el.replaceWith(card(c)); }); }
    function card(c) {
        var st = clsState(c), el = document.createElement('div'); el.className = 'ch-cc' + (c.status === 'Cancelled' ? ' cancelled' : ''); el.setAttribute('data-cls', c.id);
        var hd = document.createElement('div'); hd.className = 'hd'; hd.innerHTML = '<i class="' + (PICON[c.platform] || 'fas fa-video') + '"></i>';
        var t = document.createElement('div'); var b = document.createElement('b'); b.textContent = c.title; var sm = document.createElement('small'); sm.textContent = 'লাইভ ক্লাস · ' + c.platform; t.appendChild(b); t.appendChild(sm); hd.appendChild(t); el.appendChild(hd);
        var bd = document.createElement('div'); bd.className = 'bd';
        var l1 = document.createElement('div'); l1.innerHTML = '<i class="far fa-calendar"></i> '; l1.appendChild(document.createTextNode(dayLabel(c.day) + ', ' + c.time));
        var l2 = document.createElement('div'); l2.innerHTML = '<i class="far fa-clock"></i> '; l2.appendChild(document.createTextNode(c.dur + ' মিনিট'));
        var l3 = document.createElement('div'); l3.className = 'st ' + st[0]; l3.textContent = st[1];
        bd.appendChild(l1); bd.appendChild(l2); bd.appendChild(l3); el.appendChild(bd);
        if (st[0] !== 'cx' && st[0] !== 'end') {
            var ft = document.createElement('div'); ft.className = 'ft';
            var j = document.createElement('a'); j.className = 'ch-join' + (st[0] === 'live' ? ' live' : ''); j.href = c.link; j.target = '_blank'; j.rel = 'noopener nofollow';
            var internal = /^\/Live\//.test(c.link);
            if (internal) { j.target = '_self'; }
            j.innerHTML = internal && IS_TEACHER ? '<i class="fas fa-tower-broadcast"></i> লাইভ শুরু করুন' : '<i class="fas fa-right-to-bracket"></i> Join Class'; ft.appendChild(j);
            if (IS_TEACHER) { var x = document.createElement('button'); x.type = 'button'; x.className = 'cx-btn'; x.textContent = 'বাতিল'; x.setAttribute('data-cancel', c.id); ft.appendChild(x); }
            el.appendChild(ft);
        }
        return el;
    }
    function drawNext() {
        if (!nextBar) return;
        var now = Date.now(), list = Object.keys(CLASSES).map(function (k) { return CLASSES[k]; })
            .filter(function (c) { return c.status !== 'Cancelled' && Date.parse(c.end) > now; })
            .sort(function (a, b) { return Date.parse(a.start) - Date.parse(b.start); });
        if (!list.length) { nextBar.hidden = true; nextBar.innerHTML = ''; return; }
        var c = list[0], st = clsState(c);
        nextBar.innerHTML = '<i class="fas fa-calendar-check ic"></i><span class="tx"></span>';
        var tx = nextBar.querySelector('.tx');
        if (st[0] === 'live') { var lv = document.createElement('span'); lv.className = 'live'; lv.textContent = '● এখন ক্লাস চলছে: '; tx.appendChild(lv); }
        else tx.appendChild(document.createTextNode('পরের ক্লাস: '));
        var b = document.createElement('b'); b.textContent = dayLabel(c.day) + ', ' + c.time; tx.appendChild(b);
        tx.appendChild(document.createTextNode(' · ' + c.title));
        var j = document.createElement('a'); j.className = 'ch-join' + (st[0] === 'live' ? ' live' : ''); j.href = c.link; j.target = '_blank'; j.rel = 'noopener nofollow'; j.innerHTML = '<i class="fas fa-right-to-bracket"></i> Join';
        nextBar.appendChild(j); nextBar.hidden = false;
    }
    setInterval(function () { drawCards(); drawNext(); }, 30000);

    function bubble(m) {
        var w = document.createElement('div'); w.className = 'ch-m ' + (m.mine ? 'me' : 'them'); w.setAttribute('data-id', m.id || '');
        if (m.cls && CLASSES[m.cls]) { w.appendChild(card(CLASSES[m.cls])); var tm0 = document.createElement('div'); tm0.className = 'tm'; tm0.textContent = m.time || ''; w.appendChild(tm0); return w; }
        if (m.from && !m.mine) { var fr = document.createElement('div'); fr.className = 'from'; fr.textContent = m.from; w.appendChild(fr); }
        if (m.locked) { w.classList.add('lk'); var lb = document.createElement('div'); lb.className = 'bb'; lb.textContent = (LOCK_KIND === 'student' ? DUMMY_T : DUMMY)[m.id % 4]; lb.setAttribute('aria-label', 'লক করা মেসেজ'); w.appendChild(lb); var lt = document.createElement('div'); lt.className = 'tm'; lt.textContent = '🔒 ' + (m.time || ''); w.appendChild(lt); return w; }
        var b = document.createElement('div'); b.className = 'bb'; fill(b, m.body); w.appendChild(b);
        var tm = document.createElement('div'); tm.className = 'tm'; tm.textContent = m.time || ''; w.appendChild(tm);
        return w;
    }
    function nearBottom() { return box.scrollHeight - box.scrollTop - box.clientHeight < 120; }
    function toBottom() { box.scrollTop = box.scrollHeight; }
    function append(list) {
        var stick = nearBottom();
        list.forEach(function (m) {
            if (seen[m.id]) return; seen[m.id] = 1;
            // লক কার্ড থাকলে নতুন সবকিছু (দিনের লেখাসহ) কার্ডের উপরে বসে
            var lkc = box.querySelector('.ch-lock');
            if (m.day !== lastDay) { var d = document.createElement('div'); d.className = 'ch-day'; d.textContent = dayLabel(m.day); if (lkc) box.insertBefore(d, lkc); else box.appendChild(d); lastDay = m.day; }
            if (lkc) box.insertBefore(bubble(m), lkc); else box.appendChild(bubble(m));
            lastId = Math.max(lastId, m.id); if (!firstId || m.id < firstId) firstId = m.id;
        });
        drawSeen();
        if (typeof lockCard === 'function') lockCard();
        if (stick || list.some(function (m) { return m.mine; })) toBottom();
    }
    function drawSeen() {
        var old = box.querySelector('.ch-seen'); if (old) old.remove();
        var mine = box.querySelectorAll('.ch-m.me[data-id]'); if (!mine.length) return;
        var last = mine[mine.length - 1]; if (+last.getAttribute('data-id') > seenUpTo || box.lastElementChild !== last) return;
        var s = document.createElement('div'); s.className = 'ch-seen'; s.textContent = 'Seen'; last.after(s);
    }
    function setClosed() {
        if (closed) return; closed = true;
        closedBar.hidden = false; if (form) form.remove();
    }

    // প্রথম মেসেজগুলো
    setClasses(<?= js($ViewBag->Classes ?? []) ?>);
    append(<?= js($ViewBag->Messages) ?>);
    // লক কার্ড — টিচার: সবসময়; শিক্ষার্থী: টিচারের ঝাপসা উত্তর এলে
    function lockCard() {
        if (!LOCKED || box.querySelector('.ch-lock')) return;
        if (LOCK_KIND === 'student' && !box.querySelector('.ch-m.lk')) return;
        var lk = document.createElement('div'); lk.className = 'ch-lock';
        lk.innerHTML = LOCK_KIND === 'student'
            ? '<i class="fas fa-lock"></i><b>টিচার উত্তর দিয়েছেন</b><p>টিচার কী লিখেছেন দেখতে, চ্যাট চালিয়ে যেতে আর লাইভ ক্লাসে যোগ দিতে প্যাকেজ কিনুন।</p><a class="ch-buy" href="<?= e(student_package_url()) ?>"><i class="fas fa-crown"></i> চ্যাট দেখতে প্যাকেজ কিনুন</a>'
            : '<i class="fas fa-lock"></i><b>আপনার কাছে নতুন মেসেজ এসেছে</b><p>শিক্ষার্থী কী লিখেছে দেখতে আর উত্তর দিতে টিচার প্যাকেজ কিনুন।</p><a class="ch-buy" href="/Package?for=teacher"><i class="fas fa-crown"></i> চ্যাট করতে প্যাকেজ কিনুন</a>';
        box.appendChild(lk);
    }
    lockCard();
    toBottom();
    <?php if (!empty($ViewBag->HasOlder)): ?>
    (function () {
        var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'ch-older'; btn.textContent = 'আগের মেসেজ দেখুন';
        var intro = box.querySelector('.ch-intro'); box.insertBefore(btn, intro ? intro.nextSibling : box.firstChild);
        btn.addEventListener('click', async function () {
            btn.disabled = true; btn.textContent = 'লোড হচ্ছে...';
            try {
                var r = await (await fetch('/Chat/Messages?c=' + encodeURIComponent(CUR) + '&before=' + firstId)).json();
                if (!r.success) { if (r.closed) setClosed(); return; }
                var h = box.scrollHeight, frag = document.createDocumentFragment(), d0 = '';
                r.messages.forEach(function (m) {
                    if (seen[m.id]) return; seen[m.id] = 1;
                    if (m.day !== d0) { var d = document.createElement('div'); d.className = 'ch-day'; d.textContent = dayLabel(m.day); frag.appendChild(d); d0 = m.day; }
                    frag.appendChild(bubble(m)); if (m.id < firstId) firstId = m.id;
                });
                // একই দিনের লেবেল দুবার না দেখাতে
                var nextDay = btn.nextElementSibling; if (nextDay && nextDay.classList.contains('ch-day') && nextDay.textContent === dayLabel(d0)) nextDay.remove();
                btn.after(frag); box.scrollTop = box.scrollHeight - h;
                if (r.hasOlder) { btn.disabled = false; btn.textContent = 'আগের মেসেজ দেখুন'; } else btn.remove();
            } catch (e) { btn.disabled = false; btn.textContent = 'আবার চেষ্টা করুন'; }
        });
    })();
    <?php endif; ?>

    // নতুন মেসেজ — কয়েক সেকেন্ড পরপর
    async function poll() {
        if (closed || busy || document.hidden) return;
        busy = true;
        try {
            var r = await (await fetch('/Chat/Messages?c=' + encodeURIComponent(CUR) + '&after=' + lastId + '&read=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
            if (!r.success) { if (r.closed) setClosed(); return; }
            seenUpTo = r.seenUpTo || seenUpTo; setClasses(r.classes); append(r.messages);
        } catch (e) { } finally { busy = false; }
    }
    setInterval(poll, 3000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); refreshThreads(); } });

    // পাঠানো
    if (form) {
    ta.addEventListener('input', function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 140) + 'px'; });
    ta.addEventListener('keydown', function (e) {
        // ডেস্কটপে Enter = পাঠান, Shift+Enter = নতুন লাইন (মোবাইলে Enter নতুন লাইন)
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && window.matchMedia('(hover: hover)').matches) { e.preventDefault(); form.requestSubmit(); }
    });
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        var text = ta.value.trim(); if (!text || closed) return;
        var temp = bubble({ mine: true, body: text, time: '...' }); temp.classList.add('pending'); box.appendChild(temp); toBottom();
        ta.value = ''; ta.style.height = ''; ta.focus();
        var fd = new FormData(); fd.append('c', CUR); fd.append('body', text); fd.append('after', lastId); fd.append('__RequestVerificationToken', token());
        try {
            var r = await (await fetch('/Chat/Send', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
            if (!r.success) {
                temp.classList.remove('pending'); temp.classList.add('failed'); temp.querySelector('.tm').textContent = r.message || 'পাঠানো যায়নি';
                if (r.needPackage) {
                    var fx = document.createElement('a'); fx.className = 'ch-fix'; fx.href = r.needPackage; fx.textContent = r.linkText || 'প্যাকেজ কিনুন →';
                    temp.querySelector('.tm').appendChild(fx); if (!ta.value) ta.value = text; return;
                }
                if (r.closed) setClosed(); else if (!ta.value) ta.value = text;
                return;
            }
            temp.remove(); append(r.messages);
            if (FREE_LEFT !== null) { FREE_LEFT = Math.max(0, FREE_LEFT - 1); var fb = document.querySelector('#chFree [data-free]'); if (fb) fb.textContent = String(FREE_LEFT).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); }
        } catch (er) { temp.classList.remove('pending'); temp.classList.add('failed'); temp.querySelector('.tm').textContent = 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন'; if (!ta.value) ta.value = text; }
    });
    }
    // ===== টিচার: ক্লাস সেট / বাতিল =====
    var dlg = document.getElementById('chDlg'), cf = document.getElementById('chClsForm');
    async function post(url, data) {
        var fd = new FormData(); for (var k in data) fd.append(k, data[k]);
        fd.append('c', CUR); fd.append('after', lastId); fd.append('__RequestVerificationToken', token());
        return (await fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
    }
    if (dlg) {
        var pad = function (n) { return String(n).padStart(2, '0'); };
        var openDlg = function () {
            var d = new Date(Date.now() + 3600000); d.setMinutes(0);
            if (!cf.date.value) cf.date.value = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
            if (!cf.time.value) cf.time.value = pad(d.getHours()) + ':00';
            var t = new Date(); cf.date.min = t.getFullYear() + '-' + pad(t.getMonth() + 1) + '-' + pad(t.getDate());
            document.getElementById('clsErr').textContent = ''; dlg.classList.add('open'); cf.elements['title'].focus();
        };
        var closeDlg = function () { dlg.classList.remove('open'); };
        document.getElementById('chClsBtn').addEventListener('click', openDlg);
        document.getElementById('clsNo').addEventListener('click', closeDlg);
        dlg.addEventListener('click', function (e) { if (e.target === dlg) closeDlg(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && dlg.classList.contains('open')) closeDlg(); });
        cf.addEventListener('submit', async function (e) {
            e.preventDefault();
            var err = document.getElementById('clsErr'), ok = document.getElementById('clsOk');
            if (!cf.date.value || !cf.time.value) { err.textContent = 'তারিখ আর সময় দিন।'; return; }
            ok.disabled = true; err.textContent = '';
            try {
                var r = await post('/Chat/CreateClass', { title: cf.elements['title'].value.trim(), date: cf.date.value, time: cf.time.value, duration: cf.duration.value });
                if (!r.success) { err.innerHTML = ''; err.textContent = r.message || 'সেট করা যায়নি।'; if (r.needReq) { var a = document.createElement('a'); a.href = '#'; a.setAttribute('data-livereq', '1'); a.textContent = ' রিকোয়েস্ট পাঠান →'; err.appendChild(a); } if (r.closed) { closeDlg(); setClosed(); } return; }
                setClasses(r.classes); append(r.messages); cf.reset(); closeDlg();
            } catch (er) { err.textContent = 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।'; }
            finally { ok.disabled = false; }
        });
    }
    box.addEventListener('click', async function (e) {
        var x = e.target.closest('[data-cancel]'); if (!x || !IS_TEACHER) return;
        if (!confirm('এই ক্লাসটি বাতিল করবেন? স্টুডেন্টকে জানানো হবে।')) return;
        x.disabled = true;
        try { var r = await post('/Chat/CancelClass', { id: x.getAttribute('data-cancel') }); if (!r.success) { alert(r.message || 'বাতিল করা যায়নি।'); x.disabled = false; return; } setClasses(r.classes); append(r.messages); }
        catch (er) { x.disabled = false; }
    });
    if (ta && window.matchMedia('(hover: hover)').matches) ta.focus();
})();
</script>
<script>
// ===== মোবাইলে মেসেজের পুশ নোটিফিকেশন (WhatsApp এর মতো) =====
(function () {
    var bars = document.querySelectorAll('[data-pn]'); if (!bars.length) return;
    var KEY = 'mm_pn_later';
    function later() { try { return Date.now() < +(localStorage.getItem(KEY) || 0); } catch (e) { return false; } }
    function setBars(st, msg) {
        bars.forEach(function (b) {
            var tx = b.querySelector('.pn-tx'), on = b.querySelector('[data-pn-on]'), x = b.querySelector('[data-pn-x]');
            b.classList.remove('on', 'warn'); on.hidden = false; x.hidden = false; on.disabled = false;
            if (st === 'on') {
                // চালু থাকলে শুধু চ্যাটের তালিকায় ছোট্ট লাইন — বন্ধ / টেস্ট
                if (b.dataset.pn !== 'list') { b.hidden = true; return; }
                b.classList.add('on'); tx.textContent = msg || 'এই ডিভাইসে মেসেজের নোটিফিকেশন চালু আছে।';
                on.textContent = 'টেস্ট'; on.dataset.act = 'test'; x.textContent = '🔕 মিউট'; x.dataset.act = 'off'; b.hidden = false; return;
            }
            if (st === 'muted') {
                if (b.dataset.pn !== 'list') { b.hidden = true; return; }
                b.classList.add('warn'); tx.textContent = msg || '🔕 মেসেজের নোটিফিকেশন মিউট করা আছে।';
                on.textContent = 'আবার চালু করুন'; on.dataset.act = 'on'; x.hidden = true; b.hidden = false; return;
            }
            if (st === 'unsupported') { b.hidden = true; return; }
            if (b.dataset.pn === 'cur' && later() && st === 'off') { b.hidden = true; return; }
            x.textContent = 'পরে'; x.dataset.act = 'later'; on.dataset.act = 'on'; on.textContent = 'চালু করুন';
            if (st === 'denied') { b.classList.add('warn'); tx.textContent = msg || 'নোটিফিকেশন Block করা আছে — ব্রাউজারের ঠিকানার পাশের 🔒 চিহ্ন → Notifications → Allow করে পেজটা আবার খুলুন।'; on.hidden = true; }
            else if (st === 'ios') { b.classList.add('warn'); tx.textContent = 'iPhone এ নোটিফিকেশন পেতে: Safari এর Share বাটন → "Add to Home Screen" চাপুন, তারপর Home Screen থেকে সাইটটা খুলে এখানে চালু করুন।'; on.hidden = true; }
            else tx.textContent = msg || 'মোবাইলে মেসেজের নোটিফিকেশন পেতে চালু করুন — সাইট বন্ধ থাকলেও WhatsApp এর মতো জানতে পারবেন।';
            b.hidden = false;
        });
    }
    function refresh(msg) { if (window.mmPush) mmPush.state().then(function (st) { setBars(st, msg); }); }
    document.addEventListener('click', async function (e) {
        var b = e.target.closest('[data-pn] button'); if (!b || !window.mmPush) return;
        var act = b.dataset.act;
        if (act === 'later') { try { localStorage.setItem(KEY, String(Date.now() + 3 * 86400000)); } catch (x) { } bars.forEach(function (x) { if (x.dataset.pn === 'cur') x.hidden = true; }); return; }
        b.disabled = true;
        var r;
        if (act === 'on') r = await mmPush.enable();
        else if (act === 'off') r = await mmPush.disable();
        else if (act === 'test') r = await mmPush.test();
        b.disabled = false;
        if (r && r.denied) { setBars('denied'); return; }
        if (act === 'test' || (r && !r.success)) { var st = await mmPush.state(); setBars(st, r && r.message); return; }
        refresh(r && r.message);
    });
    if (window.mmPush) refresh(); else window.addEventListener('load', function () { refresh(); });
    document.addEventListener('mm-push-change', function () { refresh(); });
})();
</script>

<?php section_end(); ?>
