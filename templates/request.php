<?php
use Kunye\Auth;
use Kunye\Kvkk;
$canEdit = Auth::can('edit');
$active = in_array($r['status'], ['received', 'in_progress'], true);
$evLabels = ['received' => 'Alındı', 'identity' => 'Kimlik', 'assign' => 'Atama', 'note' => 'Not', 'responded' => 'Yanıt', 'closed' => 'Kapatıldı', 'disposal' => 'İmha'];
?>
<p class="crumbs"><a href="/requests">Başvurular</a></p>
<div class="page-head">
  <div>
    <h1><span class="code"><?= e($r['code']) ?></span> <?= e($r['applicant_name']) ?></h1>
    <p class="muted"><?= e(Kvkk::REQUEST_CHANNELS[$r['channel']]) ?> · alındı <?= e(fmt_date($r['received_at'], true)) ?><?= $r['group_name'] ? ' · ' . e($r['group_name']) : '' ?></p>
  </div>
  <div class="head-badges">
    <?= status_badge('request', $r['status']) ?>
    <?= $r['outcome'] ? status_badge('outcome', $r['outcome']) : '' ?>
    <?= (int) $r['identity_verified'] ? '<span class="badge t-ok">Kimlik doğrulandı</span>' : '<span class="badge t-part">Kimlik doğrulanmadı</span>' ?>
  </div>
</div>

