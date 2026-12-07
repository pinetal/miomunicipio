<?php /** @var array $comments @var string $base */ ?>
<section id="commenti" class="card">
  <h2>Discussione <span class="muted">(<?= count(array_filter($comments, fn($c) => !$c['hidden'])) ?>)</span></h2>
  <?php if (!$comments): ?>
    <p class="muted">Nessun commento per ora.</p>
  <?php endif; ?>
  <ol class="comments">
    <?php foreach ($comments as $c): ?>
    <li class="comment<?= $c['hidden'] ? ' is-hidden' : '' ?>">
      <div class="comment-meta">
        <strong><?= e(public_name($c['user_name'])) ?></strong>
        <?php if (in_array($c['user_role'], ['moderator', 'admin'], true)): ?><span class="badge badge-blue">Staff</span><?php endif; ?>
        <span class="muted"><?= e(fmt_date($c['created_at'], true)) ?></span>
        <?php if ($c['hidden']): ?><span class="badge badge-red">Nascosto</span><?php endif; ?>
      </div>
      <?= nl2p($c['body']) ?>
      <div class="comment-actions">
        <?php if (is_staff()): ?>
          <form method="post" action="<?= e(url('admin/commenti/' . $c['id'])) ?>" class="inline"><?= csrf_field() ?>
            <button class="linklike"><?= $c['hidden'] ? 'Ripristina' : 'Nascondi' ?></button></form>
        <?php endif; ?>
        <details class="flag-box"><summary>Segnala</summary>
          <form method="post" action="<?= e(url('commenti/' . $c['id'] . '/abuso')) ?>"><?= csrf_field() ?>
            <label>Perché questo commento non va bene?<textarea name="reason" rows="2" required minlength="5"></textarea></label>
            <button class="btn btn-small btn-ghost">Invia ai moderatori</button>
          </form>
        </details>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php if (user() && user()['verified_at']): ?>
    <form method="post" action="<?= e(url($base . '/commenta')) ?>" class="stack">
      <?= csrf_field() ?>
      <label>Aggiungi un commento
        <textarea name="body" rows="3" required minlength="3" maxlength="3000" placeholder="Scrivi in modo rispettoso e pertinente"></textarea>
      </label>
      <div><button class="btn">Pubblica commento</button></div>
    </form>
  <?php elseif (user()): ?>
    <p class="muted">Conferma il tuo indirizzo email per commentare.</p>
  <?php else: ?>
    <p><a href="<?= e(url('accedi')) ?>">Accedi</a> o <a href="<?= e(url('registrati')) ?>">registrati</a> per partecipare alla discussione.</p>
  <?php endif; ?>
</section>
