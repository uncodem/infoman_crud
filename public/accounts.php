<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$editAccount = $_GET["editAcc"] ?? null;

$errors = [];

if ($editAccount) {
    validate_uuid("ACC_ID", $editAccount, $errors);
    if (!empty($errors)) $editAccount = null;
    else {
        if (!record_exists($pdo, "ACCOUNTS", "ACC_ID", $editAccount)) {
            $errors[] = "Account with ID {$editAccount} does not exist.";
            $editAccount = null;
        }
    }
}

$accounts = [];
try {
    $accounts = $pdo->query("SELECT * FROM ACCOUNTS")->fetchAll();
} catch (PDOException $e) {
    $errors[] = format_pdo_error($e);
}

?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Accounts table</title>
        <link rel="stylesheet" href="style.css"/>
    </head>
    <body>
        <?php foreach($errors as $e): ?>
            <div class="alert alert-error"><?= e($e) ?></div>
        <?php endforeach; ?>

        <h1>Accounts</h1>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Tag</th>
                    <th>Permission Level</th>
                    <th>Ban Period</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($accounts as $account): ?>
                    <tr>
                        <td class="mono"><?= e(trim($account['ACC_ID'])) ?></td>
                        <td><?= e(trim($account['ACC_NAME'])) ?></td>
                        <td><?= e(trim($account['ACC_TAG'])) ?></td>
                        <td><?= (int)$account['PERM_LEVEL'] ?></td>
                        <td>
                            <?php if ($account['ACC_BAN_PERIOD'] !== null): ?>
                                <strong>
                                    <?= e(trim($account['ACC_BAN_PERIOD'])) ?>
                                </strong>
                            <?php else: ?>
                                Not banned.
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-secondary" href="accounts.php?editAcc=<?= e($account['ACC_ID']) ?>">Edit</a>
                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this account?');">
                                    <input type="hidden" name="action" value="delete_account"/>
                                    <input type="hidden" name="acc_id" value="<?= e($account['ACC_ID']) ?>"/>
                                    <button type="submit" class="btn-danger">&#x2716;</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </body>
</html>
