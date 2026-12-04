<div class="auth">
  <aside class="auth-hero">
    <div class="brand-line"><span class="brand-mark">K</span> Künye</div>
    <div>
      <h2>KVKK kayıtları</h2>
      <p>İşleme envanteri, aydınlatma ve açık rıza metinleri, ilgili kişi başvuruları ve imha kayıtları.</p>
    </div>
    <ul class="auth-points">
      <li><?= icon('list') ?><span><b>İşleme envanteri</b>Veri kategorisi, hukuki sebep, alıcı, saklama süresi. VERBİS düzeninde CSV.</span></li>
      <li><?= icon('doc') ?><span><b>Aydınlatma metni envanterden üretilir</b>Onaylı sürüm değiştirilemez; SHA-256 özeti saklanır.</span></li>
      <li><?= icon('clock') ?><span><b>Süreler</b>Başvuruda 30 gün, standart sözleşme bildiriminde 5 iş günü, periyodik imhada 6 ay.</span></li>
    </ul>
    <p class="auth-foot"><?= e(setting('org_name')) ?> · Künye <?= e(KUNYE_VERSION) ?></p>
  </aside>
  <div class="login-card">
    <div class="login-head">
      <div>
        <h1>Giriş yap</h1>
        <p class="muted">Kurum hesabınızla devam edin.</p>
      </div>
    </div>
    <form method="post" action="/login" class="stack">
      <?= csrf_field() ?>
      <label>E-posta <input type="email" name="email" required autocomplete="username" autofocus placeholder="ad.soyad@kurum.com.tr"></label>
      <label>Parola <input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-primary">Giriş yap</button>
    </form>
  </div>
</div>
