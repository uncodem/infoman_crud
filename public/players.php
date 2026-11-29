<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$errors = [];
$editPlayer = null;

if (isset($_GET['editPlayer']) && $_GET['editPlayer'] !== '') {
    $parsed = validate_int('PLAYER_ID', $_GET['editPlayer'], $errors, 1);
    if ($parsed !== null) {
        if (!record_exists($pdo, 'PLAYER', 'PLAYER_ID', $parsed)) {
            $errors[] = "Player #{$parsed} does not exist.";
        } else {
            $editPlayer = $parsed;
        }
    }
}

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'create_player') {
            $name = validate_required('PLAYER_NAME', $_POST['player_name'] ?? '', $errors);
            if ($name !== null) {
                validate_length('PLAYER_NAME', $name, 15, $errors);
            }
            $region = validate_required('PLAYER_REGION', $_POST['player_region'] ?? '', $errors);
            if ($region !== null) {
                validate_length('PLAYER_REGION', $region, 10, $errors);
            }
            $accId = validate_uuid('ACC_ID', $_POST['acc_id'] ?? '', $errors);

            if (empty($errors)) {
                $stmt = $pdo->prepare("
                    INSERT INTO PLAYER (PLAYER_NAME, PLAYER_REGION, ACC_ID)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$name, $region, $accId]);

                flash("Player #" . $pdo->lastInsertId() . " has been created.");
                header("Location: players.php");
                exit;
            }
        } elseif ($action === 'edit_player') {
            $playerId = validate_int('PLAYER_ID', $_POST['player_id'] ?? '', $errors, 1);
            $editPlayer = $playerId;

            $name = validate_required('PLAYER_NAME', $_POST['player_name'] ?? '', $errors);
            if ($name !== null) {
                validate_length('PLAYER_NAME', $name, 15, $errors);
            }
            $region = validate_required('PLAYER_REGION', $_POST['player_region'] ?? '', $errors);
            if ($region !== null) {
                validate_length('PLAYER_REGION', $region, 10, $errors);
            }
            $accId = validate_uuid('ACC_ID', $_POST['acc_id'] ?? '', $errors);

            if (empty($errors)) {
                if (!record_exists($pdo, 'PLAYER', 'PLAYER_ID', $playerId)) {
                    $errors[] = "Cannot update: Player #{$playerId} does not exist.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE PLAYER
                        SET PLAYER_NAME = ?, PLAYER_REGION = ?, ACC_ID = ?
                        WHERE PLAYER_ID = ?
                    ");
                    $stmt->execute([$name, $region, $accId, $playerId]);

                    flash("Player #{$playerId} has been updated.");
                    header("Location: players.php");
                    exit;
                }
            }
        } elseif ($action === 'delete_player') {
            $playerId = validate_int('PLAYER_ID', $_POST['player_id'] ?? '', $errors, 1);
            if ($playerId !== null && !record_exists($pdo, 'PLAYER', 'PLAYER_ID', $playerId)) {
                $errors[] = "Cannot delete: Player #{$playerId} does not exist.";
            }

            if (empty($errors)) {
                $stmt = $pdo->prepare("DELETE FROM PLAYER WHERE PLAYER_ID = ?");
                $stmt->execute([$playerId]);

                flash("Player #{$playerId} has been deleted.");
                header("Location: players.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        $errors[] = format_pdo_error($e);
    }
}

$players = [];
$accounts = [];
try {
    $players = $pdo->query("
        SELECT p.PLAYER_ID, p.PLAYER_NAME, p.PLAYER_REGION, p.ACC_ID, a.ACC_NAME, a.ACC_TAG
        FROM PLAYER p
        JOIN ACCOUNTS a ON p.ACC_ID = a.ACC_ID
        ORDER BY p.PLAYER_ID ASC
    ")->fetchAll();

    $accounts = $pdo->query("
        SELECT ACC_ID, ACC_NAME, ACC_TAG
        FROM ACCOUNTS
        ORDER BY ACC_NAME ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $errors[] = format_pdo_error($e);
}

?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Players</title>
        <link rel="stylesheet" href="style.css"/>
    </head>
    <body>
        <?php require __DIR__ . "/../include/navbar.php"; ?>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <h1>Players</h1>

        <details class="card" <?= ($action === 'create_player' && !empty($errors)) ? 'open' : '' ?>>
            <summary style="cursor: pointer; font-weight: 700;">+ New Player</summary>
            <form method="POST" novalidate style="margin-top: 1rem;">
                <input type="hidden" name="action" value="create_player"/>
                <div class="form-grid" style="margin-bottom: 0.85rem;">
                    <label>
                        Player Name (max 15)
                        <input type="text" name="player_name"
                            value="<?= e($action === 'create_player' ? ($_POST['player_name'] ?? '') : '') ?>"
                            placeholder="e.g. xXSlayerXx"/>
                    </label>
                    <label>
                        Region (max 10)
                        <input type="text" name="player_region"
                            value="<?= e($action === 'create_player' ? ($_POST['player_region'] ?? '') : '') ?>"
                            placeholder="e.g. SEA, NA, EU"/>
                    </label>
                    <label>
                        Account (ACC_ID)
                        <input type="text" name="acc_id" list="account-options" class="mono"
                            value="<?= e($action === 'create_player' ? ($_POST['acc_id'] ?? '') : '') ?>"
                            placeholder="Select or paste UUID..."/>
                    </label>
                </div>
                <button type="submit">Create Player</button>
            </form>
        </details>

        <?php if ($editPlayer !== null): ?>
            <form id="edit-player" method="POST" novalidate>
                <input type="hidden" name="action" value="edit_player"/>
                <input type="hidden" name="player_id" value="<?= (int)$editPlayer ?>"/>
            </form>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Player Name</th>
                    <th>Region</th>
                    <th>Linked Account</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($players as $p): ?>
                    <?php $isEditingRow = ((int)$p['PLAYER_ID'] === $editPlayer); ?>
                    <tr>
                        <td><?= (int)$p['PLAYER_ID'] ?></td>
                        <?php if ($isEditingRow): ?>
                            <td>
                                <input type="text" name="player_name" form="edit-player" style="width: 100%;"
                                    value="<?= e($action === 'edit_player' ? ($_POST['player_name'] ?? '') : $p['PLAYER_NAME']) ?>"/>
                            </td>
                            <td>
                                <input type="text" name="player_region" form="edit-player" style="width: 100%;"
                                    value="<?= e($action === 'edit_player' ? ($_POST['player_region'] ?? '') : $p['PLAYER_REGION']) ?>"/>
                            </td>
                            <td>
                                <input type="text" name="acc_id" list="account-options" class="mono" form="edit-player" style="width: 100%;"
                                    value="<?= e($action === 'edit_player' ? ($_POST['acc_id'] ?? '') : $p['ACC_ID']) ?>"/>
                            </td>
                            <td>
                                <div class="actions">
                                    <button type="submit" form="edit-player">Save</button>
                                    <a class="btn btn-secondary" href="players.php">Cancel</a>
                                </div>
                            </td>
                        <?php else: ?>
                            <td><?= e($p['PLAYER_NAME']) ?></td>
                            <td><span class="tag"><?= e($p['PLAYER_REGION']) ?></span></td>
                            <td>
                                <?= e($p['ACC_NAME']) ?> <small>(<?= e($p['ACC_TAG']) ?>)</small><br/>
                                <small class="mono"><?= e($p['ACC_ID']) ?></small>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="players.php?editPlayer=<?= (int)$p['PLAYER_ID'] ?>">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this player?');">
                                        <input type="hidden" name="action" value="delete_player"/>
                                        <input type="hidden" name="player_id" value="<?= (int)$p['PLAYER_ID'] ?>"/>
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
    </body>
</html>
