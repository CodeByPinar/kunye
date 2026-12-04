<?php
use Kunye\Auth;
use Kunye\Kvkk;
use Kunye\Reference;
$isAdmin = Auth::can('admin');
?>
<div class="page-head">
  <div>
    <h1><?= e($title) ?></h1>
    <p class="muted">Faaliyet formunda seçilen başvuru listesi. Kullanılan kayıt silinmez; kullanım dışı bırakılır ve yeni faaliyetlerde görünmez.</p>
  </div>
</div>
<nav class="tabs">
  <?php foreach (Reference::LISTS as $k => $l): ?><a href="/reference/<?= $k ?>"<?= $k === $list ? ' class="on"' : '' ?>><?= e($l['title']) ?></a><?php endforeach; ?>
</nav>

<div class="table-wrap">
  <table class="list">
    <thead><tr><th>Ad</th><?= $list === 'measures' ? '<th>Tür</th>' : '' ?><?= in_array($list, ['categories', 'measures'], true) ? '<th>Özel nitelikli</th>' : '' ?><th class="num">Kullanım</th><th>Durum</th><?= $isAdmin ? '<th></th>' : '' ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr<?= (int) $r['is_active'] ? '' : ' class="muted"' ?>>
        <td><?= e($r['name']) ?><?= !empty($r['examples']) ? '<div class="muted small">' . e($r['examples']) . '</div>' : '' ?></td>
        <?php if ($list === 'measures'): ?><td class="small"><?= e(Kvkk::MEASURE_KINDS[$r['kind']]) ?></td><?php endif; ?>
        <?php if (in_array($list, ['categories', 'measures'], true)): ?><td><?= (int) $r['special'] ? '<span class="chip special">Evet</span>' : '<span class="muted small">—</span>' ?></td><?php endif; ?>
        <td class="num"><?= (int) $r['used'] ?></td>
        <td><?= (int) $r['is_active'] ? '<span class="badge t-ok">Kullanımda</span>' : '<span class="badge t-muted">Kullanım dışı</span>' ?></td>
        <?php if ($isAdmin): ?><td><form method="post" action="/reference/<?= e($list) ?>/<?= (int) $r['id'] ?>/toggle"><?= csrf_field() ?><button class="btn-link"><?= (int) $r['is_active'] ? 'Kullanım dışı bırak' : 'Etkinleştir' ?></button></form></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($isAdmin): ?>
<section class="card">
  <h2>Ekle</h2>
  <form method="post" action="/reference/<?= e($list) ?>" class="row">
    <?= csrf_field() ?>
    <label>Ad <input name="name" required maxlength="<?= $list === 'measures' ? 250 : 120 ?>"></label>
    <?php if ($list === 'categories'): ?><label>Örnekler <input name="examples" maxlength="500"></label><?php endif; ?>
    <?php if ($list === 'measures'): ?><label>Tür <select name="kind"><?= options(Kvkk::MEASURE_KINDS, 'administrative') ?></select></label><?php endif; ?>
    <?php if (in_array($list, ['categories', 'measures'], true)): ?><label class="check"><input type="checkbox" name="special" value="1"> Özel nitelikli</label><?php endif; ?>
    <div class="row-end"><button class="btn btn-primary">Ekle</button></div>
  </form>
</section>
<?php endif; ?>
