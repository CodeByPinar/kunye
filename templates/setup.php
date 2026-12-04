<?php
$val = static fn (string $k, string $d = '') => setting($k, $d);
$deptText = implode("\n", $depts ?: ['İnsan Kaynakları', 'Muhasebe', 'Bilgi İşlem', 'Satış']);
?>
<div class="page-head"><div><h1>Hoş geldiniz</h1>
  <p class="muted">Künye'yi kurumunuza göre ayarlamak için dört kısa adım. Hepsi sonradan Ayarlar sayfasından değiştirilebilir.</p></div></div>

<form method="post" action="/setup" class="stack" data-stepper data-extra-steps="İlk faaliyet">
  <?= csrf_field() ?>

  <fieldset class="step" data-title="Kurum">
    <legend>1. Kurumunuz</legend>
    <p class="step-help">Kanunda "veri sorumlusu" denen taraf sizsiniz. Bu bilgiler aydınlatma metinlerinin başına ve başvurulara verilen yanıtlara girer.</p>
    <label>Unvan <input name="org_name" value="<?= e($val('org_name')) ?>" required maxlength="200" placeholder="Örnek Lojistik A.Ş."></label>
    <label>Adres <input name="org_address" value="<?= e($val('org_address')) ?>" required maxlength="400" placeholder="Mahalle, cadde, no, posta kodu, ilçe/il"></label>
    <div class="row">
      <label>MERSİS numarası <small class="muted">(isteğe bağlı)</small><input name="org_mersis" value="<?= e($val('org_mersis')) ?>" maxlength="40"></label>
      <label>VERBİS kayıt numarası <small class="muted">(varsa)</small><input name="verbis_no" value="<?= e($val('verbis_no')) ?>" maxlength="40"></label>
    </div>
  </fieldset>

  <fieldset class="step" data-title="İletişim">
    <legend>2. Kişiler size nasıl ulaşacak?</legend>
    <p class="step-help">Aydınlatma metinlerinin "Haklarınız" bölümünde, kişilerin başvuru yapabileceği adresler olarak görünür. En az birini doldurun.</p>
    <div class="row">
      <label>Başvuru e-posta adresi <input type="email" name="org_email" value="<?= e($val('org_email')) ?>" maxlength="120" placeholder="kvkk@kurum.com.tr"></label>
      <label>KEP adresi <input name="org_kep" value="<?= e($val('org_kep')) ?>" maxlength="120" placeholder="kurum@hs01.kep.tr"></label>
    </div>
    <div class="row">
      <label>Telefon <input name="org_phone" value="<?= e($val('org_phone')) ?>" maxlength="40"></label>
      <label>Web sitesi <input name="org_web" value="<?= e($val('org_web')) ?>" maxlength="200" placeholder="https://kurum.com.tr"></label>
    </div>
    <label>KVKK'dan sorumlu kişi <small class="muted">(irtibat kişisi, isteğe bağlı)</small><input name="org_contact" value="<?= e($val('org_contact')) ?>" maxlength="200" placeholder="Ad Soyad, unvan"></label>
  </fieldset>

  <fieldset class="step" data-title="Birimler">
    <legend>3. Birimleriniz</legend>
    <p class="step-help">Her satıra bir birim yazın. Faaliyetler birimlere göre gruplanır ve envanter birim bazında raporlanır.</p>
    <label>Birimler <textarea name="departments" rows="7" data-label="Birimler"><?= e($deptText) ?></textarea></label>
  </fieldset>

  <fieldset class="step" data-title="Süreler">
    <legend>4. Süreler ve güvenlik</legend>
    <p class="step-help">Önerilen değerler hazır; emin değilseniz değiştirmeyin.</p>
    <div class="row">
      <label>Periyodik imha kaç ayda bir? <small class="muted">(en fazla 6, Yönetmelik m.11)</small><input type="number" name="disposal_interval_months" min="1" max="6" value="<?= e($val('disposal_interval_months', '6')) ?>" required></label>
      <label>Faaliyetler kaç ayda bir gözden geçirilsin? <input type="number" name="review_months" min="1" max="36" value="<?= e($val('review_months', '12')) ?>" required></label>
      <label>Başvurunun son gününe kaç gün kala uyarılsın? <input type="number" name="request_warn_days" min="0" max="30" value="<?= e($val('request_warn_days', '7')) ?>" required></label>
    </div>
    <label class="check"><input type="checkbox" name="require_2fa" value="1" data-label="İki adımlı doğrulama zorunlu"<?= $val('require_2fa', '0') === '1' ? ' checked' : '' ?>> Yönetici ve onaylayıcılar için iki adımlı doğrulama (telefondaki doğrulama uygulaması) zorunlu olsun</label>
  </fieldset>

  <fieldset class="step step-review" data-title="Özet">
    <legend>5. Kontrol edin</legend>
    <p class="step-help">Kaydedince ilk işleme faaliyetinizi eklemeye geçersiniz. Önerilen sıra: kayıt ortamları ve alıcılar, sonra faaliyetler, sonra aydınlatma metinleri.</p>
    <dl data-review></dl>
  </fieldset>

  <div class="actions"><button class="btn btn-primary" data-step-submit>Kurulumu tamamla</button></div>
</form>
