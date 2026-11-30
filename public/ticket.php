<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../include/validator.php";

$pdo = get_db_connection(true);

$ticket_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$errors = [];

if (!$ticket_id) {
    http_response_code(404);
    exit("Invalid ticket id.");
}

if (!record_exists($pdo, "TICKET", "TK_ID", $ticket_id)) {
    http_response_code(404);
    exit("Ticket id {$ticket_id} not found.");
}

$editTicket = isset($_GET['edit_ticket']) && $_GET['edit_ticket'] === '1';
$editMsgId = filter_input(INPUT_GET, 'edit_msg', FILTER_VALIDATE_INT) ?: null;


if ($editMsgId !== null) {
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM CHAT_MESSAGE WHERE CHAT_MSG_ID = ? AND TK_ID = ? LIMIT 1");
        $stmt->execute([$editMsgId, $ticket_id]);

        if ($stmt->fetchColumn() === false)  {
            $errors[] = "Reply with id {$editMsgId} does not exist on ticket {$ticket_id}";
        }

    } catch (PDOException $e) {
        $errors[] = format_pdo_error($e);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'resolve') {
            $update = $pdo->prepare("UPDATE TICKET SET TK_RESOLVE_DATE = NOW() WHERE TK_ID = ? AND TK_RESOLVE_DATE IS NULL");
            $update->execute([$ticket_id]);

            flash("Ticket {$ticket_id} has been marked resolved.");

            header("Location: ticket.php?id=" . $ticket_id);
            exit;
        } else if ($action === 'reopen') {
            $update = $pdo->prepare("UPDATE TICKET SET TK_RESOLVE_DATE = NULL WHERE TK_ID = ?");
            $update->execute([$ticket_id]);

            flash("Ticket {$ticket_id} has been marked unresolved.");
            header("Location: ticket.php?id=" . $ticket_id);
            exit;
        } else if ($action === 'reply') {
            $accId = validate_uuid('ACC_ID', $_POST['acc_id'] ?? '', $errors);
            $msg = validate_required('CHAT_MSG', $_POST['chat_msg'] ?? '', $errors);
            
            if ($msg !== null) {
                validate_length('CHAT_MSG', $msg, 4000, $errors);
            }

            if (empty($errors)) {
                $update = $pdo->prepare("INSERT INTO CHAT_MESSAGE (CHAT_MSG, ACC_ID, TK_ID) VALUES (?, ?, ?)");
                $update->execute([$msg, $accId, $ticket_id]);

                flash("Reply posted.");

                header("Location: ticket.php?id=" . $ticket_id);
                exit;
            }
        } else if ($action === 'delete_reply') {
            $msgId = validate_int('CHAT_MSG_ID', $_POST['chatMsgId'] ?? '', $errors);
            if ($msgId !== null && empty($errors)) {

                $check = $pdo->prepare("SELECT 1 FROM CHAT_MESSAGE WHERE CHAT_MSG_ID = ? AND TK_ID = ?");
                $check->execute([$msgId, $ticket_id]);

                if (!$check->fetchColumn()) {
                    $errors[] = "Cannot delete reply: Message {$msgId} does not exist on this ticket.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM CHAT_MESSAGE WHERE CHAT_MSG_ID = ? AND TK_ID = ?");
                    $stmt->execute([$msgId, $ticket_id]);

                    flash("Reply {$msgId} has been deleted.");

                    header("Location: ticket.php?id=" . $ticket_id);
                    exit;
                }
            }
        } else if ($action === 'edit_ticket') {
            $accInput = trim($_POST['acc_id'] ?? '');
            $accId = ($accInput === '') ? null : validate_uuid('ACC_ID', $accInput, $errors, false);
            $tagId = validate_int('TAG_ID', $_POST['tag_id'] ?? '', $errors, 1);
            $desc = validate_required('TK_DESC', $_POST['tk_desc'] ?? '', $errors);
            if ($desc !== null) {
                validate_length('TK_DESC', $desc, 4000, $errors);
            }

            if (empty($errors)) {
                if (!record_exists($pdo, 'TICKET', 'TK_ID', $ticket_id)) {
                    $errors[] = "Cannot update: Ticket {$ticket_id} does not exist";
                } else {
                    $stmt = $pdo->prepare("UPDATE TICKET SET TK_DESC = ?, TAG_ID = ?, ACC_ID = ? WHERE TK_ID = ?");
                    $stmt->execute([$desc, $tagId, $accId, $ticket_id]);

                    flash("Ticket {$ticket_id} has been updated.");

                    header("Location: ticket.php?id=" . $ticket_id);
                    exit;
                }
            }
            $editTicket = true;
        } else if ($action === 'edit_reply') {
            $msgId = validate_int('CHAT_MSG_ID', $_POST['chat_msg_id'] ?? '', $errors, 1);
            $accInput = trim($_POST['acc_id'] ?? '');
            $accId = ($accInput === '') ? null : validate_uuid('ACC_ID', $accInput, $errors, false);
            $msg = validate_required('CHAT_MSG', $_POST['chat_msg'] ?? '', $errors);
            if ($msg !== null) {
                validate_length('CHAT_MSG', $msg, 4000, $errors);
            }

            if (empty($errors)) {
                $check = $pdo->prepare("SELECT 1 FROM CHAT_MESSAGE WHERE CHAT_MSG_ID = ? AND TK_ID = ?");
                $check->execute([$msgId, $ticket_id]);
                if (!$check->fetchColumn()) {
                    $errors[] = "Cannot update reply: Message #{$msgId} does not exist.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE CHAT_MESSAGE
                        SET CHAT_MSG = ?, ACC_ID = ?
                        WHERE CHAT_MSG_ID = ? AND TK_ID = ?
                    ");

                    $stmt->execute([$msg, $accId, $msgId, $ticket_id]);
                    flash("Reply {$msgId} has been updated.");
                    header("Location: ticket.php?id=" . $ticket_id);
                    exit;
                }
            }
            $editMsgId = $msgId;
        }

    } catch (PDOException $e) {
        $errors[] = format_pdo_error($e);
    }

}

