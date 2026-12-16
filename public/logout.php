<?php
// logout.php - إنهاء الجلسة والرجوع لصفحة Login (FR-8)
session_start();
session_unset();
session_destroy();
header('Location: index.php');
exit;
