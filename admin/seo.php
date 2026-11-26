<?php
declare(strict_types=1);

/** Admin → SEO: Google titles + descriptions for every page (what Yoast does in WordPress). */
require_once __DIR__ . '/_shell.php';

$tab = in_array($_GET['tab'] ?? '', ['pages', 'products', 'categories', 'blog'], true) ? $_GET['tab'] : 'pages';
$db = getDB();

$pageDefaults = [
    'home'    => ['Wooden, Plastic & Aluminium Pallets for Sale in Durban | ' . APP_NAME, 'Pallet manufacturer and supplier in Durban, KZN. Wooden, plastic, aluminium, galvanised and custom pallets at wholesale prices. Request a quote online.'],
    'shop'    => ['All Pallets for Sale | ' . APP_NAME, 'Shop wooden, plastic, aluminium, galvanised and custom pallets at wholesale prices. Delivery across South Africa.'],
    'about'   => ['About Us – Pallet Stockists & Recyclers in Durban | ' . APP_NAME, 'We buy, sort, repair and resell pallets, and rebuild timber into standard and custom sizes. Affordable, high-quality pallets with a smaller carbon footprint.'],
    'contact' => ['Contact Us – Pallet Supplier Durban, KZN | ' . APP_NAME, 'Call ' . biz('biz_phone') . ', WhatsApp or email ' . biz('biz_email') . '. Visit us at ' . biz('biz_address') . '.'],
    'blog'    => ['Pallet Guide – Tips on Pallet Sizes, Repairs & Recycling | ' . APP_NAME, 'Practical guides on choosing pallets, repair economics, recycling and eco-friendly timber packaging from South African pallet specialists.'],
    'quote'   => ['Request a Pallet Quote | ' . APP_NAME, 'Request a quote for pallets from ' . APP_NAME . '.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tab === 'pages') {
    foreach (array_keys(SEO_PAGES) as $k) {
        set_setting('seo_title_' . $k, postText('t_' . $k, 70));
        set_setting('seo_desc_' . $k, postText('d_' . $k, 170));
    }
    audit('seo_pages_save');
    flash('success', 'Search titles and descriptions saved.');
    redirect('admin/seo.php');
}

$tabs = ['pages' => 'Main pages', 'products' => 'Products', 'categories' => 'Categories', 'blog' => 'Blog'];
adminOpen('seo', 'SEO', 'How each page appears on Google. Green = good, orange = could be better, red = needs work.',
    '<a class="btn btn-ghost" href="' . APP_URL . '/sitemap.php" target="_blank"><i class="fa-solid fa-sitemap"></i>Sitemap</a>');
?>
<div class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="?tab=<?= $k ?>" class="<?= $tab === $k ? 'is-on' : '' ?>"><?= e($l) ?></a><?php endforeach; ?></div>

<?php if ($tab === 'pages'): ?>
  <form method="post"><?= csrfField() ?>
    <div class="seo-pages">
      <?php foreach (SEO_PAGES as $k => [$label, $path]): [$dt, $dd] = $pageDefaults[$k]; $t = get_setting('seo_title_' . $k); $d = get_setting('seo_desc_' . $k); $grade = seoGrade(seoChecks($t ?: $dt, $d ?: $dd, '')); ?>
        <div class="card seo-card">
          <div class="card__head"><h2><?= seoDot($grade) ?> <?= e($label) ?></h2><a href="<?= APP_URL . $path ?>" target="_blank"><?= e($path) ?></a></div>
          <div class="card__body">
            <div class="serp"><div class="serp__url"><?= e(preg_replace('#^https?://#', '', APP_URL)) ?> › <?= e(trim($path, '/')) ?></div>
              <div class="serp__title" data-serp-title data-default="<?= e($dt) ?>"><?= e($t ?: $dt) ?></div>
              <div class="serp__desc" data-serp-desc data-default="<?= e($dd) ?>"><?= e($d ?: $dd) ?></div></div>
            <div class="field"><label for="t_<?= $k ?>">Search title <span class="hint" data-count="t_<?= $k ?>"><?= mb_strlen($t) ?>/60</span></label><input id="t_<?= $k ?>" name="t_<?= $k ?>" maxlength="70" value="<?= e($t) ?>" placeholder="<?= e($dt) ?>" data-serp="title"></div>
            <div class="field"><label for="d_<?= $k ?>">Meta description <span class="hint" data-count="d_<?= $k ?>"><?= mb_strlen($d) ?>/160</span></label><textarea id="d_<?= $k ?>" name="d_<?= $k ?>" maxlength="170" style="min-height:64px" placeholder="<?= e($dd) ?>" data-serp="desc"><?= e($d) ?></textarea></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="form-foot"><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i>Save all</button><span class="hint">Empty boxes use the automatic text shown in grey.</span></div>
  </form>

<?php elseif ($tab === 'products' || $tab === 'blog'): ?>
  <?php
    $rows = $tab === 'products'
        ? $db->query('SELECT id, name AS title, slug, short_description, description AS body, seo_title, seo_description, focus_keyword, noindex, is_active FROM products ORDER BY sort_order, id')->fetchAll()
        : $db->query('SELECT id, title, slug, excerpt AS short_description, body, seo_title, seo_description, focus_keyword, noindex, is_published AS is_active FROM posts ORDER BY published_at DESC')->fetchAll();
    $counts = ['good' => 0, 'ok' => 0, 'bad' => 0];
    foreach ($rows as &$r) {
        $t = $r['seo_title'] ?: $r['title'] . ' | ' . APP_NAME;
        $d = $r['seo_description'] ?: excerpt($r['short_description'] ?: $r['body'], 155);
        $r['grade'] = seoGrade(seoChecks($t, $d, (string) $r['focus_keyword'], (string) $r['body'], $r['slug']));
        $r['t'] = $t;
        $counts[$r['grade']]++;
    }
    unset($r);
  ?>
  <div class="kpis" style="grid-template-columns:repeat(3,1fr)">
    <div class="kpi kpi--mint"><div class="kpi__ico"><i class="fa-solid fa-circle-check"></i></div><div><div class="kpi__label">Good</div><div class="kpi__value"><?= $counts['good'] ?></div></div></div>
    <div class="kpi kpi--amber"><div class="kpi__ico"><i class="fa-solid fa-circle-half-stroke"></i></div><div><div class="kpi__label">Could be better</div><div class="kpi__value"><?= $counts['ok'] ?></div></div></div>
    <div class="kpi"><div class="kpi__ico" style="background:var(--coral-50);color:var(--coral)"><i class="fa-solid fa-circle-exclamation"></i></div><div><div class="kpi__label">Needs work</div><div class="kpi__value"><?= $counts['bad'] ?></div></div></div>
  </div>
  <div class="card">
    <table class="tbl"><thead><tr><th></th><th><?= $tab === 'products' ? 'Product' : 'Article' ?></th><th>Search title</th><th>Focus keyword</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $r): ?>
        <tr style="<?= $r['is_active'] ? '' : 'opacity:.55' ?>">
          <td style="width:34px"><?= seoDot($r['grade']) ?></td>
          <td class="cell-main"><strong><?= e($r['title']) ?></strong><?= $r['noindex'] ? ' <span class="tag tag-off">Hidden from Google</span>' : '' ?></td>
          <td data-label="Search title"><span class="muted"><?= e(mb_strimwidth($r['t'], 0, 70, '…')) ?></span> <small class="muted">(<?= mb_strlen($r['t']) ?>)</small></td>
          <td data-label="Keyword"><?= $r['focus_keyword'] ? e($r['focus_keyword']) : '<span class="muted">—</span>' ?></td>
          <td><div class="row-actions"><a class="btn-xs" href="<?= $tab === 'products' ? 'product.php?id=' . (int) $r['id'] . '#seo' : 'posts.php?id=' . (int) $r['id'] ?>"><i class="fa-solid fa-pen"></i>Edit SEO</a></div></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>

<?php else: ?>
  <div class="card">
    <table class="tbl"><thead><tr><th></th><th>Category</th><th>Search title</th><th>Description</th><th></th></tr></thead><tbody>
      <?php foreach (allCategories() as $c): $t = $c['seo_title'] ?: $c['name'] . ' for Sale | ' . APP_NAME; $d = $c['seo_description'] ?: (string) $c['description']; $g = seoGrade(seoChecks($t, $d, '')); ?>
        <tr><td style="width:34px"><?= seoDot($g) ?></td><td class="cell-main"><strong><?= e($c['name']) ?></strong></td>
          <td data-label="Search title"><span class="muted"><?= e($t) ?></span></td>
          <td data-label="Description"><span class="muted"><?= e(mb_strimwidth($d, 0, 90, '…')) ?></span></td>
          <td><div class="row-actions"><a class="btn-xs" href="categories.php?id=<?= (int) $c['id'] ?>"><i class="fa-solid fa-pen"></i>Edit</a></div></td></tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
<?php endif; ?>
<?php adminClose();
