<?php require_once __DIR__.'/config.php';

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_POST['username'], $_POST['password'])) {
    $errores[] = 'Datos incompletos';
  } else {
    $nombre_raw = trim($_POST['username']);
    $clave_raw  = $_POST['password'];

    if ($nombre_raw === '' || $clave_raw === '') {
      $errores[] = 'Usuario y contraseña son obligatorios.';
    } else {
      $nombre = mysqli_real_escape_string($con, $nombre_raw);
      $hash = password_hash($clave_raw, PASSWORD_BCRYPT);

      $ex = mysqli_query($con, "SELECT id FROM usuarios WHERE nombre='$nombre' LIMIT 1");
      if ($ex && mysqli_num_rows($ex) > 0) {
        $errores[] = 'Ese nombre de usuario ya existe.';
      } else {
        $ins = mysqli_query($con, "INSERT INTO usuarios (nombre, clave) VALUES ('$nombre', '$hash')");
        if ($ins) {
          $_SESSION['user_id'] = mysqli_insert_id($con);
          $_SESSION['user_name'] = $nombre_raw;
          $_SESSION['is_admin'] = (strtolower($nombre_raw)==='admin');
          header('Location: index.php');
          exit;
        } else {
          $errores[] = 'Error al registrar: '.mysqli_error($con);
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Registro</title>
  <link rel="stylesheet" href="css/estilos.css" />
</head>
<body>
  <nav><ul>
    <li><a href="index.php">Inicio</a></li>
    <li><a href="login.php">Iniciar sesión</a></li>
  </ul></nav>
  <header><h1>Registro</h1></header>
  <main class="section">
    <?php if ($errores): ?>
      <div style="color:#FF5722;margin-bottom:10px;">
        <?php foreach ($errores as $e) echo '<p>'.htmlspecialchars($e).'</p>'; ?>
      </div>
    <?php endif; ?>
    <form method="post">
      <label for="username">Nombre de Usuario:</label>
      <input type="text" id="username" name="username" required>
      <label for="password">Contraseña:</label>
      <input type="password" id="password" name="password" required>
      <button type="submit">Registrarse</button>
    </form>
  </main>
</body>
</html>
