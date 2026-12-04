<?php
use Kunye\Kvkk;
$isNew = $a === null;
$v = static fn (string $k, $d = '') => $in[$k] ?? $d;
$has = static fn (string $k, $id): bool => in_array((string) $id, array_map('strval', (array) ($in[$k] ?? [])), true);
$action = $isNew ? '/activities' : '/activities/' . e($a['code']);
?>
<p class="crumbs"><a href="/activities">İşleme envanteri</a><?= $isNew ? '' : ' / <a href="/activities/' . e($a['code']) . '">' . e($a['code']) . '</a>' ?></p>
<div class="page-head"><div><h1><?= e($title) ?></h1>
  <p class="muted">Kurumda kişisel veri kullanılan her iş bir faaliyettir: bordro, işe alım, kamera kaydı, müşteri kaydı gibi. Faaliyet taslak olarak kaydedilir; eksikleri tamamlanınca yürürlüğe alınır.</p></div></div>

<form method="post" action="<?= $action ?>" class="stack" data-stepper>
  <?= csrf_field() ?>

  <fieldset class="step" data-title="Faaliyet">
    <legend>1. Bu iş nedir, ne için yapılır?</legend>
    <div class="row">
      <label>Faaliyetin adı <input name="name" value="<?= e($v('name')) ?>" required maxlength="200" placeholder="Çalışan özlük dosyası yönetimi"></label>
      <label>Hangi birim yürütüyor? <select name="department_id" required><?= options(id_map($depts), (string) $v('department_id'), 'Seçin') ?></select></label>
      <label>Sorumlu kişi <select name="owner_user_id"><?= user_options(id_or_null($v('owner_user_id'))) ?></select></label>
    </div>
    <label>Amaç <small class="muted">(aydınlatma metnine bu cümle girer)</small>
      <textarea name="purpose" rows="2" required placeholder="Çalışanlarla iş sözleşmesinin kurulması, ücret ve yan hakların ödenmesi"><?= e($v('purpose')) ?></textarea></label>
    <label>İç not <small class="muted">(isteğe bağlı, metinlere girmez)</small><textarea name="description" rows="2"><?= e($v('description')) ?></textarea></label>
  </fieldset>

  <fieldset class="step" data-title="Kişiler" data-need-checked='input[name="subjects[]"]' data-need-message="Verisi işlenen en az bir kişi grubunu seçin.">
    <legend>2. Kimin verisi, nasıl toplanıyor?</legend>
    <p class="step-help">Verisi işlenen kişi gruplarını seçin (kanundaki adıyla "ilgili kişi"). Aydınlatma metinleri bu gruplara göre hazırlanır.</p>
    <div class="checks">
      <?php foreach ($subjects as $g): ?>
        <label><input type="checkbox" name="subjects[]" value="<?= (int) $g['id'] ?>" data-group-label="Kişi grupları"<?= $has('subjects', $g['id']) ? ' checked' : '' ?>> <span><?= e($g['name']) ?></span></label>
      <?php endforeach; ?>
    </div>
    <fieldset>
      <legend>Veri nereden geliyor?</legend>
      <div class="checks">
        <?php foreach (Kvkk::CHANNELS as $k => $l): ?>
          <label><input type="checkbox" name="channels[]" value="<?= e($k) ?>" data-group-label="Toplama yolları"<?= $has('channels', $k) ? ' checked' : '' ?>> <span><?= e($l) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label>Toplama notu <small class="muted">(isteğe bağlı)</small><input name="collection_note" value="<?= e($v('collection_note')) ?>" maxlength="500" placeholder="İşe giriş formu ve e-Devlet belgeleri"></label>
    <label class="check"><input type="checkbox" name="automated_decision" value="1" data-label="Otomatik karar"<?= $v('automated_decision') ? ' checked' : '' ?>> Kişi hakkında yalnızca bir sistemin verdiği karar var (puanlama, otomatik ret gibi)</label>
  </fieldset>

  <fieldset class="step" data-title="Veriler">
    <legend>3. Hangi veriler kullanılıyor, dayanağı ne?</legend>
    <p class="step-help">Kullanılan her veri türü için kanundaki dayanağı (hukuki sebep) seçin. Boş bırakılan tür kullanılmıyor sayılır. "Özel" işaretli türler (sağlık, din, biyometrik…) yalnızca m.6 sebeplerine dayanabilir. Açık rıza seçerseniz ayrıca bir açık rıza metni gerekir.</p>
    <div class="table-wrap">
      <table class="list compact data-grid">
        <thead><tr><th>Veri türü</th><th>Dayanak</th><th>Not</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): $id = (int) $c['id']; $cur = (string) (($in['data'] ?? [])[$id] ?? ''); ?>
          <tr class="<?= (int) $c['special'] ? 'special' : '' ?><?= $cur !== '' ? ' on' : '' ?>">
            <td><?= e($c['name']) ?><?= (int) $c['special'] ? ' <span class="chip special">özel</span>' : '' ?>
              <?= $c['examples'] ? '<div class="muted small">' . e($c['examples']) . '</div>' : '' ?></td>
            <td><select name="data[<?= $id ?>]" data-label="<?= e($c['name']) ?>" data-review="nonempty"><?= options((int) $c['special'] ? Kvkk::BASES_SPECIAL : Kvkk::BASES_GENERAL, $cur, '— kullanılmıyor —') ?></select></td>
            <td><input name="data_note[<?= $id ?>]" value="<?= e((($in['data_note'] ?? [])[$id] ?? '')) ?>" maxlength="300" data-review="skip" aria-label="<?= e($c['name']) ?> notu"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </fieldset>

  <fieldset class="step" data-title="Paylaşım">
    <legend>4. Veriler kimlerle paylaşılıyor?</legend>
    <?php if (!$recipients): ?>
      <p class="muted">Kayıtlı alıcı yok. Veriler kimseyle paylaşılmıyorsa bu adımı geçin; paylaşılıyorsa önce <a href="/recipients/new">alıcı ekleyin</a>.</p>
    <?php else: ?>
      <p class="step-help">Verinin gönderildiği kurum ve firmaları seçin (muhasebe bürosu, bordro firması, SGK…). Her biri için neden gönderildiğini yazın; aydınlatma metninde görünür. Kimseyle paylaşılmıyorsa bu adımı geçin.</p>
      <div class="table-wrap">
        <table class="list compact rcp-grid">
          <thead><tr><th></th><th>Alıcı</th><th>Ülke</th><th>Neden gönderiliyor?</th></tr></thead>
          <tbody>
          <?php foreach ($recipients as $r): $id = (int) $r['id']; ?>
            <tr>
              <td><input type="checkbox" name="recipients[]" value="<?= $id ?>" data-group-label="Alıcılar" aria-label="<?= e($r['name']) ?>"<?= $has('recipients', $id) ? ' checked' : '' ?>></td>
              <td><?= e($r['name']) ?><div class="muted small"><?= e($r['recipient_group']) ?> · <?= e(Kvkk::RECIPIENT_ROLES[$r['role']]) ?></div></td>
              <td class="small"><?= e(Kvkk::country($r['country'])) ?></td>
              <td><input type="text" name="recipient_purpose[<?= $id ?>]" value="<?= e((($in['recipient_purpose'] ?? [])[$id] ?? '')) ?>" maxlength="500" data-label="<?= e($r['name']) ?>" data-review="nonempty" aria-label="<?= e($r['name']) ?> için aktarım amacı"></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </fieldset>

  <fieldset class="step" data-title="Saklama">
    <legend>5. Ne kadar, nerede saklanıyor?</legend>
    <div class="row">
      <label>En fazla: yıl <input type="number" name="retention_years" min="0" max="100" value="<?= e($v('retention_years')) ?>" data-label="Saklama (yıl)"></label>
      <label>ay <input type="number" name="retention_months" min="0" max="11" value="<?= e($v('retention_months')) ?>" data-label="Saklama (ay)"></label>
      <label>Süre ne zaman başlar? <input name="retention_trigger" value="<?= e($v('retention_trigger')) ?>" maxlength="200" placeholder="İş ilişkisinin sona ermesi"></label>
      <label>Süre dolunca <select name="disposal_method"><?= options(Kvkk::DISPOSAL_METHODS, (string) $v('disposal_method'), 'Seçin') ?></select></label>
    </div>
    <label>Bu süre nereden geliyor? <small class="muted">(kanun maddesi ya da zamanaşımı)</small><input name="retention_basis" value="<?= e($v('retention_basis')) ?>" maxlength="500" placeholder="4857 sayılı İş Kanunu m.75; 6098 sayılı TBK m.146 (10 yıllık zamanaşımı)"></label>
    <fieldset>
      <legend>Hangi ortamlarda tutuluyor?</legend>
      <?php if (!$systems): ?><p class="muted"><a href="/systems/new">Kayıt ortamı ekleyin</a> (ör. bordro yazılımı, arşiv dolabı).</p><?php else: ?>
      <div class="checks">
        <?php foreach ($systems as $s): ?>
          <label><input type="checkbox" name="systems[]" value="<?= (int) $s['id'] ?>" data-group-label="Kayıt ortamları"<?= $has('systems', $s['id']) ? ' checked' : '' ?>> <span><?= e($s['name']) ?> <small class="muted"><?= e(Kvkk::MEDIA[$s['medium']]) ?></small></span></label>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </fieldset>
  </fieldset>

  <fieldset class="step" data-title="Tedbirler">
    <legend>6. Veriler nasıl korunuyor?</legend>
    <p class="step-help">Alınan idari ve teknik tedbirleri seçin. Özel nitelikli veri kullanılıyorsa "özel" işaretli tedbirlerden en az biri seçilmeli (Kurul'un 2018/10 sayılı kararı).</p>
    <?php foreach (Kvkk::MEASURE_KINDS as $kind => $label): ?>
      <fieldset>
        <legend><?= e($label) ?></legend>
        <div class="checks">
          <?php foreach ($measures as $m): if ($m['kind'] !== $kind) continue; ?>
            <label><input type="checkbox" name="measures[]" value="<?= (int) $m['id'] ?>" data-group-label="Tedbirler"<?= $has('measures', $m['id']) ? ' checked' : '' ?>> <span><?= e($m['name']) ?><?= (int) $m['special'] ? ' <span class="chip special">özel</span>' : '' ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endforeach; ?>
  </fieldset>

  <fieldset class="step step-review" data-title="Özet">
    <legend>7. Kontrol edin</legend>
    <p class="step-help">Faaliyet taslak olarak kaydedilir. Eksik kalan bir şey varsa faaliyet sayfasında listelenir; tamamlayınca yürürlüğe alabilirsiniz.</p>
    <dl data-review></dl>
  </fieldset>

  <div class="actions">
    <button class="btn btn-primary" data-step-submit><?= $isNew ? 'Taslak olarak kaydet' : 'Güncelle' ?></button>
    <a class="btn btn-ghost" href="<?= $isNew ? '/activities' : '/activities/' . e($a['code']) ?>">Vazgeç</a>
  </div>
</form>
