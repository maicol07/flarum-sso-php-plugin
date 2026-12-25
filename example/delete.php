<?php /** @noinspection DuplicatedCode */

// Note: Since this is called from the example folder, the vendor folder is located in the previous tree level
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/flarum.php';
/** @var $flarum <-- Fix PHPStorm hints */
$username = $_POST['username'] ?? $_GET['username'] ?? '';

// Delete the user, only on POST since a GET must not change anything.
// WARNING! In your website, check also that who sends the request is allowed to delete the user!
if (isset($_POST['username'])) {
    $success = $flarum->user($username)->delete();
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

    <form method="post" class="mb-3">
        <label class="label" for="username">Username</label>
        <input id="username" type="text" class="input" name="username" value="<?php echo htmlspecialchars($username) ?>" required>
        <button class="button is-danger mt-3" type="submit">Delete</button>
    </form>

    <?php if (! empty($success)) { ?>
        <div class="notification is-success">
            <button class="delete"></button>
            <?php echo 'Successfully deleted '.htmlspecialchars($username); ?><br>
        </div>
    <?php } elseif (isset($success)) { ?>
        <div class="notification is-danger">
            <button class="delete"></button>
            <?php echo 'Something went wrong while deleting '.htmlspecialchars($username).' :('; ?><br><br>
            Check if one of this common error cases has occurred:
            <ul>
                <li>Username has not been typed correctly</li>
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