$stmt = $pdo->prepare(<<<SQL
    SELECT
        t.TK_ID,
        t.TK_DESC,
        t.TK_CREATE_DATE,
        t.TK_RESOLVE_DATE,
        t.TAG_ID, 
        t.ACC_ID,
        tg.TAG_NAME,
        tg.TAG_DESC,
        a.ACC_NAME,
        a.ACC_TAG
    FROM TICKET t
    JOIN TAGS tg ON t.TAG_ID = tg.TAG_ID
    LEFT JOIN ACCOUNTS a ON t.ACC_ID = a.ACC_ID
    WHERE t.TK_ID = ?
SQL);

$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit("Ticket not found.");
}

$msgStmt = $pdo->prepare(<<<SQL
    SELECT
        c.CHAT_MSG_ID,
        c.CHAT_MSG,
        c.CHAT_TIMESTAMP,
        c.ACC_ID,
        a.ACC_NAME,
        a.ACC_TAG
    FROM CHAT_MESSAGE c 
    LEFT JOIN ACCOUNTS a ON c.ACC_ID = a.ACC_ID
    WHERE c.TK_ID = ?
    ORDER BY c.CHAT_TIMESTAMP ASC, c.CHAT_MSG_ID ASC
SQL);

$msgStmt->execute([$ticket_id]);
$messages = $msgStmt->fetchAll();

$accounts = $pdo->query("SELECT ACC_ID, ACC_NAME, ACC_TAG FROM ACCOUNTS ORDER BY ACC_TAG, ACC_NAME")->fetchAll();
$tags = $pdo->query("SELECT TAG_ID, TAG_NAME FROM TAGS ORDER BY TAG_ID")->fetchAll();

?>

