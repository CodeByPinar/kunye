<?php
use Kunye\Kvkk;
$isNew = $n === null;
$linked = $isNew ? [] : array_map('intval', array_column($n['activities'], 'id'));
$isConsent = $kind === 'consent';
?>
<p class="crumbs"><a href="/notices">Metinler</a><?= $isNew ? '' : ' / <a href="/notices/' . e($n['code']) . '">' . e($n['code']) . '</a>' ?></p>
<div class="page-head"><div><h1><?= e($title) ?></h1>
  <p class="muted"><?= $isConsent
    ? 'Açık rıza metni yalnızca açık rızaya dayanan faaliyetleri içerir ve aydınlatma metninden ayrı sunulur. Her faaliyet için ayrı onay kutusu üretilir.'
    : 'Aydınlatma metni bir ilgili kişi grubu için hazırlanır. Bağlı faaliyetler o grubu içermelidir.' ?></p></div></div>

<section class="card">
  <form method="post" action="<?= $isNew ? '/notices' : '/notices/' . e($n['code']) . '/meta' ?>" class="stack">
    <?= csrf_field() ?>
    <?php if ($isNew): ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php endif; ?>
    <div class="row">
      <label>Başlık <input name="title" value="<?= e($n['title'] ?? ($isConsent ? 'Açık Rıza Metni' : 'Kişisel Verilerin İşlenmesine İlişkin Aydınlatma Metni')) ?>" required maxlength="200"></label>
      <label>İlgili kişi grubu
        <?php if ($isNew): ?>
          <select name="subject_group_id" required><?= options(id_map($subjects), null, 'Seçin') ?></select>
        <?php else: ?>
          <input value="<?= e($n['group_name']) ?>" disabled>
        <?php endif; ?>
      </label>
      <label>Sunulduğu kanal <input name="channel" value="<?= e($n['channel'] ?? '') ?>" maxlength="200" placeholder="İşe giriş formu ekinde; intranet"></label>
    </div>
    <label class="check"><input type="checkbox" name="is_public" value="1"<?= ($n['is_public'] ?? 1) ? ' checked' : '' ?>> Onaylı sürüm herkese açık bağlantıda yayımlansın (/p/kod)</label>

    <fieldset>
      <legend>Kapsanan faaliyetler</legend>
      <?php if (!$candidates): ?><p class="muted">Önce <a href="/activities/new">işleme faaliyeti</a> ekleyin.</p><?php endif; ?>
      <div class="checks">
        <?php foreach ($candidates as $c):
          $dim = $isConsent && !(int) $c['consent_n']; ?>
          <label<?= $dim ? ' class="muted"' : '' ?>><input type="checkbox" name="activities[]" value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $linked, true) ? ' checked' : '' ?>>
            <span><span class="code"><?= e($c['code']) ?></span> <?= e($c['name']) ?>
              <?= $c['status'] === 'draft' ? '<small class="muted">(taslak)</small>' : '' ?>
              <?= $dim ? '<small class="muted">(açık rızaya dayanmıyor)</small>' : '' ?></span></label>
        <?php endforeach; ?>
      </div>
      <p class="muted small">Onaya sunarken bütün faaliyetlerin yürürlükte olması ve metnin ilgili kişi grubunu içermesi gerekir.</p>
    </fieldset>

    <?php if ($isNew): ?>
      <label>Giriş paragrafı <small class="muted">(boş bırakılırsa standart giriş kullanılır)</small><textarea name="intro" rows="3"></textarea></label>
      <label>Son paragraf <small class="muted">(isteğe bağlı)</small><textarea name="outro" rows="2"></textarea></label>
    <?php endif; ?>
    <div class="actions">
      <button class="btn btn-primary"><?= $isNew ? 'Oluştur' : 'Kaydet' ?></button>
      <a class="btn" href="<?= $isNew ? '/notices' : '/notices/' . e($n['code']) ?>">Vazgeç</a>
    </div>
  </form>
</section>
