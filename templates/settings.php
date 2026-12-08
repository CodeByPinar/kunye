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
    <div class="row">
      <label>Tedbirlerin yeniden değerlendirme aralığı (ay) <input type="number" name="measure_review_months" min="1" max="36" value="<?= e(setting('measure_review_months', '12')) ?>" required></label>
      <label>Hatırlatma günleri <small class="muted">(son tarihten kaç gün önce e-posta gitsin; virgülle)</small>
        <input name="reminder_days" value="<?= e(setting('reminder_days', '14,7,1')) ?>" maxlength="40" pattern="[0-9, ]*"></label>
    </div>
    <p class="muted small">Tarihi geçen kayıtlar her pazartesi yeniden hatırlatılır. Kişi başına günde en çok bir özet e-postası gider. Veri ihlali uyarıları bundan bağımsızdır ve hemen gider.</p>
  </section>

  <section class="card stack" id="cevrimici">
    <h2>Çevrim içi başvuru</h2>
    <input type="hidden" name="online_requests" value="0">
    <label class="check"><input type="checkbox" name="online_requests" value="1"<?= setting('online_requests', '0') === '1' ? ' checked' : '' ?>>
      İlgili kişiler web üzerinden başvuru yapabilsin</label>
    <p class="muted small">Açıksa başvuru formu <a href="/basvuru"><code><?= e(Kunye\Notify::url('/basvuru')) ?></code></a> adresinde yayınlanır; bu adrese web sitenizden ve aydınlatma metinlerinden bağlantı verin. Gelen başvuru "kimlik doğrulanmadı" olarak kaydedilir ve ekibe e-posta gider. Aynı bağlantıdan saatte en fazla <?= Kunye\Requests::ONLINE_PER_HOUR ?>, günde en fazla <?= Kunye\Requests::ONLINE_PER_DAY ?> başvuru kabul edilir.</p>
  </section>

  <section class="card stack">
    <h2>Güvenlik</h2>
    <label class="check"><input type="checkbox" name="require_2fa" value="1"<?= setting('require_2fa', '0') === '1' ? ' checked' : '' ?>>
      Yönetici ve onaylayıcılar için iki aşamalı doğrulama zorunlu</label>
  </section>

  <div><button class="btn btn-primary">Kaydet</button></div>
</form>

<section class="card stack" id="eposta">
  <div class="section-head"><h2>E-posta</h2>
    <span class="badge <?= $transport === 'off' ? 't-muted' : 't-ok' ?>"><?= e(['off' => 'Kapalı', 'log' => 'Yalnızca günlüğe yazıyor', 'smtp' => 'SMTP'][$transport]) ?></span></div>
  <p class="muted small">E-posta ayarları sunucudaki <code>/etc/kunye/config.php</code> dosyasındadır; parola veritabanında tutulmaz. E-posta kapalıyken uyarılar yalnızca panelde görünür.</p>
  <?php if ($transport !== 'off'): ?>
    <form method="post" action="/settings/mail-test"><?= csrf_field() ?><button class="btn">Kendime deneme e-postası gönder</button></form>
  <?php endif; ?>
  <?php if ($mails): ?>
  <div class="table-wrap">
    <table class="list">
      <thead><tr><th>Zaman</th><th>Tür</th><th>Alıcı</th><th>Konu</th><th>Durum</th></tr></thead>
      <tbody>
      <?php foreach ($mails as $m): ?>
        <tr><td class="small nowrap"><?= e(fmt_date($m['created_at'], true)) ?></td><td class="small"><?= e($m['kind']) ?></td>
          <td class="small"><?= e($m['recipient']) ?></td><td class="small"><?= e($m['subject']) ?></td>
          <td><span class="badge <?= ['sent' => 't-ok', 'failed' => 't-crit', 'skipped' => 't-muted'][$m['status']] ?>"><?= e(['sent' => 'Gönderildi', 'failed' => 'Başarısız', 'skipped' => 'Atlandı'][$m['status']]) ?></span>
            <?php if ($m['error']): ?><div class="muted small"><?= e($m['error']) ?></div><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
