<?php
use Kunye\Auth;
use Kunye\Breaches;
use Kunye\Compliance;
use Kunye\Kvkk;
use Kunye\Requests;
$rs = $c['requests'];
$sch = $c['disposal'];
$maxDept = max(1, ...array_map(static fn ($d) => (int) $d['n'], $byDept ?: [['n' => 1]]));
$maxBasis = max(1, ...array_map(static fn ($d) => (int) $d['n'], $byBasis ?: [['n' => 1]]));
?>
<div class="page-head">
  <div>
    <h1>Panel</h1>
    <p class="muted"><?= e(setting('org_name')) ?><?= setting('verbis_no') !== '' ? ' · VERBİS ' . e(setting('verbis_no')) : '' ?></p>
  </div>
  <?php if (Auth::can('edit')): ?>
  <div class="actions">
    <a class="btn" href="/breaches/new">İhlal kaydet</a>
    <a class="btn" href="/requests/new">Başvuru kaydet</a>
    <a class="btn btn-primary" href="/activities/new">Yeni faaliyet</a>
  </div>
  <?php endif; ?>
</div>

<?php if (Auth::can('admin') && setting('setup_done', '1') !== '1'): ?>
<section class="card setup-banner">
  <div><h2>Kuruluma başlayın</h2>
    <p class="muted">Kurum bilgilerini, birimleri ve süreleri dört kısa adımda girin. Aydınlatma metinleri bu bilgilerle hazırlanır.</p></div>
  <a class="btn btn-primary" href="/setup">Başla →</a>
</section>
<?php endif; ?>

<?php if ($c['breaches']['pending_n']): foreach (Breaches::list('open') as $b): $left = Breaches::hoursLeft($b); if ($left === null) { continue; } ?>
<a class="card countdown <?= $left < 0 ? 'cd-late' : ($left <= 6 ? 'cd-crit' : 'cd-warn') ?>" href="/breaches/<?= e($b['code']) ?>">
  <span class="cd-num"><?= e(Breaches::fmtHours($left)) ?><?= $left < 0 ? ' gecikti' : '' ?></span>
  <div><b><?= e($b['code']) ?> <?= e($b['title']) ?></b>
    <div class="small"><?= $left < 0 ? "72 saatlik süre doldu; Kurul'a hâlâ bildirilmedi." : "Kurul'a bildirim için kalan süre. Son an " . e(fmt_date(Breaches::deadline($b), true)) . '.' ?></div></div>
</a>
<?php endforeach; endif; ?>

<section class="kpis five">
  <a class="kpi" href="/activities?status=active"><span class="kpi-label">Yürürlükteki faaliyet</span><span class="kpi-value"><?= (int) $c['counts']['active'] ?></span>
    <span class="kpi-note"><?= (int) $c['counts']['drafts'] ?> taslak</span></a>
  <a class="kpi" href="/activities?status=active&amp;special=1"><span class="kpi-label">Özel nitelikli veri işleyen</span><span class="kpi-value"><?= (int) $c['counts']['special'] ?></span></a>
  <a class="kpi" href="/recipients"><span class="kpi-label">Yurt dışındaki alıcı</span><span class="kpi-value"><?= (int) $c['counts']['abroad'] ?></span>
    <span class="kpi-note"><?= (int) $c['counts']['recipients'] ?> alıcıdan</span></a>
  <a class="kpi <?= $rs['overdue_n'] ? 'kpi-crit' : ($rs['soon_n'] ? 'kpi-warn' : '') ?>" href="/requests"><span class="kpi-label">Açık başvuru</span><span class="kpi-value"><?= (int) $rs['open_n'] ?></span>
    <span class="kpi-note"><?= $rs['overdue_n'] ? (int) $rs['overdue_n'] . ' süresi geçmiş' : ((int) $rs['soon_n'] . ' yakında doluyor') ?></span></a>
  <a class="kpi <?= $sch['overdue'] ? 'kpi-crit' : (($sch['days'] ?? 99) <= 30 ? 'kpi-warn' : '') ?>" href="/disposal"><span class="kpi-label">Sonraki periyodik imha</span>
    <span class="kpi-value"><?= $sch['due'] ? e(fmt_date($sch['due'])) : '—' ?></span>
    <span class="kpi-note"><?= $sch['last'] ? ($sch['overdue'] ? 'gecikti' : (int) $sch['days'] . ' gün kaldı') : 'hiç yapılmadı' ?></span></a>
