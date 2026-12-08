<?php
use Kunye\Auth;
use Kunye\Breaches;
use Kunye\Kvkk;
$canEdit = Auth::can('edit') && $b['status'] === 'open';
$left = Breaches::hoursLeft($b);
$h = Breaches::hoursToNotify($b);
$deadline = Breaches::deadline($b);
$evLabels = ['detected' => 'Öğrenildi', 'update' => 'Güncelleme', 'note' => 'Not', 'board' => 'Kurul\'a bildirim', 'subjects' => 'Kişilere bildirim', 'closed' => 'Kapatıldı'];
$evClass = ['detected' => 'tl-notification', 'board' => 'tl-action', 'subjects' => 'tl-action', 'closed' => 'tl-evidence', 'note' => 'tl-note', 'update' => 'tl-status'];
$n = static fn (?string $x): string => $x === null ? '—' : number_format((int) $x, 0, ',', '.');
$cd = $left === null ? '' : ($left < 0 ? 'cd-late' : ($left <= 6 ? 'cd-crit' : ($left <= 24 ? 'cd-warn' : '')));
?>
<p class="crumbs"><a href="/breaches">Veri ihlalleri</a></p>
<div class="page-head">
  <div>
    <h1><span class="code"><?= e($b['code']) ?></span> <?= e($b['title']) ?></h1>
    <p class="muted"><?= e(Kvkk::BREACH_KINDS[$b['kind']]) ?> · öğrenildi <?= e(fmt_date($b['detected_at'], true)) ?> · kaydeden <?= e($b['creator_name']) ?></p>
  </div>
  <div class="head-badges">
    <?= status_badge('breach', $b['status']) ?>
    <a class="btn" href="/breaches/<?= e($b['code']) ?>/form"><?= icon('print') ?> Kurul bildirim bilgileri</a>
    <?php if ($canEdit): ?><a class="btn" href="/breaches/<?= e($b['code']) ?>/edit">Düzenle</a><?php endif; ?>
  </div>
</div>

<?php if ($left !== null): ?>
<section class="card countdown <?= $cd ?>">
  <span class="cd-num"><?= $left >= 0 ? e(Breaches::fmtHours($left)) : e(Breaches::fmtHours($left)) . ' gecikti' ?></span>
  <div>
    <b><?= $left >= 0 ? "Kurul'a bildirim için kalan süre" : "72 saatlik bildirim süresi doldu" ?></b>
    <div class="small">Son an: <?= e(fmt_date($deadline, true)) ?>. Bildirim Kurul'un internet sitesindeki "Veri İhlali Bildirimi" formuyla yapılır. Bilgilerin hepsi hazır değilse eldekilerle bildirin; kalanını sonra iletirsiniz.<?= $left < 0 ? ' Geç bildirimde gecikmenin gerekçesini yazmanız gerekir.' : '' ?></div>
  </div>
</section>
<?php endif; ?>

