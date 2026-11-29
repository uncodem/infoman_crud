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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create_account') {

        } else if ($action === 'edit_account') {

        } else if ($action === 'delete_account') {

        }
    } catch(PDOException $e) {
        $errors[] = format_pdo_error($e);
    }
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

        <details class="card">
            <summary style="cursor: pointer; font-weight: 700;">+ New Account</summary>
            <form method="POST" novalidate style="margin-top: 1rem;">
                <input type="hidden" name="action" value="create_account"/>
                <div class="form-grid" style="margin-bottom: 0.85rem;">
                    <label>
                        Account ID (UUID)
                        <input type="text" name="acc_id" class="mono"
                            value="<?= e($formAction === 'create_account' ? ($_POST['acc_id'] ?? '') : '') ?>"
                            placeholder="e.g. 11111111-2222-3333-4444-555555555555"/>
                    </label>
                    <label>
                        Name (ACC_NAME)
                        <input type="text" name="acc_name"
                            value="<?= e($formAction === 'create_account' ? ($_POST['acc_name'] ?? '') : '') ?>"
                            placeholder="Max 32 chars"/>
                    </label>
                    <label>
                        Tag (PLAYER / ADMIN)
                        <input type="text" name="acc_tag" list="acc-tag-options"
                            value="<?= e($formAction === 'create_account' ? ($_POST['acc_tag'] ?? '') : '') ?>"
                            placeholder="PLAYER or ADMIN"/>
                    </label>
                    <label>
                        Permission Level
                        <input type="text" name="perm_level" list="perm-options"
                            value="<?= e($formAction === 'create_account' ? ($_POST['perm_level'] ?? '') : '') ?>"
                            placeholder="0, 1, or 2"/>
                    </label>
                    <label>
                        Ban Period (optional)
                        <input type="text" name="acc_ban_period"
                            value="<?= e($formAction === 'create_account' ? ($_POST['acc_ban_period'] ?? '') : '') ?>"
                            placeholder="YYYY-MM-DD HH:MM:SS"/>
                    </label>
                </div>
                <button type="submit">Create Account</button>
            </form>
        </details>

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
