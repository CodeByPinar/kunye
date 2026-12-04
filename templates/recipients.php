<?php
use Kunye\Auth;
use Kunye\Kvkk;
use Kunye\Registers;
?>
<div class="page-head">
  <div>
    <h1>Alıcılar ve aktarımlar</h1>
    <p class="muted">Kişisel verileri gönderdiğiniz kurum ve firmalar. Yurt dışındaki alıcı için kanunun 9. maddesindeki bir dayanak (çoğunlukla standart sözleşme), sizin adınıza veri işleyen firma için yazılı sözleşme gerekir.</p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn btn-primary" href="/recipients/new">Yeni alıcı</a></div><?php endif; ?>
</div>
<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Henüz alıcı yok.</p></section>
<?php else: ?>
<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Kod</th><th>Alıcı</th><th>Rol</th><th>Ülke</th><th>Dayanak</th><th>Eksik</th><th class="num">Faaliyet</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $iss = Registers::recipientIssues($r); ?>
      <tr<?= (int) $r['is_active'] ? '' : ' class="muted"' ?>>
        <td class="code"><a href="/recipients/<?= e($r['code']) ?>"><?= e($r['code']) ?></a></td>
        <td><?= e($r['name']) ?><div class="muted small"><?= e($r['recipient_group']) ?></div></td>
        <td class="small"><?= e(Kvkk::RECIPIENT_ROLES[$r['role']]) ?></td>
        <td class="small"><?= e(Kvkk::country($r['country'])) ?></td>
        <td class="small"><?= $r['transfer_mechanism'] ? e(Kvkk::MECHANISMS[$r['transfer_mechanism']]) : '<span class="muted">yurt içi</span>' ?></td>
        <td class="small"><?php if (!$iss): ?><span class="ok-text">yok</span><?php else: foreach ($iss as [$sev, $msg]): ?><div><?= status_badge('sev', $sev) ?> <?= e(mb_strimwidth($msg, 0, 70, '…')) ?></div><?php endforeach; endif; ?></td>
        <td class="num"><?= (int) $r['activity_n'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
