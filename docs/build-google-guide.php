<?php
declare(strict_types=1);

/**
 * Builds docs/Durbans-Pallets-Google-Setup.pdf — the client's guide to Google
 * (Shopping, Analytics, Search Console, SEO) without WordPress plugins.
 * Run: php docs/build-google-guide.php   (screenshots come from docs/guide/g0*.jpg)
 */
require dirname(__DIR__) . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

const SITE = 'durbans-pallets.co.za';
const NAVY = '#10233F';
const ORANGE = '#E87512';
$root = str_replace('\\', '/', dirname(__DIR__));
$img = fn(string $f, int $w = 100) => '<img src="' . $root . '/docs/guide/' . $f . '.jpg" style="width:' . $w . '%;border:1px solid #e2e8f0;border-radius:6px">';
$logo = '<img src="' . $root . '/assets/img/logo-light.png" style="height:54px">';

function steps(array $s, string $color): string
{
    $o = '<table class="journey"><tr>';
    foreach ($s as $i => [$who, $t, $x]) {
        if ($i) $o .= '<td class="arrow">&#9654;</td>';
        $o .= '<td class="step" style="border-top:4px solid ' . $color . '"><div class="who">' . $who . '</div><div class="num" style="background:' . $color . '">' . ($i + 1) . '</div><div class="st">' . $t . '</div><div class="sx">' . $x . '</div></td>';
    }
    return $o . '</tr></table>';
}

