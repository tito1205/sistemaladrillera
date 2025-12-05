<?php
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Conexión
    $conexion = new mysqli("localhost", "root", "", "baseladrillera");
    if ($conexion->connect_error) {
        die("Error de conexión: " . $conexion->connect_error);
    }

    // Recibir datos
    $usuario = $_POST["usuario"];
    $nombre = $_POST["nombre"];
    $contrasena = $_POST["contraseña"];

    // Validación contraseña (mínimo 8)
    $regex = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/";

    if (!preg_match($regex, $contrasena)) {
        $mensaje = "La contraseña debe tener mínimo 8 caracteres, una mayúscula, una minúscula y un número.";
    } else {

        // Verificar si el usuario ya existe
        $sql = "SELECT id_usuario FROM usuarios WHERE usuario = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $mensaje = "El usuario ya existe. Intenta con otro nombre de usuario.";
        } else {
            // Insertar usuario
            $sql = "INSERT INTO usuarios (nombre, usuario, contraseña) VALUES (?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("sss", $nombre, $usuario, $contrasena);

            if ($stmt->execute()) {
                $mensaje = "Usuario registrado correctamente.";
            } else {
                $mensaje = "Error al registrar usuario: " . $stmt->error;
            }
        }

        $stmt->close();
        $conexion->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Usuario</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
    function validar() {
        const pass = document.getElementById("contrasena").value;

        // REGEX igual que en PHP
        const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;

        if (!regex.test(pass)) {
            alert("La contraseña debe tener:\n• Una mayúscula\n• Una minúscula\n• Un número\n• Mínimo 8 caracteres");
            return false;
        }

        return true;
    }
    </script>
</head>

<body class="bg-[url('fondo1.png')]">

    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-black/50 p-12 rounded-xl shadow-2xl w-full max-w-lg z-10 border border-white/20 backdrop-blur-sm">

            <h2 class="text-4xl font-bold text-white text-center mb-8">Registrar Usuario</h2>

            <?php if (!empty($mensaje)) : ?>
                <div class="bg-red-900 text-red-300 p-3 rounded mb-4 text-center border border-red-500">
                    <?= $mensaje ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" onsubmit="return validar()">

                <div class="relative mb-6">
                    <label class="block mb-2 font-semibold text-lg text-white">Usuario</label>
                    <input type="text" name="usuario" required
                        class="w-full p-2 pl-4 border border-gray-600 bg-transparent rounded-lg text-white placeholder-gray-400 focus:border-blue-400 focus:ring-blue-400">
                </div>

                <div class="relative mb-6">
                    <label class="block mb-2 font-semibold text-lg text-white">Nombre</label>
                    <input type="text" name="nombre" required
                        class="w-full p-2 pl-4 border border-gray-600 bg-transparent rounded-lg text-white placeholder-gray-400 focus:border-blue-400 focus:ring-blue-400">
                </div>

                <div class="relative mb-8">
                    <label class="block mb-2 font-semibold text-lg text-white">Contraseña</label>
                    <input type="password" id="contrasena" name="contraseña" required
                        class="w-full p-3 pl-4 border border-gray-600 bg-transparent rounded-lg text-white placeholder-gray-400 focus:border-blue-400 focus:ring-blue-400 pr-10">
                </div>

                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white p-3 text-xl rounded-lg font-semibold transition duration-200 shadow-lg">
                    Registrar
                </button>

            </form>

            <div class="text-center mt-6">
                <a href="login.php" class="text-blue-400 font-semibold hover:underline text-lg">
                    Regresar a Iniciar Sesión
                </a>
            </div>

        </div>
    </div>

</body>
</html>
