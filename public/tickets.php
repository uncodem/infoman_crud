<?php
require_once __DIR__ . "/../config/db.php"; // adjust path if this file is in public/

$pdo = get_db_connection(true);

$sql = "
    SELECT
        t.TK_ID,
        t.TK_DESC,
        t.TK_CREATE_DATE,
        t.TK_RESOLVE_DATE,
        t.TK_STATUS,
        tg.TAG_NAME,
        a.ACC_NAME,
        a.ACC_TAG,
        COUNT(c.CHAT_MSG_ID) AS MSG_COUNT
    FROM TICKET t
    JOIN TAGS tg ON t.TAG_ID = tg.TAG_ID
    JOIN ACCOUNTS a ON t.ACC_ID = a.ACC_ID
    LEFT JOIN CHAT_MESSAGE c ON t.TK_ID = c.TK_ID
    GROUP BY t.TK_ID
    ORDER BY t.TK_CREATE_DATE DESC
";

$tickets = $pdo->query($sql)->fetchAll();

function e(?string $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Support Tickets</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 960px; margin: 2rem auto; padding: 0 1rem; color: #222; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { text-align: left; padding: 0.65rem 0.75rem; border-bottom: 1px solid #ddd; vertical-align: top; }
        th { background: #f5f5f5; }
        .badge { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600; }
        .open { background: #fde8e8; color: #9b1c1c; }
        .resolved { background: #def7ec; color: #03543f; }
        .tag { background: #e1effe; color: #1e429f; }
        .desc { max-width: 340px; }
        a { color: #1a56db; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h1>Support Tickets</h1>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Tag</th>
                <th>Author</th>
                <th>Description</th>
                <th>Status</th>
                <th>Created</th>
                <th>Replies</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><a href="ticket.php?id=<?= (int)$t['TK_ID'] ?>">#<?= (int)$t['TK_ID'] ?></a></td>
                    <td><span class="badge tag"><?= e(trim($t['TAG_NAME'])) ?></span></td>
                    <td><?= e($t['ACC_NAME']) ?> <small>(<?= e($t['ACC_TAG']) ?>)</small></td>
                    <td class="desc">
                        <a href="ticket.php?id=<?= (int)$t['TK_ID'] ?>"><?= e($t['TK_DESC']) ?></a>
                    </td>
                    <td>
                        <?php if ($t['TK_STATUS']): ?>
                            <span class="badge resolved">Resolved</span>
                        <?php else: ?>
                            <span class="badge open">Open</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($t['TK_CREATE_DATE']) ?></td>
                    <td><?= (int)$t['MSG_COUNT'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
