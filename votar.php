<?php
require_once __DIR__.'/config.php';
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

if (!isset($_POST['id_disfraz'])) {
  header('Location: index.php');
  exit;
}

$id_disfraz = (int)$_POST['id_disfraz'];
$id_usuario = (int)$_SESSION['user_id'];

/* 1️⃣ Verificamos que el disfraz exista */
$chk = mysqli_query($con, "SELECT id FROM disfraces WHERE id=$id_disfraz AND eliminado=0");
if (!$chk || mysqli_num_rows($chk) === 0) {
  $_SESSION['flash'] = 'El disfraz no existe o fue eliminado.';
  header('Location: index.php#disfraces-list');
  exit;
}

/* 2️⃣ Verificamos si el usuario ya votó ese disfraz */
$yaVoto = mysqli_query($con, "SELECT id FROM votos WHERE id_usuario=$id_usuario AND id_disfraz=$id_disfraz LIMIT 1");
if ($yaVoto && mysqli_num_rows($yaVoto) > 0) {
  $_SESSION['flash'] = 'Ya votaste este disfraz.';
  header('Location: index.php#disfraces-list');
  exit;
}

/* 3️⃣ Si no votó, insertamos voto y actualizamos contador */
$ok = mysqli_query($con, "INSERT INTO votos (id_usuario, id_disfraz) VALUES ($id_usuario, $id_disfraz)");
if ($ok) {
  mysqli_query($con, "UPDATE disfraces SET votos = votos + 1 WHERE id=$id_disfraz");
  $_SESSION['flash'] = '¡Gracias por tu voto!';
} else {
  $_SESSION['flash'] = 'Ocurrió un error al registrar tu voto.';
}

header('Location: index.php#disfraces-list');
exit;
