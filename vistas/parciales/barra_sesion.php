<?php
/*
 * Barra superior: nombre de la app, usuario conectado y botón de cerrar sesión.
 * Se incluye en todas las páginas protegidas.
 */
?>
<header class="barra-sesion">
    <a class="barra-marca" href="index.php">Almacenamiento</a>

    <div class="barra-usuario">
        <span class="barra-nombre"><?= e(usuarioActual()) ?></span>

        <form action="logout.php" method="POST" class="form-logout">
            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
            <button type="submit" class="boton-logout">Cerrar sesión</button>
        </form>
    </div>
</header>
