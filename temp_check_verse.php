<?php
require __DIR__ . '/vendor/autoload.php';

use App\Support\ArabicSearchNormalizer;

$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=hidaya-refactor;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$row = $pdo->query('SELECT id, search_title FROM verses WHERE id = 294')->fetch(PDO::FETCH_ASSOC);
echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
$q = ArabicSearchNormalizer::normalizeForSearch('وعلم ءادم');
echo 'normalized=' . $q . PHP_EOL;
$stmt = $pdo->prepare('SELECT COUNT(*) FROM verses WHERE search_title LIKE ?');
$stmt->execute(['%' . $q . '%']);
echo 'like_count=' . $stmt->fetchColumn() . PHP_EOL;
