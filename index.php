
<?php
session_start();
require_once 'config/koneksi.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['id_user'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_user, username, password, role,
                id_departemen, theme_preference, is_active
         FROM user
         WHERE username = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (
        $user &&
        password_verify($password, $user['password']) &&
        $user['is_active'] == 1
    ) {
        session_regenerate_id(true);

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['id_departemen'] = $user['id_departemen'];
        $_SESSION['theme'] = $user['theme_preference'];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Username atau password salah, atau akun tidak aktif.";
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Inventori</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>

<body>

<div class="login-container">

    <div class="login-title">
        <h1>
            Sistem<br>
            Inventori
        </h1>
    </div>

    <div class="login-form">

        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="input-group">
                <input
                    type="text"
                    name="username"
                    placeholder="Masukan username"
                    required
                    autocomplete="off"
                >
            </div>

            <div class="input-group">
                <div class="password-wrapper">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Masukan password"
                        required
                        autocomplete="new-password"
                    >

                </div>
            </div>

            <button type="submit" class="btn-login">
                Login
            </button>

        </form>

    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");

    password.type =
        password.type === "password" ? "text" : "password";
}
</script>

</body>
</html>

</html>
