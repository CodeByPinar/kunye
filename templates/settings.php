<div class="page-head"><div><h1>Ayarlar</h1>
  <p class="muted">Veri sorumlusu bilgileri aydınlatma metinlerine, yanıt yazılarına ve politikaya girer. Değişiklik, onaylı metinleri değiştirmez; bir sonraki sürümde yansır.</p></div></div>

<form method="post" action="/settings" class="stack">
  <?= csrf_field() ?>
  <section class="card stack">
    <h2>Veri sorumlusu</h2>
    <?php foreach (array_chunk($fields, 3, true) as $chunk): ?>
      <div class="row">
        <?php foreach ($chunk as $k => [$label, $max]): ?>
          <label><?= e($label) ?> <input name="<?= e($k) ?>" value="<?= e(setting($k)) ?>" maxlength="<?= (int) $max ?>"<?= $k === 'org_name' ? ' required' : '' ?>></label>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <label>Başvuru yöntemi paragrafı <small class="muted">(boş = adres, KEP ve e-postadan standart paragraf üretilir)</small>
      <textarea name="apply_note" rows="3" maxlength="2000"><?= e(setting('apply_note')) ?></textarea></label>
  </section>

  <section class="card stack">
    <h2>Süreler</h2>
    <div class="row">
      <label>Periyodik imha aralığı (ay, en fazla 6) <input type="number" name="disposal_interval_months" min="1" max="6" value="<?= e(setting('disposal_interval_months', '6')) ?>" required></label>
      <label>Faaliyet gözden geçirme aralığı (ay) <input type="number" name="review_months" min="1" max="36" value="<?= e(setting('review_months', '12')) ?>" required></label>
      <label>Başvuru uyarısı (son güne kalan gün) <input type="number" name="request_warn_days" min="0" max="30" value="<?= e(setting('request_warn_days', '7')) ?>" required></label>
    </div>
  </section>

  <section class="card stack">
    <h2>Güvenlik</h2>
    <label class="check"><input type="checkbox" name="require_2fa" value="1"<?= setting('require_2fa', '0') === '1' ? ' checked' : '' ?>>
      Yönetici ve onaylayıcılar için iki aşamalı doğrulama zorunlu</label>
  </section>

  <div><button class="btn btn-primary">Kaydet</button></div>
</form>
