<?php
use Kunye\Auth;
use Kunye\Kvkk;
$qs = static fn (array $over): string => '/activities?' . http_build_query(array_filter(array_merge($f, $over), static fn ($v) => $v !== '' && $v !== null));
$tabs = ['current' => 'Güncel', 'active' => 'Yürürlükte', 'draft' => 'Taslak', 'retired' => 'Sona eren', 'all' => 'Tümü'];
?>
<div class="page-head">
  <div>
    <h1>Kişisel veri işleme envanteri</h1>
    <p class="muted">Kurumda kişisel veri kullanılan her iş bir faaliyettir: bordro, işe alım, kamera kaydı, müşteri kaydı gibi. Her faaliyette amaç, hangi verilerin hangi dayanakla kullanıldığı, kimlerle paylaşıldığı ve ne kadar saklandığı tutulur. VERBİS'e girilecek bilgiler buradan çıkar.</p>
  </div>
  <div class="actions">
    <a class="btn" href="/activities.csv">VERBİS CSV</a>
    <a class="btn" href="/activities/print">Yazdır</a>
    <?php if (Auth::can('edit')): ?><a class="btn btn-primary" href="/activities/new">Yeni faaliyet</a><?php endif; ?>
  </div>
</div>

<nav class="tabs">
  <?php foreach ($tabs as $k => $l): ?>
    <a href="<?= e($qs(['status' => $k])) ?>"<?= $f['status'] === $k ? ' class="on"' : '' ?>><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>

<form class="filters" method="get" action="/activities">
  <input type="hidden" name="status" value="<?= e($f['status']) ?>">
  <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Kod, ad, amaç">
  <select name="dept"><?= options(id_map($depts), $f['dept'], 'Tüm birimler') ?></select>
  <select name="category"><?= options(id_map($categories), $f['category'], 'Tüm veri kategorileri') ?></select>
  <select name="subject"><?= options(id_map($subjects), $f['subject'], 'Tüm kişi grupları') ?></select>
  <label class="check"><input type="checkbox" name="special" value="1"<?= $f['special'] === '1' ? ' checked' : '' ?>> Özel nitelikli</label>
  <label class="check"><input type="checkbox" name="abroad" value="1"<?= $f['abroad'] === '1' ? ' checked' : '' ?>> Yurt dışı aktarım</label>
  <button class="btn">Süz</button>
</form>

<p class="count muted"><?= count($rows) ?> faaliyet</p>
<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Bu süzgece uyan faaliyet yok.<?= Auth::can('edit') ? ' <a href="/activities/new">Yeni faaliyet ekleyin.</a>' : '' ?></p></section>
<?php else: ?>
<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Kod</th><th>Faaliyet</th><th>Birim</th><th>Veri kategorileri</th><th>İlgili kişiler</th><th>Saklama</th><th>Durum</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td class="code"><a href="/activities/<?= e($a['code']) ?>"><?= e($a['code']) ?></a></td>
        <td><?= e($a['name']) ?>
          <div class="muted small"><?= e(mb_strimwidth(preg_replace('/\s+/u', ' ', $a['purpose']), 0, 90, '…')) ?></div>
          <div class="chips">
            <?php if ((int) $a['special_n']): ?><span class="chip special">Özel nitelikli</span><?php endif; ?>
            <?php if ((int) $a['abroad_n']): ?><span class="chip">Yurt dışı</span><?php endif; ?>
            <?php if ((int) $a['consent_n']): ?><span class="chip">Açık rıza</span><?php endif; ?>
          </div></td>
        <td class="small"><?= e($a['dept_name']) ?></td>
        <td class="small"><?= e($a['categories'] ?? '—') ?></td>
        <td class="small"><?= e($a['subjects'] ?? '—') ?></td>
        <td class="small nowrap"><?= $a['retention_months'] ? e(fmt_months((int) $a['retention_months'])) : '<span class="penalty">yok</span>' ?></td>
        <td><?= status_badge('activity', $a['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
