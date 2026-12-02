<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Almacenamiento</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="login-pagina">
        <section class="login-caja" aria-labelledby="titulo-login">
            <h1 id="titulo-login">Almacenamiento</h1>
            <p class="login-subtitulo">Inicie sesión con su usuario de la base de datos</p>

            <?php if (!empty($flash)): ?>
                <p class="mensaje-<?= $flash['tipo'] === 'exito' ? 'exito' : 'error' ?>" role="alert">
                    <?= e($flash['texto']) ?>
                </p>
            <?php endif; ?>

            <?php if ($error !== null): ?>
                <p class="mensaje-error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <form action="login.php" method="POST" novalidate>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                <label for="usuario">Usuario</label>
                <input type="text" id="usuario" name="usuario"
                    value="<?= e($usuario) ?>"
                    required maxlength="63"
                    autocomplete="username" autocapitalize="off" spellcheck="false"
                    <?= $usuario === '' ? 'autofocus' : '' ?>>

                <label for="clave">Contraseña</label>
                <input type="password" id="clave" name="clave"
                    required autocomplete="current-password"
                    <?= $usuario !== '' ? 'autofocus' : '' ?>>

                <button type="submit" class="boton-principal">Iniciar sesión</button>
            </form>
        </section>
    </main>
</body>
</html>
