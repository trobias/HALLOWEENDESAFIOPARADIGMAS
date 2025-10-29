Project Path: desafio_halloween-main

Source Tree:

```txt
desafio_halloween-main
├── README.md
├── admin.php
├── code2prompt-x86_64-pc-windows-msvc.exe
├── config.php
├── css
│   └── estilos.css
├── imagenes
│   ├── 1761769330.jpg
│   ├── disfraz-para-hombre-spiderman-zombie.jpg
│   └── fondo.jpg
├── index.php
├── js
│   └── script.js
├── login.php
├── prompt_proyecto_php.md
├── registro.php
└── votar.php

```

`README.md`:

```md
# ucp_halloween
Estimados alumnos, tenemos un desafío para hacerlo en la semana de halloween

Aquí tienen un desafío de programación para Halloween que puedes desarrollar utilizando PHP y MySQL. El objetivo es crear una aplicación web simple que permita a los usuarios registrar y votar por sus disfraces de Halloween favoritos. 

Pasos:

1. Configuración de la base de datos: Crea una base de datos MySQL llamada "halloween" y configura las siguientes tablas:
   
--
-- Estructura de tabla para la tabla `disfraces`
--

CREATE TABLE `disfraces` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `descripcion` text NOT NULL,
  `votos` int(11) NOT NULL,
  `foto` varchar(20) NOT NULL,
  `foto_blob` blob NOT NULL,
  `eliminado` int(11) NOT NULL DEFAULT 0
);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `clave` text NOT NULL
);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `votos`
--

CREATE TABLE `votos` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_disfraz` int(11) NOT NULL
);

-- --------------------------------------------------------

2. Desarrollo de la aplicación web:

   a. Crea una página principal (index.php) que muestre una lista de disfraces disponibles con sus nombres, descripciones y la cantidad de votos que han recibido.

   b. Agrega un botón "Votar" junto a cada disfraz para permitir a los usuarios votar por su disfraz favorito. Debes prevenir votos duplicados de un mismo usuario.

   c. Crea una página de registro (registro.php) que permita a los usuarios registrarse con un nombre de usuario y una contraseña.

   d. Implementa un sistema de autenticación para asegurarte de que solo los usuarios registrados puedan votar.

   e. Crea una página de inicio de sesión (login.php) que permita a los usuarios iniciar sesión con su nombre de usuario y contraseña.

   f. Desarrolla una página de administración (admin.php) que solo sea accesible para un usuario administrador. En esta página, el administrador puede agregar nuevos disfraces a la base de datos.

3. Personalización:

   a. Añade estilos CSS para darle un toque de Halloween a tu aplicación.

   b. Puedes permitir que los usuarios carguen imágenes de sus disfraces junto con la descripción.

¡Este desafío debería ser un proyecto interesante para desarrollar durante Halloween! 

Asegúrate de investigar y aprender sobre autenticación, seguridad y buenas prácticas de desarrollo web en PHP y MySQL mientras lo construyes. 

¡Diviértete programando!


```

`admin.php`:

```php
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

```

`config.php`:

```php
<?php
session_start();

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';       // por defecto en XAMPP
$DB_NAME = 'halloween';

$con = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$con) {
  die('Error de conexión: ' . mysqli_connect_error());
}
mysqli_set_charset($con, 'utf8mb4');

```

`css\estilos.css`:

```css
body {
    font-family: Arial, sans-serif;
    background-color: #000;
    color: #fff;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
}

nav {
    background-color: #333;
    width: 100%;
    padding: 1.5% 0%;
}

ul {
    list-style: none;
    margin: 0;
    padding: 0;
    text-align: center;
}

li {
    display: inline;
    margin: 0 10px;
}

li a {
    text-decoration: none;
    color: #fff;
    font-weight: bold;
    transition: color 0.3s;
}

li a:hover {
    color: #FF5722;
}

header {
  background-image: url(../imagenes/fondo.jpg);
  background-position: center center;
  background-repeat: no-repeat;
  background-size: contain;   /* muestra todo */
  min-height: 320px;          /* subí el alto para que entre */
  background-color: #000;     /* marco alrededor si sobra espacio */
}

