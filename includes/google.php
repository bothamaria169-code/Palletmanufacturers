<?php
declare(strict_types=1);

/**
 * Google, without WordPress plugins:
 *  - tracking (what Site Kit / GTM4WP do): Tag Manager, GA4, Google Ads + lead events
 *  - the Merchant Center product feed (what Google for WooCommerce does)
 *  - SEO titles, descriptions and the checklist (what Yoast does)
 * IDs are pasted in Admin → Google.
 */

const GMC_DEFAULT_CATEGORY = 'Business & Industrial > Material Handling';
const GMC_CONDITIONS = ['new' => 'New', 'used' => 'Used (recycled / repaired)', 'refurbished' => 'Refurbished'];

/** The <head> tags for Tag Manager, GA4 and Google Ads. Empty on localhost. */
function googleHeadTags(): string
{
    if (IS_LOCAL) return '';
    $gtm = trim(get_setting('gtm_id'));
    $ga  = trim(get_setting('ga4_id'));
    $ads = trim(get_setting('gads_id'));
    $out = '';
    if ($gtm !== '') {
        $out .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer'," . json_encode($gtm) . ");</script>\n";
    }
    $first = $ga !== '' ? $ga : $ads;
    if ($first !== '') {
        $out .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . e($first) . '"></script>' . "\n"
              . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());'
              . ($ga !== '' ? 'gtag("config",' . json_encode($ga) . ');' : '')
              . ($ads !== '' ? 'gtag("config",' . json_encode($ads) . ');' : '')
              . '</script>' . "\n";
    }
    return $out;
}

/** Right after <body>: Tag Manager's fallback for visitors without JavaScript. */
function googleBodyTag(): string
{
    $gtm = trim(get_setting('gtm_id'));
    if (IS_LOCAL || $gtm === '') return '';
    return '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . e($gtm) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
}

/** Fires the "quote request sent" conversion once, on the thank-you view of a new quote. */
function leadConversionScript(array $q): string
{
    $ads = trim(get_setting('gads_id'));
    $label = trim(get_setting('gads_label_quote'));
    $data = ['value' => round((float) $q['total'], 2), 'currency' => 'ZAR', 'transaction_id' => $q['ref']];
    $js = 'window.dataLayer=window.dataLayer||[];dataLayer.push(Object.assign({event:"quote_request"},' . json_encode($data) . '));'
        . 'if(window.gtag){gtag("event","generate_lead",' . json_encode($data) . ');'
        . ($ads !== '' && $label !== '' ? 'gtag("event","conversion",Object.assign({send_to:' . json_encode($ads . '/' . $label) . '},' . json_encode($data) . '));' : '')
        . '}if(window.fbq){fbq("track","Lead",{value:' . $data['value'] . ',currency:"ZAR"});}';
    return '<script>' . $js . '</script>';
}

// ── SEO ───────────────────────────────────────────────────────────

/** Main pages whose search title + description can be edited in Admin → SEO. */
const SEO_PAGES = [
    'home'    => ['Home page', '/'],
    'shop'    => ['All pallets (shop)', '/shop.php'],
    'about'   => ['About us', '/about.php'],
    'contact' => ['Contact', '/contact.php'],
    'blog'    => ['Pallet guide (blog)', '/blog.php'],
    'quote'   => ['Request a quote', '/quote.php'],
];

/** @return array{0: string, 1: string} title, description — saved values or the page's own defaults */
function seoFor(string $page, string $title, string $desc): array
{
    $t = trim(get_setting('seo_title_' . $page));
    $d = trim(get_setting('seo_desc_' . $page));
    return [$t !== '' ? $t : $title, $d !== '' ? $d : $desc];
}

/**
 * Yoast-style checklist.
 *
 * @return array<int, array{0: string, 1: string}> [status good|ok|bad, message]
 */
