<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$showResolved = isset($_GET['show_resolved']) && $_GET['show_resolved'] === '1';
$whereClause = $showResolved ? '' : 'WHERE t.TK_RESOLVE_DATE IS NULL' ;

$sql = <<<SQL
    SELECT
        t.TK_ID,
        t.TK_DESC,
        t.TK_CREATE_DATE,
        t.TK_RESOLVE_DATE,
        tg.TAG_NAME,
        a.ACC_NAME,
        a.ACC_TAG,
        COUNT(c.CHAT_MSG_ID) AS MSG_COUNT
    FROM TICKET t
    JOIN TAGS tg ON t.TAG_ID = tg.TAG_ID
    JOIN ACCOUNTS a ON t.ACC_ID = a.ACC_ID
    LEFT JOIN CHAT_MESSAGE c ON t.TK_ID = c.TK_ID
    {$whereClause}
    GROUP BY t.TK_ID
    ORDER BY t.TK_CREATE_DATE DESC
SQL;

$tickets = [];
try {
    // pdo calls query() using $sql statement and fetchAll() converts it into an array
    $tickets = $pdo->query($sql)->fetchAll();
} catch (PDOException $e) {
    echo "" . $e->getMessage();
}

?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Ticket System</title>
        <link href="./style.css" rel="stylesheet"/>
    </head>
    <body>
        <h1>Tickets</h1>
        <div class="actions" style="margin-bottom: 1rem;">
            <?php if ($showResolved): ?>
                <a class="btn btn-secondary" href="index.php">Hide Resolved</a>
            <?php else: ?>
                <a class="btn btn-secondary" href="index.php?show_resolved=1">Show Resolved</a>
            <?php endif; ?>
        </div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tag</th>
                    <th>Author</th>
                    <th>Description</th>
                    <th>Replies</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $ticket): ?>
                <tr>
                    <td>
                        <a href="ticket.php?id=<?= (int)$ticket['TK_ID']?>">
                            <?= (int)$ticket['TK_ID']?>
                        </a>
                    </td>
                    <td> <span class="tag"><?= e(trim($ticket['TAG_NAME'])) ?></span> </td>
                    <td><?= e($ticket['ACC_NAME']) ?> <small>(<?= e($ticket['ACC_TAG']) ?>)</small></td>
                    <td class="desc">
                        <a href="ticket.php?id=<?= (int)$ticket['TK_ID'] ?>">
                            <?= e(mb_strimwidth($ticket['TK_DESC'], 0, 120, '...')) ?>
                        </a>
                    </td>
                    <td><?= (int)$ticket['MSG_COUNT']?></td>
                    <td> 
                        <?php if ($ticket['TK_RESOLVE_DATE'] !== null): ?>
                            <span class="resolved">Resolved</span>
                        <?php else: ?>
                            <span class="unresolved">Unresolved</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($ticket['TK_CREATE_DATE'])?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </body>
</html>
