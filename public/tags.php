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

        <details>
            <summary>Create New Tag</summary>
            <form method="POST">
                <input type="hidden" name="action" value="create_tag">
                <label>
                    Tag Name
                    <input 
                        type="text" 
                        name="tag_name" 
                        maxlength="15" 
                        placeholder="e.g. GLITCHES"
                    >
                </label>
                <label>
                    Description
                    <textarea 
                        name="tag_desc" 
                        placeholder="Describe your tag in 1-2 sentences..."></textarea>
                </label>

                <input type="submit" value="Create Tag">
            </form>
        </details>
        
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
    </body>
</html>