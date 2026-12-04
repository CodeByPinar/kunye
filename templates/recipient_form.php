<?php
use Kunye\Kvkk;
$isNew = $r === null;
$v = static fn (string $k, $d = '') => $r[$k] ?? $d;
$roleHints = [
    'processor'  => 'Veriyi bizim adımıza ve talimatımızla işleyen firma: bordro, muhasebe, bulut, kargo.',
    'controller' => 'Veriyi kendi amacı için kullanan kurum: banka, sigorta şirketi, iş ortağı.',
    'authority'  => 'Kanun gereği veri verilen kamu kurumu: SGK, vergi dairesi, mahkeme.',
    'group'      => 'Aynı şirketler grubundaki başka bir şirket.',
    'other'      => 'Yukarıdakilerden hiçbiri.',
];
$back = $isNew ? '/recipients' : '/recipients/' . e($r['code']);
?>
<p class="crumbs"><a href="/recipients">Alıcılar</a><?= $isNew ? '' : ' / <a href="/recipients/' . e($r['code']) . '">' . e($r['code']) . '</a>' ?></p>
<div class="page-head"><div><h1><?= e($title) ?></h1>
  <p class="muted">Alıcı, kişisel verileri gönderdiğiniz kurum ya da firmadır. Faaliyetlerde seçilir ve aydınlatma metninde alıcı grubuyla görünür.</p></div></div>

<form method="post" action="<?= $isNew ? '/recipients' : '/recipients/' . e($r['code']) ?>" class="stack" data-stepper>
  <?= csrf_field() ?>

  <fieldset class="step" data-title="Alıcı">
    <legend>1. Veriyi kime gönderiyorsunuz?</legend>
    <div class="row">
      <label>Kurum ya da firma adı <input name="name" value="<?= e($v('name')) ?>" required maxlength="200" placeholder="Bordro Hizmetleri A.Ş."></label>
      <label>Alıcı grubu <small class="muted">(metinde bu ad görünür)</small><input name="recipient_group" value="<?= e($v('recipient_group')) ?>" required maxlength="120" list="rcp-groups" placeholder="Tedarikçiler"></label>
      <datalist id="rcp-groups"><?php foreach (Kvkk::RECIPIENT_GROUPS as $g): ?><option value="<?= e($g) ?>"><?php endforeach; ?></datalist>
    </div>
    <fieldset>
      <legend>Veriyi ne için alıyor?</legend>
      <div class="choice-cards">
        <?php foreach (Kvkk::RECIPIENT_ROLES as $k => $l): ?>
          <label><input type="radio" name="role" value="<?= e($k) ?>" required data-group-label="Rol"<?= $v('role') === $k ? ' checked' : '' ?>> <b><?= e($l) ?></b><small><?= e($roleHints[$k] ?? '') ?></small></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="row">
      <label>İrtibat <small class="muted">(isteğe bağlı)</small><input name="contact" value="<?= e($v('contact')) ?>" maxlength="200" placeholder="kvkk@firma.com.tr"></label>
      <label>Beyan tedarikçi kodu <small class="muted">(isteğe bağlı)</small><input name="supplier_code" value="<?= e($v('supplier_code')) ?>" maxlength="20" placeholder="TED-2026-0001"></label>
    </div>
  </fieldset>

  <fieldset class="step" data-title="Yer ve sözleşme">
    <legend>2. Nerede ve hangi sözleşmeyle?</legend>
    <label>Ülke kodu <small class="muted">(Türkiye için TR)</small><input name="country" value="<?= e($v('country', 'TR')) ?>" required maxlength="2" pattern="[A-Za-z]{2}" list="countries"></label>
    <datalist id="countries"><?php foreach (Kvkk::COUNTRIES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></datalist>

    <div class="stack" data-show-when="country!=TR">
      <div class="help-box"><p><b>Yurt dışına aktarım.</b> Veri Türkiye dışına gidiyorsa kanunun 9. maddesindeki dayanaklardan biri gerekir. En sık kullanılan, Kurul'un yayımladığı standart sözleşmedir.</p></div>
      <label>Aktarımın dayanağı <select name="transfer_mechanism"><?= options(Kvkk::MECHANISMS, $v('transfer_mechanism'), 'Seçin') ?></select></label>
      <div class="row" data-show-when="transfer_mechanism=scc">
        <label>Standart sözleşmenin imza tarihi <input type="date" name="scc_signed_at" value="<?= e($v('scc_signed_at')) ?>"></label>
        <label>Kuruma bildirildiği tarih <input type="date" name="scc_notified_at" value="<?= e($v('scc_notified_at')) ?>"></label>
        <p class="muted small">İmzadan sonra 5 iş günü içinde Kişisel Verileri Koruma Kurumuna bildirilmelidir (m.9/4).</p>
      </div>
    </div>

    <div data-show-when="role=processor">
      <label>Veri işleme sözleşmesi imza tarihi <small class="muted">(veri işleyenle yapılan, m.12)</small><input type="date" name="dpa_signed_at" value="<?= e($v('dpa_signed_at')) ?>"></label>
    </div>
    <label>Notlar <small class="muted">(isteğe bağlı)</small><textarea name="notes" rows="2"><?= e($v('notes')) ?></textarea></label>
    <?php if (!$isNew): ?><label class="check"><input type="checkbox" name="is_active" value="1" data-label="Etkin"<?= (int) $v('is_active', 1) ? ' checked' : '' ?>> Etkin (kapatılırsa yeni faaliyetlerde seçilemez)</label><?php endif; ?>
  </fieldset>

  <fieldset class="step step-review" data-title="Özet">
    <legend>3. Kontrol edin</legend>
    <dl data-review></dl>
  </fieldset>

  <div class="actions">
    <button class="btn btn-primary" data-step-submit><?= $isNew ? 'Kaydet' : 'Güncelle' ?></button>
    <a class="btn btn-ghost" href="<?= $back ?>">Vazgeç</a>
  </div>
</form>
