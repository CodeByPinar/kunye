<article class="card stack">
  <p class="muted small"><?= e(setting('org_name')) ?></p>
  <h1>Başvurunuz alındı</h1>
  <dl class="kv">
    <dt>Başvuru numarası</dt><dd><b class="code"><?= e($r['code']) ?></b></dd>
    <dt>Alındığı zaman</dt><dd><?= e(fmt_date($r['received_at'], true)) ?></dd>
    <dt>En geç yanıt tarihi</dt><dd><?= e(fmt_date($r['due_date'])) ?></dd>
  </dl>
  <p>Başvurunuz en geç 30 gün içinde yanıtlanır. Yanıt vermeden önce kimliğinizi doğrulamak için sizinle iletişime geçilebilir. <?= $r['applicant_email'] ? 'Bu bilgiler e-posta adresinize de gönderildi.' : '' ?></p>
  <p class="muted small">Başvuru numaranızı not alın; başvurunuzla ilgili yazışmalarda bu numarayı belirtin.</p>
</article>
