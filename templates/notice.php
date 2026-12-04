<?php
use Kunye\Auth;
use Kunye\Kvkk;
use Kunye\Notices;
$open = $n['open'];
$appr = $n['approved'];
$canEdit = Auth::can('edit') && !$n['retired_at'];
$canApprove = Auth::can('approve') && !$n['retired_at'];
$me = Auth::id();
?>
<p class="crumbs"><a href="/notices">Metinler</a> / <?= e(Kvkk::NOTICE_KINDS[$n['kind']]) ?></p>
<div class="page-head">
  <div>
    <h1><span class="code"><?= e($n['code']) ?></span> <?= e($n['title']) ?></h1>
    <p class="muted"><?= e($n['group_name']) ?><?= $n['channel'] ? ' · ' . e($n['channel']) : '' ?></p>
  </div>
  <div class="head-badges">
    <?php if ($n['retired_at']): ?><span class="badge t-muted">Yayından kaldırıldı</span>
    <?php elseif ($appr): ?><span class="badge <?= $stale ? 't-crit' : 't-ok' ?>">v<?= (int) $appr['version_no'] ?> yayında<?= $stale ? ' · güncel değil' : '' ?></span><?php endif; ?>
    <?php if ($open): ?><span class="badge t-part">v<?= (int) $open['version_no'] ?> <?= e(Kvkk::VERSION_STATUSES[$open['status']]) ?></span><?php endif; ?>
  </div>
</div>

