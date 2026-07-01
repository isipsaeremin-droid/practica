<?php
require_once __DIR__ . '/db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$db = getDB();

if ($action === 'reviews') {
    $st = $db->query(
        'SELECT r.id_review, r.review_text, r.rating, u.name, u.surname
         FROM REVIEWS r
         JOIN USERS u ON r.id_user = u.id_user
         ORDER BY r.id_review DESC'
    );
    jsonOut($st->fetchAll());
}

if ($action === 'types') {
    $st = $db->query('SELECT * FROM SOLARIUM_TYPES');
    jsonOut($st->fetchAll());
}

if ($action === 'cosmetics') {
    $st = $db->query('SELECT * FROM COSMETICS ORDER BY id_cosmetic');
    jsonOut($st->fetchAll());
}

jsonError('Unknown action');
