<?php require_once __DIR__.'/config.php';

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_POST['login_username'], $_POST['login_password'])) {
    $errores[] = 'Datos incompletos';
  } else {
    $nombre_raw = trim($_POST['login_username']);
    $clave_raw  = $_POST['login_password'];

    $nombre = mysqli_real_escape_string($con, $nombre_raw);
    $rs = mysqli_query($con, "SELECT id, nombre, clave FROM usuarios WHERE nombre='$nombre' LIMIT 1");
    if ($rs && mysqli_num_rows($rs) === 1) {
      $u = mysqli_fetch_assoc($rs);
      if (password_verify($clave_raw, $u['clave'])) {
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['user_name'] = $u['nombre'];
        $_SESSION['is_admin'] = (strtolower($u['nombre']) === 'admin');
        header('Location: index.php');
        exit;
      }
    }
    $errores[] = 'Usuario o contraseña incorrectos.';
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Iniciar sesión</title>
  <link rel="stylesheet" href="css/estilos.css" />
</head>
<body>
  <nav><ul>
    <li><a href="index.php">Inicio</a></li>
    <li><a href="registro.php">Registro</a></li>
  </ul></nav>
  <header><h1>Iniciar sesión</h1></header>
  <main class="section">
    <?php if ($errores): ?>
      <div style="color:#FF5722;margin-bottom:10px;">
        <?php foreach ($errores as $e) echo '<p>'.htmlspecialchars($e).'</p>'; ?>
      </div>
    <?php endif; ?>
    <form method="post">
      <label for="login_username">Nombre de Usuario:</label>
      <input type="text" id="login_username" name="login_username" required>
      <label for="login_password">Contraseña:</label>
      <input type="password" id="login_password" name="login_password" required>
      <button type="submit">Iniciar Sesión</button>
    </form>
  </main>
</body>
</html>
