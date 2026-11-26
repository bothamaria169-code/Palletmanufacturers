<?php
declare(strict_types=1);

/** Admin → Google: what Site Kit + Google for WooCommerce do in WordPress. */
require_once __DIR__ . '/_shell.php';

$keys = ['gtm_id', 'ga4_id', 'gads_id', 'gads_label_quote', 'gsc_verification', 'looker_url', 'gmc_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $looker = trim((string) ($_POST['looker_url'] ?? ''));
    if ($looker !== '' && !preg_match('#^https://lookerstudio\.google\.com/#', $looker)) {
        flash('error', 'Nothing saved: the report link must start with https://lookerstudio.google.com/');
        redirect('admin/google.php#report');
    }
    foreach ($keys as $k) {
        $v = trim((string) ($_POST[$k] ?? ''));
        // People paste the whole <meta …> tag; keep only content="…".
        if ($k === 'gsc_verification' && preg_match('/content="([^"]+)"/', $v, $m)) $v = $m[1];
        if ($k === 'looker_url') $v = str_replace('/reporting/', '/embed/reporting/', str_replace('/embed/reporting/', '/reporting/', $v));
        set_setting($k, mb_substr($v, 0, 500));
    }
    audit('google_save');
    flash('success', 'Google settings saved. Tags go live on the website straight away.');
    redirect('admin/google.php');
}

