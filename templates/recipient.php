<?php
use Kunye\Auth;
use Kunye\Kvkk;
use Kunye\Registers;
$dl = Registers::sccDeadline($r);
?>
<p class="crumbs"><a href="/recipients">Alıcılar</a> / <?= e(Kvkk::RECIPIENT_ROLES[$r['role']]) ?></p>
<div class="page-head">
  <div>
    <h1><span class="code"><?= e($r['code']) ?></span> <?= e($r['name']) ?></h1>
    <p class="muted"><?= e($r['recipient_group']) ?> · <?= e(Kvkk::country($r['country'])) ?></p>
  </div>
  <div class="head-badges">
    <?= $r['country'] !== 'TR' ? '<span class="badge t-part">Yurt dışı</span>' : '' ?>
    <?= (int) $r['is_active'] ? '' : '<span class="badge t-muted">Pasif</span>' ?>
  </div>
</div>

<div class="grid-2 wide-left">
  <div class="stack-gap">
    <section class="card">
      <div class="section-head"><h2>Alıcı</h2><?php if (Auth::can('edit')): ?><a href="/recipients/<?= e($r['code']) ?>/edit">Düzenle</a><?php endif; ?></div>
      <dl class="kv">
        <dt>Rol</dt><dd><?= e(Kvkk::RECIPIENT_ROLES[$r['role']]) ?></dd>
        <dt>Alıcı grubu</dt><dd><?= e($r['recipient_group']) ?> <span class="muted small">(aydınlatma metninde ve VERBİS'te görünen ad)</span></dd>
        <dt>Ülke</dt><dd><?= e(Kvkk::country($r['country'])) ?> (<?= e($r['country']) ?>)</dd>
        <?php if ($r['transfer_mechanism']): ?>
          <dt>Aktarım dayanağı</dt><dd><?= e(Kvkk::MECHANISMS[$r['transfer_mechanism']]) ?></dd>
        <?php endif; ?>
        <?php if ($r['transfer_mechanism'] === 'scc'): ?>
          <dt>Standart sözleşme</dt><dd>imza <?= e(fmt_date($r['scc_signed_at'])) ?> · Kuruma bildirim <?= e(fmt_date($r['scc_notified_at'])) ?>
            <?= $dl ? '<div class="muted small">Bildirim son günü: ' . e(fmt_date($dl)) . ' (imzadan itibaren 5 iş günü; resmî tatiller ayrıca hesaba katılmalı)</div>' : '' ?></dd>
        <?php endif; ?>
        <dt>Veri işleme sözleşmesi</dt><dd><?= $r['dpa_signed_at'] ? e(fmt_date($r['dpa_signed_at'])) : ($r['role'] === 'processor' ? '<span class="penalty">yok</span>' : '—') ?></dd>
        <dt>İrtibat</dt><dd><?= e($r['contact'] ?? '—') ?></dd>
        <dt>Beyan tedarikçisi</dt><dd class="code"><?= e($r['supplier_code'] ?? '—') ?></dd>
        <?php if ($r['notes']): ?><dt>Notlar</dt><dd class="pre"><?= e($r['notes']) ?></dd><?php endif; ?>
      </dl>
    </section>
    <section class="card">
      <h2>Aktarılan faaliyetler</h2>
      <?php if (!$acts): ?><p class="muted small">Bu alıcıya aktarım yapan faaliyet yok.</p><?php else: ?>
      <table class="list compact">
        <thead><tr><th>Faaliyet</th><th>Aktarım amacı</th><th>Durum</th></tr></thead>
        <tbody>
        <?php foreach ($acts as $a): ?>
          <tr><td><a class="code" href="/activities/<?= e($a['code']) ?>"><?= e($a['code']) ?></a> <?= e($a['name']) ?></td><td class="small"><?= e($a['purpose']) ?></td><td><?= status_badge('activity', $a['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>
  </div>
  <section class="card <?= $issues ? 'card-warn' : 'card-ok' ?>">
    <h2>Eksikler</h2>
    <?php if (!$issues): ?><p class="ok-note">Eksik yok.</p><?php else: ?>
      <ul class="issue-list small"><?php foreach ($issues as [$sev, $msg]): ?><li><?= status_badge('sev', $sev) ?> <span><?= e($msg) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>
