<?php
use Kunye\Auth;
use Kunye\Kvkk;
?>
<div class="page-head">
  <div>
    <h1>Kayıt ortamları</h1>
    <p class="muted">Kişisel verilerin tutulduğu yerler: yazılımlar, veritabanları, dosya sunucuları ve kâğıt arşivler. Saklama ve imha politikasında ve imha tutanaklarında kullanılır.</p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn btn-primary" href="/systems/new">Yeni ortam</a></div><?php endif; ?>
</div>
<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Henüz kayıt ortamı yok.</p></section>
<?php else: ?>
<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Kod</th><th>Ortam</th><th>Tür</th><th>Konum</th><th>Sorumlu</th><th>Beyan varlığı</th><th class="num">Faaliyet</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr<?= (int) $s['is_active'] ? '' : ' class="muted"' ?>>
        <td class="code"><a href="/systems/<?= e($s['code']) ?>"><?= e($s['code']) ?></a></td>
        <td><?= e($s['name']) ?><?= (int) $s['is_active'] ? '' : ' <span class="badge t-muted">Kullanım dışı</span>' ?></td>
        <td class="small"><?= e(Kvkk::MEDIA[$s['medium']]) ?></td>
        <td class="small"><?= e($s['location'] ?? '—') ?></td>
        <td class="small"><?= e($s['owner_name'] ?? '—') ?></td>
        <td class="small code"><?= e($s['asset_code'] ?? '—') ?></td>
        <td class="num"><?= (int) $s['activity_n'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
