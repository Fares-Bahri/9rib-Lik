<?php
$pdo = new PDO("mysql:host=localhost;dbname=agriculture;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);