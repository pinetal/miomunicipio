<?php /** @var array $args @var array $p */
$canPost = user() && user()['verified_at'] && !in_array($p['status'], ['moderazione', 'respinta'], true); ?>
<section id="argomenti" class="card">
  <h2>Argomenti a favore e contro</h2>
  <p class="small muted">Un argomento per riquadro, breve e concreto. Segna come "utili" quelli che ti convincono, anche se non sei d'accordo con la proposta.</p>
  <div class="args">
    <?php foreach (['pro' => 'A favore', 'contro' => 'Contro'] as $side => $label): ?>
    <div class="args-col args-<?= $side ?>">
      <h3><?= $label ?> <span class="muted">(<?= count($args[$side]) ?>)</span></h3>
      <?php if (!$args[$side]): ?><p class="small muted">Ancora nessun argomento.</p><?php endif; ?>
      <?php foreach ($args[$side] as $a): ?>
      <div class="arg<?= $a['hidden'] ? ' is-hidden' : '' ?>" id="arg-<?= (int)$a['id'] ?>">
        <p><?= nl2br(e($a['body'])) ?></p>
        <div class="arg-meta">
          <span class="muted small"><?= e(public_name($a['user_name'])) ?></span>
          <?php if (user() && user()['verified_at'] && (int)user()['id'] !== (int)$a['user_id'] && !$a['hidden']): ?>
          <form method="post" action="<?= e(url('argomenti/' . $a['id'] . '/utile')) ?>" class="inline"><?= csrf_field() ?>
            <button class="btn btn-small <?= $a['voted'] ? '' : 'btn-ghost' ?>" aria-pressed="<?= $a['voted'] ? 'true' : 'false' ?>">👍 Utile · <?= (int)$a['votes'] ?></button></form>
          <?php else: ?>
            <span class="small muted">👍 <?= (int)$a['votes'] ?></span>
          <?php endif; ?>
          <?php if (is_staff()): ?>
            <form method="post" action="<?= e(url('admin/argomenti/' . $a['id'])) ?>" class="inline"><?= csrf_field() ?>
              <button class="linklike small"><?= $a['hidden'] ? 'Ripristina' : 'Nascondi' ?></button></form>
          <?php endif; ?>
          <details class="flag-box"><summary>Segnala</summary>
            <form method="post" action="<?= e(url('argomenti/' . $a['id'] . '/abuso')) ?>"><?= csrf_field() ?>
              <label>Cosa non va?<textarea name="reason" rows="2" required minlength="5"></textarea></label>
              <button class="btn btn-small btn-ghost">Invia ai moderatori</button></form>
          </details>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if ($canPost): ?>
  <form method="post" action="<?= e(url('proposte/' . $p['id'] . '/argomenti')) ?>" class="stack arg-form"><?= csrf_field() ?>
    <div class="row-form">
      <label class="check"><input type="radio" name="side" value="pro" checked> <span>A favore</span></label>
      <label class="check"><input type="radio" name="side" value="contro"> <span>Contro</span></label>
    </div>
    <label class="sr-only" for="arg-body">Il tuo argomento</label>
    <textarea id="arg-body" name="body" rows="2" minlength="10" maxlength="600" required placeholder="es. Libererebbe i marciapiedi dalle bici legate ai pali"></textarea>
    <div><button class="btn btn-ghost">Aggiungi argomento</button></div>
  </form>
  <?php elseif (!user()): ?>
  <p class="small"><a href="<?= e(url('accedi')) ?>">Accedi</a> per aggiungere un argomento.</p>
  <?php endif; ?>
</section>
