<?php $needsMap = true; ?>
<section class="hero">
  <div class="wrap hero-inner">
    <div class="hero-text">
      <p class="eyebrow">Piattaforma civica indipendente</p>
      <h1>Il tuo Comune ti ascolta meglio se ti ascoltano tutti.</h1>
      <p class="lead">Segnala un problema, proponi una soluzione, chiedi i documenti pubblici. Ogni richiesta arriva al Comune per i canali ufficiali e il suo esito resta visibile a tutti.</p>
      <div class="hero-actions">
        <a class="btn btn-lg" href="<?= e(url('segnalazioni/nuova')) ?>">Segnala un problema</a>
        <a class="btn btn-lg btn-ghost" href="<?= e(url('come-funziona')) ?>">Come funziona</a>
      </div>
    </div>
    <div class="hero-map" id="home-map" data-map-points="<?= e(url('api/mappa')) ?>" role="img" aria-label="Mappa delle segnalazioni"></div>
  </div>
</section>

<section class="wrap pillars">
  <a class="pillar" href="<?= e(url('segnalazioni')) ?>">
    <span class="pillar-n">01</span>
    <h2>Segnala</h2>
    <p>Buche, lampioni spenti, rifiuti, barriere architettoniche. Foto e posizione sulla mappa: inoltriamo al Comune e seguiamo la risposta.</p>
    <span class="pillar-link">Vedi le segnalazioni →</span>
  </a>
  <a class="pillar" href="<?= e(url('proposte')) ?>">
    <span class="pillar-n">02</span>
    <h2>Proponi</h2>
    <p>Un'idea per il quartiere? Pubblicala e raccogli sostegni. Al raggiungimento della soglia la consegniamo formalmente al Comune.</p>
    <span class="pillar-link">Vedi le proposte →</span>
  </a>
  <a class="pillar" href="<?= e(url('foia')) ?>">
    <span class="pillar-n">03</span>
    <h2>Chiedi</h2>
    <p>Con l'accesso civico generalizzato (FOIA) chiunque può ottenere dati e documenti pubblici, senza motivare. Ti aiutiamo a scrivere la richiesta.</p>
    <span class="pillar-link">Fai una richiesta →</span>
  </a>
  <a class="pillar" href="<?= e(url('trasparenza')) ?>">
    <span class="pillar-n">04</span>
    <h2>Verifica</h2>
    <p>Quante segnalazioni ricevono risposta, in quanti giorni, quante richieste restano senza esito: i numeri di ogni Comune, aggiornati in tempo reale.</p>
    <span class="pillar-link">Apri il cruscotto →</span>
  </a>
</section>

<section class="band">
  <div class="wrap stats">
    <div><strong><?= (int)$stats['reports'] ?></strong><span>segnalazioni</span></div>
    <div><strong><?= (int)$stats['resolved'] ?></strong><span>problemi risolti</span></div>
    <div><strong><?= (int)$stats['proposals'] ?></strong><span>proposte</span></div>
    <div><strong><?= (int)$stats['foia'] ?></strong><span>richieste FOIA</span></div>
  </div>
</section>

<section class="wrap two-col">
  <div>
    <div class="section-head"><h2>Ultime segnalazioni</h2><a href="<?= e(url('segnalazioni')) ?>">Tutte</a></div>
    <?php if (!$reports): ?><p class="muted">Nessuna segnalazione ancora. <a href="<?= e(url('segnalazioni/nuova')) ?>">Fai la prima.</a></p><?php endif; ?>
    <ul class="list">
      <?php foreach ($reports as $r): ?>
      <li>
        <a href="<?= e(url('segnalazioni/' . $r['id'])) ?>" class="list-item">
          <span class="list-icon" aria-hidden="true"><?= e($r['icon']) ?></span>
          <span class="list-body"><strong><?= e($r['title']) ?></strong>
          <span class="muted"><?= e($r['comune']) ?> · <?= e(fmt_date($r['created_at'])) ?></span></span>
          <?= badge(report_statuses(), $r['status']) ?>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div>
    <div class="section-head"><h2>Proposte da sostenere</h2><a href="<?= e(url('proposte')) ?>">Tutte</a></div>
    <?php if (!$proposals): ?><p class="muted">Nessuna proposta in raccolta. <a href="<?= e(url('proposte/nuova')) ?>">Proponi un'idea.</a></p><?php endif; ?>
    <?php foreach ($proposals as $p): partial('proposal_card', ['p' => $p]); endforeach; ?>
  </div>
</section>
