<?php
declare(strict_types=1);

/**
 * Assistente facoltativo basato sull'API Claude di Anthropic.
 * Si attiva solo se in configurazione è presente una chiave API.
 */
final class Ai
{
    public static function enabled(): bool
    {
        return (string)config('ai.anthropic_api_key', '') !== '' && function_exists('curl_init');
    }

    /**
     * Trasforma una domanda scritta liberamente dal cittadino nell'elenco
     * preciso dei dati e documenti da chiedere con l'accesso civico generalizzato.
     */
    public static function foiaDraft(string $ente, string $need): ?array
    {
        $system = "Sei un assistente che aiuta i cittadini italiani a scrivere richieste di accesso civico "
            . "generalizzato (FOIA, art. 5, comma 2, d.lgs. 33/2013). Ricevi la descrizione informale di ciò che "
            . "il cittadino vuole sapere e restituisci SOLO un oggetto JSON con due campi: "
            . "\"subject\" (oggetto sintetico della richiesta, massimo 120 caratteri) e "
            . "\"items\" (testo con l'elenco puntato, una riga per voce che inizia con \"- \", dei dati e documenti "
            . "da richiedere, formulati in modo preciso, identificabile e non esplorativo, con periodi temporali "
            . "chiari). Non inventare numeri di protocollo, nomi di persone o atti specifici che il cittadino non ha "
            . "citato. Non chiedere dati personali di terzi: se servono, chiedi i documenti in forma anonimizzata o "
            . "aggregata. Ricorda che il FOIA dà accesso a dati e documenti esistenti, non obbliga l'ente a elaborare "
            . "informazioni nuove. Scrivi in italiano formale e chiaro.";
        $user = "Ente destinatario: $ente\n\nCosa vuole sapere il cittadino:\n$need";
        $payload = [
            'model' => (string)config('ai.model', 'claude-sonnet-5-5'),
            'max_tokens' => 1200,
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => $user]],
        ];
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => [
                'content-type: application/json',
                'x-api-key: ' . config('ai.anthropic_api_key'),
                'anthropic-version: 2023-06-01',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res === false || $code !== 200) {
            log_event("Errore API Claude (HTTP $code)");
            return null;
        }
        $data = json_decode((string)$res, true);
        $text = $data['content'][0]['text'] ?? '';
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $out = json_decode($m[0], true);
            if (is_array($out) && isset($out['subject'], $out['items'])) {
                return ['subject' => (string)$out['subject'], 'items' => (string)$out['items']];
            }
        }
        return null;
    }
}
