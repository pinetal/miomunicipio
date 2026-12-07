<?php $pct = min(100, (int)round(100 * $supports / max(1, (int)$p['threshold']))); ?>
<section class="wrap page">
  <p class="crumbs"><a href="<?= e(url('proposte')) ?>">Proposte</a> › <?= e($p['comune']) ?></p>
  <div class="detail">
    <article class="detail-main">
      <div class="card-top"><span class="muted">Comune di <?= e($p['comune']) ?></span><?= badge(proposal_statuses(), $p['status']) ?></div>
      <h1><?= e($p['title']) ?></h1>
      <p class="muted"><?= $p['kind'] === 'petizione' ? 'Promossa da' : 'Proposta da' ?> <?= e(public_name($p['user_name'])) ?> il <?= e(fmt_date($p['created_at'])) ?></p>
      <p class="lead"><?= e($p['summary']) ?></p>
      <div class="prose"><?= nl2p($p['body']) ?></div>

      <?php if ($p['status'] === 'risposta' && $p['response']): ?>
      <section class="card official-box">
        <h2>Risposta del Comune</h2>
        <p class="muted">Ricevuta il <?= e(fmt_date($p['response_at'])) ?></p>
        <?= nl2p($p['response']) ?>
      </section>
      <?php endif; ?>

      <?php if (!in_array($p['status'], ['moderazione', 'respinta'], true)) partial('arguments', ['args' => $args, 'p' => $p]); ?>

      <?php if (!in_array($p['status'], ['moderazione', 'respinta'], true)) partial('comments', ['comments' => $comments, 'base' => 'proposte/' . $p['id']]); ?>
    </article>

    <aside class="detail-side">
      <div class="card">
        <?php $isPet = $p['kind'] === 'petizione'; ?>
        <?php if ($isPet): ?><p class="small"><span class="badge badge-purple">Petizione formale</span> ai sensi dell'<?= e($p['statuto_rif']) ?></p><?php endif; ?>
        <p class="big-number"><?= (int)$supports ?> <span><?= $isPet ? 'firme' : 'sostegni' ?> su <?= (int)$p['threshold'] ?></span></p>
        <div class="progress"><span style="width: <?= $pct ?>%"></span></div>
        <?php if ($isPet && $p['status'] === 'raccolta' && !$supported): ?>
          <?php if (user() && user()['verified_at']): ?>
          <form method="post" action="<?= e(url('proposte/' . $p['id'] . '/sostieni')) ?>" class="stack" id="firma"><?= csrf_field() ?>
            <label class="check"><input type="checkbox" name="firma" value="1" required>
              <span>Firmo la petizione e acconsento all'inserimento del mio <strong>nome e cognome</strong> nell'elenco consegnato al Comune (sul sito resta visibile solo il numero delle firme).</span></label>
            <label class="check"><input type="checkbox" name="resident" value="1"> <span>Dichiaro di risiedere nel Comune di <?= e($p['comune']) ?></span></label>
            <button class="btn btn-block">Firma la petizione</button>
          </form>
          <?php else: ?>
            <a class="btn btn-block" href="<?= e(url('accedi')) ?>">Accedi per firmare</a>
          <?php endif; ?>
        <?php elseif ($p['status'] === 'raccolta'): ?>
          <form method="post" action="<?= e(url('proposte/' . $p['id'] . '/sostieni')) ?>"><?= csrf_field() ?>
            <button class="btn btn-block <?= $supported ? 'btn-ghost' : '' ?>"><?= $supported ? '✓ La sostieni (ritira)' : 'Sostieni questa proposta' ?></button>
          </form>
        <?php elseif ($p['delivered_at']): ?>
          <p class="small">Consegnata al Comune il <?= e(fmt_date($p['delivered_at'])) ?>.</p>
        <?php endif; ?>
        <?php if ($p['deadline_at'] && $p['status'] === 'consegnata'): ?>
          <p class="small <?= $p['deadline_at'] < today() ? 'text-red' : '' ?>">Secondo lo Statuto il Comune deve rispondere entro il <strong><?= e(fmt_date($p['deadline_at'])) ?></strong><?= $p['deadline_at'] < today() ? ': termine scaduto.' : '.' ?></p>
        <?php endif; ?>
        <?php if ($isPet && ($mine || is_staff())): ?>
          <p class="small"><a href="<?= e(url('proposte/' . $p['id'] . '/documento')) ?>" target="_blank">Documento della petizione con l'elenco dei firmatari</a></p>
        <?php endif; ?>
      </div>

      <?php if (is_staff()): ?>
      <div class="card staff">
        <h2 class="h3">Gestione</h2>
        <?php if ($p['status'] === 'raccolta'): ?>
          <form method="post" action="<?= e(url('proposte/' . $p['id'] . '/consegna')) ?>" data-confirm="Consegnare la proposta al Comune di <?= e($p['comune']) ?> (<?= e($p['pec'] ?: $p['email_segnalazioni'] ?: 'nessun indirizzo') ?>)?"><?= csrf_field() ?>
            <button class="btn btn-block">Consegna al Comune</button>
          </form>
          <?php if ($supports < $p['threshold']): ?><p class="small muted">Soglia non ancora raggiunta: puoi comunque consegnarla.</p><?php endif; ?>
        <?php endif; ?>
        <form method="post" action="<?= e(url('proposte/' . $p['id'] . '/risposta')) ?>" class="stack"><?= csrf_field() ?>
          <label>Stato<select name="status">
            <option value="risposta">Risposta ricevuta</option>
            <option value="archiviata">Archivia</option>
            <option value="raccolta">Riapri la raccolta</option>
          </select></label>
          <label>Testo della risposta del Comune<textarea name="response" rows="5"><?= e($p['response'] ?? '') ?></textarea></label>
          <button class="btn btn-ghost btn-block">Salva</button>
        </form>
      </div>
      <?php endif; ?>
      <?php partial('flag', ['base' => 'proposte/' . $p['id']]); ?>
    </aside>
  </div>
</section>
