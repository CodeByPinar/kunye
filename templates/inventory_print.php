<?php
use Kunye\Kvkk;
$byDept = [];
foreach ($acts as $a) {
    $byDept[$a['dept_name']][] = $a;
}
?>
<article class="doc land">
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e(setting('org_name')) ?></p>
      <h1>Kişisel Veri İşleme Envanteri</h1>
      <p class="doc-sub">6698 sayılı KVKK · Silme, Yok Etme veya Anonim Hale Getirme Yönetmeliği m.5 · yürürlükteki faaliyetler</p>
    </div>
    <table class="doc-meta">
      <tr><th>Tarih</th><td><?= e(date('d.m.Y H:i')) ?></td></tr>
      <tr><th>Faaliyet</th><td><?= count($acts) ?></td></tr>
      <?php if (setting('verbis_no') !== ''): ?><tr><th>VERBİS no</th><td><?= e(setting('verbis_no')) ?></td></tr><?php endif; ?>
    </table>
  </header>

  <?php if (!$acts): ?><p>Yürürlükte işleme faaliyeti yok.</p><?php endif; ?>
  <table class="grid">
    <thead><tr><th>Kod</th><th>Faaliyet ve amaç</th><th>Veri kategorisi → hukuki sebep</th><th>İlgili kişi</th><th>Alıcılar</th><th>Saklama</th><th>Tedbirler</th></tr></thead>
    <tbody>
    <?php foreach ($byDept as $dept => $list): ?>
      <tr class="group-row"><th colspan="7"><?= e($dept) ?></th></tr>
      <?php foreach ($list as $a): ?>
        <tr>
          <td class="code"><?= e($a['code']) ?></td>
          <td><b><?= e($a['name']) ?></b><br><?= e($a['purpose']) ?></td>
          <td><?php foreach ($a['data'] as $d): ?><div><?= (int) $d['special'] ? '<span class="sp">' . e($d['name']) . '</span>' : e($d['name']) ?> → <?= e(preg_replace('/^(.*) \((m\.[^)]*)\)$/u', '$2', Kvkk::baseLabel($d['legal_basis']))) ?></div><?php endforeach; ?></td>
          <td><?= e(implode(', ', array_column($a['subjects'], 'name'))) ?></td>
          <td><?php foreach ($a['recipients'] as $r): ?><div><?= e($r['recipient_group']) ?><?= $r['country'] !== 'TR' ? ' (' . e(Kvkk::country($r['country'])) . ', ' . e(preg_replace('/^.*\((m\.[^)]*)\)$/u', '$1', Kvkk::MECHANISMS[$r['transfer_mechanism']] ?? '')) . ')' : '' ?></div><?php endforeach; ?><?= $a['recipients'] ? '' : '—' ?></td>
          <td><?= e(fmt_months((int) $a['retention_months'])) ?><?= $a['retention_trigger'] ? '<br><span class="small">' . e($a['retention_trigger']) . '</span>' : '' ?><br><span class="small"><?= e(Kvkk::DISPOSAL_METHODS[$a['disposal_method']] ?? '') ?></span></td>
          <td class="small"><?= e(implode('; ', array_column($a['measures'], 'name'))) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="doc-foot small">Künye <?= e(KUNYE_VERSION) ?> tarafından üretildi. Kırmızı kategoriler özel nitelikli kişisel veridir (KVKK m.6).</p>
</article>
