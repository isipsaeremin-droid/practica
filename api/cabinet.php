<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) jsonError('Не авторизован', 401);

$uid    = (int)$_SESSION['user_id'];
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');
$db     = getDB();

if ($action === 'get') {
    $st = $db->prepare(
        'SELECT a.appointment_date, a.appointment_time, a.duration, st.type_name
         FROM APPOINTMENTS a
         JOIN SOLARIUMS s  ON a.id_solarium = s.id_solarium
         JOIN SOLARIUM_TYPES st ON s.id_type = st.id_type
         WHERE a.id_user = ?
         ORDER BY a.appointment_date DESC, a.appointment_time DESC'
    );
    $st->execute(array($uid));
    $visits = $st->fetchAll();

    $st = $db->prepare(
        'SELECT time_left, valid_until FROM SUBSCRIPTIONS
         WHERE id_user = ? AND valid_until >= CURDATE()
         ORDER BY valid_until DESC LIMIT 1'
    );
    $st->execute(array($uid));
    $sub = $st->fetch();

    $st = $db->prepare('SELECT name, surname, email, phone FROM USERS WHERE id_user = ?');
    $st->execute(array($uid));
    $user = $st->fetch();

    jsonOut(array('visits' => $visits, 'subscription' => $sub ?: null, 'user' => $user));
}

if ($action === 'book') {
    $date     = isset($_POST['date'])     ? $_POST['date']     : '';
    $time     = isset($_POST['time'])     ? $_POST['time']     : '';
    $duration = (int)(isset($_POST['duration']) ? $_POST['duration'] : 10);
    $typeId   = (int)(isset($_POST['type_id'])  ? $_POST['type_id']  : 0);

    if (!$date || !$time || !$typeId) jsonError('Заполните все поля записи');

    $st = $db->prepare(
        'SELECT id_solarium FROM SOLARIUMS
         WHERE id_type = ? AND status = "активен"
         AND id_solarium NOT IN (
           SELECT id_solarium FROM APPOINTMENTS
           WHERE appointment_date = ? AND appointment_time = ?
         )
         LIMIT 1'
    );
    $st->execute(array($typeId, $date, $time));
    $sol = $st->fetch();

    if (!$sol) jsonError('На это время нет свободных солярий');

    $st = $db->prepare(
        'INSERT INTO APPOINTMENTS (appointment_date, appointment_time, duration, id_solarium, id_user)
         VALUES (?,?,?,?,?)'
    );
    $st->execute(array($date, $time, $duration, $sol['id_solarium'], $uid));

    jsonOut(array('ok' => true, 'message' => 'Запись подтверждена!'));
}

if ($action === 'review') {
    $text   = trim(isset($_POST['text'])   ? $_POST['text']   : '');
    $rating = (int)(isset($_POST['rating'])? $_POST['rating'] : 0);

    if (!$text) jsonError('Введите текст отзыва');
    if ($rating < 1 || $rating > 5) jsonError('Оценка должна быть от 1 до 5');

    $st = $db->prepare('INSERT INTO REVIEWS (review_text, rating, id_user) VALUES (?,?,?)');
    $st->execute(array($text, $rating, $uid));

    jsonOut(array('ok' => true));
}

jsonError('Unknown action');