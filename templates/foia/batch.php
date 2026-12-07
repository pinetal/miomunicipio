<?php $total = count($rows); $done = ($counts['accolta'] ?? 0) + ($counts['parziale'] ?? 0) + ($counts['riesame_ok'] ?? 0);
$drafts = $counts['bozza'] ?? 0; ?>
<section class="wrap page">
  <p class="crumbs"><a href="<?= e(url('foia')) ?>">Accesso civico</a> › Richiesta a più Comuni</p>
  <h1><?= e($b['subject']) ?></h1>
  <p class="lead">La stessa richiesta inviata a <?= $total ?> Comuni: <?= $done ?> hanno fornito i dati, del tutto o in parte.</p>

  <section class="card">
    <h2 class="h3">Cosa è stato chiesto</h2>
    <div class="prose"><?= nl2p($b['body']) ?></div>
  </section>

  <?php if ($b['mine'] && $drafts): ?>
  <div class="grid-2">
    <?php if ($platform): ?>
    <form method="post" action="<?= e(url('foia/campagne/' . $b['id'] . '/invia')) ?>" class="card stack"><?= csrf_field() ?>
      <input type="hidden" name="mode" value="piattaforma">
      <h2 class="h3">Invia tutte dalla piattaforma (<?= $drafts ?>)</h2>
      <p class="small">Le inviamo noi a ciascun Comune, con il tuo nome. Le risposte arrivano qui, Comune per Comune. I Comuni senza un indirizzo email vengono saltati.</p>
      <label class="check"><input type="checkbox" name="autorizzo" value="1" required> <span>Autorizzo l'invio delle richieste a mio nome</span></label>
      <div><button class="btn">Invia <?= $drafts ?> richieste</button></div>
    </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('foia/campagne/' . $b['id'] . '/invia')) ?>" class="card stack"><?= csrf_field() ?>
      <input type="hidden" name="mode" value="manuale">
      <h2 class="h3"><?= $platform ? 'Oppure le invio io' : 'Hai inviato le richieste?' ?></h2>
      <p class="small">Apri ogni richiesta dalla tabella qui sotto per copiare o stampare la lettera già intestata al Comune. Quando le hai inviate tutte, segna la data.</p>
      <label>Data di invio<input type="date" name="sent_at" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></label>
      <div><button class="btn btn-ghost">Segna tutte come inviate</button></div>
    </form>
  </div>
  <?php endif; ?>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Comune</th><th>Inviata</th><th>Esito</th><th>Risposta</th><th>Documento</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $f): $dl = foia_deadline($f); ?>
        <tr>
          <th scope="row"><a href="<?= e(url('foia/' . $f['id'])) ?>"><?= e($f['comune'] ?: $f['ente']) ?></a></th>
          <td><?= e(fmt_date($f['sent_at'])) ?><?= $f['via'] === 'piattaforma' ? '<br><small class="muted">dalla piattaforma</small>' : '' ?></td>
          <td><?= badge(foia_statuses(), $f['status']) ?>
            <?php if ($dl && $dl[0] < today()): ?><br><small class="text-red">Termine scaduto il <?= e(fmt_date($dl[0])) ?></small><?php elseif ($dl): ?><br><small class="muted">Scadenza <?= e(fmt_date($dl[0])) ?></small><?php endif; ?></td>
          <td class="small"><?= e(excerpt((string)$f['response_summary'], 160)) ?: '—' ?></td>
          <td><?= $f['response_file'] ? '<a href="' . e(upload_url($f['response_file'])) . '" target="_blank" rel="noopener">Apri</a>' : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$b['mine']): ?><p><a class="btn" href="<?= e(url('foia/nuova')) ?>">Fai anche tu una richiesta</a></p><?php endif; ?>
</section>
