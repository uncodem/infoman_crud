<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$editPerm = filter_input(INPUT_GET, "editPerm", FILTER_VALIDATE_INT);

$errors = [];

if ($editPerm !== null) {
    $editPerm = validate_int('PERM_LEVEL', $_GET["editPerm"] ?? '', $errors, 0, 255);
    if (!empty($errors)) $editPerm = null;
    else {
        if (!record_exists($pdo, 'PERMISSION', 'PERM_LEVEL', $editPerm)) {
            $errors[] = "Permission level {$editPerm} does not exist";
            $editPerm = null;
        }
    }
}

$levels = [];
try {
    $levels = $pdo->query("SELECT * FROM PERMISSION ORDER BY PERM_LEVEL")->fetchAll();
} catch (PDOException $e) {
    $errors[] = format_pdo_error($e);
}

$permCols = [
    'PERM_TICKET' => 'Manage Tickets',
    'PERM_BAN' => 'Ban Accounts',
    'PERM_KICK' => 'Kick Players',
];

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'edit_perm') {
            $oldPermLevel = validate_int("Original PERM_LEVEL", $_POST['old_perm_level'] ?? '', $errors, 0, 255);
            $permLevel = validate_int("PERM_LEVEL", $_POST['perm_level'] ?? '', $errors, 0, 255);
            $editPerm = $oldPermLevel;

            if (empty($errors)) {
                if (!record_exists($pdo, "PERMISSION", "PERM_LEVEL", $oldPermLevel)) {
                    $errors[] = "Cannot update: Permission level {$oldPermLevel} does not exist.";
                } else {
                    $setParts = ["PERM_LEVEL = ?"];
                    $params = [$permLevel];
                    foreach ($permCols as $col => $value) {
                        $setParts[] = "{$col} = ?";
                        $params[] = isset($_POST[$col]) ? 1 : 0;
                    }

                    $params[] = $oldPermLevel;
                    $sql = "UPDATE PERMISSION SET " . implode(', ', $setParts) . " WHERE PERM_LEVEL = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    flash("Permission level {$permLevel} has been updated.");
                    header("Location: permissions.php");
                    exit;
                }
            }
        } else if ($action === 'delete_perm') {
            $permLevel = validate_int('PERM_LEVEL', $_POST['perm_level'] ?? '', $errors, 0, 255);
            if ($permLevel !== null && !record_exists($pdo, "PERMISSION", "PERM_LEVEL", $permLevel)) {
                $errors[] = "Cannot delete: Permission level {$permLevel} does not exist";
            }

            if (empty($errors)) {
                $stmt = $pdo->prepare("DELETE FROM PERMISSION WHERE PERM_LEVEL = ?");
                $stmt->execute([$permLevel]); 

                flash("Permission level {$permLevel} has been deleted.");
                header("Location: permissions.php");
                exit;
            }
        } else if ($action === 'create_perm') {
            $permLevel = validate_int('PERM_LEVEL', $_POST['perm_level'] ?? '', $errors, 0, 255);
            if (empty($errors)) {
                $columns = ["PERM_LEVEL"];
                $params = [$permLevel];
                $paramStr = "?";
                foreach ($permCols as $col => $value) {
                    $columns[] = "{$col}";
                    $params[] = isset($_POST[$col]) ? 1 : 0;
                    $paramStr .= ", ?";
                }

                $stmt = $pdo->prepare("INSERT INTO PERMISSION (" . implode(",", $columns) .") VALUES ({$paramStr})");
                $stmt->execute($params);

                flash("Permission level {$permLevel} has been created.");
                header("Location: permissions.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        $errors[] = format_pdo_error($e);
    }
}

?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Permissions</title>
        <link href="style.css" rel="stylesheet"/>
    </head>
    <body>
        <?php require __DIR__ . "/../include/navbar.php" ?>
        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= e($e) ?></div>
        <?php endforeach; ?>

        <h1>Permissions</h1>

        <details class="card" <?= $action === 'create_perm' && !empty($errors) ? 'open' : '' ?>>
            <summary style="cursor: pointer; font-weight: 700;">+ Create Permission Level</summary>
            <form method="POST" novalidate style="margin-top: 1rem;">
                <input type="hidden" name="action" value="create_perm"/>
                <div class="form-grid" style="margin-bottom: 0.85rem;">
                    <label>
                        Perm Level
                        <input type="text" name="perm_level"
                            value="<?= e($action === 'create_perm' ? ($_POST['perm_level'] ?? '') : '') ?>"/>
                    </label>
                    <?php foreach($permCols as $key => $val): ?>
                        <label>
                            <?= e(trim($val)) ?>
                            <input type="checkbox" name="<?= e($key) ?>" value="1"
                                <?= ($action === 'create_perm' && isset($_POST[$key])) ? 'checked' : '' ?>/>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button type="submit">Create Permission Level</button>
            </form>
        </details>

        <?php if ($editPerm !== null): ?>
            <form id="edit-perm" method="POST" novalidate>
                <input type="hidden" name="action" value="edit_perm"/>
                <input type="hidden" name="old_perm_level" value="<?= (int)$editPerm ?>"/>
            </form>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Level</th>
                    <?php foreach ($permCols as $col): ?>
                        <th><?= e($col) ?></th>
                    <?php endforeach; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($levels as $level): ?>
                    <?php $isEditingRow = ((int)$level['PERM_LEVEL'] === $editPerm); ?>
                    <tr>
                        <td>
                            <?php if ($isEditingRow): ?>
                                <input type="text" name="perm_level" form="edit-perm" style="width: 5rem;"
                                    value="<?= e($action === 'edit_perm' ? ($_POST['perm_level'] ?? '') : (string)$level['PERM_LEVEL']) ?>"/>
                            <?php else: ?>
                                <?= (int)$level['PERM_LEVEL'] ?>
                            <?php endif; ?>
                        </td>
                        <?php foreach ($permCols as $col => $value): ?>
                            <?php
                                $isChecked = ($isEditingRow && $action === 'edit_perm')
                                    ? isset($_POST[$col])
                                    : ((int)$level[$col] === 1);
                            ?>
                            <td>
                                <input type="checkbox" 
                                    name="<?= e($col) ?>"
                                    value="1"
                                    <?= $isEditingRow ? 'form="edit-perm"' : 'disabled' ?>
                                    <?= $isChecked ? 'checked' : '' ?>
                                />
                            </td>
                        <?php endforeach; ?>
                        <td>
                            <div class="actions">
                                <?php if (!$isEditingRow): ?>
                                    <a class="btn btn-secondary" href="permissions.php?editPerm=<?= (int)$level['PERM_LEVEL'] ?>">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this level?');">
                                        <input type="hidden" name="action" value="delete_perm"/>
                                        <input type="hidden" name="perm_level" value="<?= (int)$level['PERM_LEVEL'] ?>"/>
                                        <button type="submit" class="btn-danger">&#x2716;</button>
                                    </form>
                                <?php else: ?>
                                    <button type="submit" form="edit-perm">Save</button>
                                    <a href="permissions.php" class="btn btn-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </body>
</html>