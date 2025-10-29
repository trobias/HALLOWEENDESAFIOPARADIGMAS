<?php require_once __DIR__.'/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Concurso de disfraces de Halloween</title>
  <link rel="stylesheet" href="css/estilos.css" />
</head>
<body>
  <nav>
    <ul>
      <li><a href="index.php">Inicio</a></li>
      <li><a href="#disfraces-list">Ver Disfraces</a></li>
      <?php if (isset($_SESSION['user_id'])): ?>
        <li><a href="logout.php">Cerrar sesión (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a></li>
        <li><a href="admin.php">Panel de Administración</a></li>
      <?php else: ?>
        <li><a href="registro.php">Registro</a></li>
        <li><a href="login.php">Iniciar Sesión</a></li>
      <?php endif; ?>
    </ul>
  </nav>

  <header>
    <h1>Concurso de disfraces de Halloween</h1>
  </header>

  <main>
    <section id="disfraces-list" class="section" style="max-width:800px;">
      <h2>Disfraces en concurso</h2>
      <?php
        $q = "SELECT id, nombre, descripcion, votos, foto FROM disfraces WHERE eliminado=0 ORDER BY votos DESC, id DESC";
        $rs = mysqli_query($con, $q);
        if (!$rs) {
          echo "<p>Error: ".htmlspecialchars(mysqli_error($con))."</p>";
        } elseif (mysqli_num_rows($rs) === 0) {
          echo "<p>Todavía no hay disfraces cargados.</p>";
        } else {
          while ($r = mysqli_fetch_assoc($rs)):
      ?>
        <div class="disfraz" style="text-align:left;">
          <h3 style="margin-bottom:6px;"><?= htmlspecialchars($r['nombre']) ?></h3>
          <p><?= nl2br(htmlspecialchars($r['descripcion'])) ?></p>
          <?php if (!empty($r['foto']) && file_exists('imagenes/'.$r['foto'])): ?>
            <p><img src="<?= 'imagenes/'.rawurlencode($r['foto']) ?>" style="width:100%;max-height:320px;object-fit:cover;border-radius:6px;"></p>
          <?php endif; ?>
          <p><strong>Votos:</strong> <?= (int)$r['votos'] ?></p>

          <?php if (isset($_SESSION['user_id'])): ?>
            <form action="votar.php" method="post" style="margin-top:8px;">
              <input type="hidden" name="id_disfraz" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="votar">Votar</button>
            </form>
          <?php else: ?>
            <p><a href="login.php">Inicia sesión</a> para votar.</p>
          <?php endif; ?>
        </div>
        <hr/>
      <?php
          endwhile;
        }
      ?>
    </section>
  </main>

  <script src="js/script.js"></script>
</body>
</html>
