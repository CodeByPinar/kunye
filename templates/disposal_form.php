<?php use Kunye\Kvkk; ?>
<p class="crumbs"><a href="/disposal">İmha kayıtları</a></p>
<div class="page-head"><div><h1>Yeni imha işlemi</h1>
  <p class="muted">Önce işlemi planlayın, sonra imha edilen verileri kalem kalem ekleyin. En az bir kalemi olan işlem tamamlanabilir.</p></div></div>

<section class="card">
  <form method="post" action="/disposal" class="stack">
    <?= csrf_field() ?>
    <div class="row">
      <label>Tür <select name="kind" required><?= options(Kvkk::DISPOSAL_KINDS, $kind) ?></select></label>
      <label>Planlanan tarih <input type="date" name="planned_date" value="<?= e($defaults['planned_date']) ?>" required></label>
    </div>
    <fieldset>
      <legend>Periyodik imhada kapsanan dönem</legend>
      <div class="row">
        <label>Başlangıç <input type="date" name="period_start" value="<?= e($defaults['period_start']) ?>"></label>
        <label>Bitiş <input type="date" name="period_end" value="<?= e($defaults['period_end']) ?>"></label>
      </div>
      <p class="muted small">Bu dönemde saklama süresi dolan veriler imha edilir. Son periyodik imhadan bu yana geçen dönem önerildi.</p>
    </fieldset>
    <label>Başvuru kodu <small class="muted">(başvuru üzerine imhada)</small><input name="request_code" value="<?= e($request) ?>" maxlength="20" placeholder="BSV-2026-0001"></label>
    <label>Not <textarea name="note" rows="2"></textarea></label>
    <div class="actions">
      <button class="btn btn-primary">Planla</button>
      <a class="btn" href="/disposal">Vazgeç</a>
    </div>
  </form>
</section>
