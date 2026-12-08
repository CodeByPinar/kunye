<?php
use Kunye\Auth;
use Kunye\Breaches;
use Kunye\Kvkk;
$tabs = ['open' => 'Açık', 'closed' => 'Kapatıldı', 'all' => 'Tümü'];
?>
<div class="page-head">
  <div>
    <h1>Veri ihlalleri</h1>
    <p class="muted">Kişisel verilerin yetkisiz kişilerce ele geçirilmesi: siber saldırı, kaybolan dizüstü bilgisayar, yanlış kişiye giden e-posta. İhlal öğrenildikten sonra en geç 72 saat içinde Kurul'a, en kısa sürede de etkilenen kişilere bildirilir (KVKK m.12/5).</p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn btn-primary" href="/breaches/new">İhlal kaydet</a></div><?php endif; ?>
</div>

<section class="kpis">
  <a class="kpi <?= $stats['pending_n'] ? 'kpi-crit' : '' ?>" href="/breaches"><span class="kpi-label">Kurul'a bildirilmedi</span><span class="kpi-value"><?= (int) $stats['pending_n'] ?></span></a>
  <a class="kpi" href="/breaches"><span class="kpi-label">Açık kayıt</span><span class="kpi-value"><?= (int) $stats['open_n'] ?></span></a>
  <div class="kpi"><span class="kpi-label">Son 12 ayda</span><span class="kpi-value"><?= (int) $stats['year_n'] ?></span><span class="kpi-note">ihlal</span></div>
  <div class="kpi"><span class="kpi-label">72 saat içinde bildirim</span><span class="kpi-value"><?= $stats['ontime_pct'] === null ? '—' : '%' . (int) $stats['ontime_pct'] ?></span><span class="kpi-note"><?= (int) $stats['notified_n'] ?> bildirim (12 ay)</span></div>
</section>

<nav class="tabs">
  <?php foreach ($tabs as $k => $l): ?><a href="/breaches?show=<?= $k ?>"<?= $show === $k ? ' class="on"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted"><?= $show === 'open' ? 'Açık ihlal kaydı yok.' : 'Bu listede kayıt yok.' ?></p></section>
<?php else: ?>
<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Kod</th><th>İhlal</th><th>Öğrenildi</th><th>Kurul'a bildirim</th><th>Kişilere bildirim</th><th>Sorumlu</th><th>Durum</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $b): $left = Breaches::hoursLeft($b); $h = Breaches::hoursToNotify($b); ?>
      <tr class="<?= $left !== null && $left < 0 ? 'row-crit' : '' ?>">
        <td class="code"><a href="/breaches/<?= e($b['code']) ?>"><?= e($b['code']) ?></a></td>
        <td><?= e($b['title']) ?><div class="muted small"><?= e(Kvkk::BREACH_KINDS[$b['kind']]) ?><?= $b['people_count'] !== null ? ' · ' . number_format((int) $b['people_count'], 0, ',', '.') . ' kişi' : '' ?></div></td>
        <td class="small nowrap"><?= e(fmt_date($b['detected_at'], true)) ?></td>
        <td class="small nowrap">
          <?php if ($h !== null): ?><?= e(fmt_date($b['board_notified_at'], true)) ?><div class="<?= $h > Breaches::HOURS ? 'penalty' : 'muted' ?>"><?= $h ?> saatte</div>
          <?php elseif ($left >= 0): ?><b class="<?= $left <= 24 ? 'penalty' : '' ?>"><?= e(Breaches::fmtHours($left)) ?> kaldı</b>
          <?php else: ?><span class="penalty"><?= e(Breaches::fmtHours($left)) ?> gecikti</span><?php endif; ?>
        </td>
        <td class="small"><?= $b['subjects_notified_at'] ? e(fmt_date($b['subjects_notified_at'])) : ($b['subjects_skip_reason'] ? 'Yapılmadı (gerekçeli)' : '<span class="muted">—</span>') ?></td>
        <td class="small"><?= e($b['handler_name'] ?? '—') ?></td>
        <td><?= status_badge('breach', $b['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
