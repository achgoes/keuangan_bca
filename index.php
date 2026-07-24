<?php
require_once 'session_helper.php';

if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login System</title>
    <!-- Pastikan letaknya di sini, di dalam tag <head> -->
    <link rel="shortcut icon" href="new_logo_fix.png" type="image/png">
    <link rel="icon" href="new_logo_fix.png" type="image/png">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- ... kode lainnya ... -->

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">


    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Open Sans', sans-serif;
        }

        body {

            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;

            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);

            overflow: hidden;
        }

        body::before {

            content: '';
            position: absolute;
            width: 350px;
            height: 350px;
            background: #00c6ff;
            border-radius: 50%;
            filter: blur(120px);
            left: -100px;
            top: -100px;

        }

        body::after {

            content: '';
            position: absolute;
            width: 350px;
            height: 350px;
            background: #0072ff;
            border-radius: 50%;
            filter: blur(120px);
            right: -100px;
            bottom: -100px;

        }

        .login-box {

            position: relative;
            z-index: 10;

            width: 380px;

            padding: 40px;

            background: rgba(255, 255, 255, .08);

            border: 1px solid rgba(255, 255, 255, .2);

            backdrop-filter: blur(15px);

            border-radius: 20px;

            box-shadow: 0 20px 40px rgba(0, 0, 0, .4);

            color: white;

        }

        .login-box h2 {

            text-align: center;
            margin-bottom: 10px;
            font-weight: 600;

        }

        .login-logo {
            display: block;
            margin: 15px auto;
            max-width: 120px;
            height: auto;
        }

        .login-box p {

            text-align: center;
            margin-bottom: 30px;
            color: #ddd;
            font-size: 14px;

        }

        .input-group {

            position: relative;
            margin-bottom: 20px;

        }

        /* .input-group i{

    position:absolute;
    left:15px;
    top:50%;
    transform:translateY(-50%);
    color:#ccc;
} */

        .input-group>i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #ccc;
            z-index: 2;
        }

        /* Tambahkan sedikit pengaturan z-index untuk toggle mata */
        .toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #ddd;
            z-index: 10;
        }

        .input-group input {

            width: 100%;

            padding: 14px 45px;

            border: none;

            outline: none;

            border-radius: 10px;

            background: rgba(255, 255, 255, .15);

            color: white;

            font-size: 15px;

        }

        .input-group input::placeholder {

            color: #ddd;

        }

        .toggle {

            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #ddd;

        }

        button {

            width: 100%;

            padding: 14px;

            border: none;

            border-radius: 10px;

            background: #00c6ff;

            color: white;

            font-size: 16px;

            font-weight: 600;

            cursor: pointer;

            transition: .3s;

        }

        button:hover {

            background: #0096ff;
            transform: translateY(-2px);

        }

        .input-group select {
            width: 100%;
            padding: 14px 45px;
            border: none;
            border-radius: 10px;
            outline: none;
            background: rgba(255, 255, 255, .15);
            color: white;
            font-size: 15px;
            appearance: none;
            cursor: pointer;
        }

        .input-group select option {
            color: black;
        }

        .footer {

            margin-top: 20px;
            text-align: center;
            font-size: 13px;
            color: #ddd;

        }

        .footer a {

            color: #00c6ff;
            text-decoration: none;

        }

        .footer a:hover {

            text-decoration: underline;

        }

        @media(max-width:450px) {

            /* .login-box{

    width:90%;
    padding:30px;

} */

            .login-box {
                width: 90%;
                /* Gunakan persentase agar fleksibel di HP */
                max-width: 400px;
                /* Batas maksimal agar di laptop tidak terlalu lebar */
                padding: 40px;
                background: rgba(255, 255, 255, .08);
                backdrop-filter: blur(15px);
                border-radius: 20px;
                color: white;
                box-shadow: 0 20px 40px rgba(0, 0, 0, .3);
            }

            .error {

                background: #ff4d4d;
                padding: 10px;
                margin-bottom: 20px;
                border-radius: 8px;
                text-align: center;
                color: white;

            }


        }
    </style>

</head>

<body>

    <div class="login-box">

        <h2>Selamat Datang</h2>
        <img src="new_logo_fix.png" alt="Logo" class="login-logo">

        <p>Silakan login untuk melanjutkan</p>

        <?php
        if (isset($_GET['error'])) {

            echo "<div class='error'>";

            if ($_GET['error'] == "username") {

                echo "Username tidak ditemukan.";

            }

            if ($_GET['error'] == "password") {

                echo "Password salah.";

            }

            if ($_GET['error'] == "expired") {

                echo "Sesi telah berakhir (10 menit). Silakan login kembali.";

            }

            echo "</div>";

        }
        ?>

        <form action="login.php" method="POST">

            <div class="input-group">

                <i class="fa-solid fa-user"></i>

                <input type="text" name="username" placeholder="Username" required>

            </div>

            <div class="input-group">

                <i class="fa-solid fa-lock"></i>

                <input type="password" name="password" id="password" placeholder="Password" required>

                <span class="toggle" onclick="togglePassword()">
                    <i class="fa-solid fa-eye" id="eye"></i>
                </span>

            </div>

            <button type="submit">

                <i class="fa-solid fa-right-to-bracket"></i>

                &nbsp; Login

            </button>

        </form>

        <div class="footer">

            Belum punya akun?
            <a href="#">Daftar</a>

        </div>

    </div>

    <script>

        function togglePassword() {

            const password = document.getElementById("password");

            const eye = document.getElementById("eye");

            if (password.type === "password") {

                password.type = "text";

                eye.classList.remove("fa-eye");

                eye.classList.add("fa-eye-slash");

            } else {

                password.type = "password";

                eye.classList.remove("fa-eye-slash");

                eye.classList.add("fa-eye");

            }

        }

    </script>

</body>

</html>