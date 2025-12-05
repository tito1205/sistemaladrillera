<?php
session_start();

$mensajeError = "";

// Verificar si hay error en la URL
if (isset($_GET['error'])) {
    $mensajeError = htmlspecialchars($_GET['error']);
}

// Si NO hay sesión, redirigir al login
if (!isset($_SESSION["id"])) {
    header("Location: login.php?error=Debes iniciar sesión primero");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-[url('fondo1.png')] ">

    <!-- Barra superior -->
    <nav class="bg-red-600 text-white p-6 shadow">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-3xl font-bold">Sistema Ladrillera</h1>

            <div class="text-right">
                <?php if (isset($_SESSION["nombre"])): ?>
                    <span class="mr-6 text-xl">Hola, <b><?= $_SESSION["nombre"] ?></b></span>
                    <a href="logout.php"
                       class="bg-red-700 px-6 py-3 rounded-lg hover:bg-red-800 transition text-lg font-semibold">
                        Cerrar sesión
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mx-auto mt-12 px-4">

        <!-- Mostrar mensaje de error -->
        <?php if (!empty($mensajeError)): ?>
            <div class="bg-red-500 text-white p-4 rounded mb-8 text-center text-lg font-semibold">
                <?= $mensajeError ?>
            </div>
        <?php endif; ?>

        <h2 class="text-6xl font-bold text-white mb-10 text-center text-gray-800">Panel Principal</h2>

        <!-- Grid de módulos 2x2 -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

            <a href="usuarios.php" 
                class="bg-white shadow-xl p-10 rounded-2xl hover:bg-red-100 hover:shadow-2xl transition duration-300">
                <h3 class="text-2xl font-bold mb-4">Usuarios</h3>
                <p class="text-lg text-gray-700">Registrar y administrar usuarios</p>
            </a>

            <a href="clientes.php" 
                class="bg-white shadow-xl p-10 rounded-2xl hover:bg-red-100 hover:shadow-2xl transition duration-300">
                <h3 class="text-2xl font-bold mb-4">Clientes</h3>
                <p class="text-lg text-gray-700">Administrar clientes de la ladrillera</p>
            </a>

            <a href="productos.php" 
                class="bg-white shadow-xl p-10 rounded-2xl hover:bg-red-100 hover:shadow-2xl transition duration-300">
                <h3 class="text-2xl font-bold mb-4">Productos</h3>
                <p class="text-lg text-gray-700">Gestionar productos como ladrillos, blocks, etc.</p>
            </a>

            <a href="ventas.php" 
                class="bg-white shadow-xl p-10 rounded-2xl hover:bg-red-100 hover:shadow-2xl transition duration-300">
                <h3 class="text-2xl font-bold mb-4">Ventas</h3>
                <p class="text-lg text-gray-700">Registrar y consultar ventas</p>
            </a>

        </div>

    </div>

</body>
</html>