function seoChecks(string $title, string $desc, string $keyword, string $body = '', string $slug = ''): array
{
    $c = [];
    $tl = mb_strlen($title);
    $dl = mb_strlen($desc);
    $c[] = $tl >= 30 && $tl <= 60 ? ['good', "Search title length is good ({$tl} characters)."] : ($tl === 0 ? ['bad', 'Add a search title.'] : ['ok', "Search title is {$tl} characters — aim for 30–60 so Google shows it in full."]);
    $c[] = $dl >= 120 && $dl <= 160 ? ['good', "Description length is good ({$dl} characters)."] : ($dl === 0 ? ['bad', 'Add a meta description — it\'s the grey text under your link on Google.'] : ['ok', "Description is {$dl} characters — aim for 120–160."]);
    $k = mb_strtolower(trim($keyword));
    if ($k === '') {
        $c[] = ['ok', 'Add a focus keyword (what people type into Google, e.g. "pallets Durban").'];
    } else {
        $c[] = str_contains(mb_strtolower($title), $k) ? ['good', 'The focus keyword is in the search title.'] : ['bad', 'Put the focus keyword in the search title.'];
        $c[] = str_contains(mb_strtolower($desc), $k) ? ['good', 'The focus keyword is in the description.'] : ['ok', 'Use the focus keyword in the description.'];
        if ($body !== '') {
            $n = substr_count(mb_strtolower(strip_tags($body)), $k);
            $c[] = $n > 0 ? ['good', "The focus keyword appears {$n}× in the text."] : ['bad', 'Use the focus keyword in the page text.'];
        }
        if ($slug !== '') {
            $c[] = str_contains($slug, slugify($k)) ? ['good', 'The web address contains the keyword.'] : ['ok', 'The web address doesn\'t contain the keyword (fine for existing pages — changing it breaks old links).'];
        }
    }
    if ($body !== '') {
        $w = str_word_count(strip_tags($body));
        $c[] = $w >= 150 ? ['good', "Text length: {$w} words."] : ['ok', "Only {$w} words of text — 150+ helps Google understand the page."];
    }
    return $c;
}

/** 'good' | 'ok' | 'bad' for a list of checks. */
function seoGrade(array $checks): string
{
    $bad = count(array_filter($checks, fn($x) => $x[0] === 'bad'));
    $ok  = count(array_filter($checks, fn($x) => $x[0] === 'ok'));
    return $bad ? 'bad' : ($ok > 1 ? 'ok' : 'good');
}

function seoDot(string $grade): string
{
    $map = ['good' => ['var(--mint)', 'Good'], 'ok' => ['var(--amber)', 'Could be better'], 'bad' => ['var(--coral)', 'Needs work']];
    return '<span class="seo-dot" style="background:' . $map[$grade][0] . '" title="' . $map[$grade][1] . '"></span>';
}

/** The Google search-result preview + live checklist used in the editors. */
function seoBox(array $v, string $urlPath, string $defaultTitle, string $defaultDesc, bool $withNoindex = true, bool $withKeyword = true): string
{
    $title = (string) ($v['seo_title'] ?? '');
    $desc  = (string) ($v['seo_description'] ?? '');
    $kw    = (string) ($v['focus_keyword'] ?? '');
    $checks = seoChecks($title ?: $defaultTitle, $desc ?: $defaultDesc, $kw, (string) ($v['body'] ?? ''), (string) ($v['slug'] ?? ''));
    $list = '';
    foreach ($checks as [$st, $msg]) $list .= '<li class="seo-' . $st . '">' . e($msg) . '</li>';
    return '<div class="card seo-card" id="seo"><div class="card__head"><h2><i class="fa-brands fa-google" style="color:#4285f4"></i> Google search (SEO)</h2>' . seoDot(seoGrade($checks)) . '</div><div class="card__body">'
        . '<div class="serp" aria-label="Google preview"><div class="serp__url">' . e(preg_replace('#^https?://#', '', APP_URL)) . ' › ' . e(trim($urlPath, '/') ?: '') . '</div>'
        . '<div class="serp__title" data-serp-title data-default="' . e($defaultTitle) . '">' . e($title ?: $defaultTitle) . '</div>'
        . '<div class="serp__desc" data-serp-desc data-default="' . e($defaultDesc) . '">' . e($desc ?: $defaultDesc) . '</div></div>'
        . '<div class="field"><label for="seo_title">Search title <span class="hint" data-count="seo_title">' . mb_strlen($title) . '/60</span></label><input id="seo_title" name="seo_title" maxlength="70" value="' . e($title) . '" placeholder="' . e($defaultTitle) . '"></div>'
        . '<div class="field"><label for="seo_description">Meta description <span class="hint" data-count="seo_description">' . mb_strlen($desc) . '/160</span></label><textarea id="seo_description" name="seo_description" maxlength="170" style="min-height:70px" placeholder="' . e($defaultDesc) . '">' . e($desc) . '</textarea></div>'
        . ($withKeyword ? '<div class="field"><label for="focus_keyword">Focus keyword <span class="hint">what people type into Google</span></label><input id="focus_keyword" name="focus_keyword" maxlength="80" value="' . e($kw) . '" placeholder="e.g. euro pallets Durban"></div>' : '')
        . '<ul class="seo-checks">' . $list . '</ul>'
        . ($withNoindex ? '<label class="check"><input type="checkbox" name="noindex" value="1" ' . (!empty($v['noindex']) ? 'checked' : '') . '> <span>Hide this page from Google (noindex)</span></label>' : '')
        . '<p class="hint">Leave a box empty to use the automatic text shown in grey. The checklist updates when you save.</p>'
        . '</div></div>';
}

