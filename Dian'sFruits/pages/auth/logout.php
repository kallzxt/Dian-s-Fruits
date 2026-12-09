<?php
require_once '../../config/database.php';
session_destroy();
redirect('pages/auth/login.php');
?>
