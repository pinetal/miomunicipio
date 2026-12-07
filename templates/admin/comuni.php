<?php $c = $edit ?? []; ?>
<section class="wrap page">
  <?php partial('admin_nav'); ?>
  <h1>Comuni</h1>
  <div class="grid-2">
    <form method="post" action="<?= e(url('admin/comuni')) ?>" class="card stack" id="form-comune"><?= csrf_field() ?>
      <h2 class="h3"><?= $c ? 'Modifica ' . e($c['name']) : 'Aggiungi un Comune' ?></h2>
      <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
      <div class="grid-2">
        <label>Nome<input type="text" name="name" required value="<?= e($c['name'] ?? '') ?>"></label>
        <label>Provincia<input type="text" name="provincia" maxlength="4" placeholder="AL" value="<?= e($c['provincia'] ?? '') ?>"></label>
      </div>
      <label>Email per le segnalazioni<input type="email" name="email_segnalazioni" placeholder="es. urp@comune.esempio.it" value="<?= e($c['email_segnalazioni'] ?? '') ?>">
        <small class="muted">Ufficio relazioni con il pubblico o ufficio tecnico: qui arrivano le segnalazioni inoltrate.</small></label>
      <label>PEC istituzionale<input type="email" name="pec" value="<?= e($c['pec'] ?? '') ?>">
        <small class="muted">Usata per consegnare le proposte. La trovi su indicepa.gov.it.</small></label>
      <label>Email per l'accesso civico (FOIA)<input type="email" name="email_foia" value="<?= e($c['email_foia'] ?? '') ?>">
        <small class="muted">Se vuota, ai cittadini viene suggerita la PEC.</small></label>
      <label>Pagina "Amministrazione trasparente"<input type="url" name="url_trasparenza" value="<?= e($c['url_trasparenza'] ?? '') ?>"></label>
      <fieldset>
        <legend>Petizioni secondo lo Statuto</legend>
        <p class="small muted">Compila questi campi solo dopo aver letto lo Statuto del Comune (lo trovi in "Amministrazione trasparente" → Disposizioni generali). Se il riferimento è vuoto, nel Comune si possono fare solo proposte.</p>
        <label>Riferimento allo Statuto<input type="text" name="statuto_rif" placeholder="art. 12 dello Statuto comunale" value="<?= e($c['statuto_rif'] ?? '') ?>">
          <small class="muted">Inizia con "art.": comparirà come "ai sensi dell'art. 12 dello Statuto comunale".</small></label>
        <div class="grid-2">
          <label>Firme richieste<input type="number" name="petizione_firme" min="0" value="<?= e((string)($c['petizione_firme'] ?? '')) ?>"></label>
          <label>Giorni per la risposta<input type="number" name="petizione_giorni" min="0" value="<?= e((string)($c['petizione_giorni'] ?? '')) ?>"></label>
        </div>
      </fieldset>
      <label class="check"><input type="checkbox" name="active" value="1"<?= ($c['active'] ?? 1) ? ' checked' : '' ?>> <span>Attivo (compare nei moduli)</span></label>
      <div><button class="btn">Salva</button> <?php if ($c): ?><a href="<?= e(url('admin/comuni')) ?>">Annulla</a><?php endif; ?></div>
    </form>

    <form method="post" action="<?= e(url('admin/comuni/importa')) ?>" enctype="multipart/form-data" class="card stack"><?= csrf_field() ?>
      <h2 class="h3">Importa da CSV</h2>
      <p class="small">Prima riga di intestazione, separatore punto e virgola o virgola:</p>
      <pre class="small">nome;provincia;email_segnalazioni;pec;email_foia;url_trasparenza;statuto_rif;petizione_firme;petizione_giorni
Alessandria;AL;urp@…;protocollo@pec…;;https://…;art. 12 dello Statuto comunale;300;60</pre>
      <p class="small muted">Le colonne non presenti nel file restano invariate.</p>
      <p class="small muted">I Comuni già presenti (stesso nome) vengono aggiornati.</p>
      <input type="file" name="csv" accept=".csv,text/csv" required>
      <div><button class="btn btn-ghost">Importa</button></div>
    </form>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Comune</th><th>Email segnalazioni</th><th>PEC</th><th>Email FOIA</th><th>Petizioni</th><th>Stato</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($comuni as $row): ?>
        <tr<?= $row['active'] ? '' : ' class="muted"' ?>>
          <td><?= e($row['name']) ?><?= $row['provincia'] ? ' (' . e($row['provincia']) . ')' : '' ?></td>
          <td><?= e($row['email_segnalazioni'] ?: '—') ?></td>
          <td><?= e($row['pec'] ?: '—') ?></td>
          <td><?= e($row['email_foia'] ?: '—') ?></td>
          <td><?= $row['statuto_rif'] ? e($row['statuto_rif']) . ($row['petizione_firme'] ? ' · ' . (int)$row['petizione_firme'] . ' firme' : '') : '—' ?></td>
          <td><?= $row['active'] ? 'Attivo' : 'Disattivato' ?></td>
          <td><a href="<?= e(url('admin/comuni', ['modifica' => $row['id']])) ?>#form-comune">Modifica</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
