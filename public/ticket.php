<?php

use Pdo\Mysql;

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$ticket_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$ticket_id) {
    http_response_code(404);
    exit("Invalid ticket id.");
}

$stmt = $pdo->prepare(<<<SQL
    SELECT
        t.TK_ID,
        t.TK_DESC,
        t.TK_CREATE_DATE,
        t.TK_RESOLVE_DATE,
        t.TK_STATUS,
        tg.TAG_NAME,
        tg.TAG_DESC,
        a.ACC_NAME,
        a.ACC_TAG
    FROM TICKET t
    JOIN TAGS tg ON t.TAG_ID = tg.TAG_ID
    JOIN ACCOUNTS a ON t.ACC_ID = a.ACC_ID
    WHERE t.TK_ID = ?
SQL);

$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit("Ticket not found.");
}

$msgStmt = $pdo->prepare(<<<SQL
    SELECT
        c.CHAT_MSG_ID,
        c.CHAT_MSG,
        c.CHAT_TIMESTAMP,
        a.ACC_NAME,
        a.ACC_TAG
    FROM CHAT_MESSAGE c 
    JOIN ACCOUNTS a ON c.ACC_ID = a.ACC_ID
    WHERE c.TK_ID = ?
    ORDER BY c.CHAT_TIMESTAMP ASC, c.CHAT_MSG_ID ASC
SQL);

$msgStmt->execute([$ticket_id]);
$messages = $msgStmt->fetchAll();

?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Ticket <?= $ticket_id ?></title>
        <link href="style.css" rel="stylesheet"/>
    </head>
    <body>
        <a href="index.php">Back to all tickets</a>
        <h1>Ticket <?= $ticket_id ?></h1>

        <div class="card">
            <div>
                Opened by <strong><?= e($ticket['ACC_NAME']) ?> </strong> (<?= $ticket['ACC_TAG']?>)
                on <?= e($ticket['TK_CREATE_DATE']) ?>
                <?php if ($ticket['TK_RESOLVE_DATE']): ?>
                    &middot; Resolved on <?= e($ticket['TK_RESOLVE_DATE']) ?>
                <?php endif; ?>
            </div>
            <p><?= nl2br(e($ticket['TK_DESC'])) ?></p>
        </div>

        <h2>Replies (<?= count($messages) ?>)</h2>
        
        <?php if (empty($messages)): ?>
            <p class="meta">No replies to this ticket.</p>
        <?php else: ?>
            <?php foreach($messages as $m): ?>
                <div class="msg <?= $m['ACC_TAG'] === 'ADMIN' ? 'is-admin' : '' ?>">
                    <div class="meta">
                        <strong><?= e($m['ACC_NAME'])?></strong>
                        <small><?= e($m['ACC_TAG'])?></small>
                        &middot; <?= e($m['CHAT_TIMESTAMP']) ?>
                    </div>
                    <div>
                        <?= nl2br(e($m['CHAT_MSG'])) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </body>
</html>
