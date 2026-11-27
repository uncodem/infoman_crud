<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$sql = <<<SQL
    SELECT
        t.TK_ID,
        t.TK_DESC,
        t.TK_CREATE_DATE,
        t.TK_RESOLVE_DATE,
        t.TK_STATUS,
        tg.TAG_NAME,
        a.ACC_NAME,
        a.ACC_TAG
    FROM TICKET t
    JOIN TAGS tg ON t.TAG_ID = tg.TAG_ID
    JOIN ACCOUNTS a ON t.ACC_ID = a.ACC_ID
    GROUP BY t.TK_ID
    ORDER BY t.TK_CREATE_DATE DESC
SQL;

$tickets = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Ticket System</title>
    </head>
    <body>
        <h1>Tickets</h1>
    </body>
</html>
