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

        <?php if ($editPerm !== null): ?>
            <form id="edit-perm" method="POST">
                <input type="hidden" name="action" value="edit_perm"/>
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
                    <tr>
                        <td><?= (int)$level['PERM_LEVEL'] ?></td>
                        <?php foreach ($permCols as $col => $value): ?>
                            <td>
                                <input type="checkbox" 
                                    name="<?= e($col) ?>"
                                    <?= (int)$level['PERM_LEVEL'] === $editPerm ? 'form="edit-perm"' : 'disabled' ?>
                                    <?= (int)$level[$col] === 1 ? 'checked' : ''?>
                                />
                            </td>
                        <?php endforeach; ?>
                        <td>
                            <div class="actions">
                                <?php if ($editPerm !== (int)$level['PERM_LEVEL']): ?>
                                    <a class="btn btn-secondary" href="permissions.php?editPerm=<?= (int)$level['PERM_LEVEL'] ?>">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this level?');">
                                        <input type="hidden" name="action" value="delete_level"/>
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
