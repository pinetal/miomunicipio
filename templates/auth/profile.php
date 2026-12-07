<section class="wrap page">
  <h1>Il mio profilo</h1>
  <?php if (!$u['verified_at']): ?>
    <div class="flash flash-warning row-between">
      <span>Il tuo indirizzo <strong><?= e($u['email']) ?></strong> non è ancora confermato: apri il link che ti abbiamo inviato.</span>
      <form method="post" action="<?= e(url('profilo')) ?>" class="inline"><?= csrf_field() ?>
        <input type="hidden" name="action" value="resend"><button class="btn btn-small">Invia di nuovo</button></form>
    </div>
  <?php endif; ?>

  <div class="grid-3">
    <section class="card">
      <h2>Le mie segnalazioni</h2>
      <?php if (!$reports): ?><p class="muted">Nessuna. <a href="<?= e(url('segnalazioni/nuova')) ?>">Segnala un problema</a>.</p><?php endif; ?>
      <ul class="list compact">
        <?php foreach ($reports as $r): ?>
        <li><a href="<?= e(url('segnalazioni/' . $r['id'])) ?>"><?= e($r['title']) ?></a> <?= badge(report_statuses(), $r['status']) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="card">
      <h2>Le mie proposte</h2>
      <?php if (!$proposals): ?><p class="muted">Nessuna. <a href="<?= e(url('proposte/nuova')) ?>">Proponi un'idea</a>.</p><?php endif; ?>
      <ul class="list compact">
        <?php foreach ($proposals as $p): ?>
        <li><a href="<?= e(url('proposte/' . $p['id'])) ?>"><?= e($p['title']) ?></a> <?= badge(proposal_statuses(), $p['status']) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="card">
      <h2>Le mie richieste FOIA</h2>
      <?php if (!$foias): ?><p class="muted">Nessuna. <a href="<?= e(url('foia/nuova')) ?>">Fai una richiesta</a>.</p><?php endif; ?>
      <ul class="list compact">
        <?php foreach ($foias as $f): $dl = foia_deadline($f); ?>
        <li><a href="<?= e(url('foia/' . $f['id'])) ?>"><?= e($f['subject']) ?></a> <?= badge(foia_statuses(), $f['status']) ?>
          <?php if ($dl): ?><br><small class="<?= $dl[0] < today() ? 'text-red' : 'muted' ?>">Scadenza <?= e(fmt_date($dl[0])) ?></small><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>

  <div class="grid-2">
    <section class="card">
      <h2>Dati dell'account</h2>
      <p class="muted">Email: <?= e($u['email']) ?></p>
      <form method="post" action="<?= e(url('profilo')) ?>" class="stack"><?= csrf_field() ?>
        <input type="hidden" name="action" value="name">
        <label>Nome e cognome<input type="text" name="name" value="<?= e($u['name']) ?>" minlength="3" required></label>
        <div><button class="btn btn-ghost">Salva nome</button></div>
      </form>
      <form method="post" action="<?= e(url('profilo')) ?>" class="stack"><?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <label>Password attuale<input type="password" name="current" required autocomplete="current-password"></label>
        <label>Nuova password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <div><button class="btn btn-ghost">Cambia password</button></div>
      </form>
    </section>
    <section class="card">
      <h2>Elimina l'account</h2>
      <p>I tuoi dati personali (nome, email, recapiti) vengono cancellati. Segnalazioni, proposte e commenti già pubblicati restano visibili come "Utente eliminato", perché fanno parte della storia pubblica delle richieste al Comune.</p>
      <form method="post" action="<?= e(url('profilo')) ?>" class="stack" data-confirm="Vuoi davvero eliminare il tuo account? L'operazione non si può annullare."><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <label>Conferma con la password<input type="password" name="current" required autocomplete="current-password"></label>
        <div><button class="btn btn-danger">Elimina il mio account</button></div>
      </form>
    </section>
  </div>
</section>
