<?php
use Kunye\Auth;
use Kunye\Kvkk;
$canEdit = Auth::can('edit');
$open = $a['status'] !== 'retired';
?>
<p class="crumbs"><a href="/activities">İşleme envanteri</a> / <?= e($a['dept_name']) ?></p>
<div class="page-head">
  <div>
    <h1><span class="code"><?= e($a['code']) ?></span> <?= e($a['name']) ?></h1>
    <p class="muted"><?= e($a['dept_name']) ?><?= $a['owner_name'] ? ' · süreç sahibi ' . e($a['owner_name']) : '' ?>
      · son gözden geçirme <?= $a['reviewed_at'] ? e(fmt_date($a['reviewed_at'])) . ' (' . e($a['reviewer_name']) . ')' : 'yok' ?></p>
  </div>
  <div class="head-badges">
    <?= status_badge('activity', $a['status']) ?>
    <?php if (array_filter($a['data'], static fn ($d) => (int) $d['special'])): ?><span class="badge t-crit">Özel nitelikli</span><?php endif; ?>
  </div>
</div>

<div class="grid-2 wide-left">
  <div class="stack-gap">
    <section class="card">
      <div class="section-head">
        <h2>Faaliyet</h2>
        <?php if ($canEdit && $open): ?><a href="/activities/<?= e($a['code']) ?>/edit">Düzenle</a><?php endif; ?>
      </div>
      <dl class="kv">
        <dt>Amaç</dt><dd class="pre"><?= e($a['purpose']) ?></dd>
        <?php if ($a['description']): ?><dt>Süreç açıklaması</dt><dd class="pre"><?= e($a['description']) ?></dd><?php endif; ?>
        <dt>Toplama yöntemi</dt><dd><?= e(implode(', ', array_map(static fn ($c) => Kvkk::CHANNELS[$c] ?? $c, set_list($a['channels']))) ?: '—') ?>
          <?= $a['collection_note'] ? '<div class="muted small">' . e($a['collection_note']) . '</div>' : '' ?></dd>
        <dt>Otomatik karar</dt><dd><?= (int) $a['automated_decision'] ? 'Evet: münhasıran otomatik analiz sonucu ilgili kişi aleyhine sonuç doğabilir (m.11/1-g).' : 'Hayır' ?></dd>
        <dt>İlgili kişi grupları</dt><dd><?= $a['subjects'] ? e(implode(', ', array_column($a['subjects'], 'name'))) : '<span class="penalty">seçilmemiş</span>' ?></dd>
      </dl>
    </section>

    <section class="card">
      <h2>Kullanılan veriler ve dayanakları</h2>
      <?php if (!$a['data']): ?><p class="penalty">Veri kategorisi girilmemiş.</p><?php else: ?>
      <table class="list compact">
        <thead><tr><th>Veri türü</th><th>Dayanak (hukuki sebep)</th><th>Not</th></tr></thead>
        <tbody>
        <?php foreach ($a['data'] as $d): ?>
          <tr>
            <td><?= e($d['name']) ?><?= (int) $d['special'] ? ' <span class="chip special">özel</span>' : '' ?></td>
            <td class="small"><?= e(Kvkk::baseLabel($d['legal_basis'])) ?></td>
            <td class="small muted"><?= e($d['note'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Aktarımlar</h2>
      <?php if (!$a['recipients']): ?><p class="muted">Aktarım yok.</p><?php else: ?>
      <table class="list compact">
        <thead><tr><th>Alıcı</th><th>Grup</th><th>Ülke / dayanak</th><th>Amaç</th></tr></thead>
        <tbody>
        <?php foreach ($a['recipients'] as $r): ?>
          <tr>
            <td><a href="/recipients/<?= e($r['code']) ?>"><?= e($r['name']) ?></a><div class="muted small"><?= e(Kvkk::RECIPIENT_ROLES[$r['role']]) ?></div></td>
            <td class="small"><?= e($r['recipient_group']) ?></td>
            <td class="small"><?= e(Kvkk::country($r['country'])) ?><?= $r['transfer_mechanism'] ? '<div class="muted">' . e(Kvkk::MECHANISMS[$r['transfer_mechanism']]) . '</div>' : '' ?></td>
            <td class="small"><?= e($r['transfer_purpose']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Saklama, kayıt ortamı ve tedbirler</h2>
      <dl class="kv">
        <dt>Azami saklama süresi</dt><dd><?= $a['retention_months'] ? e(fmt_months((int) $a['retention_months'])) : '<span class="penalty">girilmemiş</span>' ?>
          <?= $a['retention_trigger'] ? '<span class="muted"> · başlangıç: ' . e($a['retention_trigger']) . '</span>' : '' ?></dd>
        <dt>Dayanak</dt><dd><?= e($a['retention_basis'] ?? '—') ?></dd>
        <dt>İmha yöntemi</dt><dd><?= e(Kvkk::DISPOSAL_METHODS[$a['disposal_method']] ?? '—') ?></dd>
        <dt>Kayıt ortamları</dt><dd><?php if ($a['systems']): foreach ($a['systems'] as $s): ?><a href="/systems/<?= e($s['code']) ?>"><?= e($s['name']) ?></a> <span class="muted small">(<?= e(Kvkk::MEDIA[$s['medium']]) ?>)</span><br><?php endforeach; else: ?>—<?php endif; ?></dd>
        <dt>Teknik tedbirler</dt><dd class="small"><?= e(implode(' · ', array_column(array_filter($a['measures'], static fn ($m) => $m['kind'] === 'technical'), 'name')) ?: '—') ?></dd>
        <dt>İdari tedbirler</dt><dd class="small"><?= e(implode(' · ', array_column(array_filter($a['measures'], static fn ($m) => $m['kind'] === 'administrative'), 'name')) ?: '—') ?></dd>
      </dl>
    </section>
  </div>

  <div class="stack-gap">
    <section class="card <?= $issues ? 'card-warn' : 'card-ok' ?>">
      <h2>Eksikler</h2>
      <?php if (!$issues): ?><p class="ok-note">Eksik yok.</p><?php else: ?>
        <ul class="issue-list small">
          <?php foreach ($issues as [$sev, $msg]): ?><li><?= status_badge('sev', $sev) ?> <span><?= e($msg) ?></span></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <?php if ($canEdit && $open): ?>
    <section class="card">
      <h2>Durum</h2>
      <div class="btn-row">
        <?php if ($a['status'] === 'draft'): ?>
          <form method="post" action="/activities/<?= e($a['code']) ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="active"><button class="btn btn-primary">Yürürlüğe al</button></form>
        <?php else: ?>
          <form method="post" action="/activities/<?= e($a['code']) ?>/review"><?= csrf_field() ?><button class="btn">Gözden geçirildi</button></form>
        <?php endif; ?>
      </div>
      <?php if ($a['status'] === 'draft'): ?>
        <p class="muted small">Yürürlüğe almak için amaç, veri kategorisi, ilgili kişi grubu, toplama kanalı, saklama süresi, dayanağı ve imha yöntemi gerekir.</p>
        <details class="disclose">
          <summary>Taslağı sil</summary>
          <form method="post" action="/activities/<?= e($a['code']) ?>/delete"><?= csrf_field() ?><button class="btn btn-danger">Sil</button></form>
        </details>
      <?php else: ?>
        <details class="disclose">
          <summary>Faaliyeti sona erdir</summary>
          <p class="small muted">Sona eren faaliyet değiştirilemez; aydınlatma metinlerinin bir sonraki sürümünden çıkar. Verilerin saklama süresi sonunda imhası ayrıca kaydedilmelidir.</p>
          <form method="post" action="/activities/<?= e($a['code']) ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="retired"><button class="btn btn-danger">Sona erdir</button></form>
        </details>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2>Metinler</h2>
      <?php if (!$a['notices']): ?><p class="muted small">Bu faaliyet hiçbir aydınlatma ya da açık rıza metnine bağlı değil.</p><?php else: ?>
        <ul class="plain small">
          <?php foreach ($a['notices'] as $n): ?>
            <li><a class="code" href="/notices/<?= e($n['code']) ?>"><?= e($n['code']) ?></a> <?= e($n['title']) ?>
              <div class="muted"><?= e(Kvkk::NOTICE_KINDS[$n['kind']]) ?> · <?= $n['approved_at'] ? 'onay ' . e(fmt_date($n['approved_at'])) . ($n['approved_at'] < $a['content_changed_at'] ? ' <span class="penalty">(güncel değil)</span>' : '') : 'onaylı sürüm yok' ?></div></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <?php if ($canEdit): ?><p class="small"><a href="/notices/new">Metin oluştur →</a></p><?php endif; ?>
    </section>

    <section class="card">
      <h2>İmha kayıtları</h2>
      <?php if (!$disposals): ?><p class="muted small">Bu faaliyete ait imha kaydı yok.</p><?php else: ?>
        <ul class="plain small">
          <?php foreach ($disposals as $d): ?>
            <li><a class="code" href="/disposal/<?= e($d['code']) ?>"><?= e($d['code']) ?></a> <?= e(Kvkk::DISPOSAL_KINDS[$d['kind']]) ?> <?= status_badge('disposal', $d['status']) ?>
              <span class="muted"><?= e(fmt_date($d['performed_at'] ?? $d['planned_date'])) ?><?= $d['records'] ? ' · ' . (int) $d['records'] . ' kayıt' : '' ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <p class="muted small">Oluşturan <?= e($a['creator_name']) ?> · <?= e(fmt_date($a['created_at'], true)) ?><br>
      Metni etkileyen son değişiklik <?= e(fmt_date($a['content_changed_at'], true)) ?></p>
  </div>
</div>