$css = '<style>
@page { margin: 34px 38px 46px; }
body { font-family: DejaVu Sans, sans-serif; font-size: 10.4px; color: #1e293b; line-height: 1.5; }
h2 { font-size: 17px; color: ' . NAVY . '; margin: 0 0 8px; padding-bottom: 5px; border-bottom: 3px solid ' . ORANGE . '; }
h3 { font-size: 12.5px; color: ' . ORANGE . '; margin: 14px 0 5px; }
p { margin: 0 0 7px; } ol, ul { margin: 0 0 8px; padding-left: 18px; } li { margin-bottom: 3px; }
.page { page-break-after: always; } .page:last-child { page-break-after: auto; }
.cover { background: ' . NAVY . '; color: #fff; padding: 40px 38px 46px; border-radius: 12px; }
.cover .big { font-size: 25px; font-weight: bold; margin-top: 48px; line-height: 1.25; }
.cover .big span { color: #f5a524; }
.cover .sub { color: #cbd5e1; font-size: 12px; margin-top: 10px; }
.pill { display: inline-block; background: #fff3e6; color: #b45309; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
.tip { background: #fff7ed; border-left: 4px solid ' . ORANGE . '; padding: 8px 12px; margin: 8px 0; border-radius: 4px; }
.ok { background: #ecfdf5; border-left: 4px solid #16a34a; padding: 8px 12px; margin: 8px 0; border-radius: 4px; }
.box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin: 8px 0; }
table { border-collapse: collapse; width: 100%; }
.grid td { border: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: top; }
.grid th { background: ' . NAVY . '; color: #fff; text-align: left; padding: 6px 8px; font-size: 9.5px; }
.journey td { vertical-align: top; } .step { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 7px; width: 31%; }
.who { font-size: 8px; font-weight: bold; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
.num { color: #fff; width: 18px; height: 18px; line-height: 18px; text-align: center; border-radius: 9px; font-weight: bold; font-size: 9.5px; margin-bottom: 4px; }
.st { font-weight: bold; font-size: 10.5px; margin-bottom: 2px; } .sx { font-size: 9px; color: #475569; }
.arrow { width: 3%; text-align: center; color: #94a3b8; font-size: 12px; padding-top: 30px; }
.caption { font-size: 8.6px; color: #64748b; margin: 3px 0 10px; }
.callout { width: 16px; height: 16px; line-height: 16px; text-align: center; border-radius: 8px; background: ' . ORANGE . '; color: #fff; font-weight: bold; font-size: 9px; display: inline-block; }
.two td { vertical-align: top; }
b.btn { background: ' . ORANGE . '; color: #fff; padding: 0 5px; border-radius: 3px; }
</style>';

$html = '<!doctype html><html><head><meta charset="utf-8">' . $css . '</head><body>

<div class="page">
  <div class="cover">
    ' . $logo . '
    <div class="big">Google setup:<br><span>Shopping, Analytics &amp; SEO</span><br>without WordPress plugins</div>
    <div class="sub">What you do (about 15 minutes), what your web developer does, and where to find everything in your Durban\'s Pallets admin.</div>
    <div style="margin-top:58px;color:#94a3b8;font-size:9px">' . SITE . ' · ' . date('F Y') . '</div>
  </div>

  <h3 style="margin-top:20px">The WordPress plugins you know, and where they live now</h3>
  <table class="grid">
    <tr><th style="width:30%">In WordPress you had…</th><th style="width:34%">What it does</th><th>On your site it\'s…</th></tr>
    <tr><td><b>Google for WooCommerce</b></td><td>Puts your products on Google Shopping (Merchant Center) and tracks Google Ads results</td><td><b>Admin → Google</b> — the <b>Shopping feed</b>, plus a <b>Google Shopping</b> box on every product</td></tr>
    <tr><td><b>Site Kit by Google</b></td><td>Connects Analytics, Search Console and Tag Manager, and shows their charts</td><td><b>Admin → Google</b> — connection checklist, codes and charts</td></tr>
    <tr><td><b>Yoast / Rank Math</b> (SEO)</td><td>Google titles, descriptions, keyword checklist, sitemap</td><td><b>Admin → SEO</b>, plus a <b>Google search</b> box on every product and article</td></tr>
  </table>
  <div class="ok"><b>Nothing to install or update.</b> These are built into your admin panel, so there are no plugins to break, slow the site down or get hacked.</div>
  <div class="tip"><b>You never share your Gmail password.</b> Google lets you invite your web developer to each tool with their own login. You stay the owner of everything.</div>
</div>

<div class="page">
  <h2>How it works: three steps</h2>
  ' . steps([
      ['You · 5 min', 'Make a business Gmail', 'One Google account that owns all the Google tools for Durban\'s Pallets.'],
      ['You · 5 min', 'Accept the invites', 'Your developer sets up the tools and invites your Gmail. Click <b>Accept</b> in each email.'],
      ['Automatic', 'See it in your admin', 'Products go to Google Shopping, visits and searches are counted, quotes are reported to Google.'],
  ], ORANGE) . '

  <h3>Step 1 — Make a business Gmail (5 minutes)</h3>
  <ol>
    <li>On your phone or computer go to <b>accounts.google.com/signup</b>.</li>
    <li>Name: <b>Durban\'s Pallets</b>. Choose an address like <b>durbanspallets@gmail.com</b> (or whatever is free).</li>
    <li>Add <b>your own mobile number</b> for recovery. This keeps the account yours if a password is ever lost.</li>
    <li>Turn on <b>2-Step Verification</b> when Google offers it.</li>
  </ol>
  <div class="tip">Use a <b>business</b> Gmail rather than a personal one, so the Google tools stay with the company even if staff change.</div>

  <h3>Step 2 — Accept the invites (5 minutes)</h3>
  <p>Send your new Gmail address to your web developer. They create the tools below and invite you as <b>owner/administrator</b>. You get one email per tool. Open each one and press <b>Accept</b> (sometimes <b>Accept invitation</b> or <b>Get started</b>).</p>
  <table class="grid">
    <tr><th style="width:30%">Google tool</th><th>What it\'s for</th><th style="width:18%">Cost</th></tr>
    <tr><td><b>Merchant Center</b></td><td>Your pallets with photos and prices in Google Shopping and the Shopping tab</td><td>Free listings: <b>free</b></td></tr>
    <tr><td><b>Search Console</b></td><td>Which Google searches find your site, and whether Google can read every page</td><td>Free</td></tr>
    <tr><td><b>Analytics (GA4)</b></td><td>How many people visit, from where, and which pages lead to quotes</td><td>Free</td></tr>
    <tr><td><b>Tag Manager</b> <span class="pill">optional</span></td><td>Lets your developer add extra tracking without changing the website</td><td>Free</td></tr>
    <tr><td><b>Google Ads</b> <span class="pill">optional</span></td><td>Paid adverts at the top of Google. Quote requests are counted as results.</td><td>Only what you choose to spend</td></tr>
  </table>
</div>

<div class="page">
  <h3>Prefer to create the tools yourself?</h3>
  <p>That works too. Create each tool with your business Gmail, then add your developer\'s email:</p>
  <table class="grid">
    <tr><th style="width:24%">Tool</th><th>Click</th><th style="width:20%">Give them</th></tr>
    <tr><td>Merchant Center</td><td>⚙ <b>Settings</b> → <b>People and access</b> → <b>Add person</b></td><td>Admin</td></tr>
    <tr><td>Search Console</td><td><b>Settings</b> → <b>Users and permissions</b> → <b>Add user</b></td><td>Full (or Owner)</td></tr>
    <tr><td>Analytics</td><td><b>Admin</b> → <b>Property access management</b> → <b>+</b> → <b>Add users</b></td><td>Administrator</td></tr>
    <tr><td>Tag Manager</td><td><b>Admin</b> → <b>User Management</b> → <b>+</b></td><td>Publish</td></tr>
    <tr><td>Google Ads</td><td><b>Admin</b> → <b>Access and security</b> → <b>+</b></td><td>Admin</td></tr>
  </table>

  <h3>What your developer then does (you don\'t need to)</h3>
  <ul>
    <li>Adds your Analytics, Search Console and Merchant Center codes in <b>Admin → Google</b> (no passwords, just codes).</li>
    <li>Adds the product feed <b>https://' . SITE . '/feed/google.xml</b> to Merchant Center, so Google re-reads your products every day.</li>
    <li>Submits your sitemap to Search Console, and sets up delivery and returns in Merchant Center.</li>
    <li>Optionally builds a free <b>Looker Studio</b> report, so you see visitor and search charts inside your admin.</li>
  </ul>
  <div class="box"><b>How long until pallets show on Google Shopping?</b> Google checks new shops and products first. This usually takes a few days, and sometimes up to a couple of weeks. Merchant Center shows any product it rejects, with the reason.</div>
  <div class="box"><b>What Google checks on your site — already done:</b> https padlock ✓ · prices in Rand ✓ · contact details and address ✓ · return policy page ✓ · privacy and terms pages ✓ · product photos ✓</div>
</div>

<div class="page">
  <h2>Your admin: Google</h2>
  <p>Left menu → <b>Marketing</b> → <b>Google</b>. This is your "Site Kit": one page that shows what\'s connected and what Google receives.</p>
  ' . $img('g01-google-dashboard') . '
  <p class="caption">Example values shown. Green ticks = working on the live site. <b>Open</b> takes you straight to that Google tool. <b>Check page speed</b> runs Google\'s speed test on your home page.</p>
  <table class="grid">
    <tr><th style="width:28%">Box</th><th>What it tells you</th></tr>
    <tr><td><b>Google tools connected</b></td><td>How many of the six Google connections are working</td></tr>
    <tr><td><b>Products on Google Shopping</b></td><td>How many pallets are sent to Merchant Center, and how many are skipped</td></tr>
    <tr><td><b>Quote requests (30 days)</b></td><td>Each one is also reported to Google Analytics / Ads as a lead</td></tr>
    <tr><td><b>Codes from Google</b></td><td>Where the codes are pasted, once. Your developer usually does this.</td></tr>
  </table>
</div>

<div class="page">
  <h2>Your admin: the Google Shopping feed</h2>
  <p>Lower down on the <b>Google</b> page. Every pallet is listed with its status.</p>
  ' . $img('g02-google-feed') . '
  <p class="caption"><span class="pill" style="background:#ecfdf5;color:#16a34a">Sent to Google</span> = included in the feed. <span class="pill" style="background:#fef2f2;color:#e5484d">Skipped</span> = not sent, with the reason next to it.</p>
  <h3>Good to know</h3>
  <ul>
    <li><b>Change a price</b> in <b>Products</b> and Google picks it up on its next daily read. Nothing else to do.</li>
    <li><b>"Price on request" products are skipped</b>, because Google Shopping only shows products with a price. They still show on your website and in Google search.</li>
    <li><b>Recycled or repaired pallets</b> are sent as <b>Used</b>, and new or A-grade ones as <b>New</b>. You can change this per product.</li>
    <li>To keep a pallet <b>off</b> Google Shopping, untick <b>Show on Google Shopping</b> on that product (next page).</li>
  </ul>
</div>

<div class="page">
  <table class="two"><tr>
    <td style="width:46%;padding-right:14px">
      <h2>Your admin: each product</h2>
      <p><b>Products</b> → open a pallet. On the right you now have two extra boxes:</p>
      <h3><span class="callout">1</span> Google Shopping</h3>
      <ul><li>Tick or untick <b>Show on Google Shopping</b>.</li><li><b>Condition</b>: New, Used or Refurbished.</li><li><b>Google category</b>: leave it blank and the right one is used.</li></ul>
      <h3><span class="callout">2</span> Google search (SEO)</h3>
      <ul>
        <li>The <b>preview</b> shows how the pallet will look on Google, and updates as you type.</li>
        <li><b>Search title</b>: about 50–60 characters. Put the most important words first.</li>
        <li><b>Meta description</b>: 120–160 characters. Say what it is and why to choose you.</li>
        <li><b>Focus keyword</b>: what a buyer would type, e.g. <i>euro pallets Durban</i>.</li>
        <li>The <b>checklist</b> turns green as the page gets better.</li>
        <li><b>Hide this page from Google</b> only for pages you don\'t want found.</li>
      </ul>
      <div class="tip">Leave a box empty and the site writes a sensible title and description automatically. You only need to fill it in for your most important pallets.</div>
    </td>
    <td style="width:54%">' . $img('g05-product-boxes', 88) . '<p class="caption">The two new boxes on a product. Press <b>Save product</b> at the top when you\'re done.</p></td>
  </tr></table>
</div>

<div class="page">
  <h2>Your admin: SEO for the whole site</h2>
  <p>Left menu → <b>Marketing</b> → <b>SEO</b>. Your "Yoast": every page\'s Google title and description in one place.</p>
  ' . $img('g03-seo-pages', 94) . '
  <p class="caption"><b>Main pages</b>: home, shop, about, contact, blog and quote, with a live Google preview. The other tabs list <b>Products</b>, <b>Categories</b> and <b>Blog</b> articles with a coloured dot each.</p>
  <table class="grid">
    <tr><th style="width:18%">Dot</th><th>Meaning</th></tr>
    <tr><td><span style="color:#16a34a;font-size:14px">●</span> Green</td><td>Good: right length, keyword used</td></tr>
    <tr><td><span style="color:#d98a06;font-size:14px">●</span> Orange</td><td>Could be better: usually just a little too short or long</td></tr>
    <tr><td><span style="color:#e5484d;font-size:14px">●</span> Red</td><td>Needs work: missing title or description, or the keyword is missing</td></tr>
  </table>
  <div class="box"><b>Already done for you:</b> sitemap for Google (<b>' . SITE . '/sitemap.php</b>), Google-readable product and business details, one main address per page, mobile-friendly pages, fast WebP images and https.</div>
</div>

<div class="page">
  <h2>Quick answers</h2>
  <table class="grid">
    <tr><th style="width:36%">Question</th><th>Answer</th></tr>
    <tr><td>Do I need WordPress for this?</td><td>No. Everything those plugins did is built into your admin.</td></tr>
    <tr><td>Do I have to give my Gmail password?</td><td>Never. You invite your developer with their own email, and remove them any time in each tool\'s user settings.</td></tr>
    <tr><td>Is Google Shopping free?</td><td>Yes, the free listings are. Paid Shopping adverts only run if you set up a Google Ads budget.</td></tr>
    <tr><td>I changed a price. Do I update Google?</td><td>No. Google re-reads your product feed daily.</td></tr>
    <tr><td>Why is a pallet "Skipped"?</td><td>The reason is shown next to it: usually no price, no photo, hidden on the website, or switched off for Shopping.</td></tr>
    <tr><td>When will I see visitor numbers?</td><td>Analytics starts counting the moment its code is added. Search Console needs a few days to collect data.</td></tr>
    <tr><td>Who sees my admin?</td><td>Only people with an admin login. Visits to the admin aren\'t counted in Analytics.</td></tr>
  </table>
  <h3>Your checklist</h3>
  <table class="grid">
    <tr><td style="width:6%">☐</td><td>Create the business Gmail and add your mobile number</td></tr>
    <tr><td>☐</td><td>Send the Gmail address to your web developer</td></tr>
    <tr><td>☐</td><td>Accept the invite emails: Merchant Center, Search Console, Analytics (plus Tag Manager / Ads if used)</td></tr>
    <tr><td>☐</td><td>Check <b>Admin → Google</b>: the green ticks appear as each tool is connected</td></tr>
    <tr><td>☐</td><td>Write search titles for your 5 best-selling pallets in their <b>Google search</b> box</td></tr>
  </table>
</div>
</body></html>';

$o = new Options();
$o->set('isRemoteEnabled', false);
$o->set('defaultFont', 'DejaVu Sans');
$o->setChroot(dirname(__DIR__));
$d = new Dompdf($o);
$d->loadHtml($html, 'UTF-8');
$d->setPaper('A4');
$d->render();
$d->getCanvas()->page_text(360, 815, "Durban's Pallets · Google setup · page {PAGE_NUM} of {PAGE_COUNT}", null, 7, [0.45, 0.5, 0.58]);
$file = __DIR__ . '/Durbans-Pallets-Google-Setup.pdf';
file_put_contents($file, $d->output());
echo 'wrote ' . $file . ' (' . round(filesize($file) / 1024) . " KB)\n";
