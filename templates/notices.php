<?php
use Kunye\Auth;
use Kunye\Kvkk;
?>
<div class="page-head">
  <div>
    <h1>Aydınlatma ve açık rıza metinleri</h1>
    <p class="muted">Kişilere verilerinin neden ve nasıl kullanıldığını anlatan metinler. İçerik seçtiğiniz faaliyetlerden üretilir. Onaya sunulan metni başka bir kişi onaylar; onaylanan sürüm değiştirilemez.</p>
  </div>
  <?php if (Auth::can('edit')): ?>
  <div class="actions">
    <a class="btn" href="/notices/new?kind=consent">Yeni açık rıza metni</a>
    <a class="btn btn-primary" href="/notices/new">Yeni aydınlatma metni</a>
  </div>
  <?php endif; ?>
</div>
<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Henüz metin yok. Verisini işlediğiniz her kişi grubu (çalışan, aday, müşteri, ziyaretçi…) için bir aydınlatma metni hazırlanır.</p></section>
<?php else: ?>
<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Kod</th><th>Metin</th><th>İlgili kişi grubu</th><th class="num">Faaliyet</th><th>Yayındaki sürüm</th><th>Açık sürüm</th><th>Güncellik</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $n): $stale = $n['approved_at'] && $n['changed_at'] > $n['approved_at']; ?>
      <tr<?= $n['retired_at'] ? ' class="muted"' : '' ?>>
        <td class="code"><a href="/notices/<?= e($n['code']) ?>"><?= e($n['code']) ?></a></td>
        <td><?= e($n['title']) ?><div class="muted small"><?= e(Kvkk::NOTICE_KINDS[$n['kind']]) ?><?= $n['channel'] ? ' · ' . e($n['channel']) : '' ?></div></td>
        <td class="small"><?= e($n['group_name']) ?></td>
        <td class="num"><?= (int) $n['activity_n'] ?></td>
        <td class="small"><?= $n['approved_no'] ? 'v' . (int) $n['approved_no'] . ' · ' . e(fmt_date($n['approved_at'])) : '<span class="muted">yok</span>' ?></td>
        <td><?= $n['open_no'] ? 'v' . (int) $n['open_no'] . ' ' . status_badge('version', $n['open_status']) : '<span class="muted small">—</span>' ?></td>
        <td><?= $n['retired_at'] ? '<span class="badge t-muted">Yayından kaldırıldı</span>' : ($n['approved_no'] ? ($stale ? '<span class="badge t-crit">Envanter değişti</span>' : '<span class="badge t-ok">Güncel</span>') : '<span class="badge t-part">Onaylanmadı</span>') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
