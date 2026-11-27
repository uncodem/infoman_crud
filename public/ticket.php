<?php
require_once __DIR__ . "/../config/db.php"; // adjust path if this file is in public/

$pdo = get_db_connection(true);

$tkId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$tkId) {
    http_response_code(400);
    exit("Invalid ticket ID.");
}

// Handle new chat message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accId = $_POST['acc_id'] ?? '';
    $msg = trim($_POST['chat_msg'] ?? '');

    if ($accId !== '' && $msg !== '') {
        $insert = $pdo->prepare("
            INSERT INTO CHAT_MESSAGE (CHAT_MSG, ACC_ID, TK_ID)
            VALUES (:msg, :acc_id, :tk_id)
        ");
        $insert->execute([
            ':msg' => $msg,
            ':acc_id' => $accId,
            ':tk_id' => $tkId,
        ]);
        header("Location: ticket.php?id=" . $tkId);
        exit;
    }
}

// Fetch ticket details
$stmt = $pdo->prepare("
    SELECT
        t.TK_ID,
        t.TK_DESC,
        t.TK_CREATE_DATE,
        t.TK_RESOLVE_DATE,
        t.TK_STATUS,
        tg.TAG_NAME,
        tg.TAG_DESC,
        a.ACC_NAME,
        a.ACC_TAG
    FROM TICKET t
    JOIN TAGS tg ON t.TAG_ID = tg.TAG_ID
    JOIN ACCOUNTS a ON t.ACC_ID = a.ACC_ID
    WHERE t.TK_ID = :id
");
$stmt->execute([':id' => $tkId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit("Ticket not found.");
}

// Fetch chat messages for this ticket
$msgStmt = $pdo->prepare("
    SELECT
        c.CHAT_MSG_ID,
        c.CHAT_MSG,
        c.CHAT_TIMESTAMP,
        a.ACC_NAME,
        a.ACC_TAG
    FROM CHAT_MESSAGE c
    JOIN ACCOUNTS a ON c.ACC_ID = a.ACC_ID
    WHERE c.TK_ID = :id
    ORDER BY c.CHAT_TIMESTAMP ASC, c.CHAT_MSG_ID ASC
");
$msgStmt->execute([':id' => $tkId]);
$messages = $msgStmt->fetchAll();

// Fetch accounts for the demo reply dropdown
$accounts = $pdo->query("SELECT ACC_ID, ACC_NAME, ACC_TAG FROM ACCOUNTS ORDER BY ACC_TAG, ACC_NAME")->fetchAll();

function e(?string $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?= (int)$ticket['TK_ID'] ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 800px; margin: 2rem auto; padding: 0 1rem; color: #222; }
        .card { border: 1px solid #ddd; border-radius: 6px; padding: 1rem 1.25rem; margin: 1rem 0; background: #fafafa; }
        .meta { font-size: 0.85rem; color: #555; margin-bottom: 0.5rem; }
        .badge { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 4px; font-size: 0.78rem; font-weight: 600; }
        .open { background: #fde8e8; color: #9b1c1c; }
        .resolved { background: #def7ec; color: #03543f; }
        .tag { background: #e1effe; color: #1e429f; }
        .admin { background: #fef3c7; color: #92400e; }
        .player { background: #e5e7eb; color: #374151; }
        .msg { border-left: 3px solid #cbd5e1; padding: 0.6rem 1rem; margin: 0.75rem 0; background: #fff; }
        .msg.is-admin { border-left-color: #d97706; background: #fffbeb; }
        form { margin-top: 1.5rem; display: flex; flex-direction: column; gap: 0.6rem; }
        textarea, select, button { font: inherit; padding: 0.5rem; }
        button { width: fit-content; cursor: pointer; }
    </style>
</head>
<body>
    <p><a href="tickets.php">&larr; Back to all tickets</a></p>

    <h1>
        Ticket #<?= (int)$ticket['TK_ID'] ?>
        <span class="badge tag"><?= e(trim($ticket['TAG_NAME'])) ?></span>
        <span class="badge <?= $ticket['TK_STATUS'] ? 'resolved' : 'open' ?>">
            <?= $ticket['TK_STATUS'] ? 'Resolved' : 'Open' ?>
        </span>
    </h1>

    <div class="card">
        <div class="meta">
            Opened by <strong><?= e($ticket['ACC_NAME']) ?></strong> (<?= e($ticket['ACC_TAG']) ?>)
            on <?= e($ticket['TK_CREATE_DATE']) ?>
            <?php if ($ticket['TK_RESOLVE_DATE']): ?>
                &middot; Resolved on <?= e($ticket['TK_RESOLVE_DATE']) ?>
            <?php endif; ?>
        </div>
        <p><?= nl2br(e($ticket['TK_DESC'])) ?></p>
    </div>

    <h2>Chat Messages (<?= count($messages) ?>)</h2>

    <?php if (empty($messages)): ?>
        <p class="meta">No messages on this ticket yet.</p>
    <?php else: ?>
        <?php foreach ($messages as $m): ?>
            <div class="msg <?= $m['ACC_TAG'] === 'ADMIN' ? 'is-admin' : '' ?>">
                <div class="meta">
                    <strong><?= e($m['ACC_NAME']) ?></strong>
                    <span class="badge <?= strtolower($m['ACC_TAG']) ?>"><?= e($m['ACC_TAG']) ?></span>
                    &middot; <?= e($m['CHAT_TIMESTAMP']) ?>
                </div>
                <div><?= nl2br(e($m['CHAT_MSG'])) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="POST">
        <label>
            Reply as:
            <select name="acc_id" required>
                <?php foreach ($accounts as $acc): ?>
                    <option value="<?= e($acc['ACC_ID']) ?>">
                        <?= e($acc['ACC_NAME']) ?> (<?= e($acc['ACC_TAG']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <textarea name="chat_msg" rows="3" placeholder="Write a reply..." required></textarea>
        <button type="submit">Send Message</button>
    </form>
</body>
</html>