</section>

<div class="grid-2 wide-left">
  <section class="card">
    <div class="section-head"><h2>KVKK uyum durumu</h2></div>
    <div class="score">
      <?= gauge_svg((int) $c['score']) ?>
      <div class="score-parts">
        <?php $sc = (int) $c['score']; ?>
        <p><span class="grade <?= $sc >= 85 ? 't-ok' : ($sc >= 60 ? 't-part' : 't-crit') ?>"><?= e($c['grade']) ?></span></p>
        <?php foreach (Compliance::WEIGHTS as $k => $w): ?>
          <div class="score-part">
            <span><?= e($w['label']) ?> <small class="muted">×<?= (int) $w['w'] ?></small></span>
            <?= pct_bar((int) $c['parts'][$k]) ?>
            <span class="num"><?= (int) $c['parts'][$k] ?>%</span>
          </div>
        <?php endforeach; ?>
        <?php foreach ($c['penalties'] as $pen): ?>
          <p class="penalty">−<?= (int) $pen['points'] ?> puan: <?= e($pen['label']) ?></p>
        <?php endforeach; ?>
      </div>
    </div>
    <p class="muted small">Skor bir iç ölçüdür; Kurum'un bir değerlendirmesi değildir. Envanter tamlığı, metinlerin güncelliği, aktarım güvenceleri, başvuru süreleri, periyodik imha ve güvenlik tedbirlerinden hesaplanır; 72 saatte bildirilmeyen ihlal puan düşürür.</p>
  </section>

  <section class="card">
    <div class="section-head"><h2>Açık başvurular</h2><a class="small" href="/requests">Tümü →</a></div>
    <?php if (!$open): ?>
      <p class="muted">Açık başvuru yok. Son 12 ayda süresinde yanıtlanan: <?= $rs['ontime_pct'] === null ? '—' : '%' . (int) $rs['ontime_pct'] ?></p>
    <?php else: ?>
      <ul class="plain">
        <?php foreach (array_slice($open, 0, 6) as $r): $d = Requests::daysLeft($r); ?>
          <li class="link-row"><a href="/requests/<?= e($r['code']) ?>"><span class="code"><?= e($r['code']) ?></span> <?= e($r['applicant_name']) ?></a>
            <b class="<?= $d < 0 ? 'penalty' : '' ?>"><?= $d < 0 ? (-$d) . ' gün gecikti' : "$d gün" ?></b></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <div class="section-head"><h2>Eksikler <small class="muted"><?= count($c['issues']) ?></small></h2></div>
  <?php if (!$c['issues']): ?>
    <p class="ok-note">Kayıtlı eksik yok.</p>
  <?php else: ?>
    <ul class="issue-list">
      <?php foreach (array_slice($c['issues'], 0, 25) as $i): ?>
        <li><?= status_badge('sev', $i['sev']) ?> <a href="<?= e($i['href']) ?>"><?= e($i['msg']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php if (count($c['issues']) > 25): ?><p class="muted small">+<?= count($c['issues']) - 25 ?> eksik daha. Faaliyet ve alıcı sayfalarında tam listesi var.</p><?php endif; ?>
  <?php endif; ?>
</section>

<div class="grid-2">
  <section class="card">
    <h2>Birimlere göre faaliyetler</h2>
    <?php if (!$byDept): ?><p class="muted">Henüz faaliyet yok.</p><?php else: ?>
    <div class="mini-bars">
      <?php foreach ($byDept as $d): ?>
        <div><span><?= e($d['name']) ?></span><?= pct_bar((int) round(100 * $d['n'] / $maxDept)) ?><span class="num"><?= (int) $d['n'] ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2>Veriler hangi dayanakla kullanılıyor? <small class="muted">yürürlükteki faaliyetlerde, veri türü başına</small></h2>
    <?php if (!$byBasis): ?><p class="muted">Henüz yürürlükte faaliyet yok.</p><?php else: ?>
    <div class="mini-bars">
      <?php foreach ($byBasis as $b): ?>
        <div><span title="<?= e(Kvkk::baseLabel($b['legal_basis'])) ?>"><?= e(preg_replace('/ \(.*\)$/u', '', Kvkk::baseLabel($b['legal_basis']))) ?></span><?= pct_bar((int) round(100 * $b['n'] / $maxBasis)) ?><span class="num"><?= (int) $b['n'] ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>
</div>
