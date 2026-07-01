<?php
session_start();
require_once __DIR__ . '/db.php';

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

if ($action === 'register') {
    $name    = trim(isset($_POST['name'])     ? $_POST['name']     : '');
    $surname = trim(isset($_POST['surname'])  ? $_POST['surname']  : '');
    $email   = trim(isset($_POST['email'])    ? $_POST['email']    : '');
    $phone   = trim(isset($_POST['phone'])    ? $_POST['phone']    : '');
    $pass    =       isset($_POST['password'])? $_POST['password'] : '';

    if (!$name || !$surname || !$email || !$phone || !$pass)
        jsonError('Заполните все поля');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        jsonError('Некорректный email');

    if (strlen($pass) < 6)
        jsonError('Пароль должен быть не менее 6 символов');

    $db = getDB();
    $st = $db->prepare('SELECT id_user FROM USERS WHERE email = ?');
    $st->execute(array($email));
    if ($st->fetch()) jsonError('Пользователь с таким email уже существует');

    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $st = $db->prepare('INSERT INTO USERS (name, surname, email, phone, password) VALUES (?,?,?,?,?)');
    $st->execute(array($name, $surname, $email, $phone, $hash));

    $userId = $db->lastInsertId();
    $_SESSION['user_id']    = $userId;
    $_SESSION['user_name']  = $name;
    $_SESSION['user_email'] = $email;

    jsonOut(array('ok' => true, 'name' => $name, 'email' => $email));
}

if ($action === 'login') {
    $email = trim(isset($_POST['email'])    ? $_POST['email']    : '');
    $pass  =       isset($_POST['password'])? $_POST['password'] : '';

    if (!$email || !$pass) jsonError('Введите email и пароль');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Некорректный email');

    $db = getDB();
    $st = $db->prepare('SELECT * FROM USERS WHERE email = ?');
    $st->execute(array($email));
    $user = $st->fetch();

    if (!$user) jsonError('Пользователь не найден');

    $ok = password_verify($pass, $user['password']) || $pass === $user['password'];
    if (!$ok) jsonError('Неверный пароль');

    $_SESSION['user_id']    = $user['id_user'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];

    jsonOut(array('ok' => true, 'name' => $user['name'], 'email' => $user['email']));
}

if ($action === 'logout') {
    session_destroy();
    jsonOut(array('ok' => true));
}

if ($action === 'check') {
    if (!empty($_SESSION['user_id'])) {
        jsonOut(array(
            'logged_in' => true,
            'name'      => $_SESSION['user_name'],
            'email'     => $_SESSION['user_email'],
            'id'        => $_SESSION['user_id'],
        ));
    }
    jsonOut(array('logged_in' => false));
}

jsonError('Unknown action');