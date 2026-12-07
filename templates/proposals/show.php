<?php $pct = min(100, (int)round(100 * $supports / max(1, (int)$p['threshold']))); ?>
<section class="wrap page">
  <p class="crumbs"><a href="<?= e(url('proposte')) ?>">Proposte</a> › <?= e($p['comune']) ?></p>
  <div class="detail">
    <article class="detail-main">
      <div class="card-top"><span class="muted">Comune di <?= e($p['comune']) ?></span><?= badge(proposal_statuses(), $p['status']) ?></div>
      <h1><?= e($p['title']) ?></h1>
      <p class="muted">Proposta da <?= e(public_name($p['user_name'])) ?> il <?= e(fmt_date($p['created_at'])) ?></p>
      <p class="lead"><?= e($p['summary']) ?></p>
      <div class="prose"><?= nl2p($p['body']) ?></div>

      <?php if ($p['status'] === 'risposta' && $p['response']): ?>
      <section class="card official-box">
        <h2>Risposta del Comune</h2>
        <p class="muted">Ricevuta il <?= e(fmt_date($p['response_at'])) ?></p>
        <?= nl2p($p['response']) ?>
      </section>
      <?php endif; ?>

      <?php if (!in_array($p['status'], ['moderazione', 'respinta'], true)) partial('comments', ['comments' => $comments, 'base' => 'proposte/' . $p['id']]); ?>
    </article>

    <aside class="detail-side">
      <div class="card">
        <p class="big-number"><?= (int)$supports ?> <span>sostegni su <?= (int)$p['threshold'] ?></span></p>
        <div class="progress"><span style="width: <?= $pct ?>%"></span></div>
        <?php if ($p['status'] === 'raccolta'): ?>
          <form method="post" action="<?= e(url('proposte/' . $p['id'] . '/sostieni')) ?>"><?= csrf_field() ?>
            <button class="btn btn-block <?= $supported ? 'btn-ghost' : '' ?>"><?= $supported ? '✓ La sostieni (ritira)' : 'Sostieni questa proposta' ?></button>
          </form>
        <?php elseif ($p['delivered_at']): ?>
          <p class="small">Consegnata al Comune il <?= e(fmt_date($p['delivered_at'])) ?>.</p>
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
