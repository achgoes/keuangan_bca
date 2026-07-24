<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Daftar User</title>
    <link rel="icon" href="new_logo_fix.png" type="image/png">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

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

            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;

            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);

        }

        /* .box{

    width:400px;
    padding:40px;

    background:rgba(255,255,255,.08);

    backdrop-filter:blur(15px);

    border-radius:20px;

    color:white;

    box-shadow:0 20px 40px rgba(0,0,0,.3);

} */

        .box {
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

        h2 {

            text-align: center;
            margin-bottom: 25px;

        }

        .input {

            position: relative;
            margin-bottom: 20px;

        }

        /* .input i{

    position:absolute;
    left:15px;
    top:15px;
} */

        .input>i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #ccc;
            z-index: 2;
        }

        .toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #ddd;
            z-index: 10;
        }

        .input input {

            width: 100%;
            padding: 14px 45px;

            border: none;
            border-radius: 10px;

            outline: none;

            background: rgba(255, 255, 255, .15);

            color: white;

        }

        .input input::placeholder {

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

            cursor: pointer;

        }

        button:hover {

            background: #0096ff;

        }

        .msg {

            margin-bottom: 20px;

            padding: 12px;

            border-radius: 8px;

            text-align: center;

        }

        .error {

            background: #ff4d4d;

        }

        .success {

            background: #00b894;

        }

        a {

            color: #00c6ff;
            text-decoration: none;

        }

        .footer {

            text-align: center;
            margin-top: 20px;

        }

        /* Styling untuk elemen Select */
        .input select,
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
            /* Menghilangkan panah bawaan browser */
            cursor: pointer;
        }

        /* Mengubah warna opsi agar teks terlihat saat dropdown diklik */
        .input select option,
        .input-group select option {
            color: black;
        }
    </style>

</head>

<body>

    <div class="box">

        <h2>Registrasi User</h2>

        <?php

        if (isset($_GET['status'])) {

            if ($_GET['status'] == "ada") {
                echo "<div class='msg error'>Username sudah digunakan.</div>";
            }

            if ($_GET['status'] == "berhasil") {
                echo "<div class='msg success'>User berhasil dibuat.</div>";
            }

            if ($_GET['status'] == "gagal") {
                echo "<div class='msg error'>Gagal menambahkan user.</div>";
            }

        }


        ?>

        <!-- <form action="proses_daftar.php" method="POST">

            <div class="input">

                <i class="fa fa-user"></i>

                <input type="text" name="user" placeholder="Username" required>

            </div>

            <div class="input">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <span class="toggle" onclick="togglePassword()">
                    <i class="fa-solid fa-eye" id="eye"></i>
                </span>
            </div>

            <button type="submit">

                <i class="fa fa-user-plus"></i>

                Daftar

            </button>

        </form> -->
        <form action="proses_daftar.php" method="POST">

            <div class="input">
                <i class="fa fa-user"></i>
                <input type="text" name="user" placeholder="Username" required>
            </div>

            <div class="input">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <span class="toggle" onclick="togglePassword()">
                    <i class="fa-solid fa-eye" id="eye"></i>
                </span>
            </div>

            <!-- TAMBAHAN BAGIAN ROLE -->
            <div class="input">
                <i class="fa-solid fa-users"></i>
                <select name="role" required>
                    <option value="" disabled selected>Pilih Role</option>
                    <option value="admin">Admin</option>
                    <option value="user">User</option>
                </select>
            </div>

            <button type="submit">
                <i class="fa fa-user-plus"></i>
                Daftar
            </button>

        </form>

        <div class="footer">

            <a href="index.php">Kembali ke Login</a>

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