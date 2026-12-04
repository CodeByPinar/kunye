<?php
use Kunye\Kvkk;
$isNew = $n === null;
$linked = $isNew ? [] : array_map('intval', array_column($n['activities'], 'id'));
$isConsent = $kind === 'consent';
$back = $isNew ? '/notices' : '/notices/' . e($n['code']);
?>
<p class="crumbs"><a href="/notices">Metinler</a><?= $isNew ? '' : ' / <a href="/notices/' . e($n['code']) . '">' . e($n['code']) . '</a>' ?></p>
<div class="page-head"><div><h1><?= e($title) ?></h1>
  <p class="muted"><?= $isConsent
    ? 'Açık rıza metni, kişiden onay almanız gereken işler içindir (yalnızca açık rızaya dayanan faaliyetler). Aydınlatma metninden ayrı sunulur; her faaliyet için ayrı onay kutusu üretilir.'
    : 'Aydınlatma metni, kişilere verilerinin neden ve nasıl kullanıldığını anlatan metindir. Bir kişi grubu için hazırlanır (çalışanlar, müşteriler, ziyaretçiler…); içeriği seçtiğiniz faaliyetlerden otomatik üretilir.' ?></p></div></div>

<form method="post" action="<?= $isNew ? '/notices' : '/notices/' . e($n['code']) . '/meta' ?>" class="stack" data-stepper>
  <?= csrf_field() ?>
  <?php if ($isNew): ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php endif; ?>

  <fieldset class="step" data-title="Metin">
    <legend>1. Kimin için, nerede sunulacak?</legend>
    <div class="row">
      <label>Kişi grubu <small class="muted">(metin bu kişilere hitap eder)</small>
        <?php if ($isNew): ?>
          <select name="subject_group_id" required><?= options(id_map($subjects), null, 'Seçin') ?></select>
        <?php else: ?>
          <input value="<?= e($n['group_name']) ?>" disabled>
        <?php endif; ?>
      </label>
      <label>Başlık <input name="title" value="<?= e($n['title'] ?? ($isConsent ? 'Açık Rıza Metni' : 'Kişisel Verilerin İşlenmesine İlişkin Aydınlatma Metni')) ?>" required maxlength="200"></label>
    </div>
    <label>Kişiye nerede gösterilecek? <small class="muted">(isteğe bağlı)</small><input name="channel" value="<?= e($n['channel'] ?? '') ?>" maxlength="200" placeholder="İşe giriş formu ekinde; intranet"></label>
    <label class="check"><input type="checkbox" name="is_public" value="1" data-label="Herkese açık" data-on="Evet, /p/kod adresinde" data-off="Hayır"<?= ($n['is_public'] ?? 1) ? ' checked' : '' ?>> Onaylanınca herkese açık bir bağlantıda yayımlansın (web sitenize bağlantı verebilirsiniz)</label>
  </fieldset>

  <fieldset class="step" data-title="Faaliyetler">
    <legend>2. Metin hangi işleri anlatacak?</legend>
    <?php if (!$candidates): ?><p class="muted">Önce <a href="/activities/new">işleme faaliyeti</a> ekleyin.</p><?php else: ?>
    <p class="step-help">Seçtiğiniz faaliyetlerin amaçları, verileri, alıcıları ve saklama süreleri metne girer. <b data-count-of="activities[]">0</b> faaliyet seçili.</p>
    <div class="checks checks-tall">
      <?php foreach ($candidates as $c):
        $dim = $isConsent && !(int) $c['consent_n']; ?>
        <label<?= $dim ? ' class="muted"' : '' ?>><input type="checkbox" name="activities[]" value="<?= (int) $c['id'] ?>" data-group-label="Faaliyetler"<?= in_array((int) $c['id'], $linked, true) ? ' checked' : '' ?>>
          <span><span class="code"><?= e($c['code']) ?></span> <?= e($c['name']) ?>
            <?= $c['status'] === 'draft' ? '<small class="muted">(taslak)</small>' : '' ?>
            <?= $dim ? '<small class="muted">(açık rızaya dayanmıyor)</small>' : '' ?></span></label>
      <?php endforeach; ?>
    </div>
    <p class="muted small">Onaya sunmak için bütün faaliyetlerin yürürlükte olması ve seçtiğiniz kişi grubunu içermesi gerekir.</p>
    <?php endif; ?>
  </fieldset>

  <?php if ($isNew): ?>
  <fieldset class="step" data-title="Paragraflar">
    <legend>3. Giriş ve kapanış <small class="muted">(isteğe bağlı)</small></legend>
    <p class="step-help">Boş bırakırsanız standart giriş paragrafı kullanılır. Metnin geri kalanı faaliyetlerden üretilir.</p>
    <label>Giriş paragrafı <textarea name="intro" rows="3"></textarea></label>
    <label>Son paragraf <textarea name="outro" rows="2"></textarea></label>
  </fieldset>
  <?php endif; ?>

  <fieldset class="step step-review" data-title="Özet">
    <legend><?= $isNew ? '4' : '3' ?>. Kontrol edin</legend>
    <p class="step-help">Kaydedince metnin önizlemesi açılır. Kontrol edip onaya sunarsınız; başka bir kişi onaylayınca yayımlanır.</p>
    <dl data-review></dl>
  </fieldset>

  <div class="actions">
    <button class="btn btn-primary" data-step-submit><?= $isNew ? 'Metni oluştur' : 'Kaydet' ?></button>
    <a class="btn btn-ghost" href="<?= $back ?>">Vazgeç</a>
  </div>
</form>
