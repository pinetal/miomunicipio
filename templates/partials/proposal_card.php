<?php $pct = min(100, (int)round(100 * (int)$p['supports'] / max(1, (int)$p['threshold']))); ?>
<a class="card proposal-card" href="<?= e(url('proposte/' . $p['id'])) ?>">
  <div class="card-top"><span class="muted"><?= e($p['comune']) ?></span><?= badge(proposal_statuses(), $p['status']) ?></div>
  <h3><?= e($p['title']) ?></h3>
  <?php if (($p['kind'] ?? '') === 'petizione'): ?><p class="small"><span class="badge badge-purple">Petizione formale</span></p><?php endif; ?>
  <p><?= e(excerpt($p['summary'], 180)) ?></p>
  <div class="progress" role="progressbar" aria-valuenow="<?= (int)$p['supports'] ?>" aria-valuemin="0" aria-valuemax="<?= (int)$p['threshold'] ?>">
    <span style="width: <?= $pct ?>%"></span>
  </div>
  <p class="small muted"><strong><?= (int)$p['supports'] ?></strong> <?= ($p['kind'] ?? '') === 'petizione' ? 'firme' : 'sostegni' ?> su <?= (int)$p['threshold'] ?> necessari</p>
</a>
