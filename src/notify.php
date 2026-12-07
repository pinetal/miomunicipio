<?php
declare(strict_types=1);

/** Notifiche e funzioni condivise tra i moduli (commenti, sostegni, abusi). */

function notify_user(int $userId, string $subject, string $body): void
{
    $u = Database::one('SELECT email, name FROM users WHERE id = ?', [$userId]);
    if (!$u) {
        return;
    }
    $text = "Ciao " . $u['name'] . ",\n\n" . $body . "\n\n—\n" . config('site.name') . "\n" . base_url() . "\n";
    Mailer::send($u['email'], '[' . config('site.name') . '] ' . $subject, $text);
}

function notify_staff(string $subject, string $body): void
{
    foreach (Database::all("SELECT id FROM users WHERE role IN ('moderator','admin') AND blocked = 0") as $s) {
        notify_user((int)$s['id'], $subject, $body);
    }
}

function handle_comment(string $entity, int $id, string $back): void
{
    verify_post();
    $u = require_verified();
    $body = input('body');
    if (mb_strlen($body) < 3 || mb_strlen($body) > 3000) {
        flash('error', 'Il commento deve essere tra 3 e 3000 caratteri.');
    } else {
        Database::insert('comments', [
            'entity' => $entity, 'entity_id' => $id, 'user_id' => $u['id'],
            'body' => $body, 'created_at' => now(),
        ]);
        flash('success', 'Commento pubblicato.');
    }
    redirect($back . '#commenti');
}

function handle_support(string $entity, int $id, string $back): void
{
    verify_post();
    $u = require_verified();
    if (has_supported($entity, $id)) {
        Database::q('DELETE FROM supports WHERE entity = ? AND entity_id = ? AND user_id = ?', [$entity, $id, $u['id']]);
        flash('info', 'Hai ritirato il tuo sostegno.');
    } else {
        Database::insert('supports', ['entity' => $entity, 'entity_id' => $id, 'user_id' => $u['id'], 'created_at' => now()]);
        flash('success', 'Grazie, il tuo sostegno è stato registrato.');
    }
    redirect($back);
}

function handle_flag(string $entity, int $id, string $back): void
{
    verify_post();
    $u = user();
    $reason = input('reason');
    if (mb_strlen($reason) < 5) {
        flash('error', 'Spiega brevemente il motivo della segnalazione.');
        redirect($back);
    }
    Database::insert('flags', [
        'entity' => $entity, 'entity_id' => $id, 'user_id' => $u['id'] ?? null,
        'reason' => mb_substr($reason, 0, 2000), 'created_at' => now(),
    ]);
    notify_staff('Nuova segnalazione di contenuto inappropriato', "Contenuto: " . abs_url($back) . "\nMotivo: $reason");
    flash('success', 'Grazie: un moderatore verificherà il contenuto.');
    redirect($back);
}

function comments_for(string $entity, int $id): array
{
    return Database::all(
        'SELECT c.*, u.name AS user_name, u.role AS user_role FROM comments c JOIN users u ON u.id = c.user_id
         WHERE c.entity = ? AND c.entity_id = ? AND (c.hidden = 0 OR ? = 1) ORDER BY c.created_at',
        [$entity, $id, is_staff() ? 1 : 0]
    );
}
