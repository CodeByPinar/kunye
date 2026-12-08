<?php
use Kunye\Auth;
use Kunye\Kvkk;
use Kunye\Requests;
$tabs = ['open' => 'Açık', 'responded' => 'Yanıtlandı', 'closed' => 'Kapatıldı', 'all' => 'Tümü'];
?>
<div class="page-head">
  <div>
    <h1>İlgili kişi başvuruları</h1>
    <p class="muted">Kişilerin kendi verileri hakkındaki başvuruları: bilgi isteme, düzeltme, silme gibi. Yanıt en geç 30 gün içinde verilir (m.13). Reddederseniz ya da kısmen kabul ederseniz gerekçe yazmanız gerekir.</p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn btn-primary" href="/requests/new">Başvuru kaydet</a></div><?php endif; ?>
</div>

<section class="kpis">
  <a class="kpi" href="/requests"><span class="kpi-label">Açık</span><span class="kpi-value"><?= (int) $stats['open_n'] ?></span></a>
  <a class="kpi <?= $stats['soon_n'] ? 'kpi-warn' : '' ?>" href="/requests"><span class="kpi-label"><?= (int) setting('request_warn_days', '7') ?> gün içinde doluyor</span><span class="kpi-value"><?= (int) $stats['soon_n'] ?></span></a>
  <a class="kpi <?= $stats['overdue_n'] ? 'kpi-crit' : '' ?>" href="/requests"><span class="kpi-label">Süresi geçmiş</span><span class="kpi-value"><?= (int) $stats['overdue_n'] ?></span></a>
  <div class="kpi"><span class="kpi-label">Süresinde yanıt (12 ay)</span><span class="kpi-value"><?= $stats['ontime_pct'] === null ? '—' : '%' . (int) $stats['ontime_pct'] ?></span><span class="kpi-note"><?= (int) $stats['done_n'] ?> yanıt</span></div>
</section>

<nav class="tabs">
  <?php foreach ($tabs as $k => $l): ?><a href="/requests?status=<?= $k ?>"<?= $f['status'] === $k ? ' class="on"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
</nav>
<form class="filters" method="get" action="/requests">
  <input type="hidden" name="status" value="<?= e($f['status']) ?>">
  <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Kod ya da başvuru sahibi">
  <button class="btn">Ara</button>
</form>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Bu listede başvuru yok.</p></section>
<?php else: ?>
<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Kod</th><th>Başvuru sahibi</th><th>Haklar</th><th>Alındı</th><th>Son gün</th><th>Sorumlu</th><th>Durum</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $d = Requests::daysLeft($r); ?>
      <tr class="<?= $d !== null && $d < 0 ? 'row-crit' : '' ?>">
        <td class="code"><a href="/requests/<?= e($r['code']) ?>"><?= e($r['code']) ?></a></td>
        <td><?= e($r['applicant_name']) ?><div class="muted small"><?= e(implode(' · ', array_filter([$r['group_name'] ?? '', $r['channel'] === 'online' ? 'çevrim içi' : '']))) ?></div></td>
        <td class="small"><?= e(implode(', ', array_map(static fn ($k) => Kvkk::RIGHT_LETTERS[$k] ?? $k, set_list($r['rights'])))) ?></td>
        <td class="small nowrap"><?= e(fmt_date($r['received_at'])) ?></td>
        <td class="small nowrap"><?= e(fmt_date($r['due_date'])) ?>
          <?php if ($d !== null): ?><div class="<?= $d < 0 ? 'penalty' : 'muted' ?>"><?= $d < 0 ? (-$d) . ' gün gecikti' : "$d gün kaldı" ?></div><?php endif; ?></td>
        <td class="small"><?= e($r['handler_name'] ?? '—') ?></td>
        <td><?= status_badge('request', $r['status']) ?><?= $r['outcome'] ? ' ' . status_badge('outcome', $r['outcome']) : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="muted small">Haklar KVKK m.11/1 bentleriyle gösterilir: <?= e(implode(' · ', array_map(static fn ($k, $l) => Kvkk::RIGHT_LETTERS[$k] . ') ' . $l, array_keys(Kvkk::RIGHTS), Kvkk::RIGHTS))) ?>.</p>
<?php endif; ?>
