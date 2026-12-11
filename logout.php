<?php
require 'config.php';
// End the whole session, so nobody stays logged in (customer or admin) on a shared computer
$_SESSION = [];
session_destroy();
session_start();
session_regenerate_id(true);
flash('You have been logged out.');
header('Location: index.php');
exit;
