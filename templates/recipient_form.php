<?php
use Kunye\Kvkk;
$isNew = $r === null;
$v = static fn (string $k, $d = '') => $r[$k] ?? $d;
?>
<p class="crumbs"><a href="/recipients">Alıcılar</a><?= $isNew ? '' : ' / <a href="/recipients/' . e($r['code']) . '">' . e($r['code']) . '</a>' ?></p>
<div class="page-head"><div><h1><?= e($title) ?></h1></div></div>

<section class="card">
  <form method="post" action="<?= $isNew ? '/recipients' : '/recipients/' . e($r['code']) ?>" class="stack">
    <?= csrf_field() ?>
    <div class="row">
      <label>Ad <input name="name" value="<?= e($v('name')) ?>" required maxlength="200" placeholder="Bordro Hizmetleri A.Ş."></label>
      <label>Rol <select name="role" required><?= options(Kvkk::RECIPIENT_ROLES, $v('role'), 'Seçin') ?></select></label>
      <label>Alıcı grubu <input name="recipient_group" value="<?= e($v('recipient_group')) ?>" required maxlength="120" list="rcp-groups" placeholder="Tedarikçiler"></label>
      <datalist id="rcp-groups"><?php foreach (Kvkk::RECIPIENT_GROUPS as $g): ?><option value="<?= e($g) ?>"><?php endforeach; ?></datalist>
    </div>
    <div class="row">
      <label>Ülke kodu <input name="country" value="<?= e($v('country', 'TR')) ?>" required maxlength="2" pattern="[A-Za-z]{2}" list="countries"></label>
      <datalist id="countries"><?php foreach (Kvkk::COUNTRIES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></datalist>
      <label>Yurt dışı aktarım dayanağı <small class="muted">(yalnızca TR dışı)</small><select name="transfer_mechanism"><?= options(Kvkk::MECHANISMS, $v('transfer_mechanism'), '—') ?></select></label>
    </div>
    <div class="row">
      <label>Standart sözleşme imza tarihi <input type="date" name="scc_signed_at" value="<?= e($v('scc_signed_at')) ?>"></label>
      <label>Kuruma bildirim tarihi <input type="date" name="scc_notified_at" value="<?= e($v('scc_notified_at')) ?>"></label>
      <label>Veri işleme sözleşmesi (m.12) tarihi <input type="date" name="dpa_signed_at" value="<?= e($v('dpa_signed_at')) ?>"></label>
    </div>
    <p class="muted small">Standart sözleşme, imzalanmasından itibaren 5 iş günü içinde Kişisel Verileri Koruma Kurumuna bildirilir (KVKK m.9/4).</p>
    <div class="row">
      <label>İrtibat <input name="contact" value="<?= e($v('contact')) ?>" maxlength="200"></label>
      <label>Beyan tedarikçi kodu <input name="supplier_code" value="<?= e($v('supplier_code')) ?>" maxlength="20" placeholder="TED-2026-0001"></label>
    </div>
    <label>Notlar <textarea name="notes" rows="2"><?= e($v('notes')) ?></textarea></label>
    <?php if (!$isNew): ?><label class="check"><input type="checkbox" name="is_active" value="1"<?= (int) $v('is_active', 1) ? ' checked' : '' ?>> Etkin</label><?php endif; ?>
    <div class="actions">
      <button class="btn btn-primary"><?= $isNew ? 'Kaydet' : 'Güncelle' ?></button>
      <a class="btn" href="<?= $isNew ? '/recipients' : '/recipients/' . e($r['code']) ?>">Vazgeç</a>
    </div>
  </form>
</section>
