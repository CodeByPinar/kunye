<?php use Kunye\Kvkk; ?>
<article class="doc">
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e(setting('org_name')) ?></p>
      <h1>Kişisel Veri İmha Tutanağı</h1>
      <p class="doc-sub">Kişisel Verilerin Silinmesi, Yok Edilmesi veya Anonim Hale Getirilmesi Hakkında Yönetmelik m.7</p>
    </div>
    <table class="doc-meta">
      <tr><th>Tutanak no</th><td><?= e($d['code']) ?></td></tr>
      <tr><th>Tür</th><td><?= e(Kvkk::DISPOSAL_KINDS[$d['kind']]) ?></td></tr>
      <tr><th>İmha tarihi</th><td><?= e(fmt_date($d['performed_at'], true)) ?></td></tr>
    </table>
  </header>

  <?php if ($d['kind'] === 'periodic'): ?>
    <p>Bu tutanak, <?= e(fmt_date($d['period_start'])) ?> – <?= e(fmt_date($d['period_end'])) ?> döneminde saklama süresi dolan kişisel verilere uygulanan periyodik imha işlemini kayıt altına alır.</p>
  <?php elseif ($d['kind'] === 'request'): ?>
    <p>Bu tutanak, <?= e($d['request_code']) ?> sayılı ilgili kişi başvurusu üzerine yapılan imha işlemini kayıt altına alır.</p>
  <?php else: ?>
    <p>Bu tutanak, tek seferlik imha işlemini kayıt altına alır.</p>
  <?php endif; ?>

  <table class="grid">
    <thead><tr><th>#</th><th>İmha edilen veri</th><th>Faaliyet / kategori</th><th>Kayıt ortamı</th><th>Yöntem</th><th>Teknik</th><th>Kayıt</th></tr></thead>
    <tbody>
    <?php foreach ($d['items'] as $n => $i): ?>
      <tr>
        <td><?= $n + 1 ?></td>
        <td><?= e($i['description']) ?></td>
        <td><?= e(trim(($i['activity_name'] ?? '') . ($i['category_name'] ? ' / ' . $i['category_name'] : ''), ' /')) ?: '—' ?></td>
        <td><?= e($i['system_name'] ?? '—') ?></td>
        <td><?= e(Kvkk::DISPOSAL_METHODS[$i['method']]) ?></td>
        <td><?= e($i['technique']) ?></td>
        <td class="num"><?= $i['record_count'] !== null ? (int) $i['record_count'] : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($d['note']): ?><p class="pre small"><?= e($d['note']) ?></p><?php endif; ?>

  <p class="small">Bu kayıt en az üç yıl saklanır (Yönetmelik m.7/3).</p>
  <div class="sign">
    <div>İmhayı yapan<br><b><?= e($d['performer_name']) ?></b></div>
    <div>Tanık<br><b><?= e($d['witness'] ?? '') ?></b></div>
    <div>Onaylayan</div>
  </div>
  <p class="doc-foot small">Künye <?= e(KUNYE_VERSION) ?> · <?= e($d['code']) ?> · kayıt <?= e(fmt_date($d['created_at'], true)) ?></p>
</article>
