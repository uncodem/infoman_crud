<?php

$navCurrent = basename($_SERVER['SCRIPT_NAME']);

$navLinks = [
    'index.php' => 'Tickets',
    'accounts.php' => 'Accounts',
    'tags.php' => 'Tags',
    'permissions.php' => 'Permissions',
    'players.php' => 'Players'
];

$navParents = [
    'ticket.php' => 'index.php',
];

$navActive = $navParents[$navCurrent] ?? $navCurrent;

?>

<nav class="navbar">
    <?php foreach ($navLinks as $file => $label): ?>
        <a href="<?= e($file) ?>" class="<?= $file === $navActive ? 'active' : ''?>">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php render_flash(); ?>
