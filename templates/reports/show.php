<?php $needsMap = true;
$overdue = $r['status'] === 'inoltrata' && !$r['answered_at'] && days_since($r['forwarded_at']) > (int)config('rules.report_overdue_days', 30); ?>
<section class="wrap page">
  <p class="crumbs"><a href="<?= e(url('segnalazioni')) ?>">Segnalazioni</a> › <?= e($r['comune']) ?></p>
  <div class="detail">
    <article class="detail-main">
      <div class="card-top"><span class="muted"><?= e($r['icon'] . ' ' . $r['category']) ?> · <?= e($r['comune']) ?></span><?= badge(report_statuses(), $r['status']) ?></div>
      <h1><?= e($r['title']) ?></h1>
      <p class="muted">Segnalata da <?= e(public_name($r['user_name'])) ?> il <?= e(fmt_date($r['created_at'], true)) ?></p>
      <?php if ($overdue): ?>
        <div class="flash flash-warning">Inoltrata al Comune <?= days_since($r['forwarded_at']) ?> giorni fa e ancora senza risposta.</div>
      <?php endif; ?>
      <?php if ($r['photo']): ?><figure class="photo"><img src="<?= e(upload_url($r['photo'])) ?>" alt="Foto allegata alla segnalazione"></figure><?php endif; ?>
      <div class="prose"><?= nl2p($r['description']) ?></div>

      <section class="card">
        <h2>Cronologia</h2>
        <ol class="timeline">
          <?php foreach ($updates as $up): ?>
          <li class="<?= $up['is_official'] ? 'official' : '' ?>">
            <div class="tl-meta"><?= e(fmt_date($up['created_at'], true)) ?>
              <?php if ($up['status']): ?> · <?= badge(report_statuses(), $up['status']) ?><?php endif; ?>
              <?php if ($up['is_official']): ?> · <span class="badge badge-green">Risposta del Comune</span><?php endif; ?></div>
            <?php if ($up['note']): ?><?= nl2p($up['note']) ?><?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ol>
      </section>

      <?php if (!in_array($r['status'], ['moderazione', 'respinta'], true)) partial('comments', ['comments' => $comments, 'base' => 'segnalazioni/' . $r['id']]); ?>
    </article>

    <aside class="detail-side">
      <?php if ($r['lat']): ?>
        <div class="map map-sm" data-point="<?= e($r['lat'] . ',' . $r['lng']) ?>"></div>
        <p class="small muted"><?= e($r['address'] ?: '') ?> <a href="https://www.openstreetmap.org/?mlat=<?= e($r['lat']) ?>&amp;mlon=<?= e($r['lng']) ?>#map=18/<?= e($r['lat']) ?>/<?= e($r['lng']) ?>" rel="noopener" target="_blank">Apri in OpenStreetMap</a></p>
      <?php endif; ?>

      <?php if (!in_array($r['status'], ['moderazione', 'respinta'], true)): ?>
      <div class="card">
        <p><strong><?= (int)$supports ?></strong> <?= $supports === 1 ? 'persona ha' : 'persone hanno' ?> notato lo stesso problema.</p>
        <form method="post" action="<?= e(url('segnalazioni/' . $r['id'] . '/sostieni')) ?>"><?= csrf_field() ?>
          <button class="btn <?= $supported ? 'btn-ghost' : '' ?> btn-block"><?= $supported ? '✓ Lo hai segnalato anche tu' : 'Anch\'io' ?></button>
        </form>
      </div>
      <?php endif; ?>

      <?php if ($mine && !is_staff() && !in_array($r['status'], ['risolta', 'moderazione', 'respinta'], true)): ?>
      <div class="card">
        <h2 class="h3">Il problema è stato risolto?</h2>
        <form method="post" action="<?= e(url('segnalazioni/' . $r['id'] . '/aggiorna')) ?>" class="stack"><?= csrf_field() ?>
          <input type="hidden" name="status" value="risolta">
          <label>Nota (facoltativa)<textarea name="note" rows="2"></textarea></label>
          <button class="btn btn-ghost btn-block">Segna come risolta</button>
        </form>
      </div>
      <?php endif; ?>

      <?php if (is_staff()): ?>
      <div class="card staff">
        <h2 class="h3">Gestione</h2>
        <?php if (in_array($r['status'], ['pubblicata'], true)): ?>
          <form method="post" action="<?= e(url('segnalazioni/' . $r['id'] . '/inoltra')) ?>" data-confirm="Inviare la segnalazione al Comune di <?= e($r['comune']) ?> (<?= e($r['email_segnalazioni'] ?: $r['pec'] ?: 'nessun indirizzo') ?>)?"><?= csrf_field() ?>
            <button class="btn btn-block">Inoltra al Comune</button>
          </form>
          <p class="small muted">Destinatario: <?= e($r['email_segnalazioni'] ?: $r['pec'] ?: 'non impostato') ?></p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('segnalazioni/' . $r['id'] . '/aggiorna')) ?>" class="stack"><?= csrf_field() ?>
          <label>Nuovo stato<select name="status"><option value="">(invariato)</option>
            <?php foreach (report_statuses() as $k => [$l]): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
          <label>Nota pubblica<textarea name="note" rows="3" placeholder="es. Risposta del Comune: intervento programmato entro marzo"></textarea></label>
          <label class="check"><input type="checkbox" name="official" value="1"> <span>È la risposta ufficiale del Comune</span></label>
          <button class="btn btn-ghost btn-block">Aggiorna</button>
        </form>
      </div>
      <?php endif; ?>

      <?php partial('flag', ['base' => 'segnalazioni/' . $r['id']]); ?>
    </aside>
  </div>
</section>
