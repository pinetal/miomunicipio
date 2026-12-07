<section class="wrap page">
  <?php partial('admin_nav'); ?>
  <h1>Moderazione</h1>

  <h2>Segnalazioni da verificare <span class="muted">(<?= count($reports) ?>)</span></h2>
  <?php if (!$reports): ?><p class="muted">Nessuna segnalazione in attesa.</p><?php endif; ?>
  <?php foreach ($reports as $r): ?>
  <article class="card mod-item">
    <div class="mod-body">
      <div class="card-top"><span class="muted"><?= e($r['comune']) ?> · <?= e($r['category']) ?> · <?= e(fmt_date($r['created_at'], true)) ?></span></div>
      <h3><a href="<?= e(url('segnalazioni/' . $r['id'])) ?>"><?= e($r['title']) ?></a></h3>
      <p><?= e(excerpt($r['description'], 400)) ?></p>
      <p class="small muted">Autore: <?= e($r['user_name']) ?> &lt;<?= e($r['user_email']) ?>&gt;</p>
      <?php if ($r['photo']): ?><img class="mod-photo" src="<?= e(upload_url($r['photo'])) ?>" alt="Foto della segnalazione: controlla volti e targhe"><?php endif; ?>
    </div>
    <form method="post" action="<?= e(url('admin/modera')) ?>" class="stack mod-actions"><?= csrf_field() ?>
      <input type="hidden" name="entity" value="report"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <p class="small">Controlla: niente volti, targhe, dati personali, accuse a persone.</p>
      <button class="btn" name="action" value="approve">Pubblica</button>
      <label>Motivo del rifiuto (inviato all'autore)<textarea name="note" rows="2"></textarea></label>
      <button class="btn btn-danger" name="action" value="reject">Non pubblicare</button>
    </form>
  </article>
  <?php endforeach; ?>

  <h2>Proposte da verificare <span class="muted">(<?= count($proposals) ?>)</span></h2>
  <?php if (!$proposals): ?><p class="muted">Nessuna proposta in attesa.</p><?php endif; ?>
  <?php foreach ($proposals as $p): ?>
  <article class="card mod-item">
    <div class="mod-body">
      <div class="card-top"><span class="muted"><?= e($p['comune']) ?> · <?= e(fmt_date($p['created_at'], true)) ?></span></div>
      <h3><a href="<?= e(url('proposte/' . $p['id'])) ?>"><?= e($p['title']) ?></a></h3>
      <p><?= e($p['summary']) ?></p>
      <p class="small muted">Autore: <?= e($p['user_name']) ?> &lt;<?= e($p['user_email']) ?>&gt;</p>
    </div>
    <form method="post" action="<?= e(url('admin/modera')) ?>" class="stack mod-actions"><?= csrf_field() ?>
      <input type="hidden" name="entity" value="proposal"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <button class="btn" name="action" value="approve">Pubblica</button>
      <label>Motivo del rifiuto<textarea name="note" rows="2"></textarea></label>
      <button class="btn btn-danger" name="action" value="reject">Non pubblicare</button>
    </form>
  </article>
  <?php endforeach; ?>

  <h2>Contenuti segnalati dagli utenti <span class="muted">(<?= count($flags) ?>)</span></h2>
  <?php if (!$flags): ?><p class="muted">Nessuna segnalazione di abuso aperta.</p><?php endif; ?>
  <?php foreach ($flags as $f):
      if ($f['entity'] === 'comment') {
          $c = Database::one('SELECT * FROM comments WHERE id = ?', [$f['entity_id']]);
          $link = $c ? url(($c['entity'] === 'report' ? 'segnalazioni/' : 'proposte/') . $c['entity_id']) . '#commenti' : '#';
          $what = 'Commento: «' . excerpt($c['body'] ?? '', 200) . '»';
      } elseif ($f['entity'] === 'argument') {
          $a = Database::one('SELECT * FROM arguments WHERE id = ?', [$f['entity_id']]);
          $link = $a ? url('proposte/' . $a['proposal_id']) . '#arg-' . $a['id'] : '#';
          $what = 'Argomento: «' . excerpt($a['body'] ?? '', 200) . '»';
      } else {
          $link = url(($f['entity'] === 'report' ? 'segnalazioni/' : 'proposte/') . $f['entity_id']);
          $what = ($f['entity'] === 'report' ? 'Segnalazione' : 'Proposta') . ' n. ' . $f['entity_id'];
      } ?>
  <article class="card mod-item">
    <div class="mod-body">
      <p><a href="<?= e($link) ?>"><?= e($what) ?></a></p>
      <p><strong>Motivo:</strong> <?= e($f['reason']) ?></p>
      <p class="small muted">Da <?= e($f['user_name'] ?: 'utente anonimo') ?> · <?= e(fmt_date($f['created_at'], true)) ?></p>
    </div>
    <form method="post" action="<?= e(url('admin/abusi/' . $f['id'])) ?>" class="stack mod-actions"><?= csrf_field() ?>
      <button class="btn btn-danger" name="action" value="hide">Nascondi il contenuto</button>
      <button class="btn btn-ghost" name="action" value="dismiss">Va bene così, archivia</button>
    </form>
  </article>
  <?php endforeach; ?>

  <div class="grid-2">
    <section class="card">
      <h2 class="h3">Segnalazioni pubblicate da inoltrare (<?= count($toForward) ?>)</h2>
      <ul class="list compact">
        <?php foreach ($toForward as $r): ?><li><a href="<?= e(url('segnalazioni/' . $r['id'])) ?>"><?= e($r['title']) ?></a> <span class="muted">· <?= e($r['comune']) ?></span></li><?php endforeach; ?>
        <?php if (!$toForward): ?><li class="muted">Nessuna.</li><?php endif; ?>
      </ul>
    </section>
    <section class="card">
      <h2 class="h3">Proposte in raccolta</h2>
      <ul class="list compact">
        <?php foreach ($ready as $p): ?><li><a href="<?= e(url('proposte/' . $p['id'])) ?>"><?= e($p['title']) ?></a>
          <span class="<?= $p['supports'] >= $p['threshold'] ? 'badge badge-green' : 'muted' ?>"><?= (int)$p['supports'] ?>/<?= (int)$p['threshold'] ?></span></li><?php endforeach; ?>
        <?php if (!$ready): ?><li class="muted">Nessuna.</li><?php endif; ?>
      </ul>
    </section>
  </div>
</section>
