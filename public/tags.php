<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

// Tells methods that use this variable that the request has been resolved
$showResolved = isset($_GET['show_resolved']) && $_GET['show_resolved'] === '1';

$sqlEverything = "SELECT * FROM TAGS";

$tags = [];
$tags = $pdo->query($sqlEverything)->fetchAll();

$errors = [];

// Stores the ID of the tag the user is editing
$editingTagID = $_GET["editingTagID"] ?? null;
if ($editingTagID) {
    $editingTagID = validate_int("TAG_ID", $editingTagID, $errors);
    if (!empty($errors)) $editingTagID = null;
    else {
        if (!record_exists($pdo, "TAGS", "TAG_ID", $editingTagID)) {
            $errors[] = "Tag with ID {$editingTagID} does not exist.";
            $editingTagID = null;
        }
    }
}

$postAction = $_POST["action"] ?? "";

// Checks if the user wants to create, delete, or update (edit) a tag
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        if($postAction === "create_tag") {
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

        elseif ($postAction === "delete_tag") {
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

        <details class="card">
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

        <?php // The input elements of this form are inside <table> tag once the user clicks 'Edit' ?>
        <?php if ($editingTagID): ?>
            <form id="edit-tag" method="POST" novalidate>
                <input type="hidden" name="action" value="edit_tag"/>
                <input type="hidden" name="old_tag_id" value="<?= e(trim($editingTagID))?>"/>
            </form>
        <?php endif; ?>
        
        <!-- Display all existing tags as a table -->
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($tags as $tag): ?>
                <tr>
                    <?php // When 'Edit' is clicked, it will change the respective row to have every input be editable ?>
                    <?php if ($tag['TAG_ID'] === $editingTagID): ?>
                        <td>
                            <input type="text" name="tag_id" class="mono" style="width: 100%;" form="edit-tag"
                                value="<?= e($postAction === 'edit_tag' ? ($_POST['tag_id'] ?? '') : $tag['TAG_ID']) ?>"/>
                        </td>
                        <td>
                            <input type="text" name="tag_name" style="width: 100%;" form="edit-tag"
                                value="<?= e($postAction === 'edit_tag' ? ($_POST['tag_name'] ?? '') : $tag['TAG_NAME']) ?>"/>
                        </td>
                        <td>
                            <input type="text" name="tag_desc" style="width: 100%;" form="edit-tag"
                                value="<?= e($postAction === 'edit_tag' ? ($_POST['tag_desc'] ?? '') : $tag['TAG_DESC']) ?>"/>
                        </td>
                        <td>
                            <div class="actions">
                                <button type="submit" form="edit-tag">Save</button>
                                <a class="btn btn-secondary" href="tags.php">Cancel</a>
                            </div>
                        </td>
                    <?php else: ?>
                        <td><?= $tag['TAG_ID'] ?></td>
                        <td><?= $tag['TAG_NAME'] ?></td>
                        <td><?= $tag['TAG_DESC'] ?></td>
                        <td>
                            <div class="actions">
                                <!-- Edit button -->
                                <a class="btn btn-secondary" href="tags.php?editingTagID=<?= e($tag['TAG_ID']) ?>">Edit</a>

                                <!-- Delete button -->
                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this tag?');">
                                    <input type="hidden" name="action" value="delete_tag"/>
                                    <input type="hidden" name="tag_id" value="<?= (int)$tag['TAG_ID']?>"/>
                                    <button type="submit" class="btn-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </table>
    </body>
</html>