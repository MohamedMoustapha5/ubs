<?php
// hash_gen.php - À exécuter une fois puis supprimer
$password = 'nas1145@55'; // CHANGEZ ICI
echo password_hash($password, PASSWORD_DEFAULT);
?>