<div class="grid-2 wide-left">
  <div class="stack-gap">
    <section class="card">
      <h2>Talep</h2>
      <dl class="kv">
        <dt>Haklar</dt><dd><?php foreach (set_list($r['rights']) as $k): ?><div><b><?= e(Kvkk::RIGHT_LETTERS[$k]) ?>)</b> <?= e(Kvkk::RIGHTS[$k]) ?></div><?php endforeach; ?></dd>
        <dt>Özet</dt><dd class="pre"><?= e($r['description']) ?></dd>
        <dt>Yanıt adresi</dt><dd><?= e($r['applicant_contact']) ?></dd>
        <?php if ($r['applicant_email'] || $r['applicant_phone']): ?><dt>E-posta / telefon</dt><dd><?= e(implode(' · ', array_filter([$r['applicant_email'], $r['applicant_phone']]))) ?></dd><?php endif; ?>
        <?php if ($r['applicant_id_no'] !== null): ?><dt>Kimlik no</dt><dd><?= e(Auth::can('edit') ? $r['applicant_id_no'] : Kunye\Requests::maskedId($r['applicant_id_no'])) ?> <span class="muted small">· başvuru kapanınca silinir</span></dd><?php endif; ?>
        <dt>Sorumlu</dt><dd><?= e($r['handler_name'] ?? '—') ?></dd>
        <dt>Kimlik doğrulama</dt><dd><?= (int) $r['identity_verified'] ? e($r['identity_method']) : '—' ?></dd>
      </dl>
    </section>

    <?php if ($r['responded_at']): ?>
    <section class="card">
      <div class="section-head"><h2>Yanıt</h2><a class="small" href="/requests/<?= e($r['code']) ?>/letter">Yanıt yazısı</a></div>
      <dl class="kv">
        <dt>Sonuç</dt><dd><?= status_badge('outcome', $r['outcome']) ?></dd>
        <dt>Yanıt tarihi</dt><dd><?= e(fmt_date($r['responded_at'], true)) ?><?= substr($r['responded_at'], 0, 10) > $r['due_date'] ? ' <span class="penalty">30 günlük süre aşıldı</span>' : ' <span class="ok-text">süresinde</span>' ?></dd>
        <dt>Yanıt</dt><dd class="pre"><?= e($r['response']) ?></dd>
        <?php if ($r['rejection_reason']): ?><dt>Gerekçe</dt><dd class="pre"><?= e($r['rejection_reason']) ?></dd><?php endif; ?>
        <dt>Gönderim</dt><dd><?= e($r['response_channel'] ?? '—') ?></dd>
        <dt>Ücret</dt><dd><?= $r['fee'] !== null ? e(number_format((float) $r['fee'], 2, ',', '.')) . ' TL' : 'Ücretsiz' ?></dd>
      </dl>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2>Zaman çizelgesi</h2>
      <ul class="timeline">
        <?php foreach ($r['events'] as $ev): ?>
          <li><span class="muted small nowrap"><?= e(fmt_date($ev['created_at'], true)) ?></span>
            <b><?= e($evLabels[$ev['kind']] ?? $ev['kind']) ?></b> <span class="small"><?= e($ev['note'] ?? '') ?></span>
            <span class="muted small">· <?= e($ev['user_name'] ?? 'sistem') ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($canEdit && $r['status'] !== 'closed'): ?>
        <form method="post" action="/requests/<?= e($r['code']) ?>/note" class="inline-form">
          <?= csrf_field() ?>
          <input name="note" placeholder="Not ekle (ör. ilgili birimden bilgi istendi)" required maxlength="2000">
          <button class="btn">Ekle</button>
        </form>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack-gap">
    <section class="card <?= $left !== null && $left < 0 ? 'card-warn' : '' ?>">
      <h2>Süre</h2>
      <p class="due-big<?= $left !== null && $left < 0 ? ' late' : '' ?>"><?= e(fmt_date($r['due_date'])) ?></p>
      <p class="small"><?= $left === null ? 'Başvuru sonuçlandı.' : ($left < 0 ? (-$left) . ' gün gecikti.' : "$left gün kaldı.") ?></p>
      <p class="muted small">KVKK m.13/2: talep, niteliğine göre en kısa sürede ve en geç otuz gün içinde ücretsiz sonuçlandırılır. İşlem ayrı bir maliyet gerektiriyorsa Kurul tarifesindeki ücret alınabilir.</p>
    </section>

    <?php if ($canEdit && $active): ?>
    <section class="card">
      <h2>İşlemler</h2>
      <?php if (!(int) $r['identity_verified']): ?>
        <form method="post" action="/requests/<?= e($r['code']) ?>/identity" class="stack">
          <?= csrf_field() ?>
          <label>Kimlik nasıl doğrulandı? <input name="method" required maxlength="200" placeholder="Islak imzalı dilekçe ve kimlik fotokopisi karşılaştırıldı"></label>
          <div><button class="btn">Kimliği doğrulandı olarak işaretle</button></div>
        </form>
      <?php endif; ?>
      <details class="disclose">
        <summary>Sorumlu ata</summary>
        <form method="post" action="/requests/<?= e($r['code']) ?>/assign" class="stack">
          <?= csrf_field() ?>
          <label>Sorumlu <select name="handler_user_id"><?= user_options(id_or_null($r['handler_user_id'])) ?></select></label>
          <label>Not <input name="note" maxlength="300"></label>
          <div><button class="btn">Ata</button></div>
        </form>
      </details>
      <details class="disclose"<?= (int) $r['identity_verified'] ? ' open' : '' ?>>
        <summary>Yanıtla</summary>
        <form method="post" action="/requests/<?= e($r['code']) ?>/respond" class="stack">
          <?= csrf_field() ?>
          <label>Sonuç <select name="outcome" required><?= options(Kvkk::OUTCOMES, null, 'Seçin') ?></select></label>
          <label>Başvuru sahibine yanıt <textarea name="response" rows="5" required></textarea></label>
          <label>Ret / kısmi kabul gerekçesi <textarea name="rejection_reason" rows="2"></textarea></label>
          <div class="row">
            <label>Yanıt zamanı <input type="datetime-local" name="responded_at" value="<?= e(date('Y-m-d\TH:i')) ?>"></label>
            <label>Gönderim <input name="response_channel" maxlength="100" placeholder="KEP / iadeli taahhütlü posta"></label>
            <label>Ücret (TL) <input name="fee" inputmode="decimal" placeholder="boş = ücretsiz"></label>
          </div>
          <?php if (!(int) $r['identity_verified']): ?><p class="small penalty">Kimlik doğrulanmadan yalnızca ret yanıtı verilebilir.</p><?php endif; ?>
          <div><button class="btn btn-primary">Yanıtı kaydet</button></div>
        </form>
      </details>
    </section>
    <?php elseif ($canEdit && $r['status'] === 'responded'): ?>
    <section class="card">
      <h2>İşlemler</h2>
      <form method="post" action="/requests/<?= e($r['code']) ?>/close"><?= csrf_field() ?><button class="btn">Kapat</button></form>
      <p class="muted small">Kapatılan başvuru değiştirilemez.</p>
    </section>
    <?php endif; ?>

    <?php if (in_array('erase', set_list($r['rights']), true)): ?>
    <section class="card">
      <h2>Silme / yok etme</h2>
      <?php if ($r['disposals']): ?>
        <ul class="plain small"><?php foreach ($r['disposals'] as $d): ?><li><a class="code" href="/disposal/<?= e($d['code']) ?>"><?= e($d['code']) ?></a> <?= status_badge('disposal', $d['status']) ?></li><?php endforeach; ?></ul>
      <?php else: ?>
        <p class="muted small">Talep kabul edilirse imha işlemi kaydedilmeli (Yönetmelik m.12).</p>
      <?php endif; ?>
      <?php if ($canEdit && $r['status'] !== 'closed'): ?><p class="small"><a href="/disposal/new?kind=request&amp;request=<?= e($r['code']) ?>">İmha işlemi aç →</a></p><?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
</div>
