<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: login.php?error=Debes iniciar sesión primero");
    exit();
}

$conn = new mysqli("localhost", "root", "", "baseladrillera");
if ($conn->connect_error) die("Error de conexión: " . $conn->connect_error);

$action = $_GET['action'] ?? 'list';
$mensajeError = "";

// ===== AGREGAR CLIENTE =====
if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST["nombre_cliente"]);
    $telefono = trim($_POST["telefono"]);
    $direccion = trim($_POST["direccion"]);

    if ($nombre=="" || $telefono=="" || $direccion=="") {
        $mensajeError = "Por favor completa todos los campos correctamente.";
    } else {
        $stmt = $conn->prepare("INSERT INTO clientes (nombre_cliente, telefono, direccion) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nombre, $telefono, $direccion);
        $stmt->execute();
        $stmt->close();
        header("Location: clientes.php");
        exit();
    }
}

// ===== EDITAR CLIENTE =====
if ($action == 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE id_cliente=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $cliente = $resultado->fetch_assoc();
    $stmt->close();

    if (!$cliente) {
        header("Location: clientes.php");
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $nombre = trim($_POST["nombre_cliente"]);
        $telefono = trim($_POST["telefono"]);
        $direccion = trim($_POST["direccion"]);

        if ($nombre=="" || $telefono=="" || $direccion=="") {
            $mensajeError = "Por favor completa todos los campos correctamente.";
        } else {
            $stmt = $conn->prepare("UPDATE clientes SET nombre_cliente=?, telefono=?, direccion=? WHERE id_cliente=?");
            $stmt->bind_param("sssi", $nombre, $telefono, $direccion, $id);
            $stmt->execute();
            $stmt->close();
            header("Location: clientes.php");
            exit();
        }
    }
}

// ===== ELIMINAR CLIENTE =====
if ($action == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM clientes WHERE id_cliente=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: clientes.php");
    exit();
}

// ===== LISTADO DE CLIENTES =====
$resultado = $conn->query("SELECT id_cliente, nombre_cliente, telefono, direccion FROM clientes");
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Clientes</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[url('fondo1.png')] ">

<!-- Barra superior -->
<nav class="bg-red-600 text-white p-6 shadow flex justify-between items-center">
    <h1 class="text-3xl font-bold">Clientes - Sistema Ladrillera</h1>
    <div>
        <span class="mr-6 text-lg">Hola, <b><?= htmlspecialchars($_SESSION["nombre"]) ?></b></span>
        <a href="logout.php" class="bg-red-700 px-5 py-2 rounded-lg hover:bg-red-800 transition text-lg font-semibold">Cerrar sesión</a>
    </div>
</nav>

<div class="container mx-auto mt-12 px-4">

<?php if ($action == 'add' || ($action == 'edit' && isset($cliente))): ?>
    <div class="max-w-lg bg-white p-8 rounded-2xl shadow-xl mx-auto">
        <h2 class="text-3xl font-bold mb-6"><?= $action=='add' ? "Agregar Cliente" : "Editar Cliente" ?></h2>

        <?php if (!empty($mensajeError)): ?>
            <div class="bg-red-100 text-red-700 p-4 rounded mb-6 text-center font-semibold"><?= $mensajeError ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label class="block mb-2 font-semibold">Nombre del Cliente</label>
            <input type="text" name="nombre_cliente" required value="<?= $action=='edit'? htmlspecialchars($cliente['nombre_cliente']):'' ?>" class="w-full p-3 border rounded-lg mb-4 text-lg">

            <label class="block mb-2 font-semibold">Teléfono</label>
            <input type="text" name="telefono" required value="<?= $action=='edit'? htmlspecialchars($cliente['telefono']):'' ?>" class="w-full p-3 border rounded-lg mb-4 text-lg">

            <label class="block mb-2 font-semibold">Dirección</label>
            <input type="text" name="direccion" required value="<?= $action=='edit'? htmlspecialchars($cliente['direccion']):'' ?>" class="w-full p-3 border rounded-lg mb-6 text-lg">

            <button class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold text-lg">
                <?= $action=='add' ? "Agregar" : "Guardar Cambios" ?>
            </button>
            <a href="clientes.php" class="ml-4 text-blue-600 hover:underline font-semibold">Cancelar</a>
        </form>
    </div>

<?php else: ?>
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg mr-2 font-semibold transition">Volver al inicio</a>
            <a href="?action=add" class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transition">Agregar Cliente</a>
        </div>
    </div>

    <div class="bg-white shadow-xl rounded-2xl p-6 overflow-x-auto">
        <table class="min-w-full border-collapse text-lg">
            <thead class="bg-red-600 text-white">
                <tr>
                    <th class="py-4 px-6 text-left">ID</th>
                    <th class="py-4 px-6 text-left">Nombre</th>
                    <th class="py-4 px-6 text-left">Teléfono</th>
                    <th class="py-4 px-6 text-left">Dirección</th>
                    <th class="py-4 px-6 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody class="text-gray-800">
                <?php if ($resultado->num_rows > 0): ?>
                    <?php while ($row = $resultado->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-red-50 transition">
                            <td class="py-4 px-6"><?= $row['id_cliente'] ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($row['nombre_cliente']) ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($row['telefono']) ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($row['direccion']) ?></td>
                            <td class="py-4 px-6 text-center">
                                <a href="?action=edit&id=<?= $row['id_cliente'] ?>" class="bg-yellow-400 hover:bg-yellow-500 text-white px-4 py-2 rounded-lg mr-2 font-semibold transition">Editar</a>
                                <a href="?action=delete&id=<?= $row['id_cliente'] ?>" onclick="return confirm('¿Seguro que quieres eliminar este cliente?');" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold transition">Eliminar</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="py-6 text-center text-gray-700">No hay clientes registrados</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

</div>
</body>
</html>
