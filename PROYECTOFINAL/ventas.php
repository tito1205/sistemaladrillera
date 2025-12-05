<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: login.php?error=Debes iniciar sesión primero");
    exit();
}

$conn = new mysqli("localhost", "root", "", "baseladrillera");
if ($conn->connect_error) die("Error de conexión: " . $conn->connect_error);

$mensajeError = "";

// Obtener clientes
$resultado_clientes = $conn->query("SELECT id_cliente, nombre_cliente FROM clientes");
$clientes = [];
while($c = $resultado_clientes->fetch_assoc()){
    $clientes[$c['id_cliente']] = $c['nombre_cliente'];
}

// Obtener productos
$resultado_productos = $conn->query("SELECT id_producto, nombre_producto, precio, stock FROM productos");
$productos = [];
while($p = $resultado_productos->fetch_assoc()){
    $productos[$p['id_producto']] = $p;
}

// ===== AGREGAR VENTA =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['productos'])) {
    $id_usuario = $_SESSION['id'];
    $id_cliente = intval($_POST['id_cliente']);
    $fecha = date('Y-m-d H:i:s');
    $productos_seleccionados = $_POST['productos'];
    $total = 0;
    $stock_insuficiente = [];

    foreach($productos_seleccionados as $id_prod => $cantidad) {
        $cantidad = intval($cantidad);
        if ($cantidad <= 0) continue;
        $stock_actual = $productos[$id_prod]['stock'];
        if ($cantidad > $stock_actual) {
            $stock_insuficiente[] = $productos[$id_prod]['nombre_producto'] . " (Disponible: $stock_actual)";
        }
    }

    if (empty($productos_seleccionados) || $id_cliente <= 0) {
        $mensajeError = "Selecciona un cliente y al menos un producto.";
    } elseif (!empty($stock_insuficiente)) {
        $mensajeError = "No hay suficiente stock para: " . implode(", ", $stock_insuficiente);
    } else {
        $stmt = $conn->prepare("INSERT INTO ventas (id_usuario, id_cliente, fecha, total) VALUES (?, ?, ?, 0)");
        $stmt->bind_param("iis", $id_usuario, $id_cliente, $fecha);
        $stmt->execute();
        $id_venta = $stmt->insert_id;
        $stmt->close();

        $total = 0;
        foreach($productos_seleccionados as $id_prod => $cantidad) {
            $cantidad = intval($cantidad);
            if ($cantidad <= 0) continue;

            $precio_unitario = $productos[$id_prod]['precio'];
            $subtotal = $precio_unitario * $cantidad;
            $total += $subtotal;

            $stmt = $conn->prepare("INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $id_venta, $id_prod, $cantidad, $precio_unitario, $subtotal);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id_producto=?");
            $stmt->bind_param("ii", $cantidad, $id_prod);
            $stmt->execute();
            $stmt->close();
        }

        $stmt = $conn->prepare("UPDATE ventas SET total=? WHERE id_venta=?");
        $stmt->bind_param("di", $total, $id_venta);
        $stmt->execute();
        $stmt->close();

        header("Location: ventas.php?mensaje=Venta registrada con éxito");
        exit();
    }
}