<!DOCTYPE HTML>
<html>
    <head>
        <title>Ticket <?= (int)$ticket_id ?></title>
        <link href="style.css" rel="stylesheet"/>
    </head>
    <body>
        <?php require __DIR__ . "/../include/navbar.php"; ?>
        <a href="index.php">&larr; Back to all tickets</a>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <div class="ticket-header">
            <div class="ticket-title">
                <h1>Ticket #<?= (int)$ticket_id ?></h1>
                <div style="display: flex; justify-content: space-between; width: 100%;">
                    <span class="tag"><?= e(trim($ticket['TAG_NAME'])) ?></span>
                    <?php if ($ticket['TK_RESOLVE_DATE'] !== null): ?>
                        <span class="resolved">Resolved</span>
                    <?php else: ?>
                        <span class="unresolved">Unresolved</span>
                    <?php endif; ?>
                </div>
            </div>

            <form method="POST" class="actions">
                <a class="btn btn-secondary" href="ticket.php?id=<?= (int)$ticket_id ?>&edit_ticket=1">Edit</a>
                <?php if ($ticket['TK_RESOLVE_DATE'] !== null): ?>
                    <button type="submit" name="action" value="reopen" class="btn-secondary">Reopen Ticket</button>
                <?php else: ?>
                    <button type="submit" name="action" value="resolve" class="btn-success">Resolve Ticket</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <?php if ($editTicket): ?>
                <form method="POST" novalidate>
                    <input type="hidden" name="action" value="edit_ticket"/>
                    <div class="form-grid" style="margin-bottom: 0.85rem;">
                        <label>
                            Account (ACC_ID — leave blank for NULL)
                            <input type="text" name="acc_id" list="account-options" class="mono"
                                value="<?= e($_POST['acc_id'] ?? ($ticket['ACC_ID'] ?? '')) ?>"/>
                        </label>
                        <label>
                            Tag (TAG_ID)
                            <input type="text" name="tag_id" list="tag-options"
                                value="<?= e($_POST['tag_id'] ?? (string)$ticket['TAG_ID']) ?>"/>
                        </label>
                    </div>
                    <label style="margin-bottom: 0.85rem;">
                        Description (TK_DESC)
                        <textarea name="tk_desc" rows="4"><?= e($_POST['tk_desc'] ?? $ticket['TK_DESC']) ?></textarea>
                    </label>
                    <div class="actions">
                        <button type="submit">Save Changes</button>
                        <a class="btn btn-secondary" href="ticket.php?id=<?= (int)$ticket_id ?>">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <div class="meta">
                    <?php if ($ticket['ACC_NAME'] !== null): ?>
                        Opened by <strong><?= e($ticket['ACC_NAME']) ?></strong> (<?= e($ticket['ACC_TAG']) ?>)
                    <?php else: ?>
                        Opened by <em>[Deleted Account]</em>
                    <?php endif; ?>
                    on <?= e($ticket['TK_CREATE_DATE']) ?>
                    <?php if ($ticket['TK_RESOLVE_DATE'] !== null): ?>
                        &middot; Resolved on <?= e($ticket['TK_RESOLVE_DATE']) ?>
                    <?php endif; ?>
                </div>
                <p class="ticket-desc"><?= nl2br(e($ticket['TK_DESC'])) ?></p>
            <?php endif; ?>
        </div>

        <h2>Replies (<?= count($messages) ?>)</h2>
        
        <?php if (empty($messages)): ?>
            <p class="meta">No replies to this ticket.</p>
        <?php else: ?>
            <?php foreach($messages as $m): ?>
                <div class="msg <?= $m['ACC_TAG'] === 'ADMIN' ? 'is-admin' : '' ?>">
                    <div class="meta msg-header">
                        <span>
                            <?php if ($m['ACC_NAME'] !== null): ?>
                                <strong><?= e($m['ACC_NAME'])?></strong>
                                <small><?= e($m['ACC_TAG'])?></small>
                            <?php else: ?>
                                <em>[Deleted Account]</em>
                            <?php endif;?>
                            &middot; <?= e($m['CHAT_TIMESTAMP']) ?>
                        </span>
                        <div class="actions">
                            <a class="btn btn-secondary" href="ticket.php?id=<?= (int)$ticket_id ?>&edit_msg=<?= (int)$m['CHAT_MSG_ID'] ?>">Edit</a>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this reply?');">
                                <input type="hidden" name="action" value="delete_reply"/>
                                <input type="hidden" name="chatMsgId" value="<?= (int)$m['CHAT_MSG_ID'] ?>"/>
                                <button type="submit" class="btn-danger">&#x2716;</button>
                            </form>
                        </div>
                    </div>
                    <?php if ($editMsgId === (int)$m['CHAT_MSG_ID']): ?>
                        <form method="POST" novalidate style="margin-top: 0.5rem;">
                            <input type="hidden" name="action" value="edit_reply"/>
                            <input type="hidden" name="chat_msg_id" value="<?= (int)$m['CHAT_MSG_ID'] ?>"/>
                            <label style="margin-bottom: 0.5rem;">
                                Author (ACC_ID — leave blank for NULL)
                                <input type="text" name="acc_id" list="account-options" class="mono"
                                    value="<?= e($_POST['acc_id'] ?? ($m['ACC_ID'] ?? '')) ?>"/>
                            </label>
                            <textarea name="chat_msg" rows="3" style="width: 100%; margin-bottom: 0.5rem;"><?= e($_POST['chat_msg'] ?? $m['CHAT_MSG']) ?></textarea>
                            <div class="actions">
                                <button type="submit">Save</button>
                                <a class="btn btn-secondary" href="ticket.php?id=<?= (int)$ticket_id ?>">Cancel</a>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="msg-body">
                            <?= nl2br(e($m['CHAT_MSG'])) ?>
                        </div>
                    <?php endif; ?>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div id="reply-box">
            <form method="POST" class="card reply-form" novalidate>
                <input type="hidden" name="action" value="reply"/>
                <label>
                    Reply as:
                    <select name="acc_id" required>
                        <?php foreach($accounts as $acc): ?>
                            <option value="<?= e($acc['ACC_ID'])?>">
                                <?= e($acc["ACC_NAME"]) ?> (<?= e($acc["ACC_TAG"]) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <textarea name="chat_msg" rows="3" placeholder="Write a reply..." required></textarea>
                <button type="submit">Send Message</button>
            </form>
        </div>
        <datalist id="account-options">
            <?php foreach ($accounts as $acc): ?>
                <option value="<?= e($acc['ACC_ID']) ?>">
                    <?= e($acc['ACC_NAME']) ?> (<?= e($acc['ACC_TAG']) ?>)
                </option>
            <?php endforeach; ?>
        </datalist>

        <datalist id="tag-options">
            <?php foreach ($tags as $tag): ?>
                <option value="<?= e($tag['TAG_ID']) ?>">
                    <?= e(trim($tag['TAG_NAME'])) ?>
                </option>
            <?php endforeach; ?>
        </datalist>
    </body>
</html>
