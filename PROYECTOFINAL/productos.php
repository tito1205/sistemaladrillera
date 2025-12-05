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

// ===== AGREGAR PRODUCTO =====
if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST["nombre_producto"]);
    $precio = floatval($_POST["precio"]);
    $stock = intval($_POST["stock"]);

    if ($nombre == "" || $precio <= 0 || $stock < 0) {
        $mensajeError = "Por favor completa todos los campos correctamente.";
    } else {
        $stmt = $conn->prepare("INSERT INTO productos (nombre_producto, precio, stock) VALUES (?, ?, ?)");
        $stmt->bind_param("sdi", $nombre, $precio, $stock);
        $stmt->execute();
        $stmt->close();
        header("Location: productos.php");
        exit();
    }
}

// ===== EDITAR PRODUCTO =====
if ($action == 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id_producto=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $producto = $resultado->fetch_assoc();
    $stmt->close();

    if (!$producto) {
        header("Location: productos.php");
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $nombre = trim($_POST["nombre_producto"]);
        $precio = floatval($_POST["precio"]);
        $stock = intval($_POST["stock"]);

        if ($nombre == "" || $precio <= 0 || $stock < 0) {
            $mensajeError = "Por favor completa todos los campos correctamente.";
        } else {
            $stmt = $conn->prepare("UPDATE productos SET nombre_producto=?, precio=?, stock=? WHERE id_producto=?");
            $stmt->bind_param("sdii", $nombre, $precio, $stock, $id);
            $stmt->execute();
            $stmt->close();
            header("Location: productos.php");
            exit();
        }
    }
}

// ===== ELIMINAR PRODUCTO =====
if ($action == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM productos WHERE id_producto=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: productos.php");
    exit();
}

// ===== LISTADO DE PRODUCTOS =====
$resultado = $conn->query("SELECT id_producto, nombre_producto, precio, stock FROM productos");
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Productos</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[url('fondo1.png')] ">

<!-- Barra superior -->
<nav class="bg-red-600 text-white p-6 shadow flex justify-between items-center">
    <h1 class="text-3xl font-bold">Productos - Sistema Ladrillera</h1>
    <div>
        <span class="mr-6 text-lg">Hola, <b><?= htmlspecialchars($_SESSION["nombre"]) ?></b></span>
        <a href="logout.php" class="bg-red-700 px-5 py-2 rounded-lg hover:bg-red-800 transition text-lg font-semibold">Cerrar sesión</a>
    </div>
</nav>

<div class="container mx-auto mt-12 px-4">

<?php if ($action == 'add' || ($action == 'edit' && isset($producto))): ?>
    <div class="max-w-lg bg-white p-8 rounded-2xl shadow-xl mx-auto">
        <h2 class="text-3xl font-bold mb-6"><?= $action=='add' ? "Agregar Producto" : "Editar Producto" ?></h2>

        <?php if (!empty($mensajeError)): ?>
            <div class="bg-red-100 text-red-700 p-4 rounded mb-6 text-center font-semibold"><?= $mensajeError ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label class="block mb-2 font-semibold">Nombre del Producto</label>
            <input type="text" name="nombre_producto" required value="<?= $action=='edit'? htmlspecialchars($producto['nombre_producto']):'' ?>" class="w-full p-3 border rounded-lg mb-4 text-lg">

            <label class="block mb-2 font-semibold">Precio</label>
            <input type="number" step="0.01" name="precio" required value="<?= $action=='edit'? $producto['precio']:'' ?>" class="w-full p-3 border rounded-lg mb-4 text-lg">

            <label class="block mb-2 font-semibold">Stock</label>
            <input type="number" name="stock" required value="<?= $action=='edit'? $producto['stock']:'' ?>" class="w-full p-3 border rounded-lg mb-6 text-lg">

            <button class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold text-lg">
                <?= $action=='add' ? "Agregar" : "Guardar Cambios" ?>
            </button>
            <a href="productos.php" class="ml-4 text-blue-600 hover:underline font-semibold">Cancelar</a>
        </form>
    </div>

<?php else: ?>
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg mr-2 font-semibold transition">Volver al inicio</a>
            <a href="?action=add" class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transition">Agregar Producto</a>
        </div>
    </div>

    <div class="bg-white shadow-xl rounded-2xl p-6 overflow-x-auto">
        <table class="min-w-full border-collapse text-lg">
            <thead class="bg-red-600 text-white">
                <tr>
                    <th class="py-4 px-6 text-left">ID</th>
                    <th class="py-4 px-6 text-left">Nombre</th>
                    <th class="py-4 px-6 text-left">Precio</th>
                    <th class="py-4 px-6 text-left">Stock</th>
                    <th class="py-4 px-6 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody class="text-gray-800">
                <?php if ($resultado->num_rows > 0): ?>
                    <?php while ($row = $resultado->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-red-50 transition">
                            <td class="py-4 px-6"><?= $row['id_producto'] ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($row['nombre_producto']) ?></td>
                            <td class="py-4 px-6">$<?= number_format($row['precio'],2) ?></td>
                            <td class="py-4 px-6"><?= $row['stock'] ?></td>
                            <td class="py-4 px-6 text-center">
                                <a href="?action=edit&id=<?= $row['id_producto'] ?>" class="bg-yellow-400 hover:bg-yellow-500 text-white px-4 py-2 rounded-lg mr-2 font-semibold transition">Editar</a>
                                <a href="?action=delete&id=<?= $row['id_producto'] ?>" onclick="return confirm('¿Seguro que quieres eliminar este producto?');" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold transition">Eliminar</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="py-6 text-center text-gray-700">No hay productos registrados</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

</div>
</body>
</html>
