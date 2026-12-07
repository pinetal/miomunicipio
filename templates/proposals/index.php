<section class="wrap page">
  <div class="section-head">
    <h1>Proposte dei cittadini</h1>
    <a class="btn" href="<?= e(url('proposte/nuova')) ?>">+ Nuova proposta</a>
  </div>
  <p class="lead">Ogni proposta che raggiunge <?= (int)config('rules.proposal_threshold', 50) ?> sostegni viene consegnata formalmente al Comune, e la risposta viene pubblicata qui.</p>

  <form method="get" class="filters">
    <label>Comune<select name="comune"><option value="">Tutti</option>
      <?php foreach ($comuni as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)input('comune') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label>Stato<select name="stato"><option value="">Tutti</option>
      <?php foreach (proposal_statuses() as $k => [$l]): if (in_array($k, ['moderazione', 'respinta'], true)) continue; ?>
        <option value="<?= e($k) ?>"<?= input('stato') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></label>
    <label>Ordina<select name="ordina">
      <option value="">Più recenti</option>
      <option value="sostegni"<?= input('ordina') === 'sostegni' ? ' selected' : '' ?>>Più sostenute</option>
    </select></label>
    <button class="btn btn-ghost">Filtra</button>
  </form>

  <p class="muted"><?= (int)$total ?> proposte</p>
  <div class="cards cards-2">
    <?php foreach ($items as $p) partial('proposal_card', ['p' => $p]); ?>
  </div>
  <?php if (!$items): ?><p>Nessuna proposta con questi filtri.</p><?php endif; ?>
  <?php partial('pagination', ['pg' => $pg]); ?>
</section>
