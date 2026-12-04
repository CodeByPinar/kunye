<?php use Kunye\Notices; ?>
<article class="card notice-doc">
  <?= Notices::html($p['body']) ?>
  <p class="public-meta">Sürüm <?= (int) $p['version_no'] ?> · yürürlük <?= e(fmt_date($p['approved_at'])) ?> · <?= e(setting('org_name')) ?><br>
    <span class="small">Metin özeti (SHA-256): <code><?= e($p['body_sha256']) ?></code></span></p>
</article>
