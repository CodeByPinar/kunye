<?php
use Kunye\Auth;
use Kunye\Kvkk;
$isNew = $s === null;
$v = static fn (string $k, $d = '') => $s[$k] ?? $d;
$canEdit = Auth::can('edit');
?>
<p class="crumbs"><a href="/systems">Kayıt ortamları</a></p>
<div class="page-head"><div><h1><?= e($title) ?></h1></div></div>

<div class="grid-2 wide-left">
  <section class="card">
    <form method="post" action="<?= $isNew ? '/systems' : '/systems/' . e($s['code']) ?>" class="stack">
      <?= csrf_field() ?>
      <fieldset class="stack"<?= $canEdit ? '' : ' disabled' ?>>
        <div class="row">
          <label>Ad <input name="name" value="<?= e($v('name')) ?>" required maxlength="160" placeholder="İK yazılımı (bulut)"></label>
          <label>Tür <select name="medium" required><?= options(Kvkk::MEDIA, $v('medium', 'electronic')) ?></select></label>
        </div>
        <div class="row">
          <label>Konum <input name="location" value="<?= e($v('location')) ?>" maxlength="200" placeholder="Merkez ofis arşiv odası / AWS eu-central-1"></label>
          <label>Sorumlu <select name="owner_user_id"><?= user_options(id_or_null($v('owner_user_id'))) ?></select></label>
          <label>Beyan varlık kodu <input name="asset_code" value="<?= e($v('asset_code')) ?>" maxlength="20" placeholder="VRL-2026-0001"></label>
        </div>
        <label>Açıklama <textarea name="description" rows="3"><?= e($v('description')) ?></textarea></label>
        <?php if (!$isNew): ?>
          <label class="check"><input type="checkbox" name="is_active" value="1"<?= (int) $v('is_active', 1) ? ' checked' : '' ?>> Kullanımda</label>
        <?php endif; ?>
        <?php if ($canEdit): ?>
        <div class="actions">
          <button class="btn btn-primary"><?= $isNew ? 'Kaydet' : 'Güncelle' ?></button>
          <a class="btn" href="/systems">Vazgeç</a>
        </div>
        <?php endif; ?>
      </fieldset>
    </form>
  </section>
  <?php if (!$isNew): ?>
  <section class="card">
    <h2>Bu ortamı kullanan faaliyetler</h2>
    <?php if (!$acts): ?><p class="muted small">Bağlı faaliyet yok.</p><?php else: ?>
      <ul class="plain small">
        <?php foreach ($acts as $a): ?><li><a class="code" href="/activities/<?= e($a['code']) ?>"><?= e($a['code']) ?></a> <?= e($a['name']) ?> <?= status_badge('activity', $a['status']) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
