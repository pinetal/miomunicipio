<section class="wrap narrow page prose">
  <h1>Informativa sulla privacy</h1>
  <p class="notice small">Questo è un modello di informativa ai sensi degli artt. 13 e 14 del Regolamento (UE) 2016/679 (GDPR). Il gestore della piattaforma deve verificarlo e adattarlo alla propria situazione prima della messa online.</p>

  <h2>Titolare del trattamento</h2>
  <p><?= e(config('site.operator')) ?> — email: <a href="mailto:<?= e(config('site.operator_email')) ?>"><?= e(config('site.operator_email')) ?></a></p>

  <h2>Quali dati trattiamo</h2>
  <ul>
    <li><strong>Dati dell'account:</strong> nome e cognome, indirizzo email, password (conservata solo in forma cifrata).</li>
    <li><strong>Contenuti che pubblichi:</strong> segnalazioni (testo, posizione, foto), proposte, commenti, sostegni.</li>
    <li><strong>Richieste di accesso civico:</strong> oggetto, testo, recapito per la risposta, date ed esito; se scegli l'invio dalla piattaforma, anche la corrispondenza con l'ente (messaggi e allegati).</li>
    <li><strong>Firme delle petizioni formali:</strong> nome e cognome, data della firma ed eventuale dichiarazione di residenza.</li>
    <li><strong>Dati tecnici:</strong> un cookie di sessione indispensabile per il funzionamento del sito. Non usiamo cookie di profilazione né strumenti di tracciamento di terze parti.</li>
    <li><strong>Mappe:</strong> le immagini delle mappe sono caricate dai server di OpenStreetMap e l'indirizzo indicativo di una segnalazione viene suggerito dal servizio Nominatim di OpenStreetMap: per farlo il tuo browser comunica a quei server il proprio indirizzo IP. Il pulsante "Usa la mia posizione" chiede il permesso al browser e usa la posizione solo per collocare il segnaposto.</li>
  </ul>

  <h2>Per quali finalità e su quale base giuridica</h2>
  <ul>
    <li>Gestire il tuo account e permetterti di partecipare (esecuzione del servizio richiesto, art. 6.1.b GDPR).</li>
    <li>Inoltrare segnalazioni e proposte ai Comuni e pubblicarne gli esiti (esecuzione del servizio richiesto).</li>
    <li>Garantire la sicurezza della piattaforma e prevenire abusi (legittimo interesse, art. 6.1.f GDPR).</li>
  </ul>

  <h2>Cosa è pubblico</h2>
  <p>Sono pubblici i contenuti che pubblichi e, accanto, il tuo nome e l'iniziale del cognome (es. "Mario R."). L'indirizzo email non è mai pubblico. Nel registro delle richieste di accesso civico compaiono solo ente, oggetto, date ed esito: mai il nome o il recapito di chi ha fatto la richiesta. Le foto vengono ricodificate, eliminando i metadati (compresa la posizione GPS dello scatto).</p>

  <h2>A chi comunichiamo i dati</h2>
  <p>Il contenuto delle segnalazioni e delle proposte viene inviato all'indirizzo ufficiale del Comune interessato, senza il tuo nome e la tua email.</p>
  <p>Fanno eccezione, solo con il tuo consenso esplicito al momento dell'azione: le <strong>petizioni formali</strong>, per le quali nome e cognome dei firmatari (e la dichiarazione di residenza, se data) vengono inviati al Comune insieme al testo, mentre sul sito compare solo il numero delle firme; le <strong>richieste di accesso civico inviate dalla piattaforma</strong>, che riportano il tuo nome e vengono spedite all'ente per tuo conto. Le risposte dell'ente arrivano a una casella gestita dal titolare e restano visibili solo a te finché non decidi di pubblicarle.</p>
  <p>Le richieste di accesso civico che invii tu vanno direttamente dal tuo indirizzo all'ente. I dati sono conservati sul server del fornitore di hosting, che agisce come responsabile del trattamento.<?php if (Ai::enabled()): ?> Se usi l'assistente per scrivere una richiesta di accesso civico, il testo che scrivi nel relativo campo viene inviato ad Anthropic PBC (fornitore del servizio di intelligenza artificiale) per generare la proposta di testo.<?php endif; ?></p>

  <h2>Per quanto tempo</h2>
  <p>I dati dell'account sono conservati fino a quando non elimini l'account. I contenuti pubblicati restano visibili in forma anonima anche dopo la cancellazione dell'account, perché fanno parte della documentazione pubblica dei rapporti con i Comuni.</p>

  <h2>I tuoi diritti</h2>
  <p>Puoi chiedere l'accesso ai tuoi dati, la rettifica, la cancellazione, la limitazione del trattamento, la portabilità e opporti al trattamento (artt. 15-22 GDPR) scrivendo al titolare. Puoi eliminare il tuo account in qualunque momento dal tuo profilo. Hai il diritto di proporre reclamo al Garante per la protezione dei dati personali (www.garanteprivacy.it).</p>
</section>
