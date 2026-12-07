<section class="wrap page">
  <h1>Trasparenza dei Comuni</h1>
  <p class="lead">Come rispondono i Comuni a segnalazioni, proposte e richieste di accesso arrivate attraverso la piattaforma. I numeri si aggiornano in tempo reale.</p>

  <div class="table-wrap">
    <table class="table table-stats">
      <thead>
        <tr>
          <th rowspan="2">Comune</th>
          <th colspan="4" class="group">Segnalazioni</th>
          <th colspan="3" class="group">Accesso civico (FOIA)</th>
          <th colspan="3" class="group">Proposte e petizioni</th>
        </tr>
        <tr>
          <th>Inoltrate</th><th>Con risposta</th><th>Tempo medio di risposta</th><th>Senza risposta da oltre <?= (int)config('rules.report_overdue_days', 30) ?> gg</th>
          <th>Richieste</th><th>Accolte (anche in parte)</th><th>Termine scaduto</th>
          <th>Consegnate</th><th>Con risposta</th><th>Petizioni oltre il termine</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): $r = $row['r']; $f = $row['f']; $p = $row['p']; ?>
        <tr>
          <th scope="row"><a href="<?= e(url('segnalazioni', ['comune' => $row['comune']['id']])) ?>"><?= e($row['comune']['name']) ?></a></th>
          <td><?= (int)$r['forwarded'] ?></td>
          <td><?= (int)$r['answered'] ?><?= $r['forwarded'] ? ' <span class="muted">(' . round(100 * $r['answered'] / $r['forwarded']) . '%)</span>' : '' ?></td>
          <td><?= $r['avg_days'] !== null ? e(number_format($r['avg_days'], 1, ',', '')) . ' gg' : '—' ?></td>
          <td class="<?= $r['overdue'] ? 'text-red' : '' ?>"><?= (int)$r['overdue'] ?></td>
          <td><?= $f['total'] ?></td>
          <td><?= $f['ok'] + $f['partial'] ?></td>
          <td class="<?= $f['overdue'] ? 'text-red' : '' ?>"><?= $f['overdue'] ?></td>
          <td><?= $p['delivered'] ?></td>
          <td><?= $p['answered'] ?></td>
          <td class="<?= $p['overdue'] ? 'text-red' : '' ?>"><?= $p['overdue'] ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="11" class="muted">Nessun Comune configurato.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="small muted">Il tempo di risposta va dall'inoltro della segnalazione al primo riscontro del Comune (presa in carico o risposta ufficiale). I dati riguardano solo le richieste passate dalla piattaforma, non tutta l'attività del Comune.</p>
</section>
