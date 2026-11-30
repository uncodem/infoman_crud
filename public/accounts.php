<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$editAccountID = $_GET["editAccID"] ?? null;

$errors = [];

if ($editAccountID) {
    $editAccountID = validate_uuid("ACC_ID", $editAccountID, $errors);
    if (!empty($errors)) $editAccountID = null;
    else {
        if (!record_exists($pdo, "ACCOUNTS", "ACC_ID", $editAccountID)) {
            $errors[] = "Account with ID {$editAccountID} does not exist.";
            $editAccountID = null;
        }
    }
}

$accounts = [];
$perms = [];

try {
    $accounts = $pdo->query("SELECT * FROM ACCOUNTS ORDER BY ACC_NAME")->fetchAll();
    $perms = $pdo->query("SELECT PERM_LEVEL FROM PERMISSION")->fetchAll();
} catch (PDOException $e) {
    $errors[] = format_pdo_error($e);
}

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'create_account') {
            $accId = validate_uuid('ACC_ID', $_POST['acc_id'] ?? '', $errors);
            $accName = validate_required('ACC_NAME', $_POST['acc_name'] ?? '', $errors);
            if ($accName !== null) {
                validate_length('ACC_NAME', $accName, 32, $errors);
            }

            $accTag = validate_enum('ACC_TAG', $_POST['acc_tag'] ?? '', ['PLAYER', 'ADMIN'], $errors);
            $permLevel = validate_int('PERM_LEVEL', $_POST['perm_level'] ?? '', $errors, 0, 255);
            $banPeriod = validate_datetime('ACC_BAN_PERIOD', $_POST['acc_ban_period'] ?? '', $errors, false);

            if (empty($errors)) {
                $stmt = $pdo->prepare(<<<SQL
                    INSERT INTO ACCOUNTS (ACC_ID, ACC_NAME, ACC_BAN_PERIOD, ACC_TAG, PERM_LEVEL)
                    VALUES (?, ?, ?, ?, ?)
                SQL);
                $stmt->execute([$accId, $accName, $banPeriod, $accTag, $permLevel]);

                flash("Account {$accName} created.");

                header("Location: accounts.php");
                exit;
            }
        } else if ($action === 'edit_account') {
            $oldAccId = validate_uuid('Original ACC_ID', $_POST['old_acc_id'] ?? '', $errors);
            $newAccId = validate_uuid('ACC_ID', $_POST['acc_id'] ?? '', $errors);
            $accName = validate_required('ACC_NAME', $_POST['acc_name'] ?? '', $errors);
            if ($accName !== null) {
                validate_length('ACC_NAME', $accName, 32, $errors);
            }

            $accTag = validate_enum('ACC_TAG', $_POST['acc_tag'] ?? '', ['PLAYER', 'ADMIN'], $errors);
            $permLevel = validate_int('PERM_LEVEL', $_POST['perm_level'] ?? '', $errors, 0, 255);
            $banPeriod = validate_datetime('ACC_BAN_PERIOD', $_POST['acc_ban_period'] ?? '', $errors, false);

            if (empty($errors)) {
                if (!record_exists($pdo, 'ACCOUNTS', 'ACC_ID', $oldAccId)) {
                    $errors[] = "Cannot update: Account {$oldAccId} does not exist.";
                } else {
                    $stmt = $pdo->prepare(<<<SQL
                        UPDATE ACCOUNTS
                        SET ACC_ID = ?, ACC_NAME = ?, ACC_BAN_PERIOD = ?, ACC_TAG = ?, PERM_LEVEL = ?
                        WHERE ACC_ID = ?
                    SQL);
                    $stmt->execute([$newAccId, $accName, $banPeriod, $accTag, $permLevel, $oldAccId]);

                    flash("Account {$accName} updated.");
                    header("Location: accounts.php");
                    exit;
                }
            }
            $editAccountID = $oldAccId;
        } else if ($action === 'delete_account') {
            $accId = validate_uuid('ACC_ID', $_POST['acc_id'] ?? '', $errors);
            $accName = validate_required('ACC_NAME', $_POST['acc_name'] ?? '', $errors);
            if ($accId !== null && empty($errors)) {
                if (!record_exists($pdo, 'ACCOUNTS', 'ACC_ID', $accId)) {
                    $errors[] = "Cannot delete: Account {$accId} does not exist.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM ACCOUNTS WHERE ACC_ID = ?");
                    $stmt->execute([$accId]);

                    flash("Account {$accName} deleted.");
                    header("Location: accounts.php");
                    exit;
                }
            }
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
        <?php require __DIR__ . "/../include/navbar.php"; ?>
        <?php foreach($errors as $e): ?>
            <div class="alert alert-error"><?= e($e) ?></div>
        <?php endforeach; ?>

        <h1>Accounts</h1>

        <details class="card" <?= ($action === 'create_account' && !empty($errors)) ? 'open' : '' ?> >
            <summary style="cursor: pointer; font-weight: 700;">+ New Account</summary>
            <form method="POST" novalidate style="margin-top: 1rem;">
                <input type="hidden" name="action" value="create_account"/>
                <div class="form-grid" style="margin-bottom: 0.85rem;">
                    <label>
                        Account ID (UUID)
                        <input type="text" name="acc_id" class="mono"
                            value="<?= e($action === 'create_account' ? ($_POST['acc_id'] ?? '') : '') ?>"
                            placeholder="e.g. 11111111-2222-3333-4444-555555555555"/>
                    </label>
                    <label>
                        Name (ACC_NAME)
                        <input type="text" name="acc_name"
                            value="<?= e($action === 'create_account' ? ($_POST['acc_name'] ?? '') : '') ?>"
                            placeholder="Max 32 chars"/>
                    </label>
                    <label>
                        Tag (PLAYER / ADMIN)
                        <input type="text" name="acc_tag" list="acc-tag-options"
                            value="<?= e($action === 'create_account' ? ($_POST['acc_tag'] ?? '') : '') ?>"
                            placeholder="PLAYER or ADMIN"/>
                    </label>
                    <label>
                        Permission Level
                        <input type="text" name="perm_level" list="perm-levels"
                            value="<?= e($action === 'create_account' ? ($_POST['perm_level'] ?? '') : '') ?>"
                            placeholder="0, 1, or 2"/>
                    </label>
                    <label>
                        Ban Period (optional)
                        <input type="text" name="acc_ban_period"
                            value="<?= e($action === 'create_account' ? ($_POST['acc_ban_period'] ?? '') : '') ?>"
                            placeholder="YYYY-MM-DD HH:MM:SS"/>
                    </label>
                </div>
                <button type="submit">Create Account</button>
            </form>
        </details>
        
        <?php // Input elements are inside the table once the user clicks Edit ?>
        <?php if ($editAccountID): ?>
            <form id="edit-account" method="POST" novalidate>
                <input type="hidden" name="action" value="edit_account"/>
                <input type="hidden" name="old_acc_id" value="<?= e(trim($editAccountID))?>"/>
            </form>
        <?php endif; ?>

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
                    <?php if ($account['ACC_ID'] === $editAccountID): ?>
                        <td>
                            <input type="text" name="acc_id" class="mono" style="width: 100%;" form="edit-account" list="account-options"
                                value="<?= e($action === 'edit_account' ? ($_POST['acc_id'] ?? '') : $account['ACC_ID']) ?>"/>
                        </td>
                        <td>
                            <input type="text" name="acc_name" style="width: 100%;" form="edit-account"
                                value="<?= e($action === 'edit_account' ? ($_POST['acc_name'] ?? '') : $account['ACC_NAME']) ?>"/>
                        </td>
                        <td>
                            <input type="text" name="acc_tag" list="acc-tag-options" style="width: 100%;" form="edit-account"
                                value="<?= e($action === 'edit_account' ? ($_POST['acc_tag'] ?? '') : $account['ACC_TAG']) ?>"/>
                        </td>
                        <td>
                            <input type="text" name="perm_level" list="perm-levels" style="width: 5rem;" form="edit-account"
                                value="<?= e($action === 'edit_account' ? ($_POST['perm_level'] ?? '') : (string)$account['PERM_LEVEL']) ?>"/>
                        </td>
                        <td>
                            <input type="text" name="acc_ban_period" style="width: 100%;" form="edit-account"
                                placeholder="YYYY-MM-DD HH:MM:SS"
                                value="<?= e($action === 'edit_account' ? ($_POST['acc_ban_period'] ?? '') : ($account['ACC_BAN_PERIOD'] ?? '')) ?>"/>
                        </td>
                        <td>
                            <div class="actions">
                                <button type="submit" form="edit-account">Save</button>
                                <a class="btn btn-secondary" href="accounts.php">Cancel</a>
                            </div>
                        </td>
                    <?php else: ?>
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
                                    <a class="btn btn-secondary" href="accounts.php?editAccID=<?= e($account['ACC_ID']) ?>">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this account?');">
                                        <input type="hidden" name="action" value="delete_account"/>
                                        <input type="hidden" name="acc_id" value="<?= e($account['ACC_ID']) ?>"/>
                                        <input type="hidden" name="acc_name" value="<?= e($account['ACC_NAME']) ?>"/>
                                        <button type="submit" class="btn-danger">&#x2716;</button>
                                    </form>
                                </div>
                            </td>
                    <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <datalist id="account-options">
            <?php foreach ($accounts as $acc): ?>
                <option value="<?= e($acc['ACC_ID']) ?>">
                    <?= e($acc['ACC_NAME']) ?> (<?= e($acc['ACC_TAG']) ?>)
                </option>
            <?php endforeach; ?>
        </datalist>
        <datalist id="perm-levels">
            <?php foreach ($perms as $perm): ?>
                <option value="<?= (int)$perm['PERM_LEVEL'] ?>"></option>
            <?php endforeach; ?>
        </datalist>
        <datalist id="acc-tag-options">
            <option value="PLAYER"></option>
            <option value="ADMIN"></option>
        </datalist>
    </body>
</html>
