<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: ../booking.php');
exit;
