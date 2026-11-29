<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$sqlEverything = "SELECT * FROM TAGS";

$tags = [];
$tags = $pdo->query($sqlEverything)->fetchAll();

?>

<!DOCTYPE html>
<html>
    <head>
        <title>Ticket Tags</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php require __DIR__ . "/../include/navbar.php"; ?>
        
        <h1>Ticket Tags</h1>
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
            </tr>
            <?php foreach ($tags as $tag): ?>
            <tr>
                <td><?= $tag['TAG_ID'] ?></td>
                <td><?= $tag['TAG_NAME'] ?></td>
                <td><?= $tag['TAG_DESC'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>

        <form>

        </form>
    </body>
</html>