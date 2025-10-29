<?php
require_once __DIR__.'/config.php';
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
  header('Location: login.php');
  exit;
}

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion']==='crear') {
  if (!isset($_POST['nombre'], $_POST['descripcion']) || !isset($_FILES['foto'])) {
    $errores[] = 'Datos incompletos.';
  } else {
    $nombre_raw = trim($_POST['nombre']);
    $desc_raw   = trim($_POST['descripcion']);

    if ($nombre_raw==='' || $desc_raw==='') {
      $errores[] = 'Nombre y descripción son obligatorios.';
    } else {
      $nombre = mysqli_real_escape_string($con, $nombre_raw);
      $desc   = mysqli_real_escape_string($con, $desc_raw);

      $archivo = $_FILES['foto']['name'];
      $tmp     = $_FILES['foto']['tmp_name'];

      if (!is_uploaded_file($tmp)) {
        $errores[] = 'No se recibió una imagen válida.';
      } else {
        $extension = explode('.', $archivo);
        $ext = strtolower(end($extension));
        $permitidas = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $permitidas)) {
          $errores[] = 'Formato de imagen no permitido.';
        } else {
          if (!is_dir('imagenes')) { mkdir('imagenes', 0775, true); }
          $qu = time();
          $destino = "imagenes/".$qu.".".$ext;
          if (!copy($tmp, $destino)) {
            $errores[] = 'Error al guardar la imagen.';
          } else {
            $archivo_final = basename($destino);
            $ins = mysqli_query($con, "INSERT INTO disfraces (nombre, descripcion, foto, votos, eliminado) VALUES ('$nombre', '$desc', '$archivo_final', 0, 0)");
            if (!$ins) {
              if (file_exists($destino)) { unlink($destino); }
              $errores[] = 'Error al insertar: '.mysqli_error($con);
            } else {
              $_SESSION['flash'] = 'Disfraz agregado correctamente.';
              header('Location: admin.php');
              exit;
            }
          }
        }
      }
    }
  }
}

if (isset($_GET['eliminar'])) {
  $id = (int)$_GET['eliminar'];
  $rs = mysqli_query($con, "SELECT foto FROM disfraces WHERE id=$id AND eliminado=0");
  if ($rs && mysqli_num_rows($rs)===1) {
    $r = mysqli_fetch_assoc($rs);
    mysqli_query($con, "UPDATE disfraces SET eliminado=1 WHERE id=$id");
    if (isset($r['foto']) && $r['foto'] && file_exists('imagenes/'.$r['foto'])) {
      unlink('imagenes/'.$r['foto']);
    }
    $_SESSION['flash'] = 'Disfraz eliminado.';
  }
  header('Location: admin.php');
  exit;
}

$list = mysqli_query($con, "SELECT id, nombre, votos, foto, eliminado FROM disfraces ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Panel de Administración</title>
  <link rel="stylesheet" href="css/estilos.css" />
</head>
<body>
  <nav><ul>
    <li><a href="index.php">Inicio</a></li>
    <li><a href="admin.php">Admin</a></li>
    <li><a href="logout.php">Cerrar sesión (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a></li>
  </ul></nav>
  <header><h1>Panel de Administración</h1></header>

  <main class="section" style="max-width:900px;">
    <?php
      if (!empty($_SESSION['flash'])) {
        echo '<p style="color:#FF5722">'.htmlspecialchars($_SESSION['flash']).'</p>';
        unset($_SESSION['flash']);
      }
      if ($errores) {
        foreach ($errores as $e) echo '<p style="color:#FF5722">'.htmlspecialchars($e).'</p>';
      }
    ?>

    <h2>Agregar nuevo disfraz</h2>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="accion" value="crear">
      <label for="nombre">Nombre:</label>
      <input type="text" name="nombre" id="nombre" required>
      <label for="descripcion">Descripción:</label>
      <textarea name="descripcion" id="descripcion" required></textarea>
      <label for="foto">Foto:</label>
      <input type="file" name="foto" id="foto" accept="image/*" required>
      <button type="submit">Agregar Disfraz</button>
    </form>

    <hr/>

    <h2>Listado</h2>
    <?php if ($list && mysqli_num_rows($list) > 0): ?>
      <?php while ($r = mysqli_fetch_assoc($list)): ?>
        <div style="border:1px solid #444; padding:10px; margin:10px 0; border-radius:6px;">
          <p><strong>#<?= (int)$r['id'] ?></strong> - <?= htmlspecialchars($r['nombre']) ?> | Votos: <?= (int)$r['votos'] ?> <?= $r['eliminado'] ? '(ELIMINADO)' : '' ?></p>
          <?php if ($r['foto'] && file_exists('imagenes/'.$r['foto'])): ?>
            <p><img src="<?= 'imagenes/'.rawurlencode($r['foto']) ?>" style="max-width:300px;border-radius:6px;"></p>
          <?php endif; ?>
          <?php if (!$r['eliminado']): ?>
            <a href="admin.php?eliminar=<?= (int)$r['id'] ?>" onclick="return confirm('¿Eliminar (baja lógica) este disfraz?')">Eliminar</a>
          <?php endif; ?>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>No hay disfraces.</p>
    <?php endif; ?>
  </main>
</body>
</html>
