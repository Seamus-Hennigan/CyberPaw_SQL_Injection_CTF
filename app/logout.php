<?php
// app/logout.php -- ends the session and returns to the login page.
declare(strict_types=1);
session_start();
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
