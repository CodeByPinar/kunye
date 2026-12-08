<?php
use Kunye\Kvkk;
$old = $_SESSION['basvuru_old'] ?? [];
unset($_SESSION['basvuru_old']);
$o = static fn (string $k): string => e(is_string($old[$k] ?? null) ? $old[$k] : '');
$oldRights = is_array($old['rights'] ?? null) ? $old['rights'] : [];
?>
<article class="card stack">
  <header>
    <p class="muted small"><?= e(setting('org_name')) ?></p>
    <h1>Kişisel verilerinize ilişkin başvuru</h1>
    <p>Bu formla, 6698 sayılı Kişisel Verilerin Korunması Kanunu'nun 11. maddesindeki haklarınızı kullanmak için başvurabilirsiniz. Başvurunuz en geç 30 gün içinde yanıtlanır.<?php if ($notice): ?> Verilerinizin nasıl işlendiğini <a href="/p/<?= e($notice['code']) ?>"><?= e($notice['title']) ?></a> metninde okuyabilirsiniz.<?php endif; ?></p>
  </header>

  <?php foreach (take_flashes() as $f): ?><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div><?php endforeach; ?>

  <form method="post" action="/basvuru" class="stack public-form">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>Web sitesi <input name="website" tabindex="-1" autocomplete="off"></label></div>

    <fieldset>
      <legend>Kimlik ve iletişim</legend>
      <div class="row">
        <label>Ad soyad <input name="applicant_name" value="<?= $o('applicant_name') ?>" required maxlength="160" autocomplete="name"></label>
        <label>T.C. kimlik numarası <small class="muted">(yabancıysanız pasaport numarası)</small>
          <input name="applicant_id_no" required maxlength="20" inputmode="numeric" autocomplete="off"></label>
      </div>
      <label class="check"><input type="checkbox" name="foreign" value="1"<?= !empty($old['foreign']) ? ' checked' : '' ?>> T.C. vatandaşı değilim</label>
      <label data-show-when="foreign=1">Uyruk <input name="nationality" value="<?= $o('nationality') ?>" maxlength="60" required></label>
      <label>Tebligata esas adres <textarea name="applicant_contact" rows="2" required maxlength="200" autocomplete="street-address"><?= $o('applicant_contact') ?></textarea></label>
      <div class="row">
        <label>E-posta <input type="email" name="applicant_email" value="<?= $o('applicant_email') ?>" required maxlength="190" autocomplete="email"></label>
        <label>Telefon <small class="muted">(isteğe bağlı)</small><input type="tel" name="applicant_phone" value="<?= $o('applicant_phone') ?>" maxlength="40" autocomplete="tel"></label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Talebiniz</legend>
      <p class="label">Hangi hakkınızı kullanmak istiyorsunuz? <small class="muted">(birden fazla seçebilirsiniz)</small></p>
      <div class="checks">
        <?php foreach (Kvkk::RIGHTS as $k => $l): ?>
          <label><input type="checkbox" name="rights[]" value="<?= e($k) ?>"<?= in_array($k, $oldRights, true) ? ' checked' : '' ?>> <span><b><?= e(Kvkk::RIGHT_LETTERS[$k]) ?>)</b> <?= e($l) ?></span></label>
        <?php endforeach; ?>
      </div>
      <label>Açıklama <small class="muted">(hangi ilişki kapsamında: müşteri, çalışan, aday… ve ne istediğiniz)</small>
        <textarea name="description" rows="5" required maxlength="5000"><?= $o('description') ?></textarea></label>
    </fieldset>

    <label class="check"><input type="checkbox" name="confirm" value="1" required> Bilgilerin doğru olduğunu ve başvurunun bana ait olduğunu onaylıyorum.</label>
    <p class="muted small">Kimlik numaranız yalnızca kimliğinizi doğrulamak için kullanılır ve başvurunuz sonuçlandığında silinir. Yanıt vermeden önce kimliğinizi doğrulamak için sizinle iletişime geçilebilir. Başvurunuzu yazılı olarak ya da KEP ile de yapabilirsiniz.</p>
    <div><button class="btn btn-primary">Başvuruyu gönder</button></div>
  </form>
</article>
