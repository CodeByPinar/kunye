<?php
use Kunye\Auth;
use Kunye\Kvkk;
$sch = $schedule;
$tabs = ['' => 'Tümü', 'planned' => 'Planlanan', 'completed' => 'Tamamlanan', 'cancelled' => 'İptal'];
?>
<div class="page-head">
  <div>
    <h1>İmha kayıtları</h1>
    <p class="muted">Saklama süresi dolan verilerin silinmesi, yok edilmesi ya da anonim hâle getirilmesi. Periyodik imha en geç 6 ayda bir yapılır (Yönetmelik m.11). Tamamlanan kayıt değiştirilemez ve en az 3 yıl saklanır.</p>
  </div>
  <div class="actions">
    <a class="btn" href="/policy">Saklama ve imha politikası</a>
    <?php if (Auth::can('edit')): ?><a class="btn btn-primary" href="/disposal/new">Yeni imha işlemi</a><?php endif; ?>
  </div>
</div>

<section class="kpis">
  <div class="kpi"><span class="kpi-label">Periyodik imha aralığı</span><span class="kpi-value"><?= (int) $sch['interval'] ?> ay</span></div>
  <div class="kpi"><span class="kpi-label">Son periyodik imha</span><span class="kpi-value"><?= $sch['last'] ? e(fmt_date($sch['last']['performed_at'])) : '—' ?></span>
    <?php if ($sch['last']): ?><span class="kpi-note"><a href="/disposal/<?= e($sch['last']['code']) ?>"><?= e($sch['last']['code']) ?></a></span><?php endif; ?></div>
  <div class="kpi <?= $sch['overdue'] ? 'kpi-crit' : (($sch['days'] ?? 99) <= 30 ? 'kpi-warn' : '') ?>"><span class="kpi-label">Sonraki için son gün</span>
    <span class="kpi-value"><?= $sch['due'] ? e(fmt_date($sch['due'])) : 'hemen' ?></span>
    <span class="kpi-note"><?= $sch['last'] === null ? 'henüz yapılmadı' : ($sch['overdue'] ? (-(int) $sch['days']) . ' gün gecikti' : (int) $sch['days'] . ' gün kaldı') ?></span></div>
  <div class="kpi"><span class="kpi-label">Planlanan periyodik</span><span class="kpi-value"><?= $sch['planned'] ? e(fmt_date($sch['planned']['planned_date'])) : '—' ?></span>
    <?php if ($sch['planned']): ?><span class="kpi-note"><a href="/disposal/<?= e($sch['planned']['code']) ?>"><?= e($sch['planned']['code']) ?></a></span><?php endif; ?></div>
</section>

<nav class="tabs">
  <?php foreach ($tabs as $k => $l): ?><a href="/disposal<?= $k !== '' ? '?status=' . $k : '' ?>"<?= $status === $k ? ' class="on"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">İmha kaydı yok.</p></section>
<?php else: ?>
<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Kod</th><th>Tür</th><th>Dönem / başvuru</th><th>Planlanan</th><th>Yapıldı</th><th class="num">Kalem</th><th class="num">Kayıt</th><th>Durum</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $d): ?>
      <tr class="<?= $d['status'] === 'planned' && $d['planned_date'] < date('Y-m-d') ? 'row-crit' : '' ?>">
        <td class="code"><a href="/disposal/<?= e($d['code']) ?>"><?= e($d['code']) ?></a></td>
        <td class="small"><?= e(Kvkk::DISPOSAL_KINDS[$d['kind']]) ?></td>
        <td class="small"><?= $d['kind'] === 'periodic' ? e(fmt_date($d['period_start'])) . ' – ' . e(fmt_date($d['period_end'])) : ($d['request_code'] ? '<a href="/requests/' . e($d['request_code']) . '">' . e($d['request_code']) . '</a>' : '—') ?></td>
        <td class="small nowrap"><?= e(fmt_date($d['planned_date'])) ?></td>
        <td class="small nowrap"><?= e(fmt_date($d['performed_at'])) ?><?= $d['performer_name'] ? '<div class="muted">' . e($d['performer_name']) . '</div>' : '' ?></td>
        <td class="num"><?= (int) $d['item_n'] ?></td>
        <td class="num"><?= $d['record_n'] !== null ? (int) $d['record_n'] : '—' ?></td>
        <td><?= status_badge('disposal', $d['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
