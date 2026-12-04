<?php
use Kunye\Kvkk;
$org = setting('org_name');
?>
<article class="doc land">
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e($org) ?></p>
      <h1>Kişisel Veri Saklama ve İmha Politikası</h1>
      <p class="doc-sub">Kişisel Verilerin Silinmesi, Yok Edilmesi veya Anonim Hale Getirilmesi Hakkında Yönetmelik m.5–7, m.11</p>
    </div>
    <table class="doc-meta">
      <tr><th>Hazırlanma</th><td><?= e(date('d.m.Y')) ?></td></tr>
      <tr><th>Periyodik imha</th><td><?= (int) $schedule['interval'] ?> ayda bir</td></tr>
    </table>
  </header>

  <h2>1. Amaç ve kapsam</h2>
  <p>Bu politika, <?= e($org) ?> tarafından işlenen kişisel verilerin saklama sürelerini, bu sürelerin dayanaklarını ve süre sonunda uygulanan silme, yok etme veya anonim hâle getirme işlemlerini belirler. Politika, kişisel veri işleme envanterindeki yürürlükteki faaliyetlerden üretilmiştir; envanter değiştikçe yeniden yayımlanır.</p>

  <h2>2. Kayıt ortamları</h2>
  <table class="grid">
    <thead><tr><th>Kod</th><th>Ortam</th><th>Tür</th><th>Konum</th><th>Sorumlu</th></tr></thead>
    <tbody>
    <?php foreach ($systems as $s): ?>
      <tr><td class="code"><?= e($s['code']) ?></td><td><?= e($s['name']) ?></td><td><?= e(Kvkk::MEDIA[$s['medium']]) ?></td><td><?= e($s['location'] ?? '—') ?></td><td><?= e($s['owner_name'] ?? '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h2>3. Saklama ve imha süreleri</h2>
  <table class="grid">
    <thead><tr><th>Faaliyet</th><th>Veri kategorileri</th><th>Azami saklama süresi</th><th>Sürenin başlangıcı</th><th>Dayanak</th><th>İmha yöntemi</th><th>Kayıt ortamı</th></tr></thead>
    <tbody>
    <?php foreach ($acts as $a): ?>
      <tr>
        <td><b><?= e($a['name']) ?></b><br><span class="small"><?= e($a['code']) ?> · <?= e($a['dept_name']) ?></span></td>
        <td><?= e(implode(', ', array_column($a['data'], 'name'))) ?></td>
        <td><?= e(fmt_months((int) $a['retention_months'])) ?></td>
        <td><?= e($a['retention_trigger'] ?? '—') ?></td>
        <td><?= e($a['retention_basis'] ?? '—') ?></td>
        <td><?= e(Kvkk::DISPOSAL_METHODS[$a['disposal_method']] ?? '—') ?></td>
        <td><?= e(implode(', ', array_column($a['systems'], 'name')) ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h2>4. İmha yöntemleri</h2>
  <ul class="tight">
    <li><b>Silme:</b> verinin ilgili kullanıcılar için hiçbir şekilde erişilemez ve tekrar kullanılamaz hâle getirilmesi (veritabanından kalıcı silme, yedeklerin dönüşümlü olarak üzerine yazılması, kâğıt belgelerde karartma).</li>
    <li><b>Yok etme:</b> verinin hiç kimse tarafından erişilemez, geri getirilemez ve tekrar kullanılamaz hâle getirilmesi (kâğıt imha makinesi, fiziksel ortamın parçalanması, manyetik ortamın demanyetize edilmesi).</li>
    <li><b>Anonim hâle getirme:</b> verinin başka verilerle eşleştirilse dahi kimliği belirli veya belirlenebilir bir gerçek kişiyle ilişkilendirilemeyecek hâle getirilmesi (değişken çıkarma, genelleştirme, toplulaştırma).</li>
  </ul>

  <h2>5. Periyodik imha</h2>
  <p>Saklama süresi dolan kişisel veriler, <?= (int) $schedule['interval'] ?> ayı aşmayan aralıklarla yapılan periyodik imha işlemiyle imha edilir (Yönetmelik m.11).
    <?= $schedule['last'] ? 'Son periyodik imha ' . e(fmt_date($schedule['last']['performed_at'])) . ' tarihinde yapılmıştır; bir sonraki imha en geç ' . e(fmt_date($schedule['due'])) . ' tarihinde yapılmalıdır.' : 'Henüz tamamlanmış periyodik imha kaydı yoktur.' ?>
    İlgili kişinin silme veya yok etme talebi üzerine yapılan imha, talebin alınmasından itibaren en geç otuz gün içinde sonuçlandırılır (m.13). Tüm imha işlemleri kayıt altına alınır ve bu kayıtlar en az üç yıl saklanır (m.7/3).</p>

  <h2>6. Teknik ve idari tedbirler</h2>
  <?php foreach (Kvkk::MEASURE_KINDS as $kind => $label): ?>
    <h3><?= e($label) ?> tedbirler</h3>
    <ul class="tight">
      <?php foreach ($measures as $m): if ($m['kind'] !== $kind) continue; ?><li><?= e($m['name']) ?><?= (int) $m['special'] ? ' <span class="small">(özel nitelikli veriler için)</span>' : '' ?></li><?php endforeach; ?>
    </ul>
  <?php endforeach; ?>

  <div class="sign"><div>Hazırlayan</div><div>Kontrol eden</div><div>Onaylayan</div></div>
  <p class="doc-foot small">Künye <?= e(KUNYE_VERSION) ?> tarafından <?= e(date('d.m.Y H:i')) ?> tarihinde envanterden üretildi.</p>
</article>
