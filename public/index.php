<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$showResolved = isset($_GET['show_resolved']) && $_GET['show_resolved'] === '1';
$whereClause = $showResolved ? '' : 'WHERE t.TK_RESOLVE_DATE IS NULL' ;

$errors = [];

$sql = <<<SQL
    SELECT
        t.TK_ID,
        t.TK_DESC,
        t.TK_CREATE_DATE,
        t.TK_RESOLVE_DATE,
        tg.TAG_NAME,
        a.ACC_NAME,
        a.ACC_TAG,
        COUNT(c.CHAT_MSG_ID) AS MSG_COUNT
    FROM TICKET t
    JOIN TAGS tg ON t.TAG_ID = tg.TAG_ID
    LEFT JOIN ACCOUNTS a ON t.ACC_ID = a.ACC_ID
    LEFT JOIN CHAT_MESSAGE c ON t.TK_ID = c.TK_ID
    {$whereClause}
    GROUP BY t.TK_ID
    ORDER BY t.TK_CREATE_DATE DESC
SQL;

$tickets = [];
try {
    // pdo calls query() using $sql statement and fetchAll() converts it into an array
    $tickets = $pdo->query($sql)->fetchAll();
} catch (PDOException $e) {
    $errors[] = format_pdo_error($e);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_ticket') {
            $accId = validate_uuid('ACC_ID', $_POST['acc_id'] ?? '', $errors);
            $tagId = validate_int('TAG_ID', $_POST['tag_id'] ?? '', $errors, 1);
            $desc = validate_required('TK_DESC', $_POST['tk_desc'] ?? '', $errors);
            if ($desc !== null) {
                validate_length('TK_DESC', $desc, 4000, $errors);
            }

            if (empty($errors)) {
                $stmt = $pdo->prepare("INSERT INTO TICKET (TK_DESC, TAG_ID, ACC_ID) VALUES (?, ?, ?)");
                $stmt->execute([$desc, $tagId, $accId]);

                flash("Ticket #" . $pdo->lastInsertId() . " created.");

                $resolveVar = $showResolved ? "?show_resolved=1" : ''; 
                header("Location: index.php" . $resolveVar);
                exit;
            }
        } else if ($action === 'delete_ticket') {
            $tkId = validate_int('TK_ID', $_POST['tk_id'] ?? '', $errors);
            if ($tkId !== null && empty($errors))  {
                if (!record_exists($pdo, 'TICKET', 'TK_ID', $tkId)) {
                    $errors[] = "Cannot delete: Ticket #{$tkId} does not exist.";
                } else {
                    $stmt = $pdo->prepare('DELETE FROM TICKET WHERE TK_ID = ?');
                    $stmt->execute([$tkId]);

                    flash("Ticket {$tkId} has been deleted along with its replies.");

                    $resolveVar = $showResolved ? "?show_resolved=1" : '';
                    header("Location: index.php" . $resolveVar);
                    exit;
                }
            }
        }
    } catch (PDOException $e) {
        $errors[] = format_pdo_error($e);
    }
}

$tags = $pdo->query("SELECT TAG_ID, TAG_NAME FROM TAGS ORDER BY TAG_ID")->fetchAll();
$accounts = $pdo->query("SELECT ACC_ID, ACC_NAME, ACC_TAG FROM ACCOUNTS ORDER BY ACC_NAME")->fetchAll();

?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Ticket System</title>
        <link href="./style.css" rel="stylesheet"/>
    </head>
    <body>
        <?php require __DIR__ . "/../include/navbar.php"; ?>
        <?php foreach($errors as $e): ?>
            <div class="alert alert-error"><?= e($e) ?></div>
        <?php endforeach; ?>
        <h1>Tickets</h1>

        <details class="card" <?= !empty($errors) ? 'open' : '' ?>>
            <summary style="cursor: pointer; font-weight: 700;">+ New Ticket</summary>
            <form method="POST" novalidate style="margin-bottom: 0.85rem">
                <input type="hidden" name="action" value="create_ticket"/>
                <div class="form-grid" style="margin-bottom: 0.85rem;">
                <label>
                    Account (ACC_ID)
                    <input
                        type="text"
                        name="acc_id"
                        list="account-options"
                        class="mono"
                        value="<?= e($_POST['acc_id'] ?? '') ?>"
                        placeholder="Select or paste UUID..."
                    />
                    <datalist id="account-options">
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= e($acc['ACC_ID']) ?>">
                                <?= e($acc['ACC_NAME']) ?> (<?= e($acc['ACC_TAG']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </datalist>
                </label>

                <label>
                    Tag (TAG_ID)
                    <input
                        type="text"
                        name="tag_id"
                        list="tag-options"
                        value="<?= e($_POST['tag_id'] ?? '') ?>"
                        placeholder="Select or enter Tag ID..."
                    />
                    <datalist id="tag-options">
                        <?php foreach ($tags as $tg): ?>
                            <option value="<?= (int)$tg['TAG_ID'] ?>">
                                <?= e(trim($tg['TAG_NAME'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </datalist>
                </label>
            </div>

            <label style="margin-bottom: 0.85rem;">
                Description (TK_DESC)
                <textarea name="tk_desc" rows="3" placeholder="Describe the issue..."><?= e($_POST['tk_desc'] ?? '') ?></textarea>
            </label>

            <button type="submit">Create Ticket</button>
            </form>
        </details>

        <div class="actions" style="margin-bottom: 1rem;">
            <?php if ($showResolved): ?>
                <a class="btn btn-secondary" href="index.php">Hide Resolved</a>
            <?php else: ?>
                <a class="btn btn-secondary" href="index.php?show_resolved=1">Show Resolved</a>
            <?php endif; ?>
        </div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tag</th>
                    <th>Author</th>
                    <th>Description</th>
                    <th>Replies</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $ticket): ?>
                <tr>
                    <td>
                        <a href="ticket.php?id=<?= (int)$ticket['TK_ID']?>">
                            <?= (int)$ticket['TK_ID']?>
                        </a>
                    </td>
                    <td> <span class="tag"><?= e(trim($ticket['TAG_NAME'])) ?></span> </td>
                    <td>
                        <?php if ($ticket['ACC_NAME'] !== null): ?>
                            <?= e($ticket['ACC_NAME']) ?> <small>(<?= e($ticket['ACC_TAG']) ?>)</small>
                        <?php else: ?>
                            <em>[Deleted Account]</em>
                        <?php endif; ?>
                    </td>
                    <td class="desc">
                        <a href="ticket.php?id=<?= (int)$ticket['TK_ID'] ?>">
                            <?= e(mb_strimwidth($ticket['TK_DESC'], 0, 120, '...')) ?>
                        </a>
                    </td>
                    <td><?= (int)$ticket['MSG_COUNT']?></td>
                    <td> 
                        <?php if ($ticket['TK_RESOLVE_DATE'] !== null): ?>
                            <span class="resolved">Resolved</span>
                        <?php else: ?>
                            <span class="unresolved">Unresolved</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($ticket['TK_CREATE_DATE'])?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this item?');">
                            <input type="hidden" name="action" value="delete_ticket"/>
                            <input type="hidden" name="tk_id" value="<?= (int)$ticket['TK_ID']?>"/>
                            <button type="submit" class="btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </body>
</html>
