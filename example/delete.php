<?php /** @noinspection DuplicatedCode */

// Note: Since this is called from the example folder, the vendor folder is located in the previous tree level
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/session.php';
require_once __DIR__.'/flarum.php';
/** @var $flarum <-- Fix PHPStorm hints */

// The users can delete only themselves
$username = $_SESSION['username'] ?? null;

if ($username !== null && is_csrf_token_valid()) {
    $success = $flarum->user($username)->delete();
    unset($_SESSION['username']);
} elseif ($_POST !== []) {
    $success = false;
}

if (isset($success) && ! empty($_GET['redirect'])) {
    $flarum->redirect();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Delete user</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Lightweight CSS only to make this page beautiful -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.0/css/bulma.min.css"
          integrity="sha256-aPeK/N8IHpHsvPBCf49iVKMdusfobKo2oxF8lRruWJg=" crossorigin="anonymous">
</head>
<body class="container">
<div class="box" style="margin-top: 25px;">
    <h1 class="title">Delete user</h1>

    <?php if ($username === null) { ?>
        <p class="mb-3"><a href="index.php">Login</a> to delete your user</p>
    <?php } elseif (! isset($success)) { ?>
        <form method="post" class="mb-3">
            <?php echo csrf_field() ?>
            <button class="button is-danger" type="submit">Delete <?php echo htmlspecialchars($username) ?></button>
        </form>
    <?php } ?>

    <?php if (! empty($success)) { ?>
        <div class="notification is-success">
            <button class="delete"></button>
            <?php echo 'Successfully deleted '.htmlspecialchars((string) $username); ?><br>
        </div>
    <?php } elseif (isset($success)) { ?>
        <div class="notification is-danger">
            <button class="delete"></button>
            <?php echo 'Something went wrong while deleting '.htmlspecialchars((string) $username).' :('; ?><br><br>
            Check if one of this common error cases has occurred:
            <ul>
                <li>The form has expired</li>
                <li>User does not exists in Flarum</li>
            </ul>
        </div>
    <?php } ?>
    <details>
        <summary>Users list</summary>
        <ul>
            <li><?php echo implode('</li><li>', array_map('htmlspecialchars', $flarum->getUsersList('attributes.username')->all())); ?></li>
        </ul>
    </details>
</div>

<?php require_once __DIR__.'/footer.php' ?>
</body>
</html>
