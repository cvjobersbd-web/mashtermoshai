<?php
// ✅ সাইট সেটিংস লোড (থিম কালার, লোগো, সাইট নামের জন্য)
$layoutSettings = site_settings();

// ✅ Admin page হলে Footer hide করা হবে
$currentController = (string)($GLOBALS['__route']['controller'] ?? '');
$isAdminPage = strcasecmp($currentController, 'Admin') === 0;

// ✅ Branding helpers
$safeSiteName = $layoutSettings->GetSafeSiteName();
$navbarLogo = $layoutSettings->GetNavbarLogo();
$footerLogo = $layoutSettings->GetFooterLogo();

// ✅ লোগোর সাইজ অ্যাডমিন প্যানেল থেকে নিবে, তবে নেভবার ভাঙা রুখতে সর্বোচ্চ ৫০px লিমিট দেওয়া হলো
$safeLogoSize = min($layoutSettings->GetSafeLogoSize(), 50);

$logoRadius = $layoutSettings->GetLogoBorderRadius();
?>
<!DOCTYPE html>
<html lang="<?= site_lang() ?>">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
<?php
    // ===== ✅ SEO: টাইটেল, বর্ণনা, favicon, Google এর জন্য সাইটের নাম =====
    $__route = $GLOBALS['__route'] ?? [];
    $__isHome = strcasecmp((string)($__route['controller'] ?? ''), 'Home') === 0 && strcasecmp((string)($__route['action'] ?? ''), 'Index') === 0;
    $__scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $__host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'mashtermoshai.com'));
    $__origin = $__scheme . '://' . $__host;
    $__abs = fn(string $u) => preg_match('#^https?://#i', $u) ? $u : $__origin . '/' . ltrim($u, '/');
    $__pageTitle = !empty($ViewData['FullTitle']) ? (string)$ViewData['FullTitle'] : ($__isHome
        ? $safeSiteName . ' – Find Home Tutors & Tuitions in Bangladesh'
        : ($ViewData['Title'] ?? '') . ' - ' . $safeSiteName);
    // ✅ SEO: canonical সবসময় একই মূল ঠিকানায় (https, www ছাড়া, ?query ছাড়া) — www / http / ?ref= দিয়ে এলেও Google একটাই পেজ ধরে
    $__cPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if ($__isHome) $__cPath = '/';
    $__cPath = preg_replace('#/Index/?$#i', '', $__cPath) ?: '/';   // /FindTutor/Index আর /FindTutor একই পেজ
    $__canonical = !empty($ViewData['Canonical']) ? (string)$ViewData['Canonical'] : seo_origin() . $__cPath;
    if (empty($ViewData['Robots']) && seo_private_page((string)($__route['controller'] ?? ''), (string)($__route['action'] ?? ''))) $ViewData['Robots'] = 'noindex, follow';
    $__ogImage = !empty($ViewData['OgImage']) ? (string)$ViewData['OgImage'] : '';
    $__desc = seo_short_desc((string)($ViewData['Description'] ?? t('বাংলাদেশের বিশ্বস্ত টিউশন মিডিয়া — যাচাই করা হোম টিউটর খুঁজুন, অথবা টিউটর হিসেবে টিউশনে Apply করুন।', 'Bangladesh\'s trusted tuition media — find verified home tutors, or apply for tuitions as a tutor.')));
    $__favicon = $__abs($layoutSettings->GetFaviconUrl());
    $__altNames = array_values(array_filter(['মাষ্টারমশাই', 'Mashter Moshai', 'MashterMoshai', $__host], fn($n) => strcasecmp($n, $safeSiteName) !== 0));
    ?>
    <title><?= e($__pageTitle) ?></title>
    <meta name="description" content="<?= e($__desc) ?>" />
    <link rel="canonical" href="<?= e($__canonical) ?>" />
    <?php $__gs = google_seo_settings(); if ($__gs['gsc_verify'] !== ''): ?><meta name="google-site-verification" content="<?= e($__gs['gsc_verify']) ?>" /><?php endif; ?>
    <?php if ($__gs['gtm_id'] !== '' && !is_admin()): /* Google Tag Manager — অ্যাডমিন ট্র্যাক হয় না */ ?>
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',<?= js($__gs['gtm_id']) ?>);</script>
    <?php endif; ?>
    <?php if ($__gs['ga_direct'] && !is_admin()): /* Google Analytics (GA4) সরাসরি — GA4 GTM এর ভেতরে থাকলে এটা বন্ধ থাকে */ ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($__gs['ga_id']) ?>"></script>
    <script>window.dataLayer = window.dataLayer || []; function gtag() { dataLayer.push(arguments); } gtag('js', new Date()); gtag('config', <?= js($__gs['ga_id']) ?>);</script>
    <?php endif; ?>
    <?php if (!$isAdminPage): ?>
    <script>/* SEO: পরে লোড হওয়া ছবির alt এর শেষেও সাইটের নাম (helpers.php → brand_img_alts এর মতো) */
    (function () { var B = <?= js(seo_brand()) ?>, re = /মাষ্টার\s*মশাই|mashter\s*moshai/i;
        function fix(i) { var a = i.getAttribute('alt'); if (a && a.trim() && !re.test(a)) i.setAttribute('alt', a + ' | ' + B); }
        function scan(n) { if (n.nodeType !== 1) return; if (n.tagName === 'IMG') fix(n); else n.querySelectorAll('img[alt]').forEach(fix); }
        try { new MutationObserver(function (ms) { ms.forEach(function (m) { if (m.type === 'attributes') fix(m.target); else m.addedNodes.forEach(scan); }); })
            .observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['alt'] }); } catch (e) { }
    })();</script>
    <?php endif; ?>
    <?php if (!empty($ViewData['Robots'])): ?><meta name="robots" content="<?= e($ViewData['Robots']) ?>" /><?php endif; ?>

    <!-- ✅ ট্যাব আইকন + Google সার্চ রেজাল্টের আইকন (অ্যাডমিন সেটিংয়ের Navbar Logo) -->
    <link rel="icon" href="<?= e($__favicon) ?>" />
    <link rel="shortcut icon" href="<?= e($__favicon) ?>" />
    <link rel="apple-touch-icon" href="<?= e($__favicon) ?>" />

    <!-- ✅ Facebook / WhatsApp এ লিংক শেয়ার করলে যা দেখাবে -->
    <meta property="og:site_name" content="<?= e($safeSiteName) ?>" />
    <meta property="og:title" content="<?= e($__pageTitle) ?>" />
    <meta property="og:description" content="<?= e($__desc) ?>" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="<?= e($__canonical) ?>" />
    <meta property="og:image" content="<?= e($__ogImage !== '' ? $__abs($__ogImage) : $__favicon) ?>" />
    <meta name="application-name" content="<?= e($safeSiteName) ?>" />
    <meta name="apple-mobile-web-app-title" content="<?= e($safeSiteName) ?>" />
    <?php if (!$isAdminPage && empty($ViewData['Robots'])):
        // ✅ Schema.org (JSON-LD) — প্রতিটা পাবলিক পেজে: সাইট, প্রতিষ্ঠান, পেজ আর Breadcrumb; তালিকার পেজে ItemList ($ViewData['Schema'])
        $__so = seo_origin();
        $__crumbs = [['name' => t('হোম', 'Home'), 'url' => $__so . '/']];
        if (!$__isHome) {
            foreach ((array)($ViewData['Crumbs'] ?? []) as [$__cn, $__cu]) $__crumbs[] = ['name' => (string)$__cn, 'url' => $__so . '/' . ltrim((string)$__cu, '/')];
            $__crumbs[] = ['name' => (string)($ViewData['Title'] ?? $__pageTitle), 'url' => $__canonical];
        }
        $__graph = [
            ['@type' => 'WebSite', '@id' => $__so . '/#website', 'name' => $safeSiteName, 'alternateName' => $__altNames, 'url' => $__so . '/', 'inLanguage' => ['bn', 'en'], 'publisher' => ['@id' => $__so . '/#organization']],
            ['@type' => 'Organization', '@id' => $__so . '/#organization', 'name' => $safeSiteName, 'url' => $__so . '/', 'logo' => $__favicon],
            ['@type' => (string)($ViewData['SchemaType'] ?? 'WebPage'), '@id' => $__canonical . '#webpage', 'url' => $__canonical, 'name' => $__pageTitle,
                'description' => $__desc, 'inLanguage' => site_lang(), 'isPartOf' => ['@id' => $__so . '/#website'], 'publisher' => ['@id' => $__so . '/#organization'],
                'breadcrumb' => ['@id' => $__canonical . '#breadcrumb']],
            ['@type' => 'BreadcrumbList', '@id' => $__canonical . '#breadcrumb', 'itemListElement' => array_map(fn($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url']], $__crumbs, array_keys($__crumbs))],
        ];
        foreach ((array)($ViewData['Schema'] ?? []) as $__node) if (is_array($__node) && $__node) {
            if (($__node['@type'] ?? '') === 'ItemList') { if (!empty($__node['itemListElement'])) $__graph[2]['mainEntity'] = $__node; }   // তালিকাটা পেজের মূল বিষয়
            else $__graph[] = $__node;
        }
    ?>
    <script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => $__graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endif; ?>

    <!-- ✅ ফন্ট: শিরোনামে Sora, বাকি লেখায় Poppins (বাংলা অক্ষরের জন্য Hind Siliguri) -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Sora:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <?php $__twFile = APP_ROOT . '/app/assets/site.css'; $__twBuilt = is_file($__twFile); ?>
    <?php if (!$__twBuilt): /* আগে থেকে বানানো CSS না থাকলে আগের মতো CDN (ধীর) */ ?>
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            primary: '<?= e($layoutSettings->PrimaryColor) ?>',
                            cream: '<?= e($layoutSettings->SecondaryColor) ?>'
                        },
                        fontFamily: {
                            sans: ['Poppins', '"Hind Siliguri"', 'system-ui', 'sans-serif'],
                            serif: ['Sora', '"Hind Siliguri"', 'system-ui', 'sans-serif']
                        }
                    }
                }
            }
    </script>
    <?php endif; ?>

    <script>
            if (!('PageSwapEvent' in window)) document.documentElement.classList.add('no-vt');
    </script>

    <script type="speculationrules">
            {
                "prefetch": [
                    {
                        "where": {
                            "and": [
                                { "href_matches": "/*" },
                                { "not": { "selector_matches": "[data-no-prefetch], [download], [target=_blank]" } }
                            ]
                        },
                        "eagerness": "moderate"
                    }
                ]
            }
    </script>

    <style>
            /* ===== Theme Variables (Admin Settings থেকে লোড) ===== */
            :root {
                --primary-color: <?= e($layoutSettings->PrimaryColor) ?>;
                --secondary-color: <?= e($layoutSettings->SecondaryColor) ?>;
                --accent-color: <?= e($layoutSettings->AccentColor) ?>;
                --text-color: <?= e($layoutSettings->TextColor) ?>;
                --navbar-bg: <?= e($layoutSettings->NavbarBgColor) ?>;
                --footer-bg: <?= e($layoutSettings->FooterBgColor) ?>;
                /* ✅ মাস্টারমশাই থিম — গাঢ় Navbar/Footer এর উপর হালকা লেখা */
                --heading-color: #08224A;
                --button-hover: #0099D6;
                --icon-color: #028EA5;
                --nav-text: #EAF7FC;
                --footer-muted: rgba(255,255,255,0.75);

                /* ✅ ফন্ট */
                --font-body: 'Poppins', 'Hind Siliguri', system-ui, -apple-system, 'Segoe UI', sans-serif;
                --font-heading: 'Sora', 'Hind Siliguri', 'Poppins', system-ui, sans-serif;
                --bs-body-font-family: var(--font-body);
                --bs-font-sans-serif: var(--font-body);
            }

            html, body { font-family: var(--font-body); }
            body { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
            input, select, textarea, button, .btn, .form-control, .form-select, .dropdown-menu, .modal, .tooltip, .popover { font-family: inherit; }
            h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6, .font-serif { font-family: var(--font-heading); letter-spacing: -0.01em; }


            body {
                background-color: var(--secondary-color);
            }

            .navbar-custom {
                background-color: var(--navbar-bg) !important;
                border-bottom: 1px solid rgba(0,0,0,0.05);
            }

            .btn-primary-custom {
                background-color: var(--primary-color) !important;
                border-color: var(--primary-color) !important;
            }

                .btn-primary-custom:hover {
                    background-color: var(--button-hover) !important;
                    border-color: var(--button-hover) !important;
                }

            .text-primary-custom {
                color: var(--primary-color) !important;
            }

            .bg-primary-custom {
                background-color: var(--primary-color) !important;
            }

            .border-primary-custom {
                border-color: var(--primary-color) !important;
            }

            .footer-custom {
                background-color: var(--footer-bg);
                border-top: 1px solid rgba(0,0,0,0.05);
            }

            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 99;
            }

                .sidebar-overlay.active {
                    display: block;
                }

            .page-content {
                padding-top: 80px;
            }

            .admin-page .main-content {
                margin-left: 250px;
                padding: 20px;
                min-height: calc(100vh - 80px);
            }

            @media (max-width: 992px) {
                .admin-page .main-content {
                    margin-left: 0;
                    padding: 20px 15px;
                }
            }

            /* ===== Navbar overlap/wrap fix ===== */
            .nav-desktop-link {
                white-space: nowrap;
                flex-shrink: 0;
            }

            .profile-dropdown .nav-av { width: 30px; height: 30px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,.7); flex-shrink: 0; }
            .profile-dropdown .nav-av[hidden], .profile-dropdown .dropdown-toggle i[hidden] { display: none !important; }
            .profile-dropdown .dropdown-toggle {
                white-space: nowrap;
            }

                .profile-dropdown .dropdown-toggle > span:not(.caret) {
                    display: inline-block;
                    max-width: 130px;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                    vertical-align: middle;
                }
                @media (max-width: 1440px) { .profile-dropdown .dropdown-toggle > span:not(.caret) { max-width: 105px; } }

            /* ===== ড্রপডাউন মেনু স্টাইল ===== */
            .profile-dropdown .dropdown-toggle {
                color: var(--nav-text) !important;
                text-decoration: none !important;
                font-weight: 500;
                transition: opacity 0.3s;
                background: none;
                border: none;
                display: flex;
                align-items: center;
                gap: 6px;
                padding: 0;
                cursor: pointer;
            }

                .profile-dropdown .dropdown-toggle:hover {
                    opacity: 0.7;
                }

                .profile-dropdown .dropdown-toggle i {
                    font-size: 18px;
                }

                .profile-dropdown .dropdown-toggle .caret {
                    font-size: 12px;
                    margin-left: 4px;
                }

            .profile-dropdown .dropdown-menu {
                border: none;
                border-radius: 12px;
                box-shadow: 0 8px 30px rgba(0,0,0,0.12);
                padding: 8px 0;
                min-width: 240px;
                background: white;
                margin-top: 8px;
            }

                .profile-dropdown .dropdown-menu .dropdown-header {
                    padding: 10px 20px 6px;
                    font-weight: 600;
                    color: var(--heading-color);
                    border-bottom: 1px solid #f0f0f0;
                    margin-bottom: 4px;
                }

                    .profile-dropdown .dropdown-menu .dropdown-header small {
                        display: block;
                        font-weight: 400;
                        color: #64748B;
                        font-size: 12px;
                    }

                .profile-dropdown .dropdown-menu .dropdown-item {
                    padding: 10px 20px;
                    color: #334155;
                    font-size: 14px;
                    font-weight: 500;
                    transition: all 0.2s;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }

                    .profile-dropdown .dropdown-menu .dropdown-item:hover {
                        background-color: var(--secondary-color);
                        color: var(--heading-color);
                    }

                    .profile-dropdown .dropdown-menu .dropdown-item i {
                        width: 20px;
                        text-align: center;
                        color: #64748B;
                        font-size: 14px;
                    }

                    .profile-dropdown .dropdown-menu .dropdown-item:hover i {
                        color: var(--heading-color);
                    }

                .profile-dropdown .dropdown-menu .dropdown-divider {
                    margin: 4px 0;
                    border-color: #f0f0f0;
                }

                .profile-dropdown .dropdown-menu .dropdown-item.text-danger {
                    color: #e74c3c;
                }

                    .profile-dropdown .dropdown-menu .dropdown-item.text-danger i {
                        color: #e74c3c;
                    }

                    .profile-dropdown .dropdown-menu .dropdown-item.text-danger:hover {
                        background-color: #fde8e8;
                    }

                .profile-dropdown .dropdown-menu .dropdown-item .badge-role {
                    font-size: 10px;
                    padding: 2px 10px;
                    border-radius: 20px;
                    font-weight: 600;
                    background: #eef2f6;
                    color: #64748B;
                    margin-left: auto;
                }

                    .profile-dropdown .dropdown-menu .dropdown-item .badge-role.teacher {
                        background: #d1ecf1;
                        color: #0c6b7c;
                    }

                    .profile-dropdown .dropdown-menu .dropdown-item .badge-role.admin {
                        background: #fff3cd;
                        color: #b8860b;
                    }

            .profile-dropdown .dropdown-menu {
                right: 0;
                left: auto;
                top: 100%;
                display: block;
                opacity: 0;
                visibility: hidden;
                transform: translateY(-8px);
                transition: all 0.2s ease;
                pointer-events: none;
            }

            .profile-dropdown.show .dropdown-menu {
                opacity: 1;
                visibility: visible;
                transform: translateY(0);
                pointer-events: auto;
            }

            /* ===== Profile Views icon (নেভবার) ===== */
            .fr-nav-wrapper { margin-right: 4px; }
            .fr-nav-wrapper .notification-bell { text-decoration: none; font-size: 19px; }
            .fr-nav-wrapper .notif-badge { background: #FFB300 !important; color: #08224A !important; }
            .m-nav a .m-fr-badge {
                margin-left: auto; font-style: normal; background: #FFB300; color: #08224A; font-size: 11px; font-weight: 800;
                min-width: 22px; height: 20px; padding: 0 7px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;
            }

            /* ===== Notification Bell ===== */
            .notification-wrapper {
                position: relative;
                margin-right: 14px;
            }

            .notification-bell {
                background: none;
                border: none;
                color: var(--nav-text);
                font-size: 20px;
                cursor: pointer;
                position: relative;
                padding: 8px;
                transition: transform 0.2s;
                display: flex;
                align-items: center;
                justify-content: center;
            }

                .notification-bell:hover {
                    transform: scale(1.1);
                }

                .notification-bell .notif-badge {
                    position: absolute;
                    top: 2px;
                    right: 0px;
                    background: #e74c3c;
                    color: white;
                    font-size: 10px;
                    font-weight: 700;
                    padding: 2px 6px;
                    border-radius: 10px;
                    min-width: 18px;
                    text-align: center;
                    border: 2px solid var(--navbar-bg);
                    display: none;
                }

                    .notification-bell .notif-badge.show {
                        display: block;
                    }

            .notif-dropdown {
                position: absolute;
                top: calc(100% + 8px);
                right: 0;
                width: 380px;
                max-width: 92vw;
                background: white;
                border-radius: 14px;
                box-shadow: 0 12px 40px rgba(0,0,0,0.15);
                border: 1px solid rgba(0,0,0,0.06);
                opacity: 0;
                visibility: hidden;
                transform: translateY(-8px);
                transition: all 0.2s ease;
                pointer-events: none;
                z-index: 1000;
                overflow: hidden;
            }

            .notification-wrapper.show .notif-dropdown {
                opacity: 1;
                visibility: visible;
                transform: translateY(0);
                pointer-events: auto;
            }

            .notif-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 14px 18px;
                border-bottom: 1px solid #f0f0f0;
                background: #F5FBFF;
            }

                .notif-header h6 {
                    margin: 0;
                    font-size: 14px;
                    font-weight: 700;
                    color: var(--heading-color);
                }

            .notif-header-actions {
                display: flex;
                gap: 8px;
            }

                .notif-header-actions button {
                    background: none;
                    border: none;
                    color: var(--heading-color);
                    font-size: 11px;
                    font-weight: 600;
                    cursor: pointer;
                    padding: 4px 8px;
                    border-radius: 6px;
                    transition: background 0.2s;
                }

                    .notif-header-actions button:hover {
                        background: #DCECF5;
                    }

            .notif-list {
                max-height: 400px;
                overflow-y: auto;
            }

                .notif-list::-webkit-scrollbar {
                    width: 5px;
                }

                .notif-list::-webkit-scrollbar-thumb {
                    background: #B9D6E6;
                    border-radius: 10px;
                }

            .notif-item {
                display: flex;
                gap: 12px;
                padding: 14px 18px;
                border-bottom: 1px solid #f5f5f5;
                transition: background 0.2s;
                cursor: pointer;
                text-decoration: none;
                color: inherit;
            }

                .notif-item:hover {
                    background: #F5FBFF;
                }

                .notif-item.unread {
                    background: #FFFBF0;
                    border-left: 3px solid var(--accent-color);
                }

            .notif-icon {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                font-size: 16px;
            }

                .notif-icon.info {
                    background: #d1ecf1;
                    color: #0c6b7c;
                }

                .notif-icon.success {
                    background: #d4edda;
                    color: #155724;
                }

                .notif-icon.warning {
                    background: #fff3cd;
                    color: #856404;
                }

                .notif-icon.danger {
                    background: #f8d7da;
                    color: #721c24;
                }

            .notif-content {
                flex: 1;
                min-width: 0;
            }

                .notif-content .notif-title {
                    font-size: 13.5px;
                    font-weight: 700;
                    color: var(--heading-color);
                    margin: 0 0 2px;
                    line-height: 1.3;
                }

                .notif-content .notif-message {
                    font-size: 12.5px;
                    color: #64748B;
                    margin: 0 0 4px;
                    line-height: 1.4;
                    display: -webkit-box;
                    -webkit-line-clamp: 2;
                    -webkit-box-orient: vertical;
                    overflow: hidden;
                }

                .notif-content .notif-time {
                    font-size: 11px;
                    color: #5E6B7D;
                }

            .notif-empty {
                text-align: center;
                padding: 40px 20px;
                color: #5E6B7D;
            }

                .notif-empty i {
                    font-size: 36px;
                    color: #DCECF5;
                    margin-bottom: 10px;
                    display: block;
                }

                .notif-empty p {
                    margin: 0;
                    font-size: 13px;
                }

            .notif-footer {
                padding: 10px 18px;
                border-top: 1px solid #f0f0f0;
                background: #F5FBFF;
                text-align: center;
            }

                .notif-footer a {
                    font-size: 12px;
                    font-weight: 600;
                    color: var(--heading-color);
                    text-decoration: none;
                }

                    .notif-footer a:hover {
                        text-decoration: underline;
                    }

            /* ✅ মোবাইল/ট্যাবলেট: বেল হ্যামবার্গারের পাশে, ড্রপডাউন পুরো চওড়ায় */
            @media (max-width: 1279px) {
                .notification-wrapper { margin-right: 0; }
                .notification-bell {
                    width: 40px; height: 44px; padding: 0;
                    background: transparent; border: none; box-shadow: none;
                    color: var(--nav-text); font-size: 21px;
                }
                .notification-bell:hover { background: transparent; transform: scale(1.08); }
                .notification-bell .notif-badge { top: 4px; right: 0; }
                .notif-dropdown {
                    position: fixed; top: 76px; left: 10px; right: 10px;
                    width: auto; max-width: 440px; margin-left: auto;
                }
                .notif-list { max-height: 60vh; }
            }

            /* ===== Smooth Page Transition ===== */
            @media (prefers-reduced-motion: no-preference) {
                @view-transition {
                    navigation: auto;
                }
            }

            /* ===== মোবাইলে দ্রুত আর মসৃণ: পেজ বদলের ভারী অ্যানিমেশন আর হেডারের blur বন্ধ (কম দামি ফোনে এগুলোই ল্যাগ করে) ===== */
            html { touch-action: manipulation; -webkit-tap-highlight-color: transparent; }

            /* ===== ব্রাউজারের নিজের অংশগুলোও সাইটের রঙে (Impeccable: browser surfaces) ===== */
            ::selection { background: #BDEFFF; color: #08224A; }
            input, textarea { caret-color: #0277B6; }
            ::placeholder { color: #6B7280; opacity: 1; }
            :focus-visible { outline: 2px solid #0277B6; outline-offset: 2px; }
            h1, h2, h3 { text-wrap: balance; }
            p { text-wrap: pretty; }
            html { scrollbar-color: #B6C6D6 transparent; }
            @media (max-width: 1023px) {
                @view-transition { navigation: none; }
                html.no-vt main { animation: none !important; transition: none !important; }
                .site-header, .site-header.scrolled, .site-header.is-home.scrolled { -webkit-backdrop-filter: none !important; backdrop-filter: none !important; }
                .site-header.scrolled, .site-header.is-home.scrolled { background: #fff; }
            }

            ::view-transition-old(root),
            ::view-transition-new(root) {
                animation-duration: 0.3s;
                animation-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            }

            @keyframes pageEnter {
                from {
                    opacity: 0;
                    transform: translateY(12px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            html.no-vt main {
                animation: pageEnter 0.4s cubic-bezier(0.22, 1, 0.36, 1) backwards;
                transition: opacity 0.2s ease, transform 0.2s ease;
            }

                html.no-vt main.page-leaving {
                    opacity: 0;
                    transform: translateY(-6px);
                    pointer-events: none;
                }

            #pageProgress {
                position: fixed;
                top: 0;
                left: 0;
                height: 3px;
                width: 0;
                background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
                z-index: 9999;
                opacity: 0;
                pointer-events: none;
                transition: opacity 0.2s ease;
            }

                #pageProgress.active {
                    opacity: 1;
                    width: 75%;
                    transition: width 6s cubic-bezier(0.1, 0.6, 0.2, 1), opacity 0.2s ease;
                }

            /* ===== Smooth Buttons ===== */
            button,
            .btn,
            a.rounded-full {
                transition-property: color, background-color, border-color, opacity, box-shadow, transform;
                transition-duration: 0.2s;
                transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            }

                .btn-primary-custom:hover,
                a.rounded-full[style*="background-color"]:hover { 
                    box-shadow: 0 6px 16px rgba(2,184,245, 0.22);
                }

                button:not(:disabled):active,
                .btn:not(:disabled):active,
                a.rounded-full:active,
                .btn-primary-custom:active,
                a.rounded-full[style*="background-color"]:active {
                    transform: scale(0.96);
                    box-shadow: none;
                }

                button:focus-visible,
                .btn:focus-visible,
                a.rounded-full:focus-visible {
                    outline: 2px solid var(--primary-color);
                    outline-offset: 2px;
                }

            @media (prefers-reduced-motion: reduce) {
                html.no-vt main {
                    animation: none;
                    transition: none;
                }

                    html.no-vt main.page-leaving {
                        transform: none;
                    }

                #pageProgress.active {
                    transition: none;
                }

                button, .btn, a.rounded-full {
                    transition: none;
                }

                    button:active, .btn:active, a.rounded-full:active,
                    .btn-primary-custom:hover, .btn-primary-custom:active,
                    a.rounded-full[style*="background-color"]:hover,
                    a.rounded-full[style*="background-color"]:active {
                        transform: none;
                    }
            }

            /* ===== ✅ Logo: সাদা বক্স / গোল বর্ডার ছাড়া, লোগোর নিজের আকারে ===== */
            .brand-logo-box, .footer-brand-logo-box {
                display: inline-flex; align-items: center; flex-shrink: 0;
                background: none; border: none; padding: 0;
            }
            .brand-logo-box img, .footer-brand-logo-box img {
                display: block; height: <?= (int)max(40, $safeLogoSize + 4) ?>px; width: auto; max-width: 150px;
                object-fit: contain; border-radius: 10px; transition: transform 0.2s ease;
            }
            /* লোগো পুরোটা দেখায় — কোনো অংশ কাটা বা জুম করা হয় না */
            .brand-logo-box img, .footer-brand-logo-box img { border-radius: 8px; clip-path: none; transform: none; mix-blend-mode: normal; }
            .brand-logo-box img { height: 76px; max-width: 280px; }
            .brand-logo-box:hover img { transform: scale(1.04); }
            @media (max-width: 768px) { .brand-logo-box img { height: 64px; max-width: 220px; } }

            /* ===== ✅ নেভবার মেনু: কোন পেজে আছেন বোঝা যায় ===== */
            .nav-desktop-link {
                position: relative; display: inline-flex; align-items: center; gap: 7px;
                padding: 9px 14px; border-radius: 10px; font-size: 14px; font-weight: 500;
                color: var(--nav-text) !important; text-decoration: none; opacity: .85;
                transition: background .2s ease, opacity .2s ease, box-shadow .2s ease;
            }
            .nav-desktop-link i { font-size: 12px; }
            /* ৮টা মেনু সব স্ক্রিনে এক লাইনে — স্ক্রিন ছোট হলে বাটন ধাপে ধাপে ছোট হয় (কোনো "More" মেনু নেই) */
            @media (max-width: 1799px) {
                .nav-desktop-link { padding: 9px 8px; gap: 6px; font-size: 13.5px; }
                .nav-desktop-link.active::after { left: 8px; right: 8px; }
            }
            @media (max-width: 1535px) {
                .nav-desktop-link { padding: 8px 6px; gap: 5px; font-size: 13px; }
                .nav-desktop-link i { font-size: 11px; }
                .nav-desktop-link.active::after { left: 6px; right: 6px; }
            }
            @media (max-width: 1439px) {
                .nav-desktop-link { padding: 8px 5px; font-size: 12.5px; letter-spacing: -.1px; }
                .nav-desktop-link i { display: none; }
                .nav-desktop-link.active::after { left: 5px; right: 5px; }
            }
            @media (min-width: 1366px) and (max-width: 1439px) {
                .nav-desktop-link { padding: 8px 7px; font-size: 13.5px; letter-spacing: 0; }
                .nav-desktop-link.active::after { left: 7px; right: 7px; }
            }
            .nav-desktop-link:hover { opacity: 1; }
            .nav-desktop-link.active { opacity: 1; font-weight: 700; background: none; }
            .nav-desktop-link.active::after {
                content: ''; position: absolute; left: 14px; right: 14px; bottom: 2px; height: 3px; border-radius: 3px;
                background: var(--primary-color, #02B8F5);
            }

            /* ===== ✅ হালকা নেভবার (হিরোর সাথে মিশে যায়) — ড্রয়ার/ফুটার আগের মতো গাঢ় ===== */
            .site-header {
                --navbar-bg: #F4F9FE; --nav-text: #0B1F44;
                background: rgba(244,249,254,.96); box-shadow: inset 0 -1px 0 #E3ECF6;
                transition: background .25s ease, box-shadow .25s ease;
                -webkit-backdrop-filter: saturate(160%) blur(10px); backdrop-filter: saturate(160%) blur(10px);
            }
            .site-header.is-home { background: transparent; box-shadow: none; -webkit-backdrop-filter: none; backdrop-filter: none; }
            .site-header.scrolled, .site-header.is-home.scrolled {
                background: rgba(255,255,255,.94); box-shadow: inset 0 -1px 0 #E3ECF6, 0 6px 24px rgba(11,31,68,.07);
                -webkit-backdrop-filter: saturate(160%) blur(12px); backdrop-filter: saturate(160%) blur(12px);
            }
            .site-header .brand-sep { width: 1.5px; height: 34px; background: #94A3B8; opacity: .55; margin: 0 16px 0 14px; flex-shrink: 0; }
            .site-header .brand-word { font-family: var(--font-heading); font-size: 20px; font-weight: 700; color: #0B1F44; letter-spacing: .1px; white-space: nowrap; }
            @media (max-width: 1679px) and (min-width: 1280px) { .site-header .brand-sep, .site-header .brand-word { display: none; } }
            /* জায়গা না ধরলে (যেমন ইংরেজিতে বা মেনু বাড়লে) ধাপে ধাপে জায়গা বাঁচায় — JS হেডার মেপে ক্লাস দেয় */
            @media (min-width: 1680px) { #siteHeader > nav { max-width: 1680px; } }   /* বড় স্ক্রিনে হেডার একটু চওড়া — নামসহ সব এক লাইনে ধরে */
            .site-header.hd-fit1 .nav-desktop-link { padding-left: 6px; padding-right: 6px; gap: 5px; }
            .site-header.hd-fit1 .profile-dropdown .dropdown-toggle > span:not(.caret) { max-width: 110px; }
            .site-header.hd-fit2 .brand-sep, .site-header.hd-fit2 .brand-word { display: none; }
            .site-header.hd-fit3 .nav-desktop-link { padding-left: 4px; padding-right: 4px; font-size: 12.5px; }
            .site-header.hd-fit3 .nav-desktop-link i { display: none; }
            @media (max-width: 420px) { .site-header .brand-sep { margin: 0 10px; height: 28px; } .site-header .brand-word { font-size: 16px; } }
            @media (max-width: 359px) { .site-header .brand-sep, .site-header .brand-word { display: none; } }
            /* লগইন থাকলে মোবাইলে Messages + Bell + মেনু বাটনের জায়গা লাগে — তখন শুধু লোগো */
            @media (max-width: 560px) { .site-header:has(#notifBell) .brand-sep, .site-header:has(#notifBell) .brand-word { display: none; } }
            .site-header .nav-desktop-link { color: #0B1F44 !important; opacity: 1; font-weight: 600; border-radius: 9px; }
            .site-header .nav-desktop-link i { color: #0B1F44; }
            .site-header .nav-desktop-link:hover { background: none; color: #00A8D6 !important; }
            .site-header .nav-desktop-link:hover i { color: #0277B6; }
            /* ✅ যে পেজে আছেন — বক্স নয়, #00CFFF আন্ডারলাইন */
            .site-header .nav-desktop-link.active, .site-header .nav-desktop-link.active:hover { background: none; box-shadow: none; color: #0B1F44 !important; font-weight: 700; }
            .site-header .nav-desktop-link.active i { color: #0277B6; }
            .site-header .nav-desktop-link.active::after { display: block; background: #00CFFF; height: 3px; bottom: 0; }
            .site-header .notification-bell { color: #0B1F44; }
            .site-header .notification-bell:hover { color: #1769CF; }
            .site-header .profile-dropdown .nav-av { border-color: #CFE0F2; }
            .site-header .m-burger { background: rgba(11,31,68,.06); }
            .site-header .m-burger:hover { background: rgba(11,31,68,.11); }
            .chat-nav-wrap { margin-right: 4px; }
            .chat-nav-wrap .notification-bell { display: inline-flex; text-decoration: none; }
            @media (max-width: 1599px) and (min-width: 1280px) { .chat-nav-wrap { margin-right: 0; } }
            /* মেসেজ: নেভবারে আইকন না — চিঠি মুখে কবুতর (ডানা ঝাপটায়, মাউস / আঙুল দিয়ে টেনে যেকোনো জায়গায় সরানো যায়) */
            .chat-nav-wrap { display: none !important; }
            .chat-fab { display: block; position: fixed; right: 22px; bottom: 18px; z-index: 1060; width: 116px; height: 92px; text-decoration: none; touch-action: none; cursor: grab;
                -webkit-user-drag: none; user-select: none; -webkit-tap-highlight-color: transparent;
                animation: doveBob 1.8s ease-in-out infinite; will-change: transform; }
            .chat-fab.drag { cursor: grabbing; animation: none; }
            /* ছায়া শুধু স্থির শরীরের ছবিতে — নড়তে থাকা ডানায় filter থাকলে প্রতি ফ্রেমে নতুন করে আঁকতে হয় (ল্যাগ) */
            .chat-fab .dv-body { filter: drop-shadow(0 8px 10px rgba(8,34,74,.2)); }
            .chat-fab img { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; user-select: none; -webkit-user-drag: none; }
            .chat-fab .dv-wing { transform-origin: 52% 58%; animation: doveFlap .42s ease-in-out infinite alternate; will-change: transform; }
            .chat-fab:hover .dv-wing, .chat-fab.drag .dv-wing { animation-duration: .22s; }
            @keyframes doveFlap { from { transform: scaleY(1) rotate(0deg); } to { transform: scaleY(.45) rotate(-4deg); } }
            @keyframes doveBob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
            @media (prefers-reduced-motion: reduce) { .chat-fab, .chat-fab .dv-wing { animation: none; } }
            /* না-পড়া মেসেজের সংখ্যা — খামের উপরে */
            .chat-fab .fab-badge { position: absolute; left: 22%; top: 67%; transform: translate(-50%, -50%) rotate(-8deg); min-width: 15px; height: 15px; padding: 0 3px; border-radius: 8px; box-sizing: border-box; letter-spacing: 0;
                background: #EF4444; color: #fff; font-size: 9.5px; font-weight: 800; line-height: 1; display: none; align-items: center; justify-content: center; border: 1.5px solid #fff; box-shadow: 0 1px 3px rgba(239,68,68,.45); }
            .chat-fab .fab-badge.show { display: inline-flex; animation: fabPop 1.6s ease-in-out infinite; }
            @keyframes fabPop { 0%, 100% { transform: translate(-50%, -50%) rotate(-8deg) scale(1); } 50% { transform: translate(-50%, -50%) rotate(-8deg) scale(1.08); } }
            body:has(.exp-bar) .chat-fab:not(.moved) { bottom: 86px; }
            @media (max-width: 1023px) {
                .chat-fab { width: 80px; height: 64px; right: 12px; bottom: 14px; }
                .chat-fab .fab-badge { min-width: 13px; height: 13px; font-size: 8.5px; padding: 0 3px; border-width: 1px; }
                body:has(.exp-bar) .chat-fab:not(.moved) { bottom: 96px; }
            }
            /* ===== Find Tutor সাবমেনু ===== */
            .nav-dd { position: relative; display: inline-flex; }
            .nav-dd-caret { font-size: 9px !important; margin-left: 2px; opacity: .7; transition: transform .2s; display: inline-block !important; }
            .nav-dd:hover .nav-dd-caret, .nav-dd:focus-within .nav-dd-caret { transform: rotate(180deg); }
            .nav-dd-menu { position: absolute; top: calc(100% + 8px); left: 50%; transform: translate(-50%, 6px); min-width: 280px; background: #fff; border: 1px solid #E3ECF6; border-radius: 14px;
                box-shadow: 0 16px 40px rgba(11,31,68,.14); padding: 8px; opacity: 0; visibility: hidden; transition: opacity .18s, transform .18s, visibility .18s; z-index: 1100; }
            .nav-dd-menu::before { content: ''; position: absolute; left: 0; right: 0; top: -12px; height: 12px; }
            .nav-dd:hover .nav-dd-menu, .nav-dd:focus-within .nav-dd-menu, .nav-dd.open .nav-dd-menu { opacity: 1; visibility: visible; transform: translate(-50%, 0); }
            .nav-dd-menu a { display: flex; align-items: flex-start; gap: 12px; padding: 10px 12px; border-radius: 10px; text-decoration: none; color: #0B1F44; }
            .nav-dd-menu a:hover, .nav-dd-menu a.on { background: #E6F9FF; }
            .nav-dd-menu a > i { width: 34px; height: 34px; border-radius: 9px; background: #E6F9FF; color: #00A8D6; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
            .nav-dd-menu a:hover > i, .nav-dd-menu a.on > i { background: #00CFFF; color: #08224A; }
            .nav-dd-menu b { display: block; font-size: 14px; font-weight: 700; }
            .nav-dd-menu small { display: block; font-size: 12px; color: #64748B; margin-top: 1px; white-space: normal; }
            /* ===== নেভবারের চলমান আন্ডারলাইন — মাউস যেদিকে যায়, বাতাসের মতো আলতো করে সেদিকে সরে; মাউস সরালে আবার বর্তমান পেজে ফিরে আসে ===== */
            #navLinks { position: relative; }
            .nav-ink { position: absolute; left: 0; top: 0; width: 0; height: 3px; border-radius: 3px; background: #00CFFF; pointer-events: none; opacity: 0; z-index: 1;
                transition: transform .45s cubic-bezier(.22,1,.36,1), width .45s cubic-bezier(.22,1,.36,1), opacity .3s ease; }
            #navLinks.ink-on .nav-ink { opacity: 1; }
            /* JS চালু থাকলে স্থির আন্ডারলাইন লুকায় — চলমানটাই দেখায়; অন্য মেনুতে গেলে বর্তমান পেজে হালকা একটা দাগ থাকে */
            .site-header #navLinks.ink-ready .nav-desktop-link.active::after { opacity: 0; transition: opacity .35s ease; }
            .site-header #navLinks.ink-ready.ink-away .nav-desktop-link.active::after { opacity: .28; }
            .site-header #navLinks.ink-ready .nav-desktop-link.ink-hover { color: #0277B6 !important; }
            @media (prefers-reduced-motion: reduce) { .nav-ink { transition: opacity .2s; } }
            .footer-brand-logo-box img { height: 104px; max-width: 340px; }
            /* ফুটার: লোগো, তার নিচে সাইটের নাম + ট্যাগলাইন (ফোনে মাঝখানে, বড় স্ক্রিনে বাম দিকে) */
            .footer-brand { display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center; }
            @media (min-width: 640px) { .footer-brand { align-items: flex-start; text-align: left; } }
            @media (max-width: 640px) { .footer-brand-logo-box img { height: 88px; } }

            .brand-site-name {
                color: var(--nav-text);
                font-weight: 700;
                letter-spacing: 0.3px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 220px;
            }

            @media (max-width: 768px) {
                .brand-site-name {
                    display: none;
                }
            }

            /* =========================================================
               ✅ MOBILE HAMBURGER + RIGHT-SIDE DRAWER (৫০% চওড়া)
               ========================================================= */
            .m-burger {
                position: relative; width: 44px; height: 44px; border: none; background: rgba(255,255,255,0.08);
                border-radius: 12px; cursor: pointer; flex-shrink: 0; z-index: 1102;
                transition: background .25s ease;
            }
            .m-burger:hover { background: rgba(255,255,255,0.16); }
            .m-burger span {
                position: absolute; left: 11px; width: 22px; height: 2.4px; border-radius: 2px; background: var(--nav-text);
                transition: transform .4s cubic-bezier(.22,1,.36,1), opacity .25s ease, top .4s cubic-bezier(.22,1,.36,1);
            }
            .m-burger span:nth-child(1) { top: 14px; }
            .m-burger span:nth-child(2) { top: 21px; }
            .m-burger span:nth-child(3) { top: 28px; }
            html.m-open .m-burger span:nth-child(1) { top: 21px; transform: rotate(45deg); }
            html.m-open .m-burger span:nth-child(2) { opacity: 0; transform: translateX(8px); }
            html.m-open .m-burger span:nth-child(3) { top: 21px; transform: rotate(-45deg); }

            .m-overlay {
                position: fixed; inset: 0; z-index: 1100; background: rgba(8,34,74,0.45);
                backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px);
                opacity: 0; visibility: hidden; transition: opacity .4s ease, visibility .4s ease;
            }
            .m-drawer {
                position: fixed; top: 0; right: 0; bottom: 0; z-index: 1101;
                width: 50%; min-width: 180px;
                background: var(--navbar-bg); color: var(--nav-text);
                display: flex; flex-direction: column;
                transform: translateX(100%); visibility: hidden;
                transition: transform .5s cubic-bezier(.22,1,.36,1), visibility .5s;
                box-shadow: -18px 0 40px rgba(8,34,74,0.35);
                border-top-left-radius: 22px; border-bottom-left-radius: 22px;
                padding-bottom: env(safe-area-inset-bottom);
                overscroll-behavior: contain;
            }
            html.m-open { overflow: hidden; }
            html.m-open body { overflow: hidden; }
            html.m-open .m-overlay { opacity: 1; visibility: visible; }
            html.m-open .m-drawer { transform: translateX(0); visibility: visible; }
            @media (min-width: 1280px) { .m-drawer, .m-overlay { display: none; } }

            .m-drawer-head {
                display: flex; align-items: center; justify-content: space-between; gap: 10px;
                padding: 16px 16px 14px; border-bottom: 1px solid rgba(255,255,255,0.1);
            }
            .m-brand { display: flex; align-items: center; gap: 10px; min-width: 0; text-decoration: none; color: #fff; }
            .m-brand-logo { flex-shrink: 0; display: flex; align-items: center; }
            .m-brand-logo img { height: 50px; width: auto; max-width: 140px; object-fit: contain; border-radius: 8px; }
            .m-brand-name { font-family: var(--font-heading); font-weight: 700; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .m-close {
                width: 38px; height: 38px; border-radius: 50%; border: none; flex-shrink: 0;
                background: rgba(255,255,255,0.1); color: #fff; font-size: 16px; cursor: pointer;
                transition: transform .3s ease, background .2s;
            }
            .m-close:hover { background: rgba(255,255,255,0.2); transform: rotate(90deg); }

            .m-drawer-body { flex: 1; overflow-y: auto; padding: 12px 10px 16px; -webkit-overflow-scrolling: touch; }
            .m-user {
                display: flex; align-items: center; gap: 10px; padding: 12px; margin-bottom: 6px; border-radius: 14px;
                background: rgba(255,255,255,0.08); text-decoration: none; color: #fff;
            }
            .m-avatar {
                width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0; overflow: hidden;
                background: var(--primary-color); color: #08224A; font-weight: 700; display: flex; align-items: center; justify-content: center;
                border: 2px solid rgba(255,255,255,0.6);
            }
            .m-avatar img { width: 100%; height: 100%; object-fit: cover; }
            .m-user-info { min-width: 0; display: flex; flex-direction: column; }
            .m-user-info strong { font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .m-user-info small { font-size: 11.5px; opacity: .75; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

            .m-label { font-size: 10.5px; letter-spacing: 1.2px; text-transform: uppercase; opacity: .55; font-weight: 700; padding: 14px 12px 6px; }
            .m-nav { display: flex; flex-direction: column; gap: 2px; }
            .m-nav a {
                display: flex; align-items: center; gap: 12px; padding: 12px 12px; border-radius: 12px;
                color: var(--nav-text); text-decoration: none; font-size: 14.5px; font-weight: 500;
                transition: background .2s ease, padding-left .25s ease;
                opacity: 0; transform: translateX(24px);
            }
            .m-nav a i { width: 20px; text-align: center; font-size: 15px; opacity: .85; flex-shrink: 0; }
            .m-nav a span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .m-nav a:hover { background: rgba(255,255,255,0.08); padding-left: 16px; color: #fff; }
            .m-nav a.active { background: var(--primary-color); color: #08224A; box-shadow: 0 6px 16px rgba(2,184,245,0.3); }
            .m-nav a.active i { opacity: 1; }
            .m-badge { margin-left: auto; font-style: normal; background: #e74c3c; color: #fff; font-size: 11px; font-weight: 700; padding: 1px 8px; border-radius: 10px; }

            html.m-open .m-nav a { animation: mSlideIn .45s cubic-bezier(.22,1,.36,1) forwards; }
            html.m-open .m-nav a:nth-child(1) { animation-delay: .08s; }
            html.m-open .m-nav a:nth-child(2) { animation-delay: .12s; }
            html.m-open .m-nav a:nth-child(3) { animation-delay: .16s; }
            html.m-open .m-nav a:nth-child(4) { animation-delay: .20s; }
            html.m-open .m-nav a:nth-child(5) { animation-delay: .24s; }
            html.m-open .m-nav a:nth-child(n+6) { animation-delay: .28s; }
            @keyframes mSlideIn { to { opacity: 1; transform: none; } }

            .m-drawer-foot { padding: 12px 14px 16px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; flex-direction: column; gap: 8px; }
            .m-logout, .m-cta {
                width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;
                padding: 11px; border-radius: 12px; font-weight: 600; font-size: 14px; text-decoration: none; cursor: pointer;
            }
            .m-logout { background: rgba(231,76,60,0.12); color: #ff8a7a; border: 1px solid rgba(231,76,60,0.35); }
            .m-logout:hover { background: rgba(231,76,60,0.22); }
            .m-cta { background: var(--primary-color); color: #08224A; border: none; }
            .m-cta:hover { background: var(--button-hover); color: #fff; }
            .m-cta.ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,0.35); }
            .m-cta.ghost:hover { background: rgba(255,255,255,0.1); color: #fff; }

            /* ছোট ফোনে ৫০% চওড়ায় সব যেন সুন্দরভাবে ধরে */
            @media (max-width: 520px) {
                .m-drawer-head { padding: 12px 10px; }
                .m-brand-name { display: none; }
                .m-drawer-body { padding: 8px 6px 12px; }
                .m-user { padding: 9px; gap: 8px; }
                .m-avatar { width: 34px; height: 34px; font-size: 12px; }
                .m-user-info strong { font-size: 13px; }
                .m-label { padding: 12px 8px 4px; }
                .m-nav a { padding: 11px 8px; gap: 9px; font-size: 13.5px; }
                .m-nav a:hover { padding-left: 11px; }
                .m-nav a i { width: 18px; font-size: 14px; }
                .m-drawer-foot { padding: 10px 8px 14px; }
                .m-logout, .m-cta { font-size: 13px; padding: 10px 6px; }
            }

            @media (prefers-reduced-motion: reduce) {
                .m-drawer, .m-overlay, .m-burger span { transition: none; }
                html.m-open .m-nav a { animation: none; opacity: 1; transform: none; }
            }

            /* =========================================================
               ✅ GLOBAL MOBILE POLISH
               ========================================================= */
            body { max-width: 100%; overflow-x: clip; }
            img, video, iframe { max-width: 100%; }
            @media (max-width: 576px) {
                .modal-dialog { margin: 10px; }
                .container, .container-fluid { padding-left: 14px; padding-right: 14px; }
                input, select, textarea { font-size: 16px !important; } /* iOS zoom বন্ধ */
            }
    
        /* ===== Footer social icons ===== */
        .footer-social { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .footer-social-icons { display: flex; flex-wrap: wrap; gap: 8px; }
        .footer-social-link { width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,0.08); color: var(--footer-muted); font-size: 15px; text-decoration: none;
            transition: background .2s, color .2s, transform .2s; }
        .footer-social-link:hover { background: #fff; color: var(--brand);  }
        @media (max-width: 640px) { .footer-social { justify-content: center; width: 100%; } }
        /* ফুটারের লিংক কলাম */
        .footer-nav { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px 40px; margin-top: 30px; padding-top: 26px; border-top: 1px solid rgba(255,255,255,0.15); }
        .footer-nav .footer-h { font-family: var(--font-heading); font-size: 15px; font-weight: 700; color: #fff; margin: 0 0 12px; letter-spacing: .2px; }
        .footer-nav ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 9px; }
        .footer-nav a { color: var(--footer-muted); text-decoration: none; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; transition: color .2s, transform .2s; }
        .footer-nav a i { font-size: 11px; opacity: .6; }
        .footer-nav a:hover { color: #fff; transform: translateX(2px); }
        @media (max-width: 640px) { .footer-nav { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px 18px; } .footer-nav > div:first-child { grid-column: 1 / -1; } }
</style>
    <?= blue_tick_css() ?>
<?php if (px_trackable()): $__pxId = meta_pixel_id(); $__pxQ = pixel_take(); $__pxUd = px_user_data();
    $__pxPv = px_event_on('PageView') ? bin2hex(random_bytes(8)) : '';
    if ($__pxPv !== '') capi_queue('PageView', [], $__pxPv); ?>
    <!-- Meta Pixel Code (অ্যাডমিনদের জন্য লোড হয় না) -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '<?= e($__pxId) ?>'<?= $__pxUd ? ', ' . json_encode($__pxUd) : '' ?>);
<?php if ($__pxPv !== ''): ?>    fbq('track', 'PageView', {}, { eventID: '<?= $__pxPv ?>' });
<?php endif; ?>
    (function () {
        // সাইটের ইভেন্ট (ViewContent, Search, CompleteRegistration, Lead, PostRequest) — সার্ভার থেকে আসে
        var STD = ['ViewContent', 'Search', 'CompleteRegistration', 'Lead', 'Contact', 'Purchase', 'InitiateCheckout', 'SubmitApplication'];
        var seen = {};
        window.mmPixel = function (list) {
            (list || []).forEach(function (x) {
                if (!x || !x.e || seen[x.id]) return; seen[x.id] = 1;
                try { fbq(STD.indexOf(x.e) >= 0 ? 'track' : 'trackCustom', x.e, x.p || {}, x.id ? { eventID: x.id } : undefined); } catch (err) { }
            });
        };
        mmPixel(<?= json_encode(array_values($__pxQ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
        // AJAX (fetch / jQuery) রেসপন্সে "_px" থাকলে সেই ইভেন্ট চালানো
        if (window.fetch) {
            var _f = window.fetch;
            window.fetch = function () {
                return _f.apply(this, arguments).then(function (res) {
                    try {
                        if ((res.headers.get('content-type') || '').indexOf('json') >= 0) {
                            res.clone().json().then(function (d) { if (d && d._px) mmPixel(d._px); }).catch(function () { });
                        }
                    } catch (err) { }
                    return res;
                });
            };
        }
        document.addEventListener('DOMContentLoaded', function () {
            if (window.jQuery) jQuery(document).ajaxSuccess(function (ev, xhr) { try { var d = xhr.responseJSON || JSON.parse(xhr.responseText); if (d && d._px) mmPixel(d._px); } catch (err) { } });
        });
    })();
    </script>
<?php if ($__pxPv !== ''): ?>    <noscript><img height="1" width="1" style="display:none" alt="fb pixel"
    src="https://www.facebook.com/tr?id=<?= e($__pxId) ?>&ev=PageView&noscript=1"
    /></noscript>
<?php endif; ?>
    <!-- End Meta Pixel Code -->
<?php endif; ?>
    <style>
        .lang-sw { display: inline-flex; align-items: center; gap: 2px; height: 34px; padding: 0 4px; border-radius: 999px; border: 1.5px solid #DCE7F0; background: #fff; cursor: pointer; font-family: inherit; font-size: 12px; font-weight: 800; color: #64748B; margin-right: 6px; flex-shrink: 0; }
        .lang-sw span { padding: 3px 7px; border-radius: 999px; line-height: 1.2; }
        .lang-sw span.on { background: #08224A; color: #fff; }
        .lang-sw:hover { border-color: #02B8F5; }
        @media (max-width: 420px) { .lang-sw { padding: 0 2px; margin-right: 0; height: 30px; font-size: 11px; } .lang-sw span { padding: 3px 5px; } }
    </style>
    <?php if ($__twBuilt): ?>
    <!-- ✅ Tailwind আগে থেকে বানানো (app/assets/site.css) — ব্রাউজারে আর বানাতে হয় না, তাই পেজ দ্রুত খোলে। পেজের ভেতরেই বসানো (আলাদা ফাইল লোডের ঝামেলা নেই, ~৪KB gzip) -->
    <style>:root { --mm-primary: <?= e($layoutSettings->PrimaryColor) ?>; --mm-cream: <?= e($layoutSettings->SecondaryColor) ?>; }
<?= str_replace('</', '<\/', (string)file_get_contents($__twFile)) ?></style>
    <?php endif; ?>
    <?php $__inApp = ($_COOKIE['mm_app'] ?? '') === '1'; /* মোবাইল অ্যাপের ভেতরে খোলা — অ্যাপের নিজের মেনু আছে, তাই সাইটের হেডার / ফুটার / নিচের বার / কবুতর লুকানো */ ?>
    <?php if ($__inApp): ?><style>.in-app #siteHeader, .in-app footer, .in-app .chat-fab, .in-app #bNav, .in-app #pageProgress { display: none !important; } body.in-app { padding-bottom: env(safe-area-inset-bottom) !important; } .in-app .exp-bar { bottom: 0 !important; } .in-app .ch-box { height: 100vh !important; height: 100dvh !important; }</style><?php endif; ?>
</head>
<body<?= $__inApp ? ' class="in-app"' : '' ?>>
    <?php if ($__gs['gtm_id'] !== '' && !is_admin()): ?><noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($__gs['gtm_id']) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript><?php endif; ?>
    <?php if (session_get('UserName') === null): ?><?= csrf_field() ?><?php endif; ?>

    <!-- Page transition loading bar -->
    <div id="pageProgress"></div>

    <!-- ========================================= -->
    <!-- NAVBAR -->
    <!-- ========================================= -->
    <header class="sticky-top site-header<?= $__isHome ? ' is-home' : '' ?>" id="siteHeader" style="z-index:1050;">
        <nav class="max-w-[1440px] mx-auto px-4 sm:px-6 xl:px-8">
            <div class="h-20 flex items-center justify-between gap-4">

                <!-- ✅ Logo + Site Name (Dynamic) -->
                <div class="flex-shrink-0">
                    <a href="/" class="flex items-center" aria-label="<?= e($safeSiteName) ?> — Home" title="<?= e($safeSiteName) ?>">
                        <!-- Logo Box -->
                        <span class="brand-logo-box"><img src="<?= e($navbarLogo) ?>" alt="<?= e($safeSiteName) ?> logo" /></span>
                        <span class="brand-sep" aria-hidden="true"></span>
                        <span class="brand-word">Mashtermoshai</span>

                    </a>
                </div>

                <!-- Desktop Menu (যে পেজে আছে সেটা হাইলাইট) -->
                <?php
                $navPath = strtolower(rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/')) ?: '/';
                $navOn = function (string $h) use ($navPath): bool {
                    $h = strtolower($h);
                    if ($h === '/') return in_array($navPath, ['/', '/home', '/home/index'], true);
                    return $navPath === $h || str_starts_with($navPath, $h . '/');
                };
                ?>
                <div class="hidden xl:flex items-center gap-1 2xl:gap-3" id="navLinks">
                    <span class="nav-ink" aria-hidden="true"></span>
                    <a href="/" class="nav-desktop-link<?= $navOn('/') ? ' active' : '' ?>"<?= $navOn('/') ? ' aria-current="page"' : '' ?>>
                        <?= t('হোম', 'Home') ?>
                    </a>
                    <a href="/Feed" class="nav-desktop-link<?= $navOn('/Feed') ? ' active' : '' ?>"<?= $navOn('/Feed') ? ' aria-current="page"' : '' ?>>
                        <?= t('এডু ফিড', 'Edu Feed') ?>
                    </a>
                    <?php $ftOn = $navOn('/FindTutor') || $navOn('/Tutors'); ?>
                    <div class="nav-dd" id="navFt">
                        <a href="/Tutors" class="nav-desktop-link<?= $ftOn ? ' active' : '' ?>" aria-haspopup="true"<?= $ftOn ? ' aria-current="page"' : '' ?>>
                            <?= t('টিউটর খুঁজুন', 'Find Tutor') ?><i class="fas fa-chevron-down nav-dd-caret"></i>
                        </a>
                        <div class="nav-dd-menu" role="menu">
                            <a href="/Tutors" role="menuitem" class="<?= $navOn('/Tutors') ? 'on' : '' ?>"><i class="fas fa-users"></i><span><b><?= t('টিউটর তালিকা', 'Tutor List') ?></b><small><?= t('সব যাচাই করা টিউটর আর তাদের প্রোফাইল', 'All verified tutors and their profiles') ?></small></span></a>
                            <a href="/FindTutor" role="menuitem" class="<?= $navOn('/FindTutor') ? 'on' : '' ?>"><i class="fas fa-pen-to-square"></i><span><b><?= t('পড়াতে চাই', 'Want to Teach') ?></b><small><?= t('টিচারদের "পড়াতে চাই" পোস্ট', 'Teachers\' "Want to Teach" posts') ?></small></span></a>
                        </div>
                    </div>
                    <a href="/Categories" class="nav-desktop-link<?= $navOn('/Categories') ? ' active' : '' ?>"<?= $navOn('/Categories') ? ' aria-current="page"' : '' ?>>
                        <?= t('ক্যাটাগরি', 'Categories') ?>
                    </a>
                    <a href="/Tuition/Circular" class="nav-desktop-link<?= $navOn('/Tuition') ? ' active' : '' ?>"<?= $navOn('/Tuition') ? ' aria-current="page"' : '' ?>>
                        <?= t('টিউশন সার্কুলার', 'Tuition Circular') ?>
                    </a>
                    <a href="/Course" class="nav-desktop-link<?= $navOn('/Course') ? ' active' : '' ?>"<?= $navOn('/Course') ? ' aria-current="page"' : '' ?>>
                        <?= t('কোর্স', 'Course') ?>
                    </a>
                    <?php if (games_enabled()): ?>
                    <a href="/Game" class="nav-desktop-link<?= $navOn('/Game') ? ' active' : '' ?>"<?= $navOn('/Game') ? ' aria-current="page"' : '' ?>>
                        <?= t('গেম', 'Game') ?>
                    </a>
                    <?php endif; ?>
                    <a href="/Helpdesk" class="nav-desktop-link<?= $navOn('/Helpdesk') ? ' active' : '' ?>"<?= $navOn('/Helpdesk') ? ' aria-current="page"' : '' ?>>
                        <?= t('হেল্পডেস্ক', 'Helpdesk') ?>
                    </a>
                    <a href="/Package" class="nav-desktop-link<?= $navOn('/Package') || $navOn('/Payment') ? ' active' : '' ?>"<?= $navOn('/Package') ? ' aria-current="page"' : '' ?>>
                        <?= t('প্যাকেজ', 'Package') ?>
                    </a>
                </div>

                <!-- Right Side (বেল সব স্ক্রিনে, প্রোফাইল/লগইন শুধু ডেস্কটপে, ☰ শুধু মোবাইলে) -->
                <div class="flex items-center gap-2 xl:gap-0 flex-shrink-0">
                    <?php if (!$isAdminPage): /* ভাষা বদল — বাংলা (ডিফল্ট) / English; অ্যাডমিন প্যানেলে নেই */ ?>
                    <button type="button" class="lang-sw" id="langSw" data-to="<?= site_lang() === 'en' ? 'bn' : 'en' ?>" title="<?= t('Switch to English', 'বাংলায় দেখুন') ?>" aria-label="<?= t('Switch to English', 'বাংলায় দেখুন') ?>">
                        <span class="<?= site_lang() === 'bn' ? 'on' : '' ?>">বাং</span><span class="<?= site_lang() === 'en' ? 'on' : '' ?>">EN</span>
                    </button>
                    <?php endif; ?>
                    <?php if (session_get('UserName') !== null):
                        $userRole = session_get('UserRole');
                        $isTeacher = $userRole === 'Teacher';
                        $isAdmin = $userRole === 'Admin';
                        $userFullName = session_get('UserFullName') ?? session_get('UserName');
                    ?>

                        <?php if (!$isAdmin):
                            $frReq = 0; // কতজন নতুন করে প্রোফাইল দেখেছে (শেষবার তালিকা দেখার পর)
                            try { $frReq = db()->CountNewProfileViewers((int)current_user_id()); } catch (Throwable $e) { $frReq = 0; }
                        ?>
                        <?php endif; ?>

                        <?php if (!$isAdmin):
                            $chatUnread = 0;
                            try { $chatUnread = db()->CountUnreadChats((int)current_user_id()); } catch (Throwable $e) { $chatUnread = 0; }
                        ?>
                        <!-- Messages (স্টুডেন্ট ↔ টিচার চ্যাট) -->
                        <div class="notification-wrapper chat-nav-wrap">
                            <a class="notification-bell" id="chatNav" href="/Chat" title="Messages" aria-label="Messages">
                                <i class="fas fa-comment-dots"></i>
                                <span class="notif-badge<?= $chatUnread ? ' show' : '' ?>" id="chatBadge"><?= $chatUnread > 9 ? '9+' : (int)$chatUnread ?></span>
                            </a>
                        </div>
                        <?php endif; ?>

                        <!-- Notification Bell -->
                        <div class="notification-wrapper" id="notifWrapper">
                            <button class="notification-bell" id="notifBell" type="button" title="Notifications">
                                <i class="fas fa-bell"></i>
                                <span class="notif-badge" id="notifBadge">0</span>
                            </button>
                            <div class="notif-dropdown" id="notifDropdown">
                                <div class="notif-header">
                                    <h6><i class="fas fa-bell me-1"></i><?= t('নোটিফিকেশন', 'Notifications') ?></h6>
                                    <div class="notif-header-actions">
                                        <button onclick="markAllRead()" title="<?= t('সব পড়া হয়েছে', 'Mark all as read') ?>">
                                            <i class="fas fa-check-double"></i> <?= t('সব পড়া', 'Mark all read') ?>
                                        </button>
                                        <button onclick="clearAllNotifications()" title="Clear all">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="notif-list" id="notifList">
                                    <div class="notif-empty">
                                        <i class="fas fa-spinner fa-spin"></i>
                                        <p><?= t('লোড হচ্ছে...', 'Loading...') ?></p>
                                    </div>
                                </div>
                                <div class="notif-footer">
                                    <a href="/Notification/All"><?= t('সব নোটিফিকেশন দেখুন', 'View All Notifications') ?></a>
                                </div>
                            </div>
                        </div>

                        <div class="profile-dropdown dropdown hidden xl:block" id="profileDropdown">
                            <button class="dropdown-toggle" type="button" id="userMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php $navImg = (string)(session_get('ProfileImageLink') ?? ''); ?>
                                <img class="nav-av" data-nav-avatar src="<?= e($navImg) ?>" alt="<?= e($userFullName) ?>"<?= $navImg === '' ? ' hidden' : '' ?> onerror="this.hidden = true; this.nextElementSibling.hidden = false;" onload="this.nextElementSibling.hidden = true;" />
                                <i class="fas fa-user-circle"<?= $navImg !== '' ? ' hidden' : '' ?>></i>
                                <span title="<?= e($userFullName) ?>"><?= e($userFullName) ?></span>
                                <span class="caret"><i class="fas fa-chevron-down"></i></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenuButton">
                                <li class="dropdown-header">
                                    <?= e($userFullName) ?>
                                    <small><?= e(session_get('UserName')) ?></small>
                                </li>
                                <li><hr class="dropdown-divider" /></li>
                                <?php if (!$isAdmin): /* অ্যাডমিনের জন্য শুধু Admin Panel */ ?>
                                    <li>
                                        <a class="dropdown-item" href="/Profile/Show">
                                            <i class="fas fa-id-card"></i> <?= t('আমার প্রোফাইল', 'My Profile') ?>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="/Payment/My">
                                            <i class="fas fa-receipt"></i> <?= t('আমার পেমেন্ট', 'My Payments') ?>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="/Referral">
                                            <i class="fas fa-gift"></i> <?= t('আমার রেফারেল বোনাস', 'My Referral Bonus') ?>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="/Profile/Views">
                                            <i class="fas fa-eye"></i> <?= t('প্রোফাইল ভিউ', 'Profile Views') ?>
                                            <?php if (!empty($frReq)): ?><span class="badge-role" style="background:#FFB300; color:#08224A;"><?= (int)$frReq ?> <?= t('নতুন', 'new') ?></span><?php endif; ?>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php if ($userRole !== 'Admin'): ?>
                                <li>
                                    <a class="dropdown-item" href="/Course/My">
                                        <i class="fas fa-bookmark"></i> <?= t('আমার কোর্স', 'My Courses') ?>
                                    </a>
                                </li>
                                <?php if ($userRole === 'User'): $accTrack = account_track((int)current_user_id()); ?>
                                <?php if ($accTrack !== 'teacher'): ?>
                                <li>
                                    <a class="dropdown-item" href="/Kyc/Student">
                                        <i class="fas fa-id-card"></i> <?= t('স্টুডেন্ট ভেরিফিকেশন', 'Student Verification') ?>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if ($accTrack !== 'student'): ?>
                                <li>
                                    <a class="dropdown-item" href="/Profile/Show?tab=profile#ab-tutor">
                                        <i class="fas fa-chalkboard-user"></i> <?= t('টিউটর হোন', 'Become a Tutor') ?>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php endif; ?>
                                <?php endif; ?>
                                <li>
                                    <a class="dropdown-item" href="/Notice">
                                        <i class="fas fa-bullhorn"></i> <?= t('নোটিশ', 'Notice') ?>
                                    </a>
                                </li>

                                <?php if ($userRole === 'User' && role_label('User', current_user_id()) === 'Student'): ?>
                                    <li>
                                        <a class="dropdown-item" href="/User/Dashboard">
                                            <i class="fas fa-chart-pie"></i> <?= t('স্টুডেন্ট ড্যাশবোর্ড', 'Student Dashboard') ?>
                                            <span class="badge-role" style="background:#e3f2fd; color:#1565c0;">Student</span>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php if ($isTeacher): ?>
                                    <li>
                                        <a class="dropdown-item" href="/Teacher/TeacherDashboard">
                                            <i class="fas fa-chalkboard-teacher"></i> <?= t('টিচার ড্যাশবোর্ড', 'Teacher Dashboard') ?>
                                            <span class="badge-role teacher">Teacher</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if ($isAdmin): ?>
                                    <li>
                                        <a class="dropdown-item" href="/Profile/Show/<?= (int)current_user_id() ?>">
                                            <i class="fas fa-id-card"></i> My Page
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="/Admin/Dashboard">
                                            <i class="fas fa-shield-alt"></i> Admin Panel
                                            <span class="badge-role admin">Admin</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider" /></li>
                                <li>
                                    <form method="post" action="/Account/Logout" id="logoutFormDesktop">
                                        <?= csrf_field() ?>
                                        <a class="dropdown-item text-danger" href="#" onclick="document.getElementById('logoutFormDesktop').submit(); return false;">
                                            <i class="fas fa-sign-out-alt"></i> <?= t('লগআউট', 'Logout') ?>
                                        </a>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="hidden xl:flex items-center gap-2">
                            <a href="/Account/Login" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full font-semibold text-sm transition hover:opacity-90" style="background-color:var(--primary-color);color:#08224A;">
                                <i class="fas fa-sign-in-alt"></i> <?= t('লগইন', 'Login') ?>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0-4 4m4-4H3" />
                                </svg>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- ✅ Mobile Hamburger (animated → X) -->
                    <button id="mobileMenuButton" type="button" class="m-burger xl:hidden" aria-label="Open menu" aria-controls="mobileDrawer" aria-expanded="false">
                        <span></span><span></span><span></span>
                    </button>
                </div>
            </div>
        </nav>
    </header>

    <!-- ========================================= -->
    <!-- ✅ MOBILE DRAWER (ডান দিক থেকে স্লাইড করে আসে) -->
    <!-- ========================================= -->
    <?php
        $mPath = '/' . strtolower(trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/'));
        $mActive = function (string $href) use ($mPath): string {
            $h = '/' . strtolower(trim($href, '/'));
            if ($h === '/') return ($mPath === '/' || $mPath === '/home' || $mPath === '/home/index') ? 'active' : '';
            return ($mPath === $h || str_starts_with($mPath, $h . '/')) ? 'active' : '';
        };
        $mLoggedIn = session_get('UserName') !== null;
        $mRole = session_get('UserRole');
        $mName = session_get('UserFullName') ?? session_get('UserName') ?? '';
        $mImg = session_get('ProfileImageLink');
        $mUnread = 0;
        if ($mLoggedIn && current_user_id()) { try { $mUnread = db()->GetUnreadNotificationCount((int)current_user_id()); } catch (Throwable $e) {} }
    ?>
    <div class="m-overlay" id="mobileDrawerOverlay" aria-hidden="true"></div>
    <aside class="m-drawer" id="mobileDrawer" aria-hidden="true" aria-label="Mobile menu">
        <div class="m-drawer-head">
            <a href="/" class="m-brand">
                <span class="m-brand-logo"><img src="<?= e($navbarLogo) ?>" alt="<?= e($safeSiteName . ' ' . t('লোগো', 'logo')) ?>" /></span>
                <span class="m-brand-name"><?= e($safeSiteName) ?></span>
            </a>
            <button type="button" class="m-close" id="mobileDrawerClose" aria-label="Close menu"><i class="fas fa-times"></i></button>
        </div>

        <div class="m-drawer-body">
            <?php if ($mLoggedIn): ?>
                <a href="<?= $mRole === 'Admin' ? '/Profile' : '/Profile/Show' ?>" class="m-user">
                    <span class="m-avatar">
                        <?php if (!is_blank($mImg)): ?><img src="<?= e($mImg) ?>" alt="<?= e($mName) ?>" /><?php else: ?><?= e(initials($mName, 'U')) ?><?php endif; ?>
                    </span>
                    <span class="m-user-info">
                        <strong><?= e($mName) ?></strong>
                        <small><?= e(role_label($mRole, current_user_id())) ?> · @<?= e(session_get('UserName')) ?></small>
                    </span>
                </a>
            <?php endif; ?>

            <div class="m-label"><?= t('মেনু', 'Menu') ?></div>
            <nav class="m-nav">
                <a href="/" class="<?= $mActive('/') ?>"><i class="fas fa-house"></i><span><?= t('হোম', 'Home') ?></span></a>
                <a href="/Feed" class="<?= $mActive('/Feed') ?>"><i class="fas fa-graduation-cap"></i><span><?= t('এডু ফিড', 'Edu Feed') ?></span></a>
                <a href="/Tutors" class="<?= $mActive('/Tutors') ?>"><i class="fas fa-chalkboard-user"></i><span><?= t('টিউটর তালিকা', 'Tutor List') ?></span></a>
                <a href="/FindTutor" class="<?= $mActive('/FindTutor') ?>"><i class="fas fa-pen-to-square"></i><span><?= t('পড়াতে চাই', 'Want to Teach') ?></span></a>
                <a href="/Categories" class="<?= $mActive('/Categories') ?>"><i class="fas fa-layer-group"></i><span><?= t('ক্যাটাগরি', 'Categories') ?></span></a>
                <a href="/Tuition/Circular" class="<?= $mActive('/Tuition') ?>"><i class="fas fa-clipboard-list"></i><span><?= t('টিউশন সার্কুলার', 'Tuition Circular') ?></span></a>
                <?php if (!$mLoggedIn): ?><a href="/Notice" class="<?= $mActive('/Notice') ?>"><i class="fas fa-bullhorn"></i><span><?= t('নোটিশ', 'Notice') ?></span></a><?php endif; ?>
                <a href="/Course" class="<?= $mActive('/Course') ?>"><i class="fas fa-book-open-reader"></i><span><?= t('কোর্স', 'Course') ?></span></a>
                <?php if (games_enabled()): ?>                <a href="/Game" class="<?= $mActive('/Game') ?>"><i class="fas fa-gamepad"></i><span><?= t('গেম', 'Game') ?></span></a><?php endif; ?>
                <a href="/Helpdesk" class="<?= $mActive('/Helpdesk') ?>"><i class="fas fa-headset"></i><span><?= t('হেল্পডেস্ক', 'Helpdesk') ?></span></a>
                <a href="/Package" class="<?= $mActive('/Package') ?>"><i class="fas fa-tags"></i><span><?= t('প্যাকেজ', 'Package') ?></span></a>
            </nav>

            <?php if ($mLoggedIn && $mRole !== 'Admin'): ?>
                <div class="m-label"><?= t('আমার অ্যাকাউন্ট', 'My Account') ?></div>
                <nav class="m-nav">
                    <a href="/Profile/Show" class="<?= $mActive('/Profile') ?>"><i class="fas fa-id-card"></i><span><?= t('আমার প্রোফাইল', 'My Profile') ?></span></a>
                    <a href="/Referral" class="<?= $mActive('/Referral') ?>"><i class="fas fa-gift"></i><span><?= t('আমার রেফারেল বোনাস', 'My Referral Bonus') ?></span></a>
                    <a href="/Chat" class="<?= $mActive('/Chat') ?>"><i class="fas fa-comment-dots"></i><span><?= t('মেসেজ', 'Messages') ?></span><?php if (!empty($chatUnread)): ?><em class="m-fr-badge"><?= (int)$chatUnread ?></em><?php endif; ?></a>
                    <a href="/Profile/Views" class="<?= $mActive('/Profile/Views') ?>"><i class="fas fa-eye"></i><span><?= t('প্রোফাইল ভিউ', 'Profile Views') ?></span><?php if (!empty($frReq)): ?><em class="m-fr-badge"><?= (int)$frReq ?></em><?php endif; ?></a>
                    <a href="/Course/My" class="<?= $mActive('/Course/My') ?>"><i class="fas fa-bookmark"></i><span><?= t('আমার কোর্স', 'My Courses') ?></span></a>
                    <?php if ($mRole === 'User'): $mTrack = account_track((int)current_user_id()); ?>
                    <?php if ($mTrack !== 'teacher'): ?><a href="/Kyc/Student" class="<?= $mActive('/Kyc') ?>"><i class="fas fa-id-card"></i><span><?= t('স্টুডেন্ট ভেরিফিকেশন', 'Student Verification') ?></span></a><?php endif; ?>
                    <?php if ($mTrack !== 'student'): ?><a href="/Profile/Show?tab=profile#ab-tutor"><i class="fas fa-chalkboard-user"></i><span><?= t('টিউটর হোন', 'Become a Tutor') ?></span></a><?php endif; ?>
                    <?php endif; ?>
                    <a href="/Notice" class="<?= $mActive('/Notice') ?>"><i class="fas fa-bullhorn"></i><span><?= t('নোটিশ', 'Notice') ?></span></a>
                    <?php if ($mRole === 'User' && role_label('User', current_user_id()) === 'Student'): ?>
                        <a href="/User/Dashboard" class="<?= $mActive('/User') ?>"><i class="fas fa-chart-pie"></i><span><?= t('স্টুডেন্ট ড্যাশবোর্ড', 'Student Dashboard') ?></span></a>
                    <?php endif; ?>
                    <?php if ($mRole === 'Teacher'): ?>
                        <a href="/Teacher/TeacherDashboard" class="<?= $mActive('/Teacher') ?>"><i class="fas fa-chalkboard-teacher"></i><span><?= t('টিচার ড্যাশবোর্ড', 'Teacher Dashboard') ?></span></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
            <?php if ($mLoggedIn && $mRole === 'Admin'): ?>
                <div class="m-label">Admin</div>
                <nav class="m-nav">
                    <a href="/Profile/Show/<?= (int)current_user_id() ?>" class="<?= $mActive('/Profile') ?>"><i class="fas fa-id-card"></i><span>My Page</span></a>
                    <a href="/Admin/Dashboard" class="<?= $mActive('/Admin') ?>"><i class="fas fa-shield-alt"></i><span>Admin Panel</span></a>
                </nav>
            <?php endif; ?>
        </div>

        <div class="m-drawer-foot">
            <?php if ($mLoggedIn): ?>
                <form method="post" action="/Account/Logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="m-logout"><i class="fas fa-sign-out-alt"></i> <?= t('লগআউট', 'Logout') ?></button>
                </form>
            <?php else: ?>
                <a href="/Account/Login" class="m-cta"><i class="fas fa-sign-in-alt"></i> <?= t('লগইন', 'Login') ?></a>
                <a href="/Account/Register" class="m-cta ghost"><i class="fas fa-user-plus"></i> <?= t('অ্যাকাউন্ট খুলুন', 'Create Account') ?></a>
            <?php endif; ?>
        </div>
    </aside>

    <?php
    // ⏰ প্যাকেজের মেয়াদ ৫ দিনের মধ্যে শেষ হলে উপরে সতর্কবার্তা (রিনিউ করার জন্য)
    $expSub = null;
    if (current_user_id() !== null && !$isAdmin) { try { $expSub = db()->GetExpiringSubscription((int)current_user_id()); } catch (Throwable $e) { } }
    if ($expSub):
        $expLeft = max(0, (int)ceil((strtotime((string)$expSub->EndsAt) - time()) / 86400));
        $expKey = 'mmExp' . (int)$expSub->Id . '_' . $expLeft;
    ?>
    <div class="exp-bar" id="expBar" data-key="<?= e($expKey) ?>">
        <i class="fas fa-clock"></i>
        <span><?php if (site_lang() === 'en'): ?>Your <b><?= e($expSub->PackageName) ?></b> package expires <b><?= $expLeft <= 1 ? 'today / tomorrow' : 'in ' . $expLeft . ' days' ?></b> (<?= e(date('d M Y', strtotime((string)$expSub->EndsAt))) ?>)<?= $expSub->Audience === 'Teacher' ? ' — if not renewed, the teacher account will change to a normal user account' : '' ?>.<?php else: ?>আপনার <b><?= e($expSub->PackageName) ?></b> প্যাকেজের মেয়াদ <b><?= $expLeft <= 1 ? 'আজ / কাল' : $expLeft . ' দিন পর' ?></b> (<?= e(date('d M Y', strtotime((string)$expSub->EndsAt))) ?>) শেষ হবে<?= $expSub->Audience === 'Teacher' ? ' — রিনিউ না করলে টিচার অ্যাকাউন্টটি সাধারণ ইউজার অ্যাকাউন্টে বদলে যাবে' : '' ?>।<?php endif; ?></span>
        <a href="/Package?for=<?= $expSub->Audience === 'Teacher' ? 'teacher' : 'student' ?>"><?= t('এখনই রিনিউ করুন', 'Renew now') ?></a>
        <button type="button" aria-label="বন্ধ করুন" onclick="try{sessionStorage.setItem(this.parentNode.dataset.key,'1')}catch(e){} this.parentNode.remove()"><i class="fas fa-xmark"></i></button>
    </div>
    <style>
        .exp-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; justify-content: center; background: #FFF4E5; border-top: 2px solid #FDBA74; color: #7C2D12; font-size: 14px; padding: 10px 46px 10px 16px; position: fixed; left: 0; right: 0; bottom: 0; z-index: 1040; text-align: center; box-shadow: 0 -6px 20px rgba(0,0,0,.08); }
        .exp-bar > i { color: #EA580C; font-size: 16px; }
        .exp-bar a { background: #EA580C; color: #fff !important; font-weight: 800; font-size: 13px; padding: 6px 14px; border-radius: 8px; text-decoration: none; white-space: nowrap; }
        .exp-bar a:hover { background: #C2410C; }
        .exp-bar button { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none; background: none; color: #9A3412; font-size: 16px; cursor: pointer; padding: 6px; }
    </style>
    <script>try { var _eb = document.getElementById('expBar'); if (_eb && sessionStorage.getItem(_eb.dataset.key)) _eb.remove(); } catch (e) { }</script>
    <?php endif; ?>

    <?php
    // 🪪 Student Verification এখনো দেয়নি (বা বাতিল হয়েছে) — নিচে মনে করিয়ে দেওয়া (আটকায় না)
    $kycBar = null;
    $kycPath = strtolower((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if (!$expSub && current_user_id() !== null && !$isAdmin && !str_starts_with($kycPath, '/kyc') && !str_starts_with($kycPath, '/teacher/requestform') && !str_starts_with($kycPath, '/account')) {
        try {
            $kUid = (int)current_user_id(); $kRole = (string)session_get('UserRole');
            if ($kRole === 'User') {
                $ks = db()->KycStatus($kUid, 'student');
                $trs = db()->GetUserTeacherRequestStatus($kUid);
                if (($ks === 'None' || $ks === 'Rejected') && !in_array($trs, ['Pending', 'AwaitingPayment'], true))
                    $kycBar = ['/Kyc/Student', $ks === 'Rejected' ? t('আপনার Student Verification ফর্ম গ্রহণ করা হয়নি — তথ্য ঠিক করে আবার জমা দিন।', 'Your Student Verification form was not accepted — please correct the information and submit again.') : t('প্যাকেজ কেনা আর টিউশন পোস্টের জন্য Student Verification ফর্ম (বাবা-মা, ঠিকানা, ক্লাস, ID কার্ড) পূরণ করুন।', 'Fill in the Student Verification form (parents, address, class, ID card) to buy packages and post tuitions.')];
            }
        } catch (Throwable $e) { $kycBar = null; }
    }
    if ($kycBar): ?>
    <div class="exp-bar kyc-bar" id="kycBar" data-key="mmKycBar">
        <i class="fas fa-id-card"></i><span><?= e($kycBar[1]) ?></span>
        <a href="<?= e($kycBar[0]) ?>"><?= t('Student Verification ফর্ম পূরণ করুন', 'Fill Student Verification form') ?></a>
        <button type="button" aria-label="বন্ধ করুন" onclick="try{sessionStorage.setItem('mmKycBar','1')}catch(e){} this.parentNode.remove()"><i class="fas fa-xmark"></i></button>
    </div>
    <style>
        .exp-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; justify-content: center; font-size: 14px; padding: 10px 46px 10px 16px; position: fixed; left: 0; right: 0; bottom: 0; z-index: 1040; text-align: center; box-shadow: 0 -6px 20px rgba(0,0,0,.08); }
        .exp-bar button { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none; background: none; font-size: 16px; cursor: pointer; padding: 6px; }
        .kyc-bar { background: #EFF6FF; border-top: 2px solid #93C5FD; color: #1E3A8A; }
        .kyc-bar > i { color: #2563EB; font-size: 16px; } .kyc-bar button { color: #1E3A8A; }
        .kyc-bar a { background: #2563EB; color: #fff !important; font-weight: 800; font-size: 13px; padding: 6px 14px; border-radius: 8px; text-decoration: none; white-space: nowrap; }
    </style>
    <script>try { if (sessionStorage.getItem('mmKycBar')) document.getElementById('kycBar').remove(); } catch (e) { }</script>
    <?php endif; ?>

    <main>
        <?= $RenderBody ?>
    </main>

    <!-- ========================================= -->
    <!-- FOOTER (Admin page এ hide করা হয়েছে) -->
    <!-- ========================================= -->
    <?php if (!$isAdminPage): ?>
        <footer class="border-t border-black/5" style="background-color:var(--footer-bg);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
                <div class="flex flex-col sm:flex-row items-center sm:items-start justify-between gap-6">

                    <div class="footer-brand">
                        <!-- ✅ Footer Logo (Dynamic) — নিচে সাইটের নাম আর ট্যাগলাইন -->
                        <span class="footer-brand-logo-box"><img src="<?= e($footerLogo) ?>" alt="<?= e($safeSiteName) ?> logo" /></span>

                        <div>
                            <p class="font-serif text-base sm:text-lg font-bold tracking-wide" style="color:#FFFFFF;">
                                <?= e($safeSiteName) ?>
                            </p>
                        </div>
                    </div>

                    <?php $__social = social_links(); $__pl = social_platforms(); ?>
                    <?php if ($__social): ?>
                    <div class="footer-social">
                        <span class="text-sm" style="color:var(--footer-muted);"><?= t('আমাদের ফলো করুন', 'Follow us') ?></span>
                        <div class="footer-social-icons">
                            <?php foreach ($__social as $__s): $__d = $__pl[$__s['p']]; $__ext = str_starts_with($__s['url'], 'http'); ?>
                                <a href="<?= e($__s['url']) ?>" aria-label="<?= e($__d[0]) ?>" title="<?= e($__d[0]) ?>" class="footer-social-link"
                                   style="--brand:<?= e($__d[3]) ?>;"<?= $__ext ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                                    <i class="<?= e($__d[1]) ?>"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php
                    // ✅ ফুটারের দরকারি লিংক (শুধু যে পেজগুলো আসলেই আছে)
                    $__postReq = session_get('UserName') !== null ? '/Tuition/Circular?post=1' : '/Account/Login?returnUrl=' . rawurlencode('/Tuition/Circular?post=1');
                    $__footNav = [
                        t('টিউটর খুঁজুন', 'Find a Tutor') => [[t('টিউটর খুঁজুন', 'Find Tutors'), '/FindTutor'], [t('গণিতের টিউটর', 'Mathematics Tutors'), '/FindTutor?subject=mathematics'], [t('ইংরেজির টিউটর', 'English Tutors'), '/FindTutor?subject=english'],
                                           [t('SSC টিউটর', 'SSC Tutors'), '/FindTutor?class=ssc'], [t('HSC টিউটর', 'HSC Tutors'), '/FindTutor?class=hsc']],
                        t('টিউশন', 'Tuition') => [[t('টিউশন সার্কুলার', 'Tuition Circular'), '/Tuition/Circular'], [t('টিউশন পোস্ট করুন', 'Post Tuition Requirement'), $__postReq], [t('টিউটর হোন', 'Become a Tutor'), '/Teacher/RequestForm'], [t('প্যাকেজ', 'Packages'), '/Package']],
                        t('সহায়তা', 'Support') => array_values(array_filter([[t('হেল্পডেস্ক', 'Helpdesk'), '/Helpdesk'], [t('যোগাযোগ', 'Contact'), '/Helpdesk/Contact'], (function_exists('home_faqs') && home_faqs()) ? [t('সাধারণ প্রশ্ন', 'FAQ'), '/#faq'] : null, [t('নোটিশ', 'Notice'), '/Notice'], [t('গোপনীয়তা নীতি', 'Privacy Policy'), '/Home/Privacy'], [t('শর্তাবলি', 'Terms of Service'), '/Home/Terms'], [t('রিফান্ড নীতি', 'Refund Policy'), '/Home/Refund']])),
                    ];
                ?>
                <nav class="footer-nav" aria-label="Footer">
                    <?php foreach ($__footNav as $__h => $__links): ?>
                        <div>
                            <p class="footer-h"><?= e($__h) ?></p>
                            <ul>
                                <?php foreach ($__links as [$__t, $__u]): ?>
                                    <li><a href="<?= e($__u) ?>"><i class="fas fa-chevron-right"></i><?= e($__t) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </nav>

                <?php
                // EPS পেমেন্ট গেটওয়ের লোগো স্ট্রিপ (EPS এর শর্ত) — ফুটারের রং গাঢ় হলে Dark, হালকা হলে Light ভার্সন; মোবাইলে ছোট ভার্সন
                $__fb = ltrim((string)$layoutSettings->FooterBgColor, '#');
                if (strlen($__fb) === 3) $__fb = $__fb[0] . $__fb[0] . $__fb[1] . $__fb[1] . $__fb[2] . $__fb[2];
                $__epsTone = (ctype_xdigit($__fb) && strlen($__fb) === 6 && (0.299 * hexdec(substr($__fb, 0, 2)) + 0.587 * hexdec(substr($__fb, 2, 2)) + 0.114 * hexdec(substr($__fb, 4, 2))) > 150) ? 'light' : 'dark';
                ?>
                <div class="mt-8" style="display:flex;justify-content:center;">
                    <picture>
                        <?php /* সাদা (Light) ভার্সন — ফুটারের রং যাই হোক, সাদা কার্ডের মতো দেখায় */ ?>
                        <source media="(max-width: 640px)" srcset="/uploads/eps/footer-mobile-light.webp" width="1000" height="180" />
                        <img src="/uploads/eps/footer-desktop-v2.webp" width="2400" height="123" loading="lazy" alt="Pay with Visa, Mastercard, American Express, DBBL Nexus, bKash, Nagad, Rocket, Upay and more — Verified by EPS (Easy Payment System)" style="display:block;width:100%;max-width:1100px;height:auto;border-radius:12px;background:#fff;" />
                    </picture>
                </div>

                <div class="border-t border-white/15 mt-8 pt-6 text-center">
                    <p class="text-xs sm:text-sm" style="color:var(--footer-muted);">
                        &copy; <?= date('Y') ?> <?= e($safeSiteName) ?>. <?= t('সর্বস্বত্ব সংরক্ষিত।', 'All Rights Reserved.') ?>
                    </p>
                </div>
            </div>
        </footer>
        <?php if (!$__inApp && isset($chatUnread) && stripos(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/chat') !== 0): ?>
        <a class="chat-fab" href="/Chat" title="Messages" aria-label="Messages"><img class="dv-wing" src="/uploads/chat/dove-wing.webp" alt="" width="116" height="92" /><img class="dv-body" src="/uploads/chat/dove-body.webp" alt="" width="116" height="92" /><span class="fab-badge<?= $chatUnread ? ' show' : '' ?>" id="chatFabBadge"><?= $chatUnread > 9 ? '9+' : (int)$chatUnread ?></span></a>
        <?php endif; ?>
        <?php
        // ===== মোবাইলের নিচের আইকন বার (Facebook এর মতো) — শুধু দরকারি আইকন; চ্যাট পেজ আর অ্যাডমিনে দেখায় না =====
        $bnPath = strtolower(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $bnShow = !$__inApp && ($mRole ?? null) !== 'Admin' && strpos($bnPath, '/admin') !== 0 && strpos($bnPath, '/live') !== 0;
        if ($bnShow):
            $bnOn = function (array $prefixes) use ($bnPath): string {
                foreach ($prefixes as $px) { if ($px === '/' ? $bnPath === '/' || $bnPath === '/home' || $bnPath === '/home/index' : strpos($bnPath, strtolower($px)) === 0) return ' on'; }
                return '';
            };
            $bnDash = ($mRole ?? '') === 'Teacher' ? '/Teacher/TeacherDashboard' : '/User/Dashboard';
        ?>
        <nav class="bnav" id="bNav" aria-label="<?= t('প্রধান মেনু', 'Main menu') ?>">
            <span class="bn-pill" id="bnPill" aria-hidden="true"></span><span class="bn-drop" id="bnDrop" aria-hidden="true"></span>
            <a href="/" class="<?= $bnOn(['/']) ?>"><i class="fas fa-house"></i><span><?= t('হোম', 'Home') ?></span></a>
            <a href="/Tutors" class="<?= $bnOn(['/Tutors', '/FindTutor']) ?>"><i class="fas fa-chalkboard-user"></i><span><?= t('টিউটর', 'Tutors') ?></span></a>
            <a href="/Tuition/Circular" class="<?= $bnOn(['/Tuition']) ?>"><i class="fas fa-clipboard-list"></i><span><?= t('সার্কুলার', 'Circular') ?></span></a>
            <?php if (!empty($mLoggedIn)): ?>
                <a href="/Package" class="<?= $bnOn(['/Package']) ?>"><i class="fas fa-tags"></i><span><?= t('প্যাকেজ', 'Package') ?></span></a>
                <a href="<?= e($bnDash) ?>" class="<?= $bnOn(['/User', '/Teacher', '/Profile']) ?>"><b class="bn-me"><?= e(initials((string)($mName ?? ''), 'U')) ?><?php if (!is_blank($mImg ?? '')): ?><img src="<?= e($mImg) ?>" alt="" onerror="this.remove()" /><?php endif; ?></b><span><?= t('আমার পেজ', 'Me') ?></span></a>
            <?php else: ?>
                <a href="/Package" class="<?= $bnOn(['/Package']) ?>"><i class="fas fa-tags"></i><span><?= t('প্যাকেজ', 'Package') ?></span></a>
                <a href="/Account/Login" class="<?= $bnOn(['/Account']) ?>"><i class="fas fa-right-to-bracket"></i><span><?= t('লগইন', 'Login') ?></span></a>
            <?php endif; ?>
        </nav>
        <style>
            .bnav { display: none; }
            @media (max-width: 1023px) {
                .bnav { display: flex; position: fixed; left: 0; right: 0; bottom: 0; z-index: 1045; height: calc(60px + env(safe-area-inset-bottom)); padding-bottom: env(safe-area-inset-bottom);
                    background: #fff; border-top: 1px solid #E5ECF3; box-shadow: 0 -4px 18px rgba(8,34,74,.07);
                    transition: transform .32s cubic-bezier(.22,1,.36,1); will-change: transform; }
                /* নিচের দিকে স্ক্রল করলে বার নেমে লুকায়, উপরের দিকে স্ক্রল করলে আবার আসে */
                .bnav.bn-off { transform: translateY(105%); }
                body:has(.bnav) .exp-bar, body:has(.bnav) .chat-fab { transition: bottom .32s cubic-bezier(.22,1,.36,1); }
                .bnav a { flex: 1; position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px; color: #64748B; text-decoration: none; font-size: 11.5px; font-weight: 700; -webkit-tap-highlight-color: transparent; }
                .bnav a i { font-size: 20px; }
                .bnav a span { line-height: 1; white-space: nowrap; }
                .bnav a.on { color: #0277B6; }
                /* ===== তরল (liquid) হাইলাইট — চাপা বাটনের দিকে আগে সামনের দিক লম্বা হয়ে যায়, পেছনের দিক পরে টেনে আসে, সাথে ছোট্ট ফোঁটা ===== */
                .bnav a { z-index: 1; }
                .bnav a i, .bnav a span, .bnav a .bn-me { transition: color .35s, transform .35s; }
                .bnav a.on { color: #0369A1; }
                .bnav a.on i { transform: scale(1.08); }
                /* শুধু transform দিয়ে নড়ে (GPU) — তাই লেআউট / রি-পেইন্ট হয় না, ল্যাগ করে না */
                .bn-pill { position: absolute; z-index: 0; top: 6px; bottom: calc(6px + env(safe-area-inset-bottom)); left: 0; width: 60px; border-radius: 24px; pointer-events: none; opacity: 0;
                    background: #DDF4FC; box-shadow: inset 0 0 0 1px #BDE7F7;
                    transform-origin: 0 50%; will-change: transform; transition: opacity .2s; }
                .bn-pill.ready { opacity: 1; }
                .bn-drop { position: absolute; z-index: 0; top: 50%; left: 0; width: 14px; height: 14px; margin-top: -7px; border-radius: 50%; pointer-events: none; opacity: 0;
                    background: rgba(0,207,255,.25); will-change: transform, opacity; }
                .bnav .bn-badge { position: absolute; top: 6px; left: calc(50% + 4px); min-width: 17px; height: 17px; padding: 0 4px; border-radius: 9px; background: #EF4444; color: #fff; font-size: 10px; font-weight: 800; font-style: normal;
                    display: none; align-items: center; justify-content: center; border: 1.5px solid #fff; box-sizing: border-box; }
                .bnav .bn-badge.show { display: inline-flex; }
                .bnav .bn-me { width: 24px; height: 24px; border-radius: 50%; position: relative; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #08224A, #0A5A86); color: #fff; font-size: 9.5px; font-weight: 800; }
                .bnav a.on .bn-me { box-shadow: 0 0 0 2px #00CFFF; }
                .bnav .bn-me img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
                body:has(.bnav) { padding-bottom: calc(60px + env(safe-area-inset-bottom)); }
                body:has(.bnav) .exp-bar { bottom: calc(60px + env(safe-area-inset-bottom)); }
                body:has(.bnav) .chat-fab:not(.moved) { bottom: 74px; }
                body:has(.bnav):has(.exp-bar) .chat-fab:not(.moved) { bottom: 150px; }
                body:has(.bnav.bn-off) .exp-bar { bottom: 0; }
                body:has(.bnav.bn-off) .chat-fab:not(.moved) { bottom: 14px; }
                body:has(.bnav.bn-off):has(.exp-bar) .chat-fab:not(.moved) { bottom: 96px; }
            }
        </style>
        <script>
            (function () {
                // ===== স্ক্রল: নিচে নামলে বার লুকায়, উপরে উঠলে ফিরে আসে (একদম উপরে / নিচে পৌঁছালে সবসময় দেখায়) =====
                (function () {
                    var bar = document.getElementById('bNav'); if (!bar) return;
                    var last = window.scrollY, ticking = false;
                    var upd = function () {
                        var y = window.scrollY, d = y - last, atEnd = window.innerHeight + y >= document.documentElement.scrollHeight - 4;
                        if (y < 60 || atEnd) bar.classList.remove('bn-off');
                        else if (d > 6) bar.classList.add('bn-off');
                        else if (d < -6) bar.classList.remove('bn-off');
                        if (Math.abs(d) > 6 || y < 60) last = y;
                        ticking = false;
                    };
                    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(upd); } }, { passive: true });
                })();
                // ===== তরল হাইলাইট: চাপা বাটনে গড়িয়ে যায় (সামনের দিক আগে, পেছনের দিক পরে) — শুধু transform, তাই মসৃণ =====
                var nav = document.getElementById('bNav'), pill = document.getElementById('bnPill'), drop = document.getElementById('bnDrop');
                if (nav && pill) {
                    var items = Array.prototype.slice.call(nav.querySelectorAll('a')), PAD = 6, lastX = null, W = 0;
                    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    var geo = function (a) { W = a.offsetWidth - PAD * 2; pill.style.width = W + 'px'; return a.offsetLeft + PAD; };
                    var tf = function (x, sx) { return 'translate3d(' + x + 'px,0,0) scaleX(' + sx + ')'; };
                    var place = function (a, animate) {
                        var x = geo(a);
                        if (animate && lastX !== null && !reduce && pill.animate && x !== lastX) {
                            var dx = x - lastX, mid;
                            // যেদিকে যাচ্ছে সেই দিক আগে পৌঁছায়, পেছনের দিক পরে — পানির মতো লম্বা হয়ে গুটিয়ে যায়
                            if (dx > 0) { var bx = lastX + dx * .22; mid = tf(bx, (x + W - bx) / W); }
                            else { var re = lastX + W + dx * .22; mid = tf(x, (re - x) / W); }
                            pill.animate([{ transform: tf(lastX, 1) }, { transform: mid, offset: .45 }, { transform: tf(x, 1) }], { duration: 480, easing: 'cubic-bezier(.65,0,.35,1)' });
                            if (drop && drop.animate) {
                                var c0 = lastX + W / 2 - 7, c1 = c0 + dx * .55;
                                drop.animate([{ transform: 'translate3d(' + c0 + 'px,0,0) scale(1)', opacity: 1 }, { transform: 'translate3d(' + c1 + 'px,0,0) scale(.35)', opacity: 0 }], { duration: 620, easing: 'cubic-bezier(.65,0,.35,1)' });
                            }
                        }
                        pill.style.transform = tf(x, 1); pill.classList.add('ready'); lastX = x;
                    };
                    var cur = nav.querySelector('a.on'), from = null;
                    try { var st = JSON.parse(sessionStorage.getItem('bnFrom') || 'null'); sessionStorage.removeItem('bnFrom'); if (st && Date.now() - st.t < 8000) from = items[st.i] || null; } catch (e) { }
                    if (cur && from && from !== cur && !reduce) {
                        // আগের পেজের বাটন থেকে এই বাটনে পানির মতো গড়িয়ে আসে — পেজ বদলালেও একটানা মনে হয়
                        place(from, false); requestAnimationFrame(function () { place(cur, true); });
                    } else if (cur) place(cur, false);
                    // শুধু সত্যিই চওড়া বদলালে (ঘোরালে) নতুন জায়গায় বসায় — মোবাইলে ঠিকানা-বার লুকালে / দেখালে না
                    var vw = window.innerWidth;
                    window.addEventListener('resize', function () { if (window.innerWidth === vw) return; vw = window.innerWidth; var c = nav.querySelector('a.on'); if (c) { lastX = null; place(c, false); } });
                    items.forEach(function (a) {
                        // আঙুল রাখতেই পরের পেজ আগে থেকে লোড শুরু — ছাড়লে প্রায় সাথে সাথে খোলে
                        a.addEventListener('touchstart', function () { if (a.id !== 'bnBell' && window.mmPrefetch) window.mmPrefetch(a.href); }, { passive: true });
                        a.addEventListener('click', function (e) {
                            if (a.id === 'bnBell' || a.classList.contains('on') || e.ctrlKey || e.metaKey) return;
                            // অপেক্ষা ছাড়াই পেজ খোলা শুরু; বাটন সাথে সাথে রঙিন হয়, আর নতুন পেজে হাইলাইট গড়িয়ে আসে
                            var old = nav.querySelector('a.on');
                            try { if (old) sessionStorage.setItem('bnFrom', JSON.stringify({ i: items.indexOf(old), t: Date.now() })); } catch (x) { }
                            if (old) old.classList.remove('on');
                            a.classList.add('on');
                        });
                    });
                }
                var bb = document.getElementById('bnBell'); if (!bb) return;
                var src = document.getElementById('notifBadge'), dst = document.getElementById('bnBadge');
                var sync = function () { if (!src || !dst) return; dst.textContent = src.textContent; dst.classList.toggle('show', src.classList.contains('show') && src.textContent.trim() !== '0'); };
                if (src) { sync(); new MutationObserver(sync).observe(src, { childList: true, characterData: true, subtree: true, attributes: true, attributeFilter: ['class'] }); }
                // হেডারের ঘণ্টার নোটিফিকেশন তালিকাটাই খোলে
                bb.addEventListener('click', function (e) {
                    e.preventDefault(); e.stopPropagation();
                    var bell = document.getElementById('notifBell'); if (!bell) { location.href = '/Notification'; return; }
                    window.scrollTo({ top: 0, behavior: 'smooth' }); bell.click();
                });
            })();
        </script>
        <?php endif; ?>
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- JAVASCRIPT -->
    <!-- ========================================= -->
    <script>
            // ===== আগে থেকে লোড (prefetch): আঙুল রাখলে / মাউস একটু থামলে পরের পেজ ব্যাকগ্রাউন্ডে আনা শুরু — ক্লিক করলে দ্রুত খোলে =====
            (function () {
                var done = {}, n = 0, SKIP = /(logout|signout|delete|remove|toggle|mark|clear|\/chat|\/live|\/payment|\/account|\/admin|download|export|excel)/i;
                var conn = navigator.connection || {};
                if (conn.saveData || /2g/.test(conn.effectiveType || '')) { window.mmPrefetch = function () { }; return; }
                window.mmPrefetch = function (href) {
                    try {
                        var u = new URL(href, location.href);
                        if (u.origin !== location.origin || SKIP.test(u.pathname) || (u.pathname === location.pathname && u.search === location.search)) return;
                        u.hash = ''; var k = u.href; if (done[k] || n >= 25) return; done[k] = 1; n++;
                        var l = document.createElement('link'); l.rel = 'prefetch'; l.href = k; l.as = 'document'; document.head.appendChild(l);
                    } catch (e) { }
                };
                var pick = function (e) { var a = e.target.closest && e.target.closest('a[href]'); if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-prefetch')) return null; var h = a.getAttribute('href'); return !h || h.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(h) ? null : a; };
                document.addEventListener('touchstart', function (e) { var a = pick(e); if (a) window.mmPrefetch(a.href); }, { passive: true, capture: true });
                var tm = null;
                document.addEventListener('mouseover', function (e) { var a = pick(e); clearTimeout(tm); if (a) tm = setTimeout(function () { window.mmPrefetch(a.href); }, 80); }, { passive: true });
            })();

            // ===== হেডার এক লাইনে ধরানো: উপচে পড়লে ধাপে ধাপে ছোট করে (নাম / মেনু বাইরে চলে যায় না) =====
            (function () {
                var h = document.getElementById('siteHeader'); if (!h) return;
                var row = h.querySelector('nav > div'); if (!row) return;
                var fit = function () {
                    h.classList.remove('hd-fit1', 'hd-fit2', 'hd-fit3');
                    if (window.innerWidth < 1280) return;   // ছোট স্ক্রিনে মোবাইল মেনু
                    for (var i = 1; i <= 3 && row.scrollWidth > row.clientWidth + 1; i++) h.classList.add('hd-fit' + i);
                };
                fit();
                window.addEventListener('resize', fit);
                if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
                window.addEventListener('load', fit);
            })();

            // ===== SMOOTH PAGE TRANSITION =====
            (function () {
                const progress = document.getElementById('pageProgress');
                const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const LEAVE_DELAY = prefersReducedMotion || window.matchMedia('(max-width: 1023px)').matches ? 0 : 200;   // মোবাইলে অপেক্ষা ছাড়াই
                const nativeTransition = document.documentElement.classList.contains('no-vt') === false;
                let navigating = false;

                function startProgress() {
                    if (!progress) return;
                    progress.classList.add('active');
                }

                function resetState() {
                    navigating = false;
                    document.querySelector('main')?.classList.remove('page-leaving');
                    if (progress) {
                        progress.classList.remove('active');
                        progress.style.width = '0';
                        void progress.offsetWidth;
                        progress.style.width = '';
                    }
                }

                window.smoothNavigate = function (url) {
                    if (navigating) return;
                    navigating = true;
                    startProgress();
                    if (nativeTransition) {
                        window.location.href = url;
                    } else {
                        document.querySelector('main')?.classList.add('page-leaving');
                        setTimeout(function () { window.location.href = url; }, LEAVE_DELAY);
                    }
                    setTimeout(resetState, 10000);
                };

                document.addEventListener('click', function (e) {
                    if (e.defaultPrevented) return;
                    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

                    const link = e.target.closest('a');
                    if (!link) return;

                    const href = link.getAttribute('href');
                    if (!href || href.startsWith('#') || /^(javascript|mailto|tel):/i.test(href)) return;
                    if (link.target && link.target !== '_self') return;
                    if (link.hasAttribute('download') || link.hasAttribute('data-bs-toggle') || link.hasAttribute('data-no-transition')) return;

                    let url;
                    try { url = new URL(link.href, window.location.href); } catch { return; }
                    if (url.origin !== window.location.origin) return;
                    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

                    if (nativeTransition) {
                        startProgress();
                        setTimeout(resetState, 10000);
                        return;
                    }

                    e.preventDefault();
                    window.smoothNavigate(url.href);
                });

                document.addEventListener('submit', function (e) {
                    if (e.defaultPrevented) return;
                    startProgress();
                    setTimeout(resetState, 10000);
                });

                window.addEventListener('pageshow', function (e) {
                    if (e.persisted) resetState();
                });
            })();
    </script>

    <script>
            // ===== ✅ Mobile Drawer (ডান দিক থেকে স্লাইড) =====
            (function () {
                const btn = document.getElementById('mobileMenuButton');
                const drawer = document.getElementById('mobileDrawer');
                const overlay = document.getElementById('mobileDrawerOverlay');
                const closeBtn = document.getElementById('mobileDrawerClose');
                if (!btn || !drawer || !overlay) return;
                let lastFocus = null;

                function open() {
                    lastFocus = document.activeElement;
                    document.documentElement.classList.add('m-open');
                    drawer.setAttribute('aria-hidden', 'false');
                    btn.setAttribute('aria-expanded', 'true');
                    setTimeout(function () { closeBtn && closeBtn.focus({ preventScroll: true }); }, 50);
                }
                function close() {
                    document.documentElement.classList.remove('m-open');
                    drawer.setAttribute('aria-hidden', 'true');
                    btn.setAttribute('aria-expanded', 'false');
                    if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
                }
                window.closeMobileDrawer = close;

                btn.addEventListener('click', function () {
                    document.documentElement.classList.contains('m-open') ? close() : open();
                });
                overlay.addEventListener('click', close);
                closeBtn && closeBtn.addEventListener('click', close);
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
                drawer.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { setTimeout(close, 120); }); });
                window.addEventListener('resize', function () { if (window.innerWidth >= 1280) close(); });
                window.addEventListener('pageshow', function () { close(); });

                // ডান দিকে সোয়াইপ করলে বন্ধ হবে
                let sx = null, sy = null, dx = 0;
                drawer.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; dx = 0; drawer.style.transition = 'none'; }, { passive: true });
                drawer.addEventListener('touchmove', function (e) {
                    if (sx === null) return;
                    dx = e.touches[0].clientX - sx;
                    const dy = Math.abs(e.touches[0].clientY - sy);
                    if (dx > 0 && dx > dy) drawer.style.transform = 'translateX(' + dx + 'px)';
                }, { passive: true });
                drawer.addEventListener('touchend', function () {
                    drawer.style.transition = ''; drawer.style.transform = '';
                    if (dx > 70) close();
                    sx = null;
                });
            })();

            // ===== Profile Dropdown =====
            document.addEventListener('DOMContentLoaded', function () {
                const dropdownToggle = document.querySelector('.profile-dropdown .dropdown-toggle');
                if (dropdownToggle) {
                    dropdownToggle.addEventListener('click', function (e) {
                        e.preventDefault();
                        const parent = this.closest('.profile-dropdown');
                        if (parent) {
                            parent.classList.toggle('show');
                        }
                        document.getElementById('notifWrapper')?.classList.remove('show');
                    });
                }

                document.addEventListener('click', function (e) {
                    const dropdown = document.querySelector('.profile-dropdown');
                    if (dropdown && !dropdown.contains(e.target)) {
                        dropdown.classList.remove('show');
                    }
                });
            });

            // ===== ভাষা বদল (বাংলা ⇄ English) — কুকিতে ১ বছর মনে থাকে =====
            (function () {
                var b = document.getElementById('langSw'); if (!b) return;
                b.addEventListener('click', function () {
                    document.cookie = 'site_lang=' + b.getAttribute('data-to') + '; path=/; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
                    location.reload();
                });
            })();

            // ===== NOTIFICATION SYSTEM =====
            (function () {
                const wrapper = document.getElementById('notifWrapper');
                const bell = document.getElementById('notifBell');
                const badge = document.getElementById('notifBadge');
                const list = document.getElementById('notifList');

                if (!wrapper || !bell) return;

                function getToken() {
                    const token = document.querySelector('input[name="__RequestVerificationToken"]');
                    return token ? token.value : '';
                }

                function loadUnreadCount() {
                    fetch('/Notification/GetUnreadCount')
                        .then(r => r.json())
                        .then(data => {
                            if (data.success && data.count > 0) {
                                badge.textContent = data.count > 99 ? '99+' : data.count;
                                badge.classList.add('show');
                            } else {
                                badge.classList.remove('show');
                            }
                        })
                        .catch(() => { });
                }

                function loadNotifications() {
                    list.innerHTML = '<div class="notif-empty"><i class="fas fa-spinner fa-spin"></i><p><?= t('লোড হচ্ছে...', 'Loading...') ?></p></div>';

                    return fetch('/Notification/GetNotifications')
                        .then(r => r.json())
                        .then(data => {
                            if (!data.success || !data.notifications || data.notifications.length === 0) {
                                list.innerHTML = `
                                                <div class="notif-empty">
                                                    <i class="fas fa-bell-slash"></i>
                                                    <p><?= t('এখনো কোনো নোটিফিকেশন নেই', 'No notifications yet') ?></p>
                                                </div>`;
                                return;
                            }

                            let html = '';
                            data.notifications.forEach(n => {
                                const unreadClass = n.isRead ? '' : 'unread';
                                const typeClass = n.type || 'info';
                                const icon = n.icon || 'fa-bell';
                                const linkAttr = n.link ? `data-link="${n.link}"` : '';

                                html += `
                                                <div class="notif-item ${unreadClass}" ${linkAttr} data-id="${n.id}">
                                                    <div class="notif-icon ${typeClass}">
                                                        <i class="fas ${icon}"></i>
                                                    </div>
                                                    <div class="notif-content">
                                                        <p class="notif-title">${escapeHtml(n.title)}</p>
                                                        <p class="notif-message">${escapeHtml(n.message)}</p>
                                                        <span class="notif-time"><i class="far fa-clock me-1"></i>${n.timeAgo}</span>
                                                    </div>
                                                </div>`;
                            });

                            list.innerHTML = html;

                            list.querySelectorAll('.notif-item').forEach(item => {
                                item.addEventListener('click', function () {
                                    const id = this.getAttribute('data-id');
                                    const link = this.getAttribute('data-link');
                                    markOneRead(id);
                                    if (link) {
                                        window.smoothNavigate ? window.smoothNavigate(link) : (window.location.href = link);
                                    }
                                });
                            });
                        })
                        .catch(() => {
                            list.innerHTML = '<div class="notif-empty"><i class="fas fa-exclamation-circle"></i><p><?= t('লোড করা যায়নি', 'Failed to load') ?></p></div>';
                        });
                }

                function escapeHtml(text) {
                    if (!text) return '';
                    return String(text)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }

                function markOneRead(id) {
                    const formData = new FormData();
                    formData.append('id', id);
                    const headers = { 'RequestVerificationToken': getToken() };

                    fetch('/Notification/MarkAsRead', {
                        method: 'POST',
                        body: formData,
                        headers: headers
                    }).then(() => {
                        loadUnreadCount();
                    }).catch(() => { });
                }

                // বেল খুললেই সব read — নতুনগুলো এই তালিকায় হাইলাইট থাকে, কিন্তু ব্যাজ চলে যায়
                function markAllReadSilently() {
                    badge.classList.remove('show');
                    fetch('/Notification/MarkAllAsRead', { method: 'POST', body: new FormData(), headers: { 'RequestVerificationToken': getToken() } })
                        .then(() => loadUnreadCount()).catch(() => { });
                }

                window.markAllRead = function () {
                    const formData = new FormData();
                    const headers = { 'RequestVerificationToken': getToken() };

                    fetch('/Notification/MarkAllAsRead', {
                        method: 'POST',
                        body: formData,
                        headers: headers
                    })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                loadUnreadCount();
                                loadNotifications();
                            }
                        });
                };

                window.clearAllNotifications = function () {
                    if (!confirm('সব নোটিফিকেশন মুছে ফেলতে চান?')) return;

                    const formData = new FormData();
                    const headers = { 'RequestVerificationToken': getToken() };

                    fetch('/Notification/ClearAll', {
                        method: 'POST',
                        body: formData,
                        headers: headers
                    })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                loadUnreadCount();
                                loadNotifications();
                            }
                        });
                };

                bell.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const isOpen = wrapper.classList.contains('show');

                    if (isOpen) {
                        wrapper.classList.remove('show');
                    } else {
                        wrapper.classList.add('show');
                        const hadUnread = badge.classList.contains('show');
                        loadNotifications().then(() => { if (hadUnread) markAllReadSilently(); });
                        document.querySelector('.profile-dropdown')?.classList.remove('show');
                    }
                });

                document.addEventListener('click', function (e) {
                    if (!wrapper.contains(e.target)) {
                        wrapper.classList.remove('show');
                    }
                });

                loadUnreadCount();
                setInterval(loadUnreadCount, 30000);
            })();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?= render_section('Scripts') ?>
    <script>
        // ✅ Save / Saved বাটন (পুরো সাইটে): <button data-save-type="post|tutor|circular|tuition|notice" data-save-id="..">
        (function () {
            var toastEl, t;
            function toast(m, err) {
                if (window.pcToast) return window.pcToast(m, err);
                if (!toastEl) { toastEl = document.createElement('div'); toastEl.style.cssText = 'position:fixed;left:50%;bottom:26px;transform:translateX(-50%);z-index:3300;background:#08224A;color:#fff;padding:12px 20px;border-radius:12px;font-size:14px;box-shadow:0 12px 30px rgba(8,34,74,.3);max-width:calc(100vw - 32px);text-align:center;transition:opacity .25s;'; document.body.appendChild(toastEl); }
                toastEl.textContent = m; toastEl.style.background = err ? '#B42318' : '#08224A'; toastEl.style.opacity = 1;
                clearTimeout(t); t = setTimeout(function () { toastEl.style.opacity = 0; }, 2600);
            }
            document.addEventListener('click', async function (e) {
                var b = e.target.closest('[data-save-type]');
                if (!b || b.disabled) return;
                e.preventDefault();
                var tok = document.querySelector('input[name="__RequestVerificationToken"]');
                if (!tok) { location.href = '/Account/Login'; return; }
                var fd = new FormData();
                fd.append('type', b.getAttribute('data-save-type')); fd.append('id', b.getAttribute('data-save-id'));
                fd.append('__RequestVerificationToken', tok.value);
                b.disabled = true;
                try {
                    var d = await (await fetch('/Saved/Toggle', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
                    if (!d.success) { toast(d.message || 'Failed', true); return; }
                    document.querySelectorAll('[data-save-type="' + b.getAttribute('data-save-type') + '"][data-save-id="' + b.getAttribute('data-save-id') + '"]').forEach(function (x) {
                        x.classList.toggle('on', d.saved);
                        var i = x.querySelector('i.fa-bookmark'); if (i) i.className = (d.saved ? 'fas' : 'far') + ' fa-bookmark';
                        var sp = x.querySelector('span'); if (sp) sp.textContent = d.saved ? 'Saved' : 'Save';
                        x.setAttribute('aria-pressed', d.saved ? 'true' : 'false');
                    });
                    document.querySelectorAll('[data-saved-count]').forEach(function (c) { c.textContent = d.count; });
                    document.dispatchEvent(new CustomEvent('saved:changed', { detail: { type: b.getAttribute('data-save-type'), id: b.getAttribute('data-save-id'), saved: d.saved } }));
                    toast(d.message);
                } catch (err) { toast('ইন্টারনেট সমস্যা — আবার চেষ্টা করুন।', true); }
                finally { b.disabled = false; }
            });
        })();
    </script>

<script>
    /* হালকা নেভবার: স্ক্রল করলে সাদা ব্যাকগ্রাউন্ড + হালকা ছায়া */
    (function () {
        var h = document.getElementById('siteHeader'); if (!h) return;
        var on = function () { h.classList.toggle('scrolled', (window.scrollY || document.documentElement.scrollTop) > 8); };
        on(); window.addEventListener('scroll', on, { passive: true });
    })();
</script>
<script>
    /* কবুতর বাটন — টেনে সরানো যায়, জায়গাটা মনে থাকে; ছোট্ট ট্যাপ / ক্লিক = চ্যাটে যাওয়া */
    (function () {
        var f = document.querySelector('.chat-fab'); if (!f) return;
        var KEY = 'mmDovePos', sx = 0, sy = 0, ox = 0, oy = 0, moved = false, down = false, pid = null;
        function place(x, y) {
            var w = f.offsetWidth, h = f.offsetHeight;
            x = Math.max(4, Math.min(window.innerWidth - w - 4, x)); y = Math.max(4, Math.min(window.innerHeight - h - 4, y));
            f.style.left = x + 'px'; f.style.top = y + 'px'; f.style.right = 'auto'; f.style.bottom = 'auto'; f.classList.add('moved');
            return [x, y];
        }
        function restore() {
            var p = null; try { p = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { }
            if (p && typeof p.x === 'number') place(p.x * window.innerWidth, p.y * window.innerHeight);
        }
        restore();
        window.addEventListener('resize', function () { if (f.classList.contains('moved')) { var r = f.getBoundingClientRect(); place(r.left, r.top); } });
        f.addEventListener('dragstart', function (e) { e.preventDefault(); });
        f.addEventListener('pointerdown', function (e) {
            if (e.button !== undefined && e.button !== 0) return;
            var r = f.getBoundingClientRect(); down = true; moved = false; pid = e.pointerId;
            sx = e.clientX; sy = e.clientY; ox = r.left; oy = r.top;
        });
        f.addEventListener('pointermove', function (e) {
            if (!down || e.pointerId !== pid) return;
            var dx = e.clientX - sx, dy = e.clientY - sy;
            if (!moved && Math.abs(dx) + Math.abs(dy) < 7) return;
            if (!moved) { moved = true; f.classList.add('drag'); try { f.setPointerCapture(pid); } catch (x) { } }
            place(ox + dx, oy + dy); e.preventDefault();
        });
        function end(e) {
            if (!down) return; down = false; f.classList.remove('drag');
            if (moved) {
                var r = f.getBoundingClientRect();
                try { localStorage.setItem(KEY, JSON.stringify({ x: r.left / window.innerWidth, y: r.top / window.innerHeight })); } catch (x) { }
            }
        }
        f.addEventListener('pointerup', end); f.addEventListener('pointercancel', end);
        // টেনে ছাড়লে ক্লিক হবে না (চ্যাটে চলে যাবে না)
        f.addEventListener('click', function (e) { if (moved) { e.preventDefault(); moved = false; } });
    })();
</script>
<script>
    /* Messages ব্যাজ — কতগুলো চ্যাটে না-পড়া মেসেজ */
    (function () {
        var b = document.getElementById('chatBadge'); if (!b || location.pathname.toLowerCase().indexOf('/chat') === 0) return;
        async function upd() {
            if (document.hidden) return;
            try { var r = await (await fetch('/Chat/Unread', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json(); var n = r.count || 0; [b, document.getElementById('chatFabBadge')].forEach(function (x) { if (x) { x.textContent = n > 9 ? '9+' : n; x.classList.toggle('show', n > 0); } }); } catch (e) { }
        }
        setInterval(upd, 30000);
    })();
</script>
<script>
    /* নেভবারের চলমান আন্ডারলাইন */
    (function () {
        var box = document.getElementById('navLinks'); if (!box) return;
        var ink = box.querySelector('.nav-ink'), links = [].slice.call(box.querySelectorAll('.nav-desktop-link'));
        if (!links.length) return;
        var active = box.querySelector('.nav-desktop-link.active'), cur = null, shift = 0, raf = 0;
        function geo(a) {
            var b = box.getBoundingClientRect(), r = a.getBoundingClientRect(), cs = getComputedStyle(a);
            var pl = parseFloat(cs.paddingLeft) || 0, pr = parseFloat(cs.paddingRight) || 0;
            return { x: r.left - b.left + pl, w: Math.max(8, r.width - pl - pr), y: r.bottom - b.top - 3 };
        }
        function place(a, nudge) {
            if (!a || !a.offsetParent) return;
            var g = geo(a);
            ink.style.top = g.y + 'px';
            ink.style.width = g.w + 'px';
            ink.style.transform = 'translateX(' + (g.x + (nudge || 0)) + 'px)';
        }
        function home(instant) {
            box.classList.remove('ink-away');
            links.forEach(function (l) { l.classList.remove('ink-hover'); });
            cur = null; shift = 0;
            if (active) {
                if (instant) { ink.style.transition = 'none'; place(active); ink.offsetWidth; ink.style.transition = ''; }
                else place(active);
                box.classList.add('ink-on');
            } else box.classList.remove('ink-on');
        }
        links.forEach(function (a) {
            a.addEventListener('mouseenter', function () {
                if (!box.classList.contains('ink-on')) { ink.style.transition = 'none'; place(a); ink.offsetWidth; ink.style.transition = ''; }
                cur = a; shift = 0;
                links.forEach(function (l) { l.classList.toggle('ink-hover', l === a && l !== active); });
                box.classList.toggle('ink-away', a !== active);
                box.classList.add('ink-on');
                place(a);
            });
            // মেনুর ভেতরে মাউস নড়লে দাগটাও আলতো করে সেদিকে হেলে (সর্বোচ্চ ±10px)
            a.addEventListener('mousemove', function (e) {
                if (cur !== a) return;
                var r = a.getBoundingClientRect();
                shift = Math.max(-10, Math.min(10, (e.clientX - (r.left + r.width / 2)) * 0.14));
                if (!raf) raf = requestAnimationFrame(function () { raf = 0; if (cur) place(cur, shift); });
            });
        });
        box.addEventListener('mouseleave', function () { home(false); });
        window.addEventListener('resize', function () { cur ? place(cur) : home(true); });
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { home(true); });
        window.addEventListener('load', function () { home(true); });
        home(true);
        box.classList.add('ink-ready');
    })();
</script>
<?php partial('Shared/_Push'); ?>
</body>
</html>