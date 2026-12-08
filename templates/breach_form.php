<?php
use Kunye\Kvkk;
$edit = $b !== null;
$v = static fn (string $k): string => e($b[$k] ?? '');
$sel = static fn (string $list, string $col = 'id'): array => $edit ? array_map('intval', array_column($b[$list], $col)) : [];
$cats = $sel('categories');
$subs = $sel('subjects');
$acts = $sel('activities');
?>
<p class="crumbs"><a href="/breaches">Veri ihlalleri</a><?= $edit ? ' / <a href="/breaches/' . e($b['code']) . '">' . e($b['code']) . '</a>' : '' ?></p>
<div class="page-head"><div><h1><?= $edit ? 'İhlal kaydını düzenle' : 'İhlal kaydet' ?></h1>
  <p class="muted"><?= $edit ? 'Yeni öğrendiklerinizi ekleyin. Kurul\'a bildirimden sonra öğrenilen önemli bilgiler Kurul\'a da ayrıca iletilmelidir.'
    : 'Bilmediğiniz alanları boş bırakın; kaydı hemen açın. 72 saat ihlalin öğrenildiği andan başlar, kayıt açılınca ekibe e-posta gider. Eksikleri sonra tamamlarsınız.' ?></p></div></div>

<form method="post" action="<?= $edit ? '/breaches/' . e($b['code']) : '/breaches' ?>" class="stack" data-stepper>
  <?= csrf_field() ?>

  <fieldset class="step" data-title="Ne oldu">
    <legend>1. Ne oldu?</legend>
    <div class="row">
      <label>Kısa başlık <input name="title" value="<?= $v('title') ?>" required maxlength="200" placeholder="Muhasebe dizüstü bilgisayarı çalındı"></label>
      <label>Tür <select name="kind" required><?= options(Kvkk::BREACH_KINDS, $b['kind'] ?? null, 'Seçin') ?></select></label>
    </div>
    <div class="row">
      <?php if ($edit): ?>
        <label>Öğrenildiği zaman <input value="<?= e(fmt_date($b['detected_at'], true)) ?>" disabled></label>
      <?php else: ?>
        <label>Ne zaman öğrenildi? <small class="muted">(72 saat buradan sayılır)</small><input type="datetime-local" name="detected_at" value="<?= e(date('Y-m-d\TH:i')) ?>" required></label>
      <?php endif; ?>
      <label>Ne zaman başladı? <small class="muted">(biliniyorsa)</small><input type="datetime-local" name="started_at" value="<?= e(dt_input($b['started_at'] ?? null)) ?>"></label>
      <label>Ne zaman bitti? <small class="muted">(sürüyorsa boş)</small><input type="datetime-local" name="ended_at" value="<?= e(dt_input($b['ended_at'] ?? null)) ?>"></label>
    </div>
    <label>Nasıl fark edildi? <input name="how_detected" value="<?= $v('how_detected') ?>" maxlength="500" placeholder="Çalışan bildirdi; güvenlik duvarı uyarısı; müşteri şikâyeti"></label>
    <label>Ne oldu? <textarea name="description" rows="4" required placeholder="Ne oldu, nasıl oldu, şu an durum ne?"><?= $v('description') ?></textarea></label>
    <details class="help-box">
      <summary>Hangi durumlar ihlaldir?</summary>
      <p>Kişisel verilerin kanuna aykırı olarak başkalarınca ele geçirilmesi (KVKK m.12/5). Örnekler: fidye yazılımının müşteri veritabanını şifrelemesi, şifresiz dizüstü bilgisayarın çalınması, bordro dosyasının yanlış kişiye e-postayla gitmesi, personel dosyalarının çöpe atılması, çalışanın yetkisi olmadan kayıtlara bakması. Emin değilseniz kaydı açın; ihlal olmadığı anlaşılırsa bunu kaydın içinde gerekçesiyle yazarsınız.</p>
    </details>
  </fieldset>

  <fieldset class="step" data-title="Veriler">
    <legend>2. Hangi veriler, kimler etkilendi?</legend>
    <p class="step-help">Envanterdeki faaliyetleri seçerseniz ve aşağıdaki listeleri boş bırakırsanız veri türleri ile kişi grupları o faaliyetlerden alınır.</p>
    <?php if ($activities): ?>
    <p class="label">Etkilenen işleme faaliyetleri</p>
    <div class="checks">
      <?php foreach ($activities as $a): ?>
        <label><input type="checkbox" name="activities[]" value="<?= (int) $a['id'] ?>"<?= in_array((int) $a['id'], $acts, true) ? ' checked' : '' ?> data-group-label="Faaliyetler"> <span><span class="code"><?= e($a['code']) ?></span> <?= e($a['name']) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="label">Veri türleri</p>
    <div class="checks">
      <?php foreach ($categories as $c): ?>
        <label><input type="checkbox" name="categories[]" value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $cats, true) ? ' checked' : '' ?> data-group-label="Veri türleri"> <span><?= e($c['name']) ?><?= (int) $c['special'] ? ' <span class="badge t-crit">özel nitelikli</span>' : '' ?></span></label>
      <?php endforeach; ?>
    </div>
    <p class="label">Kişi grupları</p>
    <div class="checks">
      <?php foreach ($subjects as $g): ?>
        <label><input type="checkbox" name="subjects[]" value="<?= (int) $g['id'] ?>"<?= in_array((int) $g['id'], $subs, true) ? ' checked' : '' ?> data-group-label="Kişi grupları"> <span><?= e($g['name']) ?></span></label>
      <?php endforeach; ?>
    </div>
    <div class="row">
      <label>Yaklaşık kişi sayısı <input name="people_count" inputmode="numeric" value="<?= $v('people_count') ?>" placeholder="bilinmiyorsa boş"></label>
      <label>Yaklaşık kayıt sayısı <input name="record_count" inputmode="numeric" value="<?= $v('record_count') ?>" placeholder="bilinmiyorsa boş"></label>
      <label>Veri işleyen kaynaklı mı? <select name="processor_recipient_id"><?= options(array_column($processors, 'name', 'id'), $b['processor_recipient_id'] ?? null, 'Hayır / bilinmiyor') ?></select></label>
    </div>
  </fieldset>

  <fieldset class="step" data-title="Etki">
    <legend>3. Olası sonuçlar ve alınan önlemler</legend>
    <label>Kişiler için olası sonuçlar <textarea name="consequences" rows="3" placeholder="Kimlik bilgileriyle dolandırıcılık riski; maaş bilgisinin iş arkadaşlarınca öğrenilmesi"><?= $v('consequences') ?></textarea></label>
    <label>Alınan ve alınacak önlemler <textarea name="measures_taken" rows="3" placeholder="Hesap parolaları sıfırlandı; cihaz uzaktan silindi; e-postanın alıcısından silmesi istendi"><?= $v('measures_taken') ?></textarea></label>
    <label>Kaydı kim takip edecek? <select name="handler_user_id"><?= user_options(id_or_null($b['handler_user_id'] ?? null)) ?></select></label>
  </fieldset>

  <fieldset class="step step-review" data-title="Özet">
    <legend>4. Kontrol edin</legend>
    <dl data-review></dl>
  </fieldset>

  <div class="actions">
    <button class="btn btn-primary" data-step-submit><?= $edit ? 'Kaydet' : 'İhlali kaydet' ?></button>
    <a class="btn btn-ghost" href="<?= $edit ? '/breaches/' . e($b['code']) : '/breaches' ?>">Vazgeç</a>
  </div>
</form>
