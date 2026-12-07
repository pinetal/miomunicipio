<section class="wrap narrow page prose">
  <h1>Come funziona</h1>
  <p class="lead"><?= e(config('site.name')) ?> è una piattaforma civica indipendente: non sostituisce i canali ufficiali del Comune, li rende più facili da usare e rende pubblici i risultati.</p>

  <h2>Segnalazioni</h2>
  <ol>
    <li>Descrivi il problema, indica il punto sulla mappa e aggiungi una foto.</li>
    <li>Un moderatore verifica che non ci siano dati personali o contenuti offensivi e pubblica la segnalazione.</li>
    <li>La segnalazione viene inoltrata via email all'indirizzo ufficiale del Comune, con il link alla scheda pubblica.</li>
    <li>Ogni risposta del Comune viene pubblicata nella cronologia. Se dopo <?= (int)config('rules.report_overdue_days', 30) ?> giorni non arriva nulla, la scheda lo mostra a tutti.</li>
    <li>Quando il problema è risolto, chi l'ha segnalato (o un moderatore) chiude la segnalazione.</li>
  </ol>
  <p>Altri cittadini possono premere "Anch'io": è il modo più semplice per mostrare che un problema riguarda molte persone, senza creare doppioni.</p>

  <h2>Proposte</h2>
  <p>Chiunque può proporre un'idea per migliorare il proprio Comune. Le proposte vengono discusse pubblicamente e raccolgono sostegni da persone con email verificata. Quando una proposta raggiunge <?= (int)config('rules.proposal_threshold', 50) ?> sostegni, viene consegnata formalmente al Comune (via PEC quando disponibile) e la risposta viene pubblicata.</p>

  <h2>Accesso civico generalizzato (FOIA)</h2>
  <p>Dal 2016 chiunque può chiedere alle pubbliche amministrazioni dati e documenti, anche quelli che non sono obbligate a pubblicare, senza dover spiegare il perché. La piattaforma ti aiuta a scrivere la richiesta in forma corretta, ti ricorda le scadenze (30 giorni per la risposta, 20 per il riesame) e tiene un registro pubblico degli esiti, così i documenti ottenuti da uno restano a disposizione di tutti.</p>
  <p>La richiesta la invii tu, dalla tua email o PEC: in questo modo resta a tutti gli effetti una tua istanza nei confronti dell'ente.</p>

  <h2>Trasparenza</h2>
  <p>Il <a href="<?= e(url('trasparenza')) ?>">cruscotto della trasparenza</a> mostra per ogni Comune quante segnalazioni ricevono risposta, in quanto tempo, quante richieste di accesso vengono accolte e quante restano senza esito. Tutti i dati sono scaricabili come <a href="<?= e(url('dati')) ?>">dati aperti</a>.</p>

  <h2>Cosa non è questa piattaforma</h2>
  <ul>
    <li>Non è un servizio di emergenza: per pericoli immediati chiama il <strong>112</strong>.</li>
    <li>Non raccoglie denunce di reati: per quelle rivolgiti alle forze dell'ordine.</li>
    <li>Non è collegata a partiti o liste elettorali e non ospita propaganda politica.</li>
  </ul>

  <h2>Software libero</h2>
  <p>Il codice della piattaforma è pubblicato con licenza EUPL-1.2: qualunque Comune, associazione o gruppo di cittadini può riutilizzarlo e migliorarlo. <a href="<?= e((string)config('site.source_url', 'https://github.com/pinetal/miomunicipio')) ?>" rel="noopener">Codice sorgente</a>.</p>
</section>
