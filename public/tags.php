<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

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

$tags = [];
try {
    $tags = $pdo->query("SELECT * FROM TAGS ORDER BY TAG_ID")->fetchAll();
} catch (PDOException $e) {
    $errors[] = format_pdo_error($e);
}

$postAction = $_POST["action"] ?? "";

// Checks if the user wants to create, delete, or update (edit) a tag
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        if($postAction === "create_tag") {
            $tagName = validate_required("TAG_NAME", $_POST["tag_name"] ?? '', $errors);
            $tagDesc = validate_required("TAG_DESC", $_POST["tag_desc"] ?? '', $errors);

            if ($tagName !== null) validate_length("TAG_NAME", $tagName, 15, $errors);
            if ($tagDesc !== null) validate_length("TAG_DESC", $tagDesc, 500, $errors);

            if (empty($errors)) {
                $stmt = $pdo->prepare("INSERT INTO TAGS (TAG_NAME, TAG_DESC) VALUES (?, ?)");
                $stmt->execute([$tagName, $tagDesc]);

                flash("Tag #" . $pdo->lastInsertId() . " created.");
                header("Location: tags.php");
                exit;
            }
        }

        elseif ($postAction === "delete_tag") {
            $tagID = validate_int("TAG_ID", $_POST["tag_id"] ?? '', $errors, 1);
            if (empty($errors)) {
                if (!record_exists($pdo, 'TAGS', 'TAG_ID', $tagID)) {
                    $errors[] = "Cannot delete: Tag #{$tagID} does not exist.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM TAGS WHERE TAG_ID = ?");
                    $stmt->execute([$tagID]);

                    flash("Tag #{$tagID} has been deleted.");

                    header("Location: tags.php");
                    exit;
                }
            }
        }

        elseif ($postAction === "edit_tag") {
            $oldTagID = validate_int("Original TAG_ID", $_POST["old_tag_id"] ?? '', $errors);
            $tagID = validate_int("TAG_ID", $_POST["tag_id"] ?? '', $errors, 1);

            $tagName = validate_required("TAG_NAME", $_POST["tag_name"] ?? '', $errors);
            $tagDesc = validate_required("TAG_DESC", $_POST["tag_desc"] ?? '', $errors);

            if ($tagName !== null) validate_length("TAG_NAME", $tagName, 15, $errors);
            if ($tagDesc !== null) validate_length("TAG_DESC", $tagDesc, 500, $errors);

            if (empty($errors)) {
                if (!record_exists($pdo, 'TAGS', 'TAG_ID', $oldTagID)) {
                    $errors[] = "Cannot update: Tag #{$oldTagID} does not exist.";
                } else {
                    $editingTagID = $oldTagID;
                    $stmt = $pdo->prepare(<<< SQL
                        UPDATE TAGS
                        SET TAG_ID = ?, TAG_NAME = ?, TAG_DESC = ?
                        WHERE TAG_ID = ?
                    SQL);
                    $stmt->execute([$tagID, $tagName, $tagDesc, $oldTagID]);

                    flash("Tag {$tagID} has been updated.");

                    header("Location: tags.php");
                    exit;
                }
            }

        }
    } catch (PDOException $e) {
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
        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= e($e) ?></div>
        <?php endforeach; ?>

        <h1>Tags</h1>

        <details class="card" <?= $postAction === 'create_tag' && !empty($errors) ? 'open' : ''?> >
            <summary style="cursor: pointer; font-weight: 700;">+ Create New Tag</summary>
            <form method="POST">
                <input type="hidden" name="action" value="create_tag">
                <label>
                    Tag Name
                    <input 
                        type="text" 
                        name="tag_name" 
                        maxlength="15" 
                        placeholder="e.g. GLITCHES"
                        value="<?= e($postAction === 'create_tag' ? ($_POST['tag_name'] ?? '') : '') ?>"
                    />
                </label>
                <label>
                    Description
                    <textarea 
                        name="tag_desc" 
                        placeholder="Describe your tag in 1-2 sentences..."><?= e($postAction === 'create_tag' ? ($_POST['tag_desc'] ?? '') : '') ?></textarea>
                </label>

                <button type="submit">Create Tag</button>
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
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tags as $tag): ?>
                    <tr>
                        <?php // When 'Edit' is clicked, it will change the respective row to have every input be editable ?>
                        <?php if ((int)$tag['TAG_ID'] === $editingTagID): ?>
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
                            <td><?= (int)$tag['TAG_ID'] ?></td>
                            <td><?= e(trim($tag['TAG_NAME'])) ?></td>
                            <td><?= e(trim($tag['TAG_DESC'])) ?></td>
                            <td>
                                <div class="actions">
                                    <!-- Edit button -->
                                    <a class="btn btn-secondary" href="tags.php?editingTagID=<?= (int)$tag['TAG_ID'] ?>">Edit</a>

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
            </tbody>
        </table>
    </body>
</html>