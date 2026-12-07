<?php $needsMap = true;
$mapQuery = array_filter(['comune' => (int)input('comune'), 'categoria' => (int)input('categoria')]); ?>
<section class="wrap page">
  <div class="section-head">
    <h1>Segnalazioni</h1>
    <a class="btn" href="<?= e(url('segnalazioni/nuova')) ?>">+ Nuova segnalazione</a>
  </div>

  <form method="get" class="filters">
    <label>Comune<select name="comune"><option value="">Tutti</option>
      <?php foreach ($comuni as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)input('comune') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label>Categoria<select name="categoria"><option value="">Tutte</option>
      <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)input('categoria') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['icon'] . ' ' . $c['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label>Stato<select name="stato"><option value="">Tutti</option>
      <?php foreach (report_statuses() as $k => [$l]): if (in_array($k, ['moderazione', 'respinta'], true)) continue; ?>
        <option value="<?= e($k) ?>"<?= input('stato') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></label>
    <button class="btn btn-ghost">Filtra</button>
  </form>

  <div class="map map-lg" id="list-map" data-map-points="<?= e(url('api/mappa', $mapQuery)) ?>" role="img" aria-label="Mappa delle segnalazioni"></div>

  <p class="muted"><?= (int)$total ?> segnalazioni</p>
  <div class="cards">
    <?php foreach ($reports as $r): ?>
    <a class="card report-card" href="<?= e(url('segnalazioni/' . $r['id'])) ?>">
      <?php if ($r['photo']): ?><img src="<?= e(upload_url($r['photo'])) ?>" alt="" loading="lazy"><?php else: ?><div class="report-ph" aria-hidden="true"><?= e($r['icon']) ?></div><?php endif; ?>
      <div class="report-body">
        <div class="card-top"><span class="muted"><?= e($r['icon'] . ' ' . $r['category']) ?></span><?= badge(report_statuses(), $r['status']) ?></div>
        <h3><?= e($r['title']) ?></h3>
        <p class="small muted"><?= e($r['comune']) ?> · <?= e(fmt_date($r['created_at'])) ?><?= $r['supports'] ? ' · ' . (int)$r['supports'] . ' "anch\'io"' : '' ?></p>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$reports): ?><p>Nessuna segnalazione con questi filtri.</p><?php endif; ?>
  <?php partial('pagination', ['pg' => $pg]); ?>
</section>
