<?php
use Kunye\Kvkk;
use Kunye\Notices;
$final = in_array($v['status'], ['approved', 'superseded'], true);
?>
<article class="doc">
  <?php if (!$final): ?><div class="watermark" aria-hidden="true"><?= e(mb_strtoupper(Kvkk::VERSION_STATUSES[$v['status']])) ?></div><?php endif; ?>
  <div class="notice-doc"><?= Notices::html($v['body']) ?></div>
  <footer class="doc-foot small">
    <?= e($n['code']) ?> v<?= (int) $v['version_no'] ?> · <?= e(Kvkk::VERSION_STATUSES[$v['status']]) ?>
    <?= $v['approved_at'] ? ' · onay ' . e(fmt_date($v['approved_at'], true)) . ' (' . e($v['approver_name']) . ')' : '' ?><br>
    SHA-256 <code class="hash"><?= e($v['body_sha256']) ?></code>
    <span class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '· metin özetle eşleşiyor' : '· UYARI: metin özetle eşleşmiyor' ?></span>
  </footer>
</article>