/** Saves the SEO fields posted by seoBox() onto a products/posts row. */
function saveSeoFields(string $table, int $id): void
{
    getDB()->prepare("UPDATE `{$table}` SET seo_title = ?, seo_description = ?, focus_keyword = ?, noindex = ? WHERE id = ?")
        ->execute([postText('seo_title', 70) ?: null, postText('seo_description', 170) ?: null, postText('focus_keyword', 80) ?: null, !empty($_POST['noindex']) ? 1 : 0, $id]);
}

// ── Google Merchant Center feed ──────────────────────────────────

/** Why a product is (not) in the Google Shopping feed. */
function feedProblem(array $p): ?string
{
    if (!$p['is_active']) return 'Hidden on the website';
    if (!$p['gmc_enabled']) return 'Switched off for Google Shopping';
    if ($p['price'] === null || (float) $p['price'] <= 0) return 'No price ("Price on request") — Google needs a price';
    if (empty($p['images'])) return 'No photo';
    return null;
}

function feedUrl(): string
{
    return APP_URL . '/feed/google.xml';
}

/** RSS 2.0 feed in Google's product data format. */
function googleFeedXml(): string
{
    $rows = attachImages(getDB()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.sort_order, p.id')->fetchAll());
    $x = fn(string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $items = '';
    foreach ($rows as $p) {
        if (feedProblem($p) !== null) continue;
        $desc = excerpt(($p['short_description'] ? $p['short_description'] . ' ' : '') . $p['description'], 4900) ?: $p['name'];
        $imgs = array_map(fn($i) => imgUrl($i), $p['images']);
        $items .= "  <item>\n"
            . '    <g:id>DP-' . (int) $p['id'] . "</g:id>\n"
            . '    <title>' . $x(mb_substr($p['name'], 0, 150)) . "</title>\n"
            . '    <description>' . $x($desc) . "</description>\n"
            . '    <link>' . $x(productUrl($p)) . "</link>\n"
            . '    <g:image_link>' . $x($imgs[0]) . "</g:image_link>\n";
        foreach (array_slice($imgs, 1, 10) as $im) $items .= '    <g:additional_image_link>' . $x($im) . "</g:additional_image_link>\n";
        $items .= "    <g:availability>in_stock</g:availability>\n"
            . '    <g:price>' . number_format((float) (onSale($p) ? $p['regular_price'] : $p['price']), 2, '.', '') . " ZAR</g:price>\n"
            . (onSale($p) ? '    <g:sale_price>' . number_format((float) $p['price'], 2, '.', '') . " ZAR</g:sale_price>\n" : '')
            . '    <g:condition>' . $x($p['gmc_condition'] ?: 'new') . "</g:condition>\n"
            . '    <g:brand>' . $x(APP_NAME) . "</g:brand>\n"
            . "    <g:identifier_exists>no</g:identifier_exists>\n"
            . ($p['sku'] ? '    <g:mpn>' . $x($p['sku']) . "</g:mpn>\n" : '')
            . '    <g:google_product_category>' . $x($p['gmc_category'] ?: GMC_DEFAULT_CATEGORY) . "</g:google_product_category>\n"
            . '    <g:product_type>' . $x('Pallets > ' . ($p['category_name'] ?: 'Pallets')) . "</g:product_type>\n"
            . "  </item>\n";
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n<channel>\n"
        . '  <title>' . $x(APP_NAME) . "</title>\n  <link>" . $x(APP_URL . '/') . "</link>\n"
        . '  <description>' . $x(APP_NAME . ' — pallets for sale') . "</description>\n"
        . $items . "</channel>\n</rss>\n";
}
