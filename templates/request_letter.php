<?php
use Kunye\Kvkk;
$addr = setting('org_address');
?>
<article class="doc">
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e(setting('org_name')) ?></p>
      <p class="doc-sub"><?= e($addr) ?><?= setting('org_kep') !== '' ? '<br>KEP: ' . e(setting('org_kep')) : '' ?></p>
    </div>
    <table class="doc-meta">
      <tr><th>Tarih</th><td><?= e(fmt_date($r['responded_at'])) ?></td></tr>
      <tr><th>Sayı</th><td><?= e($r['code']) ?></td></tr>
    </table>
  </header>

  <p><b>Sayın <?= e($r['applicant_name']) ?></b><br><span class="small"><?= e($r['applicant_contact']) ?></span></p>
  <p><b>Konu:</b> <?= e(fmt_date($r['received_at'])) ?> tarihli kişisel veri başvurunuz hk.</p>

  <p><?= e(fmt_date($r['received_at'])) ?> tarihinde <?= e(mb_strtolower(Kvkk::REQUEST_CHANNELS[$r['channel']])) ?> yoluyla tarafımıza ulaşan ve 6698 sayılı Kişisel Verilerin Korunması Kanunu'nun 11. maddesinin
    <?= e(implode(', ', array_map(static fn ($k) => '(' . Kvkk::RIGHT_LETTERS[$k] . ')', set_list($r['rights'])))) ?> bentleri kapsamındaki başvurunuz incelenmiş ve
    <b><?= e(['accepted' => 'kabul edilmiştir', 'partial' => 'kısmen kabul edilmiştir', 'rejected' => 'reddedilmiştir'][$r['outcome']]) ?></b>.</p>

  <div class="pre"><?= e($r['response']) ?></div>

  <?php if ($r['rejection_reason']): ?>
    <h3>Gerekçe</h3>
    <div class="pre"><?= e($r['rejection_reason']) ?></div>
  <?php endif; ?>

  <p><?= $r['fee'] !== null ? 'Başvurunuz kapsamındaki işlem için Kişisel Verileri Koruma Kurulu tarifesine göre ' . e(number_format((float) $r['fee'], 2, ',', '.')) . ' TL ücret alınmıştır.' : 'Başvurunuz ücretsiz olarak sonuçlandırılmıştır.' ?></p>

  <p>Başvurunuzun reddedilmesi, verilen cevabın yetersiz bulunması veya süresinde başvuruya cevap verilmemesi hâllerinde; cevabı öğrendiğiniz tarihten itibaren otuz ve her hâlde başvuru tarihinden itibaren altmış gün içinde Kişisel Verileri Koruma Kurulu'na şikâyette bulunabilirsiniz (KVKK m.14).</p>

  <p>Saygılarımızla,</p>
  <div class="sign"><div><?= e(setting('org_name')) ?></div><div></div><div></div></div>
</article>