main {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.section {
    background-color: #333;
    border: 2px solid #FF5722;
    border-radius: 5px;
    padding: 20px;
    margin: 20px;
    width: 100%;
    max-width: 400px;
    text-align: center;
}

h1, h2 {
    color: #fff;
}

label {
    display: block;
    margin-top: 10px;
    font-weight: bold;
}

input[type="text"],
input[type="password"],
input[type="file"],
textarea {
    width: 100%;
    padding: 5px;
    margin: 5px 0;
}

button {
    background-color: #FF5722;
    color: #fff;
    border: none;
    padding: 10px;
    width: 100%;
    border-radius: 3px;
    cursor: pointer;
    font-weight: bold;
    transition: background-color 0.3s;
}

button:hover {
    background-color: #D84315;
}

a {
    text-decoration: none;
    color: #FF5722;
    font-weight: bold;
    transition: color 0.3s;
}

a:hover {
    color: #D84315;
}

```

`index.php`:

```php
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

```

`js\script.js`:

```js
const votarButtons = document.querySelectorAll(".votar");

votarButtons.forEach((button) => {
    button.addEventListener("click", () => {
        alert("¡Gracias por tu voto!");
        // Aquí puedes agregar la lógica para enviar el voto al servidor utilizando AJAX.
    });
});

```

`login.php`:

```php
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

```

`prompt_proyecto_php.md`:

```md
Project Path: desafio_halloween-main

Source Tree:

```txt
desafio_halloween-main
├── README.md
├── css
│   └── estilos.css
├── index.php
└── js
    └── script.js

```

`README.md`:

```md
# ucp_halloween
Estimados alumnos, tenemos un desafío para hacerlo en la semana de halloween

Aquí tienen un desafío de programación para Halloween que puedes desarrollar utilizando PHP y MySQL. El objetivo es crear una aplicación web simple que permita a los usuarios registrar y votar por sus disfraces de Halloween favoritos. 

Pasos:

1. Configuración de la base de datos: Crea una base de datos MySQL llamada "halloween" y configura las siguientes tablas:
   
--
-- Estructura de tabla para la tabla `disfraces`
--

CREATE TABLE `disfraces` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `descripcion` text NOT NULL,
  `votos` int(11) NOT NULL,
  `foto` varchar(20) NOT NULL,
  `foto_blob` blob NOT NULL,
  `eliminado` int(11) NOT NULL DEFAULT 0
);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `clave` text NOT NULL
);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `votos`
--

CREATE TABLE `votos` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_disfraz` int(11) NOT NULL
);

-- --------------------------------------------------------

2. Desarrollo de la aplicación web:

   a. Crea una página principal (index.php) que muestre una lista de disfraces disponibles con sus nombres, descripciones y la cantidad de votos que han recibido.

   b. Agrega un botón "Votar" junto a cada disfraz para permitir a los usuarios votar por su disfraz favorito. Debes prevenir votos duplicados de un mismo usuario.

   c. Crea una página de registro (registro.php) que permita a los usuarios registrarse con un nombre de usuario y una contraseña.

   d. Implementa un sistema de autenticación para asegurarte de que solo los usuarios registrados puedan votar.

   e. Crea una página de inicio de sesión (login.php) que permita a los usuarios iniciar sesión con su nombre de usuario y contraseña.

   f. Desarrolla una página de administración (admin.php) que solo sea accesible para un usuario administrador. En esta página, el administrador puede agregar nuevos disfraces a la base de datos.

3. Personalización:

   a. Añade estilos CSS para darle un toque de Halloween a tu aplicación.

   b. Puedes permitir que los usuarios carguen imágenes de sus disfraces junto con la descripción.

¡Este desafío debería ser un proyecto interesante para desarrollar durante Halloween! 

Asegúrate de investigar y aprender sobre autenticación, seguridad y buenas prácticas de desarrollo web en PHP y MySQL mientras lo construyes. 

¡Diviértete programando!


```

`css\estilos.css`:

```css
body {
    font-family: Arial, sans-serif;
    background-color: #000;
    color: #fff;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
}

nav {
    background-color: #333;
    width: 100%;
    padding: 1.5% 0%;
}

ul {
    list-style: none;
    margin: 0;
    padding: 0;
    text-align: center;
}

li {
    display: inline;
    margin: 0 10px;
}

li a {
    text-decoration: none;
    color: #fff;
    font-weight: bold;
    transition: color 0.3s;
}

li a:hover {
    color: #FF5722;
}

header {
    text-align: center;
    background-color: #FF5722;
    width: 100%;
    background: url(../imagenes/fondo.jpg);
    background-size: 100%;
    background-position: center;
    height: 10em;
}

