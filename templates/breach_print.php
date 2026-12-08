<?php
use Kunye\Breaches;
use Kunye\Kvkk;
$h = Breaches::hoursToNotify($b);
$n = static fn (?string $x): string => $x === null ? 'Bilinmiyor' : number_format((int) $x, 0, ',', '.');
$dash = static fn (?string $x): string => $x === null || trim($x) === '' ? '—' : $x;
$special = array_filter($b['categories'], static fn ($c) => (int) $c['special'] === 1);
?>
<article class="doc">
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e(setting('org_name')) ?></p>
      <h1>Kişisel Veri İhlali Bildirim Bilgileri</h1>
      <p class="doc-sub">KVKK m.12/5 · Kurul'un 24.01.2019 tarihli ve 2019/10 sayılı kararı</p>
    </div>
    <table class="doc-meta">
      <tr><th>Kayıt no</th><td><?= e($b['code']) ?></td></tr>
      <tr><th>Öğrenildi</th><td><?= e(fmt_date($b['detected_at'], true)) ?></td></tr>
      <tr><th>Son bildirim anı</th><td><?= e(fmt_date(Breaches::deadline($b), true)) ?></td></tr>
    </table>
  </header>

  <p class="small">Bu sayfa, Kurul'un internet sitesindeki veri ihlali bildirim formuna girilecek bilgileri formdaki sırayla toplar. Bildirim Kurul'un formuyla yapılır; bu sayfa bildirimin yerine geçmez. Bilinmeyen bilgiler sonradan ek bildirimle iletilebilir.</p>

  <h2>1. Veri sorumlusu</h2>
  <table class="grid">
    <tr><th class="w-label">Unvan</th><td><?= e(setting('org_name')) ?></td></tr>
    <tr><th>VERBİS kayıt numarası</th><td><?= e($dash(setting('verbis_no'))) ?></td></tr>
    <tr><th>Adres</th><td><?= e($dash(setting('org_address'))) ?></td></tr>
    <tr><th>İrtibat kişisi</th><td><?= e($dash(setting('org_contact'))) ?></td></tr>
    <tr><th>Telefon / e-posta / KEP</th><td><?= e(implode(' · ', array_filter([setting('org_phone'), setting('org_email'), setting('org_kep')])) ?: '—') ?></td></tr>
  </table>

  <h2>2. Bildirim</h2>
  <table class="grid">
    <tr><th class="w-label">Kurul'a bildirim zamanı</th><td><?= $b['board_notified_at'] ? e(fmt_date($b['board_notified_at'], true)) . " ($h saatte)" : 'Henüz bildirilmedi' ?></td></tr>
    <tr><th>Bildirim numarası</th><td><?= e($dash($b['board_ref'])) ?></td></tr>
    <tr><th>72 saati aştıysa gerekçesi</th><td class="pre"><?= e($dash($b['late_reason'])) ?></td></tr>
  </table>

  <h2>3. İhlal</h2>
  <table class="grid">
    <tr><th class="w-label">Başlangıç</th><td><?= $b['started_at'] ? e(fmt_date($b['started_at'], true)) : 'Bilinmiyor' ?></td></tr>
    <tr><th>Bitiş</th><td><?= $b['ended_at'] ? e(fmt_date($b['ended_at'], true)) : 'Sürüyor / bilinmiyor' ?></td></tr>
    <tr><th>Öğrenildiği zaman</th><td><?= e(fmt_date($b['detected_at'], true)) ?></td></tr>
    <tr><th>Nasıl öğrenildi</th><td><?= e($dash($b['how_detected'])) ?></td></tr>
    <tr><th>Türü</th><td><?= e(Kvkk::BREACH_KINDS[$b['kind']]) ?></td></tr>
    <tr><th>Açıklama</th><td class="pre"><?= e($b['description']) ?></td></tr>
    <tr><th>Veri işleyen kaynaklı mı</th><td><?= $b['processor_name'] ? 'Evet: ' . e($b['processor_name']) : 'Hayır' ?></td></tr>
  </table>

  <h2>4. Etkilenen veriler ve kişiler</h2>
  <table class="grid">
    <tr><th class="w-label">Veri kategorileri</th><td><?= $b['categories'] ? e(implode(', ', array_column($b['categories'], 'name'))) : 'Belirlenmedi' ?></td></tr>
    <tr><th>Özel nitelikli veri</th><td><?= $special ? 'Var: ' . e(implode(', ', array_column($special, 'name'))) : 'Yok' ?></td></tr>
    <tr><th>İlgili kişi grupları</th><td><?= $b['subjects'] ? e(implode(', ', array_column($b['subjects'], 'name'))) : 'Belirlenmedi' ?></td></tr>
    <tr><th>Kişi sayısı</th><td><?= e($n($b['people_count'])) ?></td></tr>
    <tr><th>Kayıt sayısı</th><td><?= e($n($b['record_count'])) ?></td></tr>
  </table>

  <h2>5. Olası sonuçlar</h2>
  <p class="pre"><?= e($dash($b['consequences'])) ?></p>

  <h2>6. Alınan ve alınacak önlemler</h2>
  <p class="pre"><?= e($dash($b['measures_taken'])) ?></p>

  <h2>7. İlgili kişilere bildirim</h2>
  <table class="grid">
    <tr><th class="w-label">Yapıldı mı</th><td><?= $b['subjects_notified_at'] ? 'Evet, ' . e(fmt_date($b['subjects_notified_at'], true)) : ($b['subjects_skip_reason'] ? 'Hayır' : 'Henüz yapılmadı') ?></td></tr>
    <tr><th>Yöntem</th><td><?= e($dash($b['subjects_method'])) ?></td></tr>
    <?php if ($b['subjects_skip_reason']): ?><tr><th>Yapılmama nedeni</th><td class="pre"><?= e($b['subjects_skip_reason']) ?></td></tr><?php endif; ?>
  </table>

  <p class="small muted">Künye <?= e(KUNYE_VERSION) ?> · <?= e(date('d.m.Y H:i')) ?> tarihinde üretildi.</p>
</article>
