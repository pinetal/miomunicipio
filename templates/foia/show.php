<?php $sendTo = $f['email_foia'] ?: $f['pec']; ?>
<section class="wrap page">
  <p class="crumbs"><a href="<?= e(url('foia')) ?>">Accesso civico</a> › <?= e($f['ente']) ?></p>
  <div class="detail">
    <article class="detail-main">
      <div class="card-top"><span class="muted"><?= e($f['ente']) ?></span><?= badge(foia_statuses(), $f['status']) ?></div>
      <h1><?= e($f['subject']) ?></h1>

      <?php if ($batch): ?>
        <p class="small">Fa parte di una <a href="<?= e(url('foia/campagne/' . $batch['id'])) ?>">richiesta inviata a più Comuni</a>: confronta le risposte.</p>
      <?php endif; ?>
      <?php if ($deadline): ?>
        <div class="flash <?= $deadline[0] < today() ? 'flash-error' : 'flash-info' ?>">
          <?= e($deadline[1]) ?>: <strong><?= e(fmt_date($deadline[0])) ?></strong>
          <?= $deadline[0] < today() ? '— termine scaduto.' . ($f['mine'] ? ' Puoi chiedere il riesame.' : '') : '' ?>
        </div>
      <?php endif; ?>

      <section class="card">
        <h2>Dati e documenti richiesti</h2>
        <div class="prose"><?= nl2p($f['body']) ?></div>
        <dl class="meta">
          <dt>Inviata</dt><dd><?= e(fmt_date($f['sent_at'])) ?></dd>
          <dt>Risposta</dt><dd><?= e(fmt_date($f['response_at'])) ?></dd>
        </dl>
      </section>

      <?php if ($f['response_summary'] || $f['response_file']): ?>
      <section class="card official-box">
        <h2>Risposta dell'ente</h2>
        <?= nl2p($f['response_summary']) ?>
        <?php if ($f['response_file']): ?><p><a class="btn btn-ghost" href="<?= e(upload_url($f['response_file'])) ?>" target="_blank" rel="noopener">Apri il documento ricevuto</a></p><?php endif; ?>
      </section>
      <?php endif; ?>

      <?php if ($messages): ?>
      <section class="card" id="messaggi">
        <h2>Corrispondenza</h2>
        <?php foreach ($messages as $m): ?>
        <article class="message message-<?= e($m['direction']) ?><?= $m['hidden'] ? ' is-private' : '' ?>">
          <div class="tl-meta">
            <?= $m['direction'] === 'in' ? 'Ricevuto da ' . e($m['from_addr']) : 'Inviato dalla piattaforma' ?> · <?= e(fmt_date($m['created_at'], true)) ?>
            <?php if ($m['hidden']): ?> · <span class="badge badge-grey">Visibile solo a te</span><?php endif; ?>
          </div>
          <p><strong><?= e($m['subject']) ?></strong></p>
          <details<?= $m['direction'] === 'in' ? ' open' : '' ?>><summary class="small">Testo</summary><pre class="letter small"><?= e($m['body']) ?></pre></details>
          <?php $att = json_decode((string)$m['attachments'], true) ?: []; if ($att): ?>
            <ul class="attachments">
              <?php foreach ($att as $a): ?><li><a href="<?= e(upload_url($a['file'])) ?>" target="_blank" rel="noopener">📎 <?= e($a['name']) ?></a> <span class="muted small">(<?= e(number_format(max(1, $a['size'] / 1024), 0, ',', '.')) ?> KB)</span></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if ($m['direction'] === 'in' && ($f['mine'] || is_staff())): ?>
            <form method="post" action="<?= e(url('foia/messaggi/' . $m['id'])) ?>" class="inline"><?= csrf_field() ?>
              <button class="btn btn-small btn-ghost"><?= $m['hidden'] ? 'Pubblica nel registro' : 'Rendi privato' ?></button></form>
            <?php if ($m['hidden']): ?><p class="small muted">Prima di pubblicare controlla che il testo e gli allegati non contengano tuoi dati personali (es. indirizzo, documenti).</p><?php endif; ?>
          <?php endif; ?>
        </article>
        <?php endforeach; ?>
      </section>
      <?php endif; ?>

      <?php if ($updates): ?>
      <section class="card">
        <h2>Cronologia</h2>
        <ol class="timeline">
          <?php foreach ($updates as $up): ?>
            <li><div class="tl-meta"><?= e(fmt_date($up['created_at'], true)) ?><?= $up['status'] ? ' · ' . badge(foia_statuses(), (string)$up['status']) : '' ?></div><?= nl2p(preg_replace('/^\d{4}-\d{2}-\d{2} – /', '', (string)$up['note'])) ?></li>
          <?php endforeach; ?>
        </ol>
      </section>
      <?php endif; ?>

      <?php if ($f['mine'] && $letter && $f['via'] !== 'piattaforma'): ?>
      <section class="card" id="lettera">
        <div class="section-head"><h2><?= $f['status'] === 'bozza' ? 'La tua richiesta, pronta da inviare' : 'Testo della richiesta' ?></h2>
          <span><button type="button" class="btn btn-small btn-ghost" data-copy="#letter-text">Copia testo</button>
          <a class="btn btn-small btn-ghost" href="<?= e(url('foia/' . $f['id'] . '/lettera')) ?>" target="_blank">Stampa / PDF</a></span></div>
        <pre class="letter" id="letter-text"><?= e($letter) ?></pre>
      </section>
      <?php endif; ?>
    </article>

    <aside class="detail-side">
      <?php if ($f['mine']): ?>
        <?php if ($f['status'] === 'bozza' && $platform && $target): ?>
        <div class="card">
          <h2 class="h3">Inviala dalla piattaforma</h2>
          <p class="small">La inviamo noi a <strong><?= e($target) ?></strong> con il tuo nome. Le risposte dell'ente arrivano qui e ti avvisiamo via email. Ricevi una copia di quanto inviato.</p>
          <?php if (!$f['email_foia'] && $f['pec']): ?><p class="small text-red">Attenzione: per questo Comune c'è solo la PEC, che potrebbe rifiutare messaggi da email ordinarie. In quel caso inviala tu dalla tua PEC.</p><?php endif; ?>
          <form method="post" action="<?= e(url('foia/' . $f['id'] . '/invia-piattaforma')) ?>" class="stack"><?= csrf_field() ?>
            <label class="check"><input type="checkbox" name="autorizzo" value="1" required>
              <span>Autorizzo l'invio della richiesta a mio nome. Alcuni enti potrebbero chiedermi un documento d'identità.</span></label>
            <button class="btn btn-block">Invia ora</button>
          </form>
        </div>
        <?php endif; ?>
        <?php if ($f['status'] === 'bozza'): ?>
        <div class="card">
          <h2 class="h3"><?= $platform && $target ? 'Oppure inviala tu' : 'Come inviarla' ?></h2>
          <ol class="steps">
            <li>Copia il testo o salvalo in PDF.</li>
            <li>Invialo <?= $sendTo ? 'a <strong>' . e($sendTo) . '</strong>' : "all'indirizzo PEC dell'ente (lo trovi nella sezione Amministrazione trasparente o su indicepa.gov.it)" ?>, meglio se dalla tua PEC.</li>
            <li>Se non usi la PEC né la firma digitale, allega una copia del documento d'identità.</li>
            <li>Torna qui e segna la data di invio.</li>
          </ol>
          <?php if ($sendTo): ?><p><a class="btn btn-ghost btn-block" href="mailto:<?= e($sendTo) ?>?subject=<?= rawurlencode('Richiesta di accesso civico generalizzato – ' . $f['subject']) ?>&amp;body=<?= rawurlencode($letter) ?>">Apri nel programma di posta</a></p><?php endif; ?>
          <?php if ($f['url_trasparenza']): ?><p class="small"><a href="<?= e($f['url_trasparenza']) ?>" target="_blank" rel="noopener">Amministrazione trasparente del Comune</a></p><?php endif; ?>
          <form method="post" action="<?= e(url('foia/' . $f['id'] . '/inviata')) ?>" class="stack"><?= csrf_field() ?>
            <label>Data di invio<input type="date" name="sent_at" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></label>
            <label>Inviata tramite<select name="channel"><option>PEC</option><option>email</option><option>raccomandata</option><option>consegna a mano</option></select></label>
            <button class="btn btn-block">Ho inviato la richiesta</button>
          </form>
          <form method="post" action="<?= e(url('foia/' . $f['id'] . '/elimina')) ?>" data-confirm="Eliminare questa bozza?"><?= csrf_field() ?>
            <button class="linklike small">Elimina la bozza</button></form>
        </div>
        <?php endif; ?>

        <?php if (in_array($f['status'], ['inviata', 'riesame'], true)): ?>
        <div class="card">
          <h2 class="h3"><?= $f['status'] === 'riesame' ? "Esito del riesame" : "Hai ricevuto una risposta?" ?></h2>
          <form method="post" action="<?= e(url('foia/' . $f['id'] . '/esito')) ?>" enctype="multipart/form-data" class="stack"><?= csrf_field() ?>
            <label>Esito<select name="status" required>
              <?php foreach ($f['status'] === 'riesame' ? ['riesame_ok', 'riesame_no'] : ['accolta', 'parziale', 'respinta', 'ritirata'] as $s): ?>
                <option value="<?= e($s) ?>"><?= e(foia_statuses()[$s][0]) ?></option><?php endforeach; ?>
            </select></label>
            <label>Data della risposta<input type="date" name="response_at" value="<?= e(today()) ?>" max="<?= e(today()) ?>"></label>
            <label>Sintesi (pubblica)<textarea name="summary" rows="3" placeholder="Cosa hanno risposto, in breve"></textarea></label>
            <label>Documento ricevuto (PDF o immagine, facoltativo)<input type="file" name="file" accept="application/pdf,image/*">
              <small class="muted">Sarà pubblico: prima di caricarlo togli eventuali tuoi dati personali.</small></label>
            <button class="btn btn-block">Registra l'esito</button>
          </form>
        </div>
        <?php endif; ?>

        <?php if ($riesame && $f['status'] !== 'riesame'): ?>
        <details class="card">
          <summary><strong>Chiedi il riesame</strong></summary>
          <p class="small">Se l'ente ha respinto la richiesta, l'ha accolta solo in parte o non ha risposto entro 30 giorni, puoi chiedere il riesame al Responsabile della prevenzione della corruzione e della trasparenza.</p>
          <pre class="letter small" id="riesame-text"><?= e($riesame) ?></pre>
          <p><button type="button" class="btn btn-small btn-ghost" data-copy="#riesame-text">Copia testo</button>
            <a class="btn btn-small btn-ghost" href="<?= e(url('foia/' . $f['id'] . '/lettera', ['tipo' => 'riesame'])) ?>" target="_blank">Stampa / PDF</a></p>
          <?php if ($platform && $target): ?>
          <form method="post" action="<?= e(url('foia/' . $f['id'] . '/invia-piattaforma')) ?>" class="stack"><?= csrf_field() ?>
            <input type="hidden" name="tipo" value="riesame">
            <label class="check"><input type="checkbox" name="autorizzo" value="1" required> <span>Autorizzo l'invio del riesame a mio nome</span></label>
            <button class="btn btn-block">Invia il riesame dalla piattaforma</button>
          </form>
          <p class="small muted">Oppure invialo tu e segna la data:</p>
          <?php endif; ?>
          <form method="post" action="<?= e(url('foia/' . $f['id'] . '/riesame')) ?>" class="stack"><?= csrf_field() ?>
            <label>Data di invio del riesame<input type="date" name="date" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></label>
            <button class="btn btn-ghost btn-block">Ho inviato il riesame</button>
          </form>
        </details>
        <?php endif; ?>

        <div class="card">
          <p class="small"><?= $f['is_public'] ? 'Questa richiesta è visibile nel registro pubblico, senza i tuoi dati personali.' : 'Questa richiesta è privata.' ?></p>
          <form method="post" action="<?= e(url('foia/' . $f['id'] . '/visibilita')) ?>"><?= csrf_field() ?>
            <button class="btn btn-small btn-ghost"><?= $f['is_public'] ? 'Rendi privata' : 'Pubblica nel registro' ?></button></form>
        </div>
      <?php else: ?>
        <div class="card">
          <h2 class="h3">Vuoi sapere qualcosa anche tu?</h2>
          <p class="small">Chiunque può chiedere dati e documenti pubblici, gratis e senza motivare.</p>
          <a class="btn btn-block" href="<?= e(url('foia/nuova')) ?>">Fai una richiesta</a>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</section>