main {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.section {
    background-color: #333;
    border: 2px solid #FF5722;
    border-radius: 5px;
    padding: 20px;
    margin: 20px;
    width: 100%;
    max-width: 400px;
    text-align: center;
}

h1, h2 {
    color: #fff;
}

label {
    display: block;
    margin-top: 10px;
    font-weight: bold;
}

input[type="text"],
input[type="password"],
input[type="file"],
textarea {
    width: 100%;
    padding: 5px;
    margin: 5px 0;
}

button {
    background-color: #FF5722;
    color: #fff;
    border: none;
    padding: 10px;
    width: 100%;
    border-radius: 3px;
    cursor: pointer;
    font-weight: bold;
    transition: background-color 0.3s;
}

button:hover {
    background-color: #D84315;
}

a {
    text-decoration: none;
    color: #FF5722;
    font-weight: bold;
    transition: color 0.3s;
}

a:hover {
    color: #D84315;
}

```

`index.php`:

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Concurso de disfraces de Halloween</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <nav>
        <ul>
            <li><a href="#disfraces-list">Ver Disfraces</a></li>
            <li><a href="#registro">Registro</a></li>
            <li><a href="#login">Iniciar Sesión</a></li>
            <li><a href="#admin">Panel de Administración</a></li>
        </ul>
    </nav>
    <header>
        <h1>Concurso de disfraces de Halloween</h1>
    </header>
    <main>
        <section id="disfraces-list" class="section">
            <!-- Aquí se mostrarán los disfraces -->
            
            <div class="disfraz">
                <h2>Disfraz 1</h2>
                <p>Descripción del Disfraz 1</p>
                <p><img src="imagenes/fondo.jpg" width="100%"></p>
                <button class="votar">Votar</button>
            </div>
            <hr>
            <div class="disfraz">
                <h2>Disfraz 2</h2>
                <p>Descripción del Disfraz 2</p>
                <p><img src="imagenes/fondo.jpg" width="100%"></p>
                <button class="votar">Votar</button>
            </div>
            <!-- Repite la estructura para más disfraces -->
        
        </section>
        <section id="registro" class="section">
            <h2>Registro</h2>
            <form action="procesar_registro.php" method="POST">
                <label for="username">Nombre de Usuario:</label>
                <input type="text" id="username" name="username" required>
                
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
                
                <button type="submit">Registrarse</button>
            </form>
        </section>
        <section id="login" class="section">
            <h2>Iniciar Sesión</h2>
            <form action="procesar_login.php" method="POST">
                <label for="login-username">Nombre de Usuario:</label>
                <input type="text" id="login-username" name="login-username" required>
                
                <label for="login-password">Contraseña:</label>
                <input type="password" id="login-password" name="login-password" required>
                
                <button type="submit">Iniciar Sesión</button>
            </form>
        </section>
        <section id="admin" class="section">
            <h2>Panel de Administración</h2>
            <form action="procesar_disfraz.php" method="POST">
                <label for="disfraz-nombre">Nombre del Disfraz:</label>
                <input type="text" id="disfraz-nombre" name="disfraz-nombre" required>
                
                <label for="disfraz-descripcion">Descripción del Disfraz:</label>
                <textarea id="disfraz-descripcion" name="disfraz-descripcion" required></textarea>
                
                <label for="disfraz-nombre">Foto:</label>
                <input type="file" id="disfraz-foto" name="disfraz-foto" required>

                <button type="submit">Agregar Disfraz</button>
            </form>
        </section>
    </main>
    <script src="js/script.js"></script>
</body>
</html>

```

`js\script.js`:

```js
const votarButtons = document.querySelectorAll(".votar");

votarButtons.forEach((button) => {
    button.addEventListener("click", () => {
        alert("¡Gracias por tu voto!");
        // Aquí puedes agregar la lógica para enviar el voto al servidor utilizando AJAX.
    });
});

```
```

`registro.php`:

```php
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

```

`votar.php`:

```php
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

$chk = mysqli_query($con, "SELECT id FROM disfraces WHERE id=$id_disfraz AND eliminado=0");
if (!$chk || mysqli_num_rows($chk) === 0) {
  header('Location: index.php');
  exit;
}

$ok = mysqli_query($con, "INSERT INTO votos (id_usuario, id_disfraz) VALUES ($id_usuario, $id_disfraz)");
if ($ok) {
  mysqli_query($con, "UPDATE disfraces SET votos = votos + 1 WHERE id=$id_disfraz");
  $_SESSION['flash'] = '¡Gracias por tu voto!';
} else {
  $_SESSION['flash'] = 'Ya votaste este disfraz.';
}

header('Location: index.php#disfraces-list');

```