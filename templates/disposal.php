<?php
use Kunye\Auth;
use Kunye\Kvkk;
$canEdit = Auth::can('edit');
$planned = $d['status'] === 'planned';
?>
<p class="crumbs"><a href="/disposal">İmha kayıtları</a> / <?= e(Kvkk::DISPOSAL_KINDS[$d['kind']]) ?></p>
<div class="page-head">
  <div>
    <h1><span class="code"><?= e($d['code']) ?></span> <?= e(Kvkk::DISPOSAL_KINDS[$d['kind']]) ?></h1>
    <p class="muted">
      <?= $d['kind'] === 'periodic' ? 'Dönem ' . e(fmt_date($d['period_start'])) . ' – ' . e(fmt_date($d['period_end'])) . ' · ' : '' ?>
      <?= $d['request_code'] ? 'Başvuru <a href="/requests/' . e($d['request_code']) . '">' . e($d['request_code']) . '</a> (' . e($d['applicant_name']) . ') · ' : '' ?>
      planlanan <?= e(fmt_date($d['planned_date'])) ?> · oluşturan <?= e($d['creator_name']) ?></p>
  </div>
  <div class="head-badges">
    <?= status_badge('disposal', $d['status']) ?>
    <?php if ($d['status'] === 'completed'): ?><a class="btn" href="/disposal/<?= e($d['code']) ?>/print"><?= icon('print') ?> Tutanak</a><?php endif; ?>
  </div>
</div>

<div class="grid-2 wide-left">
  <div class="stack-gap">
    <section class="card">
      <h2>İmha edilen veriler <small class="muted"><?= count($d['items']) ?> kalem</small></h2>
      <?php if (!$d['items']): ?><p class="muted">Henüz kalem eklenmedi.</p><?php else: ?>
      <table class="list compact">
        <thead><tr><th>Veri</th><th>Faaliyet / kategori</th><th>Ortam</th><th>Yöntem ve teknik</th><th class="num">Kayıt</th><?= $planned && $canEdit ? '<th></th>' : '' ?></tr></thead>
        <tbody>
        <?php foreach ($d['items'] as $i): ?>
          <tr>
            <td class="small"><?= e($i['description']) ?></td>
            <td class="small"><?= $i['activity_code'] ? '<a href="/activities/' . e($i['activity_code']) . '">' . e($i['activity_code']) . '</a> ' . e($i['activity_name']) : '—' ?><?= $i['category_name'] ? '<div class="muted">' . e($i['category_name']) . '</div>' : '' ?></td>
            <td class="small"><?= e($i['system_name'] ?? '—') ?></td>
            <td class="small"><b><?= e(Kvkk::DISPOSAL_METHODS[$i['method']]) ?></b><div class="muted"><?= e($i['technique']) ?></div></td>
            <td class="num"><?= $i['record_count'] !== null ? (int) $i['record_count'] : '—' ?></td>
            <?php if ($planned && $canEdit): ?><td><form method="post" action="/disposal/<?= e($d['code']) ?>/items/<?= (int) $i['id'] ?>/delete"><?= csrf_field() ?><button class="btn-link danger">Çıkar</button></form></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

    <?php if ($planned && $canEdit): ?>
    <section class="card">
      <h2>Kalem ekle</h2>
      <form method="post" action="/disposal/<?= e($d['code']) ?>/items" class="stack">
        <?= csrf_field() ?>
        <label>İmha edilen veri <input name="description" required maxlength="500" placeholder="2019 yılında ayrılan çalışanların özlük dosyaları"></label>
        <div class="row">
          <label>Faaliyet <select name="activity_id"><option value="">—</option><?php foreach ($acts as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['code'] . ' ' . $a['name'] . ' (' . fmt_months((int) $a['retention_months']) . ')') ?></option><?php endforeach; ?></select></label>
          <label>Veri kategorisi <select name="category_id"><?= options(id_map($categories), null, '—') ?></select></label>
          <label>Kayıt ortamı <select name="system_id"><?= options(id_map($systems), null, '—') ?></select></label>
        </div>
        <div class="row">
          <label>Yöntem <select name="method" required><?= options(Kvkk::DISPOSAL_METHODS, null, 'Seçin') ?></select></label>
          <label>Teknik <input name="technique" required maxlength="200" placeholder="Veritabanından kalıcı silme; kâğıt imha makinesi"></label>
          <label>Kayıt sayısı <input name="record_count" inputmode="numeric" pattern="\d*"></label>
        </div>
        <div><button class="btn">Ekle</button></div>
      </form>
    </section>
    <?php endif; ?>
  </div>

  <div class="stack-gap">
    <?php if ($d['status'] === 'completed'): ?>
      <section class="card card-ok">
        <h2>Tamamlandı</h2>
        <dl class="kv">
          <dt>Tarih</dt><dd><?= e(fmt_date($d['performed_at'], true)) ?></dd>
          <dt>Yapan</dt><dd><?= e($d['performer_name']) ?></dd>
          <dt>Tanık</dt><dd><?= e($d['witness'] ?? '—') ?></dd>
        </dl>
        <p class="muted small">Kayıt değiştirilemez ve silinemez. En az <?= e(fmt_date(date('Y-m-d', strtotime(substr($d['performed_at'], 0, 10) . ' +3 years')))) ?> tarihine kadar saklanmalı.</p>
      </section>
    <?php elseif ($d['status'] === 'cancelled'): ?>
      <section class="card"><h2>İptal edildi</h2><p class="pre small"><?= e($d['cancel_reason']) ?></p></section>
    <?php elseif ($canEdit): ?>
      <section class="card">
        <h2>Tamamla</h2>
        <form method="post" action="/disposal/<?= e($d['code']) ?>/complete" class="stack">
          <?= csrf_field() ?>
          <label>Yapıldığı zaman <input type="datetime-local" name="performed_at" value="<?= e(date('Y-m-d\TH:i')) ?>"></label>
          <label>Tanık <input name="witness" maxlength="200" placeholder="Ad soyad, unvan"></label>
          <div><button class="btn btn-primary"<?= $d['items'] ? '' : ' disabled' ?>>İmhayı tamamla</button></div>
        </form>
        <p class="muted small">Tamamlanan kayıt değiştirilemez.</p>
        <details class="disclose">
          <summary>İptal et</summary>
          <form method="post" action="/disposal/<?= e($d['code']) ?>/cancel" class="stack">
            <?= csrf_field() ?>
            <label>Gerekçe <input name="reason" required maxlength="500"></label>
            <div><button class="btn btn-danger">İptal et</button></div>
          </form>
        </details>
      </section>
    <?php endif; ?>
    <?php if ($d['note']): ?><section class="card"><h2>Not</h2><p class="pre small"><?= e($d['note']) ?></p></section><?php endif; ?>
  </div>
</div>
