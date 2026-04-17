<?php
// This file can be placed in admin/, driver/, and user/ folders
// admin/logout.php, driver/logout.php, user/logout.php

session_start();
session_destroy();
header("Location: ../login.php");
exit();
?>