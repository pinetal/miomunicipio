<section class="wrap narrow page">
  <h1>Nuova proposta</h1>
  <p class="lead">Una buona proposta spiega il problema, la soluzione e perché conviene a tutti. Più è concreta, più è facile che il Comune la prenda in considerazione.</p>
  <form method="post" action="<?= e(url('proposte/nuova')) ?>" class="card stack">
    <?= csrf_field() ?>
    <label>A quale Comune è rivolta?
      <select name="comune_id" required><option value="">Scegli…</option>
        <?php foreach ($comuni as $c): ?><option value="<?= (int)$c['id'] ?>"<?= old('comune_id') == $c['id'] ? ' selected' : '' ?>
          data-statuto="<?= e($c['statuto_rif'] ?? '') ?>" data-firme="<?= (int)($c['petizione_firme'] ?? 0) ?>" data-giorni="<?= (int)($c['petizione_giorni'] ?? 0) ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></label>
    <fieldset data-petition-box hidden>
      <legend>Che tipo di iniziativa?</legend>
      <label class="check"><input type="radio" name="kind" value="proposta"<?= old('kind', 'proposta') !== 'petizione' ? ' checked' : '' ?>>
        <span><strong>Proposta</strong> – raccoglie sostegni e viene inoltrata al Comune al raggiungimento di <?= (int)config('rules.proposal_threshold', 50) ?> sostegni.</span></label>
      <label class="check"><input type="radio" name="kind" value="petizione"<?= old('kind') === 'petizione' ? ' checked' : '' ?>>
        <span><strong>Petizione formale</strong> ai sensi dell'<span data-petition-rif></span>: chi firma accetta che il proprio nome compaia nell'elenco consegnato al Comune. <span data-petition-info></span></span></label>
      <label class="check"><input type="checkbox" name="resident" value="1"> <span>Dichiaro di risiedere in questo Comune</span></label>
      <p class="small muted">Le regole su firme e residenza cambiano da Comune a Comune: verifica lo Statuto. Se richiede firme autenticate, l'elenco raccolto qui serve come base per la raccolta su carta.</p>
    </fieldset>
    <label>Titolo<input type="text" name="title" required minlength="8" maxlength="140" placeholder="es. Una rastrelliera per bici davanti alla stazione" value="<?= e(old('title')) ?>"></label>
    <label>In breve <small class="muted">(max 400 caratteri, compare nell'elenco)</small>
      <textarea name="summary" rows="3" required minlength="20" maxlength="400"><?= e(old('summary')) ?></textarea></label>
    <label>La proposta completa
      <textarea name="body" rows="12" required minlength="100" placeholder="Il problema: …&#10;&#10;La soluzione proposta: …&#10;&#10;Costi e tempi stimati: …&#10;&#10;Chi ne beneficia: …"><?= e(old('body')) ?></textarea></label>
    <p class="small muted">La proposta viene pubblicata dopo la verifica di un moderatore. Il tuo sostegno è già incluso.</p>
    <div><button class="btn btn-lg">Pubblica la proposta</button></div>
  </form>
</section>
