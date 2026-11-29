<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

// i dont really know what show_resolved is @Aiden
$showResolved = isset($_GET['show_resolved']) && $_GET['show_resolved'] === '1';

$sqlEverything = "SELECT * FROM TAGS";

$tags = [];
$tags = $pdo->query($sqlEverything)->fetchAll();

$errors = [];

// Checks if the user wants to create or delete a tag
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $action = $_POST["action"] ?? "";

        if($action === "create_tag") {
            $tag_name = $_POST["tag_name"];
            $tag_desc = $_POST["tag_desc"];

            if ($tag_desc !== null) {
                validate_length('TK_DESC', $tag_desc, 4000, $errors);
            }

            $stmt = $pdo->prepare("INSERT INTO TAGS (TAG_NAME, TAG_DESC) VALUES (?, ?)");
            $stmt->execute([$tag_name, $tag_desc]);

            flash("Tag #" . $pdo->lastInsertId() . " created.");

            $resolveVar = $showResolved ? "?show_resolved=1" : ''; 
            header("Location: tags.php" . $resolveVar);
            exit;
        }

        if ($action === "delete_tag") {
            $tag_id = $_POST["tag_id"];

            if (!record_exists($pdo, 'TICKET', 'TK_ID', $tag_id)) {
                    $errors[] = "Cannot delete: Tag #{$tag_id} does not exist.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM TAGS WHERE TAG_ID = ?");
                    $stmt->execute([$tag_id]);

                    flash("Tag #{$tag_id} has been deleted.");

                    $resolveVar = $showResolved ? "?show_resolved=1" : '';
                    header("Location: tags.php" . $resolveVar);
                    exit;
                }
        }
    }
    catch (PDOException $e) {
        $errors[] = format_pdo_error($e);
    }
}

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
                <th>Action</th>
            </tr>
            <?php foreach ($tags as $tag): ?>
            <tr>
                <td><?= $tag['TAG_ID'] ?></td>
                <td><?= $tag['TAG_NAME'] ?></td>
                <td><?= $tag['TAG_DESC'] ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this tag?');">
                        <input type="hidden" name="action" value="delete_tag"/>
                        <input type="hidden" name="tag_id" value="<?= (int)$tag['TAG_ID']?>"/>
                        <button type="submit" class="btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </body>
</html>