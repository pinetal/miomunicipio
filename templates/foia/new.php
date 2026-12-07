<section class="wrap narrow page">
  <h1>Nuova richiesta di accesso civico</h1>
  <p class="lead">Compila i campi: prepariamo noi il testo formale della richiesta, pronto da inviare all'ente con la tua email o PEC.</p>

  <form method="post" action="<?= e(url('foia/nuova')) ?>" class="card stack" id="foia-form">
    <?= csrf_field() ?>

    <fieldset>
      <legend>1. A chi chiedi?</legend>
      <label class="check"><input type="checkbox" name="multi" value="1" data-foia-multi<?= old('multi') ? ' checked' : '' ?>>
        <span><strong>Stessa richiesta a più Comuni</strong> – utile per confrontare come rispondono (es. gli stessi dati in tutta la provincia)</span></label>
      <div data-foia-multibox hidden>
        <label class="check"><input type="checkbox" data-foia-all> <span><em>Seleziona tutti</em></span></label>
        <div class="multi-grid">
          <?php foreach ($comuni as $c): ?>
            <label class="check"><input type="checkbox" name="comuni[]" value="<?= (int)$c['id'] ?>"> <span><?= e($c['name']) ?></span></label>
          <?php endforeach; ?>
        </div>
      </div>
      <div data-foia-single class="stack">
      <label>Comune
        <select name="comune_id" data-foia-comune>
          <option value="">Un altro ente (scrivi sotto)</option>
          <?php foreach ($comuni as $c): ?><option value="<?= (int)$c['id'] ?>"<?= old('comune_id') == $c['id'] ? ' selected' : '' ?>>Comune di <?= e($c['name']) ?></option><?php endforeach; ?>
        </select></label>
      <label data-foia-ente>Altro ente
        <input type="text" name="ente" placeholder="es. ASL AL, Provincia di Alessandria, Regione Piemonte" value="<?= e(old('ente')) ?>"></label>
      </div>
    </fieldset>

    <fieldset>
      <legend>2. Cosa vuoi sapere?</legend>
      <?php if ($ai): ?>
      <div class="assistant">
        <label>Descrivilo con parole tue
          <textarea id="foia-need" rows="3" placeholder="es. Vorrei sapere quanto ha speso il Comune per la manutenzione delle strade negli ultimi tre anni e quali ditte hanno fatto i lavori"></textarea></label>
        <button type="button" class="btn btn-small btn-ghost" data-foia-ai data-url="<?= e(url('foia/assistente')) ?>">✨ Scrivi la richiesta per me</button>
        <p class="small muted" data-foia-ai-status>L'assistente propone oggetto ed elenco: controllali e modificali prima di salvare.</p>
      </div>
      <?php endif; ?>
      <label>Oggetto
        <input type="text" name="subject" required minlength="8" maxlength="200" placeholder="es. Spese per la manutenzione stradale 2023–2025" value="<?= e(old('subject')) ?>"></label>
      <label>Dati e documenti richiesti
        <textarea name="body" rows="7" required minlength="20" placeholder="- Determinazioni di affidamento dei lavori di manutenzione stradale dal 1/1/2023 a oggi&#10;- Importi liquidati per ciascun affidamento"><?= e(old('body')) ?></textarea>
        <small class="muted">Sii preciso: periodo, tipo di documento, argomento. Il FOIA dà accesso a dati e documenti che esistono già, non obbliga l'ente a fare nuove elaborazioni.</small></label>
    </fieldset>

    <fieldset>
      <legend>3. Come vuoi ricevere la risposta?</legend>
      <label>Recapito per la risposta (email o PEC)
        <input type="email" name="contact" value="<?= e(old('contact', $u['email'])) ?>" required>
        <small class="muted">Compare solo nella lettera che invierai tu, mai nel registro pubblico.</small></label>
      <label>Formato
        <select name="format">
          <option value="elettronico">Formato elettronico, gratuito (consigliato)</option>
          <option value="copia"<?= old('format') === 'copia' ? ' selected' : '' ?>>Copia cartacea</option>
          <option value="visione"<?= old('format') === 'visione' ? ' selected' : '' ?>>Presa visione presso l'ufficio</option>
        </select></label>
      <label class="check"><input type="checkbox" name="private" value="1"<?= old('private') ? ' checked' : '' ?>>
        <span>Non mostrare questa richiesta nel registro pubblico</span></label>
    </fieldset>

    <div><button class="btn btn-lg">Prepara la richiesta</button></div>
  </form>
</section>