$val = fn(string $k) => get_setting($k);
$db = getDB();
$all = attachImages($db->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.sort_order, p.id')->fetchAll());
$inFeed = array_values(array_filter($all, fn($p) => feedProblem($p) === null));
$skipped = array_values(array_filter($all, fn($p) => feedProblem($p) !== null));
$leads30 = (int) $db->query('SELECT COUNT(*) FROM quotes WHERE created_at > NOW() - INTERVAL 30 DAY')->fetchColumn();
$won30 = (float) $db->query("SELECT COALESCE(SUM(total),0) FROM quotes WHERE status IN ('accepted','completed') AND updated_at > NOW() - INTERVAL 30 DAY")->fetchColumn();
$site = preg_replace('#^https?://#', '', APP_URL);

$checks = [
    ['Google Analytics (GA4)', $val('ga4_id') !== '' || $val('gtm_id') !== '', $val('ga4_id') ?: ($val('gtm_id') ? 'via Tag Manager' : 'Paste the G-… ID below'), 'https://analytics.google.com/'],
    ['Google Tag Manager', $val('gtm_id') !== '', $val('gtm_id') ?: 'Optional — paste GTM-… if the client uses it', 'https://tagmanager.google.com/'],
    ['Search Console', $val('gsc_verification') !== '', $val('gsc_verification') ? 'Verification code added — submit the sitemap' : 'Paste the HTML-tag code below', 'https://search.google.com/search-console'],
    ['Merchant Center (Shopping)', $val('gmc_id') !== '', $val('gmc_id') ? 'Account ' . $val('gmc_id') . ' · feed has ' . count($inFeed) . ' products' : 'Add the feed URL in Merchant Center, then paste the account ID', 'https://merchants.google.com/'],
    ['Google Ads — quote conversions', $val('gads_id') !== '' && $val('gads_label_quote') !== '', $val('gads_id') ? $val('gads_id') . ($val('gads_label_quote') ? ' / ' . $val('gads_label_quote') : ' — add the conversion label') : 'Optional — for paid ads', 'https://ads.google.com/'],
    ['Dashboard report (Looker Studio)', $val('looker_url') !== '', $val('looker_url') ? 'Shown below' : 'Optional — charts from Analytics + Search Console inside this page', 'https://lookerstudio.google.com/'],
];
$done = count(array_filter($checks, fn($c) => $c[1]));

adminOpen('google', 'Google', 'Analytics, Search Console, Shopping and Ads in one place — no plugins needed. ' . $done . ' of ' . count($checks) . ' connected.',
    '<a class="btn btn-ghost" href="https://pagespeed.web.dev/analysis?url=' . rawurlencode(APP_URL . '/') . '" target="_blank" rel="noopener"><i class="fa-solid fa-gauge-high"></i>Check page speed</a>');
?>
<div class="kpis">
  <div class="kpi kpi--mint"><div class="kpi__ico"><i class="fa-solid fa-plug-circle-check"></i></div><div><div class="kpi__label">Google tools connected</div><div class="kpi__value"><?= $done ?> / <?= count($checks) ?></div></div></div>
  <div class="kpi"><div class="kpi__ico"><i class="fa-brands fa-google"></i></div><div><div class="kpi__label">Products on Google Shopping</div><div class="kpi__value"><?= count($inFeed) ?></div><div class="kpi__delta"><?= count($skipped) ?> skipped</div></div></div>
  <div class="kpi kpi--amber"><div class="kpi__ico"><i class="fa-solid fa-file-invoice"></i></div><div><div class="kpi__label">Quote requests (30 days)</div><div class="kpi__value"><?= $leads30 ?></div><div class="kpi__delta">reported to Google as leads</div></div></div>
  <div class="kpi kpi--violet"><div class="kpi__ico"><i class="fa-solid fa-handshake"></i></div><div><div class="kpi__label">Won (30 days)</div><div class="kpi__value"><?= rand_($won30) ?></div></div></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card__head"><h2>Connections</h2><p>Green = working on the live site</p></div>
    <?php foreach ($checks as [$name, $ok, $note, $url]): ?>
      <div class="list-row">
        <span class="gdot <?= $ok ? 'on' : '' ?>"><i class="fa-solid <?= $ok ? 'fa-check' : 'fa-minus' ?>"></i></span>
        <div class="list-row__main"><strong><?= e($name) ?></strong><small><?= e($note) ?></small></div>
        <a class="btn-xs" href="<?= e($url) ?>" target="_blank" rel="noopener">Open <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card" id="settings">
    <div class="card__head"><h2>Codes from Google</h2><p>Paste once — no passwords needed</p></div>
    <form class="card__body" method="post"><?= csrfField() ?>
      <div class="form-grid">
        <div class="field"><label for="ga4_id">Analytics measurement ID</label><input id="ga4_id" name="ga4_id" value="<?= e($val('ga4_id')) ?>" placeholder="G-XXXXXXXXXX"></div>
        <div class="field"><label for="gtm_id">Tag Manager ID <span class="hint">optional</span></label><input id="gtm_id" name="gtm_id" value="<?= e($val('gtm_id')) ?>" placeholder="GTM-XXXXXXX"></div>
        <div class="field full"><label for="gsc_verification">Search Console code <span class="hint">paste the whole &lt;meta&gt; tag or just the code</span></label><input id="gsc_verification" name="gsc_verification" value="<?= e($val('gsc_verification')) ?>"></div>
        <div class="field"><label for="gmc_id">Merchant Center account ID</label><input id="gmc_id" name="gmc_id" value="<?= e($val('gmc_id')) ?>" placeholder="e.g. 5123456789"></div>
        <div class="field"><label for="gads_id">Google Ads ID <span class="hint">optional</span></label><input id="gads_id" name="gads_id" value="<?= e($val('gads_id')) ?>" placeholder="AW-123456789"></div>
        <div class="field full"><label for="gads_label_quote">Ads conversion label for "Quote request" <span class="hint">optional</span></label><input id="gads_label_quote" name="gads_label_quote" value="<?= e($val('gads_label_quote')) ?>" placeholder="AbCdEfGhIjKlMnOp"></div>
        <div class="field full" id="report"><label for="looker_url">Looker Studio report link <span class="hint">optional — shows charts on this page</span></label><input id="looker_url" name="looker_url" value="<?= e($val('looker_url')) ?>" placeholder="https://lookerstudio.google.com/reporting/…"></div>
      </div>
      <div class="form-foot"><button class="btn btn-primary">Save</button></div>
      <p class="hint" style="margin-top:.6rem">Use <strong>either</strong> the Analytics ID here <strong>or</strong> add Analytics inside Tag Manager — not both, or visits are counted twice.</p>
    </form>
  </div>
</div>

<div class="card" id="feed">
  <div class="card__head"><div><h2><i class="fa-solid fa-cart-shopping" style="color:#34a853"></i> Google Shopping feed</h2><p>Merchant Center reads this address every day. Price and photo changes flow through automatically.</p></div></div>
  <div class="card__body">
    <div class="copy-box"><code><?= e(feedUrl()) ?></code><button type="button" class="btn-xs" data-copy="<?= e(feedUrl()) ?>" aria-label="Copy feed address"><i class="fa-regular fa-copy"></i></button><a class="btn-xs" href="<?= e(feedUrl()) ?>" target="_blank">Open</a></div>
    <ol class="steps-list">
      <li>🟦 Merchant Center → <strong>Products</strong> → <strong>Add products</strong> → <strong>Add products from a file</strong> → <strong>Add a file from a link</strong>.</li>
      <li>Paste the address above → fetch <strong>Daily</strong> → <strong>Continue</strong>.</li>
      <li>Merchant Center → <strong>Settings</strong> → <strong>Shipping and returns</strong>: add delivery to South Africa (e.g. "price on quote" or a flat rate).</li>
    </ol>
  </div>
  <table class="tbl"><thead><tr><th>Product</th><th>Condition</th><th class="num">Price</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach (array_merge($skipped, $inFeed) as $p): $why = feedProblem($p); ?>
      <tr>
        <td class="cell-main"><div class="who"><img class="thumb" src="<?= e(imgUrl($p['images'][0] ?? null, true)) ?>" alt="" width="44" height="44" loading="lazy"><div><strong><?= e($p['name']) ?></strong><small>DP-<?= (int) $p['id'] ?> · <?= e($p['category_name'] ?: '—') ?></small></div></div></td>
        <td data-label="Condition"><?= e(ucfirst($p['gmc_condition'] ?: 'new')) ?></td>
        <td class="num" data-label="Price"><?= $p['price'] !== null ? rand_($p['price']) : '—' ?></td>
        <td data-label="Status"><?= $why ? '<span class="tag tag-off">Skipped</span> <small class="muted">' . e($why) . '</small>' : '<span class="tag tag-on">Sent to Google</span>' ?></td>
        <td><div class="row-actions"><a class="btn-xs" href="product.php?id=<?= (int) $p['id'] ?>#seo">Edit</a></div></td>
      </tr>
    <?php endforeach; ?>
  </tbody></table>
</div>

<div class="card">
  <div class="card__head"><div><h2><i class="fa-solid fa-chart-line" style="color:#4285f4"></i> Visitors &amp; Google searches</h2><p>A free Looker Studio report with Analytics + Search Console charts — like Site Kit's dashboard.</p></div></div>
  <div class="card__body">
    <?php if ($val('looker_url')): ?>
      <div class="report-frame"><iframe src="<?= e($val('looker_url')) ?>" title="Google report" loading="lazy" allowfullscreen sandbox="allow-storage-access-by-user-activation allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox"></iframe></div>
    <?php else: ?>
      <div class="empty" style="text-align:left;padding:.4rem 0">
        <ol class="steps-list">
          <li>🟦 Open <a href="https://lookerstudio.google.com/" target="_blank" rel="noopener">Looker Studio</a> → <strong>Create</strong> → <strong>Report</strong> → add <strong>Google Analytics</strong> and <strong>Search Console</strong> as data.</li>
          <li><strong>Share</strong> → <strong>Manage access</strong> → link sharing <strong>Anyone with the link can view</strong> → copy the link.</li>
          <li>Paste it in <a href="#report">Looker Studio report link</a> above → <strong>Save</strong>. The charts appear here.</li>
        </ol>
        <p class="hint">Search Console's own <strong>Sitemaps</strong> page wants: <code><?= e(APP_URL) ?>/sitemap.php</code> <button type="button" class="btn-xs" data-copy="<?= e(APP_URL) ?>/sitemap.php"><i class="fa-regular fa-copy"></i></button></p>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card__head"><h2>What the website reports to Google</h2><p>Set up automatically — nothing to configure</p></div>
  <table class="tbl"><thead><tr><th>Event</th><th>When</th><th>Use it for</th></tr></thead><tbody>
    <tr><td class="cell-main"><strong>quote_request</strong> / generate_lead</td><td data-label="When">A customer sends a quote request (with the estimated value)</td><td data-label="Use it for">Google Ads conversion · GA4 key event</td></tr>
    <tr><td class="cell-main"><strong>add_to_cart</strong></td><td data-label="When">"Add to quote" is pressed</td><td data-label="Use it for">Remarketing audiences</td></tr>
    <tr><td class="cell-main"><strong>whatsapp_click</strong></td><td data-label="When">Any WhatsApp button</td><td data-label="Use it for">Ads conversion (secondary)</td></tr>
    <tr><td class="cell-main"><strong>phone_click</strong> / email_click</td><td data-label="When">Tapping the phone number or email</td><td data-label="Use it for">Ads conversion (secondary)</td></tr>
  </tbody></table>
</div>
<?php adminClose();