<div class="grid-2 wide-left">
  <div class="stack-gap">
    <?php if ($open): ?>
    <section class="card">
      <div class="section-head">
        <h2>v<?= (int) $open['version_no'] ?> <?= $open['status'] === 'draft' ? 'önizleme' : 'onaya sunulan metin' ?></h2>
        <?= status_badge('version', $open['status']) ?>
      </div>
      <?php if ($open['review_note'] && $open['status'] === 'draft'): ?>
        <div class="flash flash-error"><?= icon('alert') ?><span>Geri çevrildi: <?= e($open['review_note']) ?></span></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="card-warn card"><h3 class="small">Onaya sunmadan önce</h3><ul class="plain small"><?php foreach ($errors as $er): ?><li><?= icon('alert', 'i-sm') ?> <?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <?php if ($preview !== null): ?>
        <div class="doc-frame notice-doc"><?= Notices::html($preview) ?></div>
        <?php if ($open['status'] === 'in_review'): ?><p class="small muted">SHA-256 <code class="hash"><?= e($open['body_sha256']) ?></code> · sunan <?= e($open['submitter_name']) ?>, <?= e(fmt_date($open['submitted_at'], true)) ?></p><?php endif; ?>
      <?php else: ?>
        <p class="muted">Metne faaliyet bağlanınca önizleme burada görünür.</p>
      <?php endif; ?>
    </section>
    <?php elseif ($appr): ?>
    <section class="card">
      <div class="section-head"><h2>Yayındaki metin · v<?= (int) $appr['version_no'] ?></h2><a class="small" href="/notices/<?= e($n['code']) ?>/v<?= (int) $appr['version_no'] ?>">Yazdır / doğrula</a></div>
      <div class="doc-frame notice-doc"><?= Notices::html($appr['body']) ?></div>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2>Sürümler</h2>
      <table class="list compact">
        <thead><tr><th>Sürüm</th><th>Durum</th><th>Hazırlayan</th><th>Sunan</th><th>Onaylayan</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($n['versions'] as $v): ?>
          <tr>
            <td>v<?= (int) $v['version_no'] ?></td>
            <td><?= status_badge('version', $v['status']) ?></td>
            <td class="small"><?= e($v['creator_name']) ?><div class="muted"><?= e(fmt_date($v['created_at'])) ?></div></td>
            <td class="small"><?= e($v['submitter_name'] ?? '—') ?><div class="muted"><?= e(fmt_date($v['submitted_at'])) ?></div></td>
            <td class="small"><?= e($v['approver_name'] ?? '—') ?><div class="muted"><?= e(fmt_date($v['approved_at'])) ?></div></td>
            <td class="small"><?= $v['body'] !== null ? '<a href="/notices/' . e($n['code']) . '/v' . (int) $v['version_no'] . '">Metin</a>' : '' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </div>

  <div class="stack-gap">
    <?php if ($stale): ?>
      <section class="card card-warn">
        <h2>Yayındaki metin güncel değil</h2>
        <p class="small">Onaydan sonra şu faaliyetler değişti; yeni sürüm açıp onaya sunun:</p>
        <ul class="plain small"><?php foreach ($stale as $s): ?><li><a class="code" href="/activities/<?= e($s['code']) ?>"><?= e($s['code']) ?></a> <?= e($s['name']) ?> <span class="muted"><?= e(fmt_date($s['content_changed_at'], true)) ?></span></li><?php endforeach; ?></ul>
      </section>
    <?php endif; ?>

    <?php if ($canEdit || $canApprove): ?>
    <section class="card">
      <h2>İş akışı</h2>
      <?php if (!$open): ?>
        <?php if ($canEdit): ?><form method="post" action="/notices/<?= e($n['code']) ?>/new-version"><?= csrf_field() ?><button class="btn btn-primary">Yeni sürüm aç</button></form><?php endif; ?>
      <?php elseif ($open['status'] === 'draft'): ?>
        <?php if ($canEdit): ?>
          <form method="post" action="/notices/<?= e($n['code']) ?>/submit"><?= csrf_field() ?><button class="btn btn-primary"<?= $errors ? ' disabled' : '' ?>>Onaya sun</button></form>
          <details class="disclose">
            <summary>Giriş ve son paragraf</summary>
            <form method="post" action="/notices/<?= e($n['code']) ?>/draft" class="stack">
              <?= csrf_field() ?>
              <label>Giriş <small class="muted">(boş = standart giriş)</small><textarea name="intro" rows="4"><?= e($open['intro'] ?? '') ?></textarea></label>
              <label>Son paragraf<textarea name="outro" rows="3"><?= e($open['outro'] ?? '') ?></textarea></label>
              <div><button class="btn">Kaydet</button></div>
            </form>
          </details>
          <p class="small"><a href="/notices/<?= e($n['code']) ?>/edit">Başlık, kanal ve faaliyetler →</a></p>
          <?php if ((int) $open['version_no'] > 1): ?>
            <form method="post" action="/notices/<?= e($n['code']) ?>/delete-draft"><?= csrf_field() ?><button class="btn-link danger">Taslağı sil</button></form>
          <?php endif; ?>
        <?php endif; ?>
      <?php elseif ($open['status'] === 'in_review'): ?>
        <?php if ($canApprove && (int) $open['submitted_by'] !== $me): ?>
          <form method="post" action="/notices/<?= e($n['code']) ?>/approve"><?= csrf_field() ?><button class="btn btn-primary">Onayla ve yayımla</button></form>
          <details class="disclose">
            <summary>Geri çevir</summary>
            <form method="post" action="/notices/<?= e($n['code']) ?>/reject" class="stack">
              <?= csrf_field() ?>
              <label>Gerekçe <textarea name="note" rows="3" required maxlength="1000"></textarea></label>
              <div><button class="btn btn-danger">Geri çevir</button></div>
            </form>
          </details>
        <?php elseif ((int) $open['submitted_by'] === $me): ?>
          <p class="muted small">Bu sürümü siz onaya sundunuz; başka bir onaylayıcı onaylamalı (görevler ayrılığı).</p>
        <?php else: ?>
          <p class="muted small">Onaylayıcı rolündeki bir kullanıcının onayını bekliyor.</p>
        <?php endif; ?>
      <?php endif; ?>
      <?php if ($canApprove): ?>
        <details class="disclose">
          <summary>Yayından kaldır</summary>
          <p class="small muted">Metin herkese açık bağlantıdan kalkar, sürümleri saklanır. Geri alınamaz.</p>
          <form method="post" action="/notices/<?= e($n['code']) ?>/retire"><?= csrf_field() ?><button class="btn btn-danger">Yayından kaldır</button></form>
        </details>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2>Faaliyetler <small class="muted"><?= count($n['activities']) ?></small></h2>
      <?php if (!$n['activities']): ?><p class="muted small">Bağlı faaliyet yok.</p><?php else: ?>
      <ul class="plain small">
        <?php foreach ($n['activities'] as $a): ?>
          <li><a class="code" href="/activities/<?= e($a['code']) ?>"><?= e($a['code']) ?></a> <?= e($a['name']) ?> <?= $a['status'] !== 'active' ? status_badge('activity', $a['status']) : '' ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>

    <?php if ($appr && $n['is_public'] && !$n['retired_at']): ?>
    <section class="card">
      <h2>Yayın bağlantısı</h2>
      <p class="small"><a href="/p/<?= e($n['code']) ?>">/p/<?= e($n['code']) ?></a></p>
      <p class="muted small">Oturum gerektirmez. Web sitesinde, formlarda ve kamera uyarı levhasındaki karekodda kullanılabilir; her zaman onaylı son sürümü gösterir.</p>
    </section>
    <?php endif; ?>
  </div>
</div>
