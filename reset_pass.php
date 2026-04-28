<?php
require_once 'includes/db.php';
$newpass = password_hash('admin123', PASSWORD_DEFAULT);
$conn->query("UPDATE users SET password='$newpass' WHERE email='admin@smartpredict.com'");
echo "Password updated!";
?>