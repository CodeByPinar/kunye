<?php
use Kunye\Auth;
use Kunye\Kvkk;
use Kunye\Measures;
$canEdit = Auth::can('edit');
$states = array_diff_key(Kvkk::MEASURE_STATES, ['unknown' => 1]);
?>
<p class="crumbs"><a href="/measures">Güvenlik tedbirleri</a></p>
<div class="page-head">
  <div>
    <h1><?= e($m['name']) ?></h1>
    <p class="muted"><?= e(Kvkk::MEASURE_KINDS[$m['kind']]) ?> tedbir<?= (int) $m['special'] ? ' · özel nitelikli veriler için' : '' ?></p>
  </div>
  <div class="head-badges"><?= status_badge('measure', $m['state']) ?></div>
</div>

<div class="grid-2 wide-left">
  <div class="stack-gap">
    <?php if ($canEdit): ?>
    <section class="card">
      <h2>Değerlendir</h2>
      <form method="post" action="/measures/<?= (int) $m['id'] ?>" class="stack">
        <?= csrf_field() ?>
        <div class="row">
          <label>Durum <select name="state" required><?= options($states, $m['state'] === 'unknown' ? null : $m['state'], 'Seçin') ?></select></label>
          <label>Değerlendirme tarihi <input type="date" name="checked_on" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
          <label>Sorumlu <select name="owner_user_id"><?= user_options(id_or_null($m['owner_user_id'])) ?></select></label>
        </div>
        <label>Kanıt ya da açıklama <small class="muted">(uygulanıyor, kısmen ve kapsam dışı için zorunlu)</small>
          <textarea name="evidence" rows="3" maxlength="3000" placeholder="Disk şifreleme politikası BT-07; tüm dizüstü bilgisayarlarda BitLocker açık (envanter raporu 03.11)"><?= e($m['evidence'] ?? '') ?></textarea></label>
        <p class="muted small">Kanıt, denetimde gösterebileceğiniz şeydir: politika belgesi, sistem ayarı, eğitim katılım listesi, sözleşme maddesi. Her kayıt geçmişe eklenir; eski değerlendirmeler değişmez.</p>
        <div><button class="btn btn-primary">Kaydet</button></div>
      </form>
    </section>
    <?php elseif ($m['evidence']): ?>
    <section class="card"><h2>Kanıt</h2><p class="pre"><?= e($m['evidence']) ?></p></section>
    <?php endif; ?>

    <section class="card">
      <h2>Geçmiş</h2>
      <?php if (!$m['history']): ?>
        <p class="muted small">Henüz değerlendirilmedi.</p>
      <?php else: ?>
      <ul class="timeline">
        <?php foreach ($m['history'] as $r): ?>
          <li class="tl-status"><span class="muted small nowrap"><?= e(fmt_date($r['checked_on'])) ?></span>
            <?= status_badge('measure', $r['state']) ?> <span class="small"><?= e($r['evidence'] ?? '') ?></span>
            <span class="muted small">· <?= e($r['user_name']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack-gap">
    <section class="card">
      <h2>Durum</h2>
      <dl class="kv">
        <dt>Son değerlendirme</dt><dd><?= $m['checked_on'] ? e(fmt_date($m['checked_on'])) . ' · ' . e($m['checker_name'] ?? '') : '—' ?></dd>
        <dt>Sorumlu</dt><dd><?= e($m['owner_name'] ?? '—') ?></dd>
      </dl>
      <?php if (Measures::stale($m)): ?><p class="small penalty">Son değerlendirmenin üzerinden <?= (int) setting('measure_review_months', '12') ?> aydan fazla geçti; yeniden bakın.</p><?php endif; ?>
    </section>
    <section class="card">
      <h2>Bu tedbire dayanan faaliyetler</h2>
      <?php if (!$m['activities']): ?>
        <p class="muted small">Envanterde bu tedbiri işaretleyen etkin faaliyet yok.</p>
      <?php else: foreach ($m['activities'] as $a): ?>
        <div><a class="code" href="/activities/<?= e($a['code']) ?>"><?= e($a['code']) ?></a> <?= e($a['name']) ?></div>
      <?php endforeach; endif; ?>
      <?php if ($m['state'] === 'missing' && $m['activities']): ?>
        <p class="small penalty">Bu faaliyetler uygulanmayan bir tedbire dayanıyor. Tedbiri uygulayın ya da faaliyetlerden çıkarın.</p>
      <?php endif; ?>
    </section>
  </div>
</div>
