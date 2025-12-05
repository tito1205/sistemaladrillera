<?php
session_start();

$conn = new mysqli("localhost", "root", "", "baseladrillera");

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$mensajeError = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $usuario = $_POST["usuario"];
    $password = $_POST["contraseña"]; 

    // Buscar usuario
    $sql = "SELECT * FROM usuarios WHERE usuario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $row = $resultado->fetch_assoc();

        // Comparar contraseña directamente con la BD
        if ($password === $row["contraseña"]) {

            $_SESSION["id"] = $row["id_usuario"];
            $_SESSION["usuario"] = $row["usuario"];
            $_SESSION["nombre"] = $row["nombre"];

            header("Location: dashboard.php");
            exit();

        } else {
            $mensajeError = "Contraseña incorrecta";
        }

    } else {
        $mensajeError = "Usuario no encontrado";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-[url('fondo1.png')] ">

    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-black/50 p-12 rounded-xl shadow-2xl w-full max-w-lg z-10 border border-white/20 backdrop-blur-sm">

            <h2 class="text-4xl font-bold text-white text-center mb-8">Iniciar Sesión</h2>

            <?php if (!empty($mensajeError)): ?>
                <div class="bg-red-900 text-red-300 p-3 rounded mb-4 text-center border border-red-500">
                    <?= $mensajeError ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="relative mb-6">
                    <label class="block mb-2 font-semibold text-lg text-white">Usuario</label>
                    <input type="text" name="usuario" required
                        class="w-full p-2 pl-4 border border-gray-600 bg-transparent rounded-lg text-white placeholder-gray-400 focus:border-blue-400 focus:ring-blue-400"> 
                </div>

                <div class="relative mb-8">
                    <label class="block mb-2 font-semibold text-lg text-white">Contraseña</label>
                    <input type="password" name="contraseña" required
                        class="w-full p-3 pl-4 border border-gray-600 bg-transparent rounded-lg text-white placeholder-gray-400 focus:border-blue-400 focus:ring-blue-400 pr-10">
                </div>

                <button
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white p-3 text-xl rounded-lg font-semibold transition duration-200 shadow-lg">
                        Entrar
                </button>
            </form>

            <div class="text-center mt-6">
                <a href="registrar_usuario.php"
                    class="text-blue-400 font-semibold hover:underline text-lg">
                    ¿No tienes cuenta? Regístrate
                </a>
            </div>

        </div>
    </div>

</body>
</html>
