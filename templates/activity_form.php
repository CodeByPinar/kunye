<?php
use Kunye\Kvkk;
$isNew = $a === null;
$v = static fn (string $k, $d = '') => $in[$k] ?? $d;
$has = static fn (string $k, $id): bool => in_array((string) $id, array_map('strval', (array) ($in[$k] ?? [])), true);
$action = $isNew ? '/activities' : '/activities/' . e($a['code']);
?>
<p class="crumbs"><a href="/activities">İşleme envanteri</a><?= $isNew ? '' : ' / <a href="/activities/' . e($a['code']) . '">' . e($a['code']) . '</a>' ?></p>
<div class="page-head"><div><h1><?= e($title) ?></h1>
  <p class="muted">Faaliyet taslak olarak kaydedilir. Yürürlükteki faaliyette veri, alıcı ya da kanal değişirse bağlı aydınlatma metni güncel sayılmaz.</p></div></div>

<form method="post" action="<?= $action ?>" class="stack">
  <?= csrf_field() ?>
  <section class="card stack">
    <h2>Faaliyet</h2>
    <div class="row">
      <label>Ad <input name="name" value="<?= e($v('name')) ?>" required maxlength="200" placeholder="Çalışan özlük dosyası yönetimi"></label>
      <label>Birim <select name="department_id" required><?= options(id_map($depts), (string) $v('department_id'), 'Seçin') ?></select></label>
      <label>Süreç sahibi <select name="owner_user_id"><?= user_options(id_or_null($v('owner_user_id'))) ?></select></label>
    </div>
    <label>İşleme amacı <small class="muted">(aydınlatma metnine bu cümle girer; açık ve belirli yazın)</small>
      <textarea name="purpose" rows="2" required><?= e($v('purpose')) ?></textarea></label>
    <label>Süreç açıklaması <small class="muted">(iç kullanım)</small><textarea name="description" rows="2"><?= e($v('description')) ?></textarea></label>
    <fieldset>
      <legend>Toplama yöntemi</legend>
      <div class="checks">
        <?php foreach (Kvkk::CHANNELS as $k => $l): ?>
          <label><input type="checkbox" name="channels[]" value="<?= e($k) ?>"<?= $has('channels', $k) ? ' checked' : '' ?>> <span><?= e($l) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="row">
      <label>Toplama notu <input name="collection_note" value="<?= e($v('collection_note')) ?>" maxlength="500" placeholder="İşe giriş formu ve e-Devlet belgeleri"></label>
      <label class="check"><input type="checkbox" name="automated_decision" value="1"<?= $v('automated_decision') ? ' checked' : '' ?>> Münhasıran otomatik sistemlerle analiz ve karar var (puanlama, profil)</label>
    </div>
  </section>

  <section class="card">
    <h2>Veri kategorileri ve hukuki sebepler</h2>
    <p class="muted small">İşlenen her kategori için hukuki sebebi seçin; boş bırakılan kategori işlenmiyor sayılır. Özel nitelikli kategoriler yalnızca KVKK m.6/3, diğerleri yalnızca m.5 sebeplerine dayanabilir. Açık rıza seçilirse ayrı bir açık rıza metni gerekir.</p>
    <div class="table-wrap">
      <table class="list compact data-grid">
        <thead><tr><th>Kategori</th><th>Hukuki sebep</th><th>Not</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): $id = (int) $c['id']; $cur = (string) (($in['data'] ?? [])[$id] ?? ''); ?>
          <tr class="<?= (int) $c['special'] ? 'special' : '' ?><?= $cur !== '' ? ' on' : '' ?>">
            <td><?= e($c['name']) ?><?= (int) $c['special'] ? ' <span class="chip special">özel</span>' : '' ?>
              <?= $c['examples'] ? '<div class="muted small">' . e($c['examples']) . '</div>' : '' ?></td>
            <td><select name="data[<?= $id ?>]"><?= options((int) $c['special'] ? Kvkk::BASES_SPECIAL : Kvkk::BASES_GENERAL, $cur, '— işlenmiyor —') ?></select></td>
            <td><input name="data_note[<?= $id ?>]" value="<?= e((($in['data_note'] ?? [])[$id] ?? '')) ?>" maxlength="300"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h2>İlgili kişi grupları</h2>
    <div class="checks">
      <?php foreach ($subjects as $g): ?>
        <label><input type="checkbox" name="subjects[]" value="<?= (int) $g['id'] ?>"<?= $has('subjects', $g['id']) ? ' checked' : '' ?>> <span><?= e($g['name']) ?></span></label>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <h2>Aktarımlar</h2>
    <?php if (!$recipients): ?>
      <p class="muted">Kayıtlı alıcı yok. <a href="/recipients/new">Alıcı ekleyin</a>, sonra bu faaliyete bağlayın.</p>
    <?php else: ?>
      <p class="muted small">Seçilen her alıcı için aktarım amacını yazın; aydınlatma metninde alıcı grubuyla birlikte görünür.</p>
      <div class="table-wrap">
        <table class="list compact rcp-grid">
          <thead><tr><th></th><th>Alıcı</th><th>Ülke</th><th>Aktarım amacı</th></tr></thead>
          <tbody>
          <?php foreach ($recipients as $r): $id = (int) $r['id']; ?>
            <tr>
              <td><input type="checkbox" name="recipients[]" value="<?= $id ?>" aria-label="<?= e($r['name']) ?>"<?= $has('recipients', $id) ? ' checked' : '' ?>></td>
              <td><?= e($r['name']) ?><div class="muted small"><?= e($r['recipient_group']) ?> · <?= e(Kvkk::RECIPIENT_ROLES[$r['role']]) ?></div></td>
              <td class="small"><?= e(Kvkk::country($r['country'])) ?></td>
              <td><input type="text" name="recipient_purpose[<?= $id ?>]" value="<?= e((($in['recipient_purpose'] ?? [])[$id] ?? '')) ?>" maxlength="500"></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card stack">
    <h2>Saklama ve imha</h2>
    <div class="row">
      <label>Azami saklama: yıl <input type="number" name="retention_years" min="0" max="100" value="<?= e($v('retention_years')) ?>"></label>
      <label>ay <input type="number" name="retention_months" min="0" max="11" value="<?= e($v('retention_months')) ?>"></label>
      <label>Sürenin başlangıcı <input name="retention_trigger" value="<?= e($v('retention_trigger')) ?>" maxlength="200" placeholder="İş ilişkisinin sona ermesi"></label>
      <label>İmha yöntemi <select name="disposal_method"><?= options(Kvkk::DISPOSAL_METHODS, (string) $v('disposal_method'), 'Seçin') ?></select></label>
    </div>
    <label>Saklama süresinin dayanağı <input name="retention_basis" value="<?= e($v('retention_basis')) ?>" maxlength="500" placeholder="4857 sayılı İş Kanunu m.75; 6098 sayılı TBK m.146 (10 yıllık zamanaşımı)"></label>
  </section>

  <section class="card">
    <h2>Kayıt ortamları</h2>
    <?php if (!$systems): ?><p class="muted"><a href="/systems/new">Kayıt ortamı ekleyin.</a></p><?php else: ?>
    <div class="checks">
      <?php foreach ($systems as $s): ?>
        <label><input type="checkbox" name="systems[]" value="<?= (int) $s['id'] ?>"<?= $has('systems', $s['id']) ? ' checked' : '' ?>> <span><?= e($s['name']) ?> <small class="muted"><?= e(Kvkk::MEDIA[$s['medium']]) ?></small></span></label>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>İdari ve teknik tedbirler</h2>
    <p class="muted small">Özel nitelikli veri işleniyorsa “özel” işaretli tedbirlerden en az biri seçilmeli (Kurul'un 2018/10 sayılı kararı).</p>
    <?php foreach (Kvkk::MEASURE_KINDS as $kind => $label): ?>
      <fieldset>
        <legend><?= e($label) ?></legend>
        <div class="checks">
          <?php foreach ($measures as $m): if ($m['kind'] !== $kind) continue; ?>
            <label><input type="checkbox" name="measures[]" value="<?= (int) $m['id'] ?>"<?= $has('measures', $m['id']) ? ' checked' : '' ?>> <span><?= e($m['name']) ?><?= (int) $m['special'] ? ' <span class="chip special">özel</span>' : '' ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endforeach; ?>
  </section>

  <div class="actions">
    <button class="btn btn-primary"><?= $isNew ? 'Kaydet' : 'Güncelle' ?></button>
    <a class="btn" href="<?= $isNew ? '/activities' : '/activities/' . e($a['code']) ?>">Vazgeç</a>
  </div>
</form>
