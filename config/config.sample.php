<?php
/**
 * miomunicipio – configurazione.
 *
 * Copia questo file in config/config.php e modifica i valori.
 * Se config/config.php non esiste, la piattaforma usa questi valori
 * predefiniti (database SQLite in data/, email scritte su data/mail.log).
 */
return [
    // Nome e dati del sito
    'site' => [
        'name'        => 'MioMunicipio',
        'tagline'     => 'Segnala, proponi, chiedi: la piattaforma civica dei cittadini',
        // URL pubblico senza barra finale, es. https://miomunicipio.it
        // Lascia vuoto per il rilevamento automatico.
        'base_url'    => '',
        // Chi gestisce la piattaforma (titolare del trattamento dei dati)
        'operator'    => 'Nome del gestore',
        'operator_email' => 'info@example.org',
        'timezone'    => 'Europe/Rome',
        // Dove si trova il codice sorgente (obbligo di condivisione della licenza EUPL)
        'source_url'  => 'https://github.com/pinetal/miomunicipio',
        // Mostra gli errori PHP (solo in sviluppo!)
        'debug'       => false,
        // Chiave richiesta per creare il primo amministratore (protegge il primo avvio
        // su un server pubblico). Scegli una parola lunga e casuale; vuota = nessun controllo.
        'setup_key'   => '',
    ],

    // Database: 'sqlite' (nessuna configurazione) oppure 'mysql'
    'db' => [
        'driver'   => 'sqlite',
        'sqlite_path' => __DIR__ . '/../data/miomunicipio.sqlite',
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'miomunicipio',
        'user'     => 'miomunicipio',
        'password' => '',
    ],

    // Invio email: 'log' (scrive su data/mail.log), 'mail' (funzione mail() di PHP)
    // oppure 'smtp'
    'mail' => [
        'transport' => 'log',
        'from'      => 'noreply@example.org',
        'from_name' => 'MioMunicipio',
        'smtp_host' => 'smtp.example.org',
        'smtp_port' => 587,
        // 'tls' (STARTTLS, porta 587), 'ssl' (porta 465) oppure '' (nessuna cifratura)
        'smtp_secure' => 'tls',
        'smtp_user' => '',
        'smtp_pass' => '',
    ],

    // Mappa: centro e zoom iniziali (predefinito: Alessandria)
    'map' => [
        'lat'  => 44.9133,
        'lng'  => 8.6150,
        'zoom' => 12,
        'tiles' => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    ],

    // Regole di partecipazione
    'rules' => [
        // Sostegni necessari perché una proposta venga consegnata al Comune
        'proposal_threshold' => 50,
        // Segnalazioni massime per utente nell'arco di 24 ore
        'reports_per_day'    => 10,
        // Giorni dopo i quali una segnalazione inoltrata senza risposta è "in ritardo"
        'report_overdue_days' => 30,
        // Pubblica le segnalazioni solo dopo l'approvazione di un moderatore
        'moderate_reports'   => true,
        'moderate_proposals' => true,
    ],

    // Assistente AI facoltativo (API Claude di Anthropic) per scrivere le richieste FOIA.
    // Lascia vuota la chiave per disattivarlo.
    'ai' => [
        'anthropic_api_key' => '',
        'model' => 'claude-sonnet-5-5',
    ],

    // Invio delle richieste FOIA dalla piattaforma e raccolta automatica delle risposte.
    // Serve una casella di posta dedicata (es. foia@tuodominio.it) leggibile via IMAP.
    // Lascia vuoto 'address' per disattivare: i cittadini invieranno le richieste da soli.
    'foia_mailbox' => [
        'address' => '',
        // true se la casella accetta indirizzi del tipo foia+codice@dominio (plus addressing)
        'plus_addressing' => false,
        'imap_host' => '',
        'imap_port' => 993,
        'imap_ssl'  => true,
        'imap_user' => '',
        'imap_pass' => '',
        'imap_folder' => 'INBOX',
    ],

    // Chiave per avviare le attività periodiche via web (https://sito/cron?key=...),
    // se l'hosting non permette di eseguire bin/cron.php. Vuota = solo da riga di comando.
    'cron_key' => '',

    // Dimensione massima delle foto caricate, in MB
    'upload_max_mb' => 8,
];
