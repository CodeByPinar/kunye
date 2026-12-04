<?php use Kunye\Kvkk; ?>
<p class="crumbs"><a href="/requests">Başvurular</a></p>
<div class="page-head"><div><h1>Yeni başvuru</h1>
  <p class="muted">Bir kişi, kurumunuzun kendisi hakkında tuttuğu verileri sorduğunda ya da silinmesini, düzeltilmesini istediğinde buraya kaydedin. Yanıt en geç 30 gün içinde verilmelidir; son gün kayıtla birlikte hesaplanır.</p></div></div>

<form method="post" action="/requests" class="stack" data-stepper>
  <?= csrf_field() ?>

  <fieldset class="step" data-title="Başvuru">
    <legend>1. Başvuru ne zaman, nasıl geldi?</legend>
    <div class="row">
      <label>Alındığı zaman <small class="muted">(30 gün buradan sayılır)</small><input type="datetime-local" name="received_at" value="<?= e(date('Y-m-d\TH:i')) ?>" required></label>
      <label>Nasıl geldi? <select name="channel" required><?= options(Kvkk::REQUEST_CHANNELS, null, 'Seçin') ?></select></label>
      <label>Başvuran kim? <select name="subject_group_id"><?= options(id_map($subjects), null, 'Bilinmiyor') ?></select></label>
    </div>
    <details class="help-box">
      <summary>Hangi başvurular geçerli?</summary>
      <p>Başvuru yazılı olarak, KEP ile, güvenli elektronik ya da mobil imzayla veya kişinin sizde kayıtlı e-posta adresinden yapılır. Başvuruda ad, soyad, T.C. kimlik numarası (yabancılarda uyruk ve pasaport numarası), tebligat adresi ve talep bulunur (Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ).</p>
    </details>
  </fieldset>

  <fieldset class="step" data-title="Başvuran">
    <legend>2. Başvuran ve sorumlu</legend>
    <div class="row">
      <label>Başvuranın adı soyadı <input name="applicant_name" required maxlength="160"></label>
      <label>Yanıt nereye gönderilecek? <small class="muted">(posta adresi, e-posta ya da KEP)</small><input name="applicant_contact" required maxlength="200"></label>
    </div>
    <label>Başvuruyla kim ilgilenecek? <select name="handler_user_id"><?= user_options(null) ?></select></label>
    <p class="muted small">T.C. kimlik numarası gibi kimlik bilgilerini buraya yazmayın. Kimliğin nasıl doğrulandığını başvuru sayfasında kaydedersiniz.</p>
  </fieldset>

  <fieldset class="step" data-title="Talep" data-need-checked='input[name="rights[]"]' data-need-message="Başvuranın ne istediğini seçin (en az bir hak).">
    <legend>3. Başvuran ne istiyor?</legend>
    <p class="step-help">Başvurudaki talepleri işaretleyin (KVKK m.11/1). Birden fazla seçilebilir.</p>
    <div class="checks checks-tall">
      <?php foreach (Kvkk::RIGHTS as $k => $l): ?>
        <label><input type="checkbox" name="rights[]" value="<?= e($k) ?>" data-group-label="Talep edilen haklar"> <span><b><?= e(Kvkk::RIGHT_LETTERS[$k]) ?>)</b> <?= e($l) ?></span></label>
      <?php endforeach; ?>
    </div>
    <label>Talebin özeti <textarea name="description" rows="4" required placeholder="Eski çalışan; özlük dosyasındaki sağlık raporlarının silinmesini istiyor."></textarea></label>
  </fieldset>

  <fieldset class="step step-review" data-title="Özet">
    <legend>4. Kontrol edin</legend>
    <dl data-review></dl>
  </fieldset>

  <div class="actions">
    <button class="btn btn-primary" data-step-submit>Başvuruyu kaydet</button>
    <a class="btn btn-ghost" href="/requests">Vazgeç</a>
  </div>
</form>
