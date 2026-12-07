<section class="wrap page">
  <div class="section-head">
    <h1>Accesso civico generalizzato (FOIA)</h1>
    <a class="btn" href="<?= e(url('foia/nuova')) ?>">+ Nuova richiesta</a>
  </div>

  <div class="grid-3 explainer">
    <div class="card">
      <h2 class="h3">Chiunque può chiedere</h2>
      <p>Non serve essere residenti né spiegare il motivo. L'art. 5, comma 2, del d.lgs. 33/2013 dà a tutti il diritto di accedere ai dati e ai documenti delle pubbliche amministrazioni, con i soli limiti previsti dall'art. 5-bis (privacy, sicurezza, segreti tutelati dalla legge).</p>
    </div>
    <div class="card">
      <h2 class="h3">30 giorni per rispondere</h2>
      <p>L'ente deve rispondere con un provvedimento motivato entro 30 giorni. Se non risponde o rifiuta, puoi chiedere il riesame al Responsabile per la trasparenza, che decide entro 20 giorni. Contro la decisione è possibile il ricorso al TAR o, per gli enti locali, al difensore civico competente per territorio.</p>
    </div>
    <div class="card">
      <h2 class="h3">Gratis in formato elettronico</h2>
      <p>Il rilascio in formato elettronico è gratuito: si può chiedere solo il rimborso del costo effettivo di riproduzione su supporti materiali. Ti prepariamo il testo della richiesta; tu la invii con la tua email o PEC e registri qui l'esito.</p>
    </div>
  </div>

  <?php if (!empty($batches)): ?>
  <h2>Richieste a più Comuni</h2>
  <ul class="list">
    <?php foreach ($batches as $b): ?>
    <li><a class="list-item" href="<?= e(url('foia/campagne/' . $b['id'])) ?>">
      <span class="list-icon" aria-hidden="true">📨</span>
      <span class="list-body"><strong><?= e($b['subject']) ?></strong><span class="muted"><?= (int)$b['n'] ?> Comuni · <?= (int)$b['ok'] ?> hanno fornito i dati · dal <?= e(fmt_date($b['created_at'])) ?></span></span>
    </a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <div class="section-head">
    <h2>Registro pubblico delle richieste</h2>
    <form method="get" class="filters inline-filters">
      <label class="sr-only" for="fc">Comune</label>
      <select name="comune" id="fc" onchange="this.form.submit()"><option value="">Tutti i Comuni</option>
        <?php foreach ($comuni as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)input('comune') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <noscript><button class="btn btn-ghost">Filtra</button></noscript>
    </form>
  </div>
  <p class="small muted">Il registro mostra l'oggetto, le date e l'esito, mai i dati personali di chi ha fatto la richiesta. <a href="<?= e(url('dati/foia.csv')) ?>">Scarica in CSV</a>.</p>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Ente</th><th>Oggetto</th><th>Inviata</th><th>Esito</th></tr></thead>
      <tbody>
        <?php foreach ($items as $f): $dl = foia_deadline($f); ?>
        <tr>
          <td><?= e($f['ente']) ?></td>
          <td><a href="<?= e(url('foia/' . $f['id'])) ?>"><?= e($f['subject']) ?></a></td>
          <td><?= e(fmt_date($f['sent_at'])) ?></td>
          <td><?= badge(foia_statuses(), $f['status']) ?>
            <?php if ($dl && $dl[0] < today()): ?><br><small class="text-red">Termine scaduto il <?= e(fmt_date($dl[0])) ?></small><?php endif; ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?><tr><td colspan="4" class="muted">Nessuna richiesta nel registro.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php partial('pagination', ['pg' => $pg]); ?>
</section>