// ===== LISTADO DE VENTAS =====
$resultado_ventas = $conn->query("
    SELECT v.id_venta, v.fecha, v.total, u.nombre AS nombre_usuario, c.nombre_cliente
    FROM ventas v
    INNER JOIN usuarios u ON v.id_usuario=u.id_usuario
    INNER JOIN clientes c ON v.id_cliente=c.id_cliente
");
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ventas</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[url('fondo1.png')] ">

<!-- Barra superior -->
<nav class="bg-red-600 text-white p-6 shadow flex justify-between items-center">
    <h1 class="text-3xl font-bold">Ventas - Sistema Ladrillera</h1>
    <div>
        <span class="mr-6 text-lg">Hola, <b><?= htmlspecialchars($_SESSION["nombre"]) ?></b></span>
        <a href="logout.php" class="bg-red-700 px-5 py-2 rounded-lg hover:bg-red-800 transition text-lg font-semibold">Cerrar sesión</a>
    </div>
</nav>

<div class="container mx-auto mt-12 px-4">

<?php if (!isset($_GET['add'])): ?>
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg mr-2 font-semibold transition">Volver al inicio</a>
            <a href="?add=1" class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transition">Agregar Venta</a>
        </div>
    </div>

    <?php if (isset($_GET['mensaje'])): ?>
        <div class="bg-green-100 text-green-700 p-4 rounded mb-6 font-semibold text-center"><?= htmlspecialchars($_GET['mensaje']) ?></div>
    <?php endif; ?>

    <div class="bg-white shadow-xl rounded-2xl p-6 overflow-x-auto">
        <table class="min-w-full border-collapse text-lg">
            <thead class="bg-red-600 text-white">
                <tr>
                    <th class="py-4 px-6 text-left">ID Venta</th>
                    <th class="py-4 px-6 text-left">Usuario</th>
                    <th class="py-4 px-6 text-left">Cliente</th>
                    <th class="py-4 px-6 text-left">Fecha y Hora</th>
                    <th class="py-4 px-6 text-left">Total</th>
                    <th class="py-4 px-6 text-left">Productos Vendidos</th>
                </tr>
            </thead>
            <tbody class="text-gray-800">
                <?php if ($resultado_ventas && $resultado_ventas->num_rows > 0): ?>
                    <?php while ($v = $resultado_ventas->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-red-50 transition">
                            <td class="py-4 px-6"><?= $v['id_venta'] ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($v['nombre_usuario']) ?></td>
                            <td class="py-4 px-6"><?= htmlspecialchars($v['nombre_cliente']) ?></td>
                            <td class="py-4 px-6"><?= $v['fecha'] ?></td>
                            <td class="py-4 px-6">$<?= number_format($v['total'],2) ?></td>
                            <td class="py-4 px-6">
                                <?php
                                $detalles = $conn->query("
                                    SELECT p.nombre_producto, dv.cantidad, dv.precio_unitario, dv.subtotal
                                    FROM detalle_venta dv
                                    INNER JOIN productos p ON dv.id_producto=p.id_producto
                                    WHERE dv.id_venta=".$v['id_venta']
                                );
                                $productos_lista = [];
                                while($d = $detalles->fetch_assoc()) {
                                    $productos_lista[] = $d['nombre_producto'] . " (".$d['cantidad']." x $".$d['precio_unitario'].") = $".$d['subtotal'];
                                }
                                echo htmlspecialchars(implode(", ", $productos_lista));
                                ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="py-6 text-center text-gray-700">No hay ventas registradas</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php else: ?>
    <div class="max-w-xl bg-white p-8 rounded-2xl shadow-xl mx-auto">
        <h2 class="text-3xl font-bold mb-6">Agregar Venta</h2>

        <?php if (!empty($mensajeError)): ?>
            <div class="bg-red-100 text-red-700 p-4 rounded mb-6 text-center font-semibold"><?= $mensajeError ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label class="block mb-2 font-semibold text-lg">Cliente</label>
            <select name="id_cliente" required class="w-full p-3 border rounded-lg mb-4 text-lg">
                <option value="">-- Selecciona un cliente --</option>
                <?php foreach($clientes as $id => $nombre): ?>
                    <option value="<?= $id ?>"><?= htmlspecialchars($nombre) ?></option>
                <?php endforeach; ?>
            </select>

            <h3 class="text-xl font-semibold mb-4">Productos</h3>
            <?php foreach($productos as $p): ?>
                <div class="flex items-center mb-3">
                    <span class="w-52"><?= htmlspecialchars($p['nombre_producto']) ?> (Stock: <?= $p['stock'] ?>) - $<?= number_format($p['precio'],2) ?></span>
                    <input type="number" min="0" max="<?= $p['stock'] ?>" 
                           name="productos[<?= $p['id_producto'] ?>]" 
                           placeholder="Cantidad" 
                           class="w-24 p-2 border rounded-lg ml-3"
                           data-precio="<?= $p['precio'] ?>">
                </div>
            <?php endforeach; ?>

            <p class="mt-3 font-semibold text-lg">Total: $<span id="total">0.00</span></p>

            <button class="mt-6 bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold text-lg transition">Registrar Venta</button>
            <a href="ventas.php" class="ml-4 text-blue-600 hover:underline font-semibold">Cancelar</a>
        </form>
    </div>

    <script>
        const inputs = document.querySelectorAll('input[name^="productos"]');
        const totalSpan = document.getElementById('total');

        function calcularTotal() {
            let total = 0;
            inputs.forEach(input => {
                const cantidad = parseInt(input.value) || 0;
                const precio = parseFloat(input.dataset.precio);
                total += cantidad * precio;
            });
            totalSpan.textContent = total.toFixed(2);
        }

        inputs.forEach(input => {
            input.addEventListener('input', calcularTotal);
        });

        calcularTotal();
    </script>
<?php endif; ?>

</div>
</body>
</html>
