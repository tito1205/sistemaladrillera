<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: login.php?error=Debes iniciar sesión primero");
    exit();
}

$conn = new mysqli("localhost", "root", "", "baseladrillera");
if ($conn->connect_error) die("Error de conexión: " . $conn->connect_error);

// Eliminar usuario
if (isset($_GET['delete']) && intval($_GET['delete']) != $_SESSION['id']) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM usuarios WHERE id_usuario=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: usuarios.php?mensaje=Usuario eliminado");
    exit();
}

// Listado de usuarios
$resultado = $conn->query("SELECT id_usuario, nombre, usuario FROM usuarios");
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usuarios</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[url('fondo1.png')] ">

<!-- Barra superior -->
<nav class="bg-red-600 text-white p-6 shadow flex justify-between items-center">
    <h1 class="text-3xl font-bold">Usuarios - Sistema Ladrillera</h1>
    <div>
        <span class="mr-6 text-lg">Hola, <b><?= htmlspecialchars($_SESSION["nombre"]) ?></b></span>
        <a href="logout.php" class="bg-red-700 px-5 py-2 rounded-lg hover:bg-red-800 transition text-lg font-semibold">Cerrar sesión</a>
    </div>
</nav>

<div class="container mx-auto mt-12 px-4">

    <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg mb-6 inline-block font-semibold transition">Volver al inicio</a>

    <?php if (isset($_GET['mensaje'])): ?>
        <div class="bg-green-100 text-green-700 p-4 rounded mb-6 text-center font-semibold"><?= htmlspecialchars($_GET['mensaje']) ?></div>
    <?php endif; ?>

    <div class="bg-white shadow-xl rounded-2xl p-6 overflow-x-auto">
        <table class="min-w-full border-collapse">
            <thead class="bg-red-600 text-white text-left text-lg">
                <tr>
                    <th class="py-4 px-6">ID</th>
                    <th class="py-4 px-6">Nombre</th>
                    <th class="py-4 px-6">Usuario</th>
                    <th class="py-4 px-6">Acciones</th>
                </tr>
            </thead>
            <tbody class="text-gray-800 text-lg">
                <?php if ($resultado->num_rows > 0): ?>
                    <?php while ($u = $resultado->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-red-50 transition">
                            <td class="py-4 px-6"><?= $u['id_usuario'] ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($u['nombre']) ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($u['usuario']) ?></td>
                            <td class="py-4 px-6">
                                <?php if ($u['id_usuario'] != $_SESSION['id']): ?>
                                    <a href="?delete=<?= $u['id_usuario'] ?>" onclick="return confirm('¿Seguro que quieres eliminar este usuario?');"
                                       class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold transition">Eliminar</a>
                                <?php else: ?>
                                    <span class="text-gray-500">No puedes eliminarte</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="py-6 text-center text-gray-700">No hay usuarios registrados</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
