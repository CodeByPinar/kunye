<?php
use Kunye\Auth;
use Kunye\Kvkk;
use Kunye\Measures;
$c = $sum['counts'];
$groups = [];
foreach ($sum['rows'] as $m) {
    $groups[(int) $m['special'] ? 'special' : $m['kind']][] = $m;
}
$titles = ['technical' => 'Teknik tedbirler', 'administrative' => 'İdari tedbirler', 'special' => 'Özel nitelikli veriler için ek tedbirler'];
?>
<div class="page-head">
  <div>
    <h1>Güvenlik tedbirleri</h1>
    <p class="muted">Verileri korumak için alınan teknik ve idari tedbirler (KVKK m.12). Her tedbir için uygulanıp uygulanmadığını ve bunu gösteren kanıtı yazın. Değerlendirmeler silinmez; geçmişi tedbirin sayfasında görünür.</p>
  </div>
  <div class="actions"><a class="btn btn-ghost" href="/reference/measures">Tedbir listesi</a></div>
</div>

<section class="kpis">
  <div class="kpi"><span class="kpi-label">Karşılanma</span><span class="kpi-value">%<?= (int) $sum['pct'] ?></span><span class="kpi-note">kısmen = yarım puan</span></div>
  <div class="kpi"><span class="kpi-label">Uygulanıyor</span><span class="kpi-value"><?= (int) $c['implemented'] ?></span><span class="kpi-note"><?= (int) $c['partial'] ?> kısmen</span></div>
  <div class="kpi <?= $c['missing'] ? 'kpi-crit' : '' ?>"><span class="kpi-label">Uygulanmıyor</span><span class="kpi-value"><?= (int) $c['missing'] ?></span></div>
  <div class="kpi"><span class="kpi-label">Değerlendirilmedi</span><span class="kpi-value"><?= (int) $c['unknown'] ?></span><span class="kpi-note"><?= (int) $c['stale'] ?> tanesinin süresi geçti</span></div>
</section>

<?php if (!$sum['special']): ?>
  <p class="muted small">Envanterde özel nitelikli veri işleyen etkin faaliyet olmadığı için özel nitelikli verilere ait ek tedbirler listelenmiyor.</p>
<?php endif; ?>

<?php foreach (['technical', 'administrative', 'special'] as $g): if (empty($groups[$g])) { continue; } ?>
<section class="card">
  <h2><?= e($titles[$g]) ?></h2>
  <div class="table-wrap">
    <table class="list">
      <thead><tr><th>Tedbir</th><th>Durum</th><th>Kanıt</th><th>Son değerlendirme</th><th>Sorumlu</th><th>Faaliyet</th></tr></thead>
      <tbody>
      <?php foreach ($groups[$g] as $m): $stale = Measures::stale($m); ?>
        <tr id="t<?= (int) $m['id'] ?>" class="<?= $m['state'] === 'missing' && (int) $m['used'] > 0 ? 'row-crit' : '' ?>">
          <td><a href="/measures/<?= (int) $m['id'] ?>"><?= e($m['name']) ?></a><?php if ($g === 'special'): ?><div class="muted small"><?= e(Kvkk::MEASURE_KINDS[$m['kind']]) ?></div><?php endif; ?></td>
          <td class="nowrap"><?= status_badge('measure', $m['state']) ?></td>
          <td class="small"><?= $m['evidence'] ? e(mb_strimwidth($m['evidence'], 0, 90, '…')) : '<span class="muted">—</span>' ?></td>
          <td class="small nowrap"><?= $m['checked_on'] ? e(fmt_date($m['checked_on'])) : '<span class="muted">—</span>' ?><?= $stale ? '<div class="penalty">yeniden bakılmalı</div>' : '' ?></td>
          <td class="small"><?= e($m['owner_name'] ?? '—') ?></td>
          <td class="small"><?= (int) $m['used'] ?: '<span class="muted">—</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endforeach; ?>

<?php if (Auth::can('edit')): ?>
  <p class="muted small">Bir tedbiri değerlendirmek için adına tıklayın. "Faaliyet" sütunu, envanterde bu tedbire dayanan etkin faaliyet sayısıdır; uygulanmayan bir tedbire dayanan faaliyet uyum puanında tutarsızlık olarak görünür.</p>
<?php endif; ?>
