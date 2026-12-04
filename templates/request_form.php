<?php use Kunye\Kvkk; ?>
<p class="crumbs"><a href="/requests">Başvurular</a></p>
<div class="page-head"><div><h1>Yeni başvuru</h1>
  <p class="muted">Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ: başvuru yazılı olarak, KEP ile, güvenli elektronik imza ya da mobil imza ile veya ilgili kişinin sistemde kayıtlı e-posta adresinden yapılır. Başvuruda ad, soyad, T.C. kimlik numarası (yabancılarda uyruk ve pasaport numarası), tebligat adresi ve talep konusu bulunur.</p></div></div>

<section class="card">
  <form method="post" action="/requests" class="stack">
    <?= csrf_field() ?>
    <div class="row">
      <label>Alındığı zaman <input type="datetime-local" name="received_at" value="<?= e(date('Y-m-d\TH:i')) ?>" required></label>
      <label>Kanal <select name="channel" required><?= options(Kvkk::REQUEST_CHANNELS, null, 'Seçin') ?></select></label>
      <label>İlgili kişi grubu <select name="subject_group_id"><?= options(id_map($subjects), null, 'Bilinmiyor') ?></select></label>
    </div>
    <div class="row">
      <label>Başvuru sahibi <input name="applicant_name" required maxlength="160"></label>
      <label>Yanıt adresi <small class="muted">(posta, e-posta ya da KEP)</small><input name="applicant_contact" required maxlength="200"></label>
      <label>Sorumlu <select name="handler_user_id"><?= user_options(null) ?></select></label>
    </div>
    <fieldset>
      <legend>Talep edilen haklar (KVKK m.11/1)</legend>
      <div class="checks">
        <?php foreach (Kvkk::RIGHTS as $k => $l): ?>
          <label><input type="checkbox" name="rights[]" value="<?= e($k) ?>"> <span><b><?= e(Kvkk::RIGHT_LETTERS[$k]) ?>)</b> <?= e($l) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label>Talebin özeti <textarea name="description" rows="4" required></textarea></label>
    <p class="muted small">T.C. kimlik numarası gibi kimlik bilgilerini buraya yazmayın; kimlik doğrulamasının nasıl yapıldığını başvuru sayfasında kaydedin.</p>
    <div class="actions">
      <button class="btn btn-primary">Kaydet</button>
      <a class="btn" href="/requests">Vazgeç</a>
    </div>
  </form>
</section>