<div class="grid-2 wide-left">
  <div class="stack-gap">
    <section class="card">
      <h2>İhlal</h2>
      <dl class="kv">
        <dt>Ne oldu</dt><dd class="pre"><?= e($b['description']) ?></dd>
        <dt>Nasıl fark edildi</dt><dd><?= e($b['how_detected'] ?? '—') ?></dd>
        <dt>Başlangıç</dt><dd><?= e(fmt_date($b['started_at'], true)) ?></dd>
        <dt>Bitiş</dt><dd><?= $b['ended_at'] ? e(fmt_date($b['ended_at'], true)) : '<span class="muted">sürüyor ya da bilinmiyor</span>' ?></dd>
        <dt>Veri işleyen</dt><dd><?= $b['processor_name'] ? '<a href="/recipients/' . e($b['processor_code']) . '">' . e($b['processor_name']) . '</a>' : '—' ?></dd>
        <dt>Takip eden</dt><dd><?= e($b['handler_name'] ?? '—') ?></dd>
      </dl>
    </section>

    <section class="card">
      <h2>Etkilenen veriler ve kişiler</h2>
      <dl class="kv">
        <dt>Faaliyetler</dt><dd><?php if ($b['activities']): foreach ($b['activities'] as $a): ?><div><a class="code" href="/activities/<?= e($a['code']) ?>"><?= e($a['code']) ?></a> <?= e($a['name']) ?></div><?php endforeach; else: ?>—<?php endif; ?></dd>
        <dt>Veri türleri</dt><dd><?php if ($b['categories']): ?><div class="chips"><?php foreach ($b['categories'] as $c): ?><span class="chip<?= (int) $c['special'] ? ' special' : '' ?>"><?= e($c['name']) ?></span><?php endforeach; ?></div><?php else: ?>—<?php endif; ?></dd>
        <dt>Kişi grupları</dt><dd><?= $b['subjects'] ? e(implode(', ', array_column($b['subjects'], 'name'))) : '—' ?></dd>
        <dt>Kişi sayısı</dt><dd><?= $n($b['people_count']) ?></dd>
        <dt>Kayıt sayısı</dt><dd><?= $n($b['record_count']) ?></dd>
        <dt>Olası sonuçlar</dt><dd class="pre"><?= e($b['consequences'] ?? '—') ?></dd>
        <dt>Alınan önlemler</dt><dd class="pre"><?= e($b['measures_taken'] ?? '—') ?></dd>
      </dl>
      <?php if (array_filter($b['categories'], static fn ($c) => (int) $c['special'] === 1)): ?>
        <p class="small penalty">Özel nitelikli veri etkilendi. Kurul bu ihlallerde etkilenen kişilere bildirimi ve alınan önlemleri ayrıca inceler.</p>
      <?php endif; ?>
    </section>

    <?php if ($b['status'] === 'closed'): ?>
    <section class="card">
      <h2>Kapanış</h2>
      <dl class="kv">
        <dt>Kapatıldı</dt><dd><?= e(fmt_date($b['closed_at'], true)) ?></dd>
        <dt>Kök neden</dt><dd class="pre"><?= e($b['root_cause']) ?></dd>
        <dt>Tekrarını önlemek için</dt><dd class="pre"><?= e($b['lessons']) ?></dd>
        <?php if ($b['subjects_skip_reason']): ?><dt>Kişilere bildirim yapılmama nedeni</dt><dd class="pre"><?= e($b['subjects_skip_reason']) ?></dd><?php endif; ?>
      </dl>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2>Zaman çizelgesi</h2>
      <ul class="timeline">
        <?php foreach ($b['events'] as $ev): ?>
          <li class="<?= $evClass[$ev['kind']] ?? '' ?>"><span class="muted small nowrap"><?= e(fmt_date($ev['at'], true)) ?></span>
            <b><?= e($evLabels[$ev['kind']] ?? $ev['kind']) ?></b> <span class="small"><?= e($ev['note'] ?? '') ?></span>
            <span class="muted small">· <?= e($ev['user_name'] ?? 'sistem') ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($canEdit): ?>
        <form method="post" action="/breaches/<?= e($b['code']) ?>/note" class="inline-form">
          <?= csrf_field() ?>
          <input name="note" placeholder="Not ekle (ör. Kurul'a ek bilgi iletildi; cihaz bulundu)" required maxlength="3000">
          <input type="datetime-local" name="at" value="<?= e(date('Y-m-d\TH:i')) ?>" aria-label="Zaman">
          <button class="btn">Ekle</button>
        </form>
        <p class="muted small">Notlar silinemez ve değiştirilemez. Geç yazdığınız notu olduğu saate koyabilirsiniz.</p>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack-gap">
    <section class="card<?= $b['board_notified_at'] ? ' card-ok' : ($left !== null && $left < 0 ? ' card-warn' : '') ?>">
      <h2>Kurul'a bildirim</h2>
      <?php if ($b['board_notified_at']): ?>
        <p class="due-big"><?= e(fmt_date($b['board_notified_at'], true)) ?></p>
        <p class="small"><?= $h ?> saatte bildirildi<?= $h > Breaches::HOURS ? ' · <span class="penalty">72 saat aşıldı</span>' : ' · <span class="ok-text">süresinde</span>' ?><?= $b['board_ref'] ? ' · ' . e($b['board_ref']) : '' ?></p>
        <?php if ($b['late_reason']): ?><p class="small"><b>Gecikme gerekçesi:</b> <?= e($b['late_reason']) ?></p><?php endif; ?>
      <?php elseif ($canEdit): ?>
        <form method="post" action="/breaches/<?= e($b['code']) ?>/board" class="stack">
          <?= csrf_field() ?>
          <label>Bildirim zamanı <input type="datetime-local" name="board_notified_at" value="<?= e(date('Y-m-d\TH:i')) ?>" required></label>
          <label>Bildirim numarası <small class="muted">(varsa)</small><input name="board_ref" maxlength="100"></label>
          <label>Gecikme gerekçesi <small class="muted">(72 saat aşıldıysa zorunlu)</small><textarea name="late_reason" rows="2"></textarea></label>
          <div><button class="btn btn-primary">Bildirimi kaydet</button></div>
        </form>
      <?php else: ?>
        <p class="muted small">Henüz bildirilmedi.</p>
      <?php endif; ?>
    </section>

    <section class="card<?= $b['subjects_notified_at'] ? ' card-ok' : '' ?>">
      <h2>İlgili kişilere bildirim</h2>
      <?php if ($b['subjects_notified_at']): ?>
        <p class="small"><b><?= e(fmt_date($b['subjects_notified_at'], true)) ?></b> · <?= e($b['subjects_method']) ?></p>
      <?php elseif ($canEdit): ?>
        <p class="muted small">Etkilenen kişilere en kısa makul sürede, kişiye ulaşılabiliyorsa doğrudan, ulaşılamıyorsa web sitesinde duyuruyla bildirilir. Bildirimde ihlalin ne zaman olduğu, hangi verilerin etkilendiği, olası sonuçları, alınan önlemler ve bilgi alınacak kişi yer alır.</p>
        <form method="post" action="/breaches/<?= e($b['code']) ?>/subjects" class="stack">
          <?= csrf_field() ?>
          <label>Bildirim zamanı <input type="datetime-local" name="subjects_notified_at" value="<?= e(date('Y-m-d\TH:i')) ?>" required></label>
          <label>Nasıl bildirildi? <input name="subjects_method" required maxlength="200" placeholder="Kişilere e-posta; web sitesinde duyuru"></label>
          <div><button class="btn">Bildirimi kaydet</button></div>
        </form>
      <?php else: ?>
        <p class="muted small"><?= $b['subjects_skip_reason'] ? 'Yapılmadı: ' . e($b['subjects_skip_reason']) : 'Henüz bildirilmedi.' ?></p>
      <?php endif; ?>
    </section>

    <?php if ($canEdit): ?>
    <section class="card">
      <h2>Kapat</h2>
      <?php if (!$b['board_notified_at']): ?>
        <p class="muted small">Kurul'a bildirim kaydedilmeden kapatılamaz.</p>
      <?php else: ?>
        <form method="post" action="/breaches/<?= e($b['code']) ?>/close" class="stack">
          <?= csrf_field() ?>
          <label>İhlal ne zaman sona erdi? <input type="datetime-local" name="ended_at" value="<?= e(dt_input($b['ended_at'])) ?>" required></label>
          <label>Kök neden <textarea name="root_cause" rows="2" required placeholder="Şifresiz cihaz; gönderim öncesi alıcı kontrolü yok"></textarea></label>
          <label>Tekrarını önlemek için yapılanlar <textarea name="lessons" rows="2" required placeholder="Tüm dizüstü bilgisayarlarda disk şifreleme açıldı"></textarea></label>
          <?php if (!$b['subjects_notified_at']): ?>
            <label>Kişilere neden bildirim yapılmadı? <textarea name="subjects_skip_reason" rows="2" required></textarea></label>
          <?php endif; ?>
          <div><button class="btn" data-confirm="Kapatılan ihlal kaydı değiştirilemez. Devam edilsin mi?">İhlal kaydını kapat</button></div>
        </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
</div>
