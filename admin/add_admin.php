<?php
require '../db.php';

$message = "";

if (isset($_POST['save'])) {

    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($full_name) && !empty($username) && !empty($password)) {

        // Check if username already exists
        $check = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
        $check->execute([$username]);

        if ($check->rowCount() > 0) {

            $message = "<div style='color:red;'>Username already exists.</div>";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO admins (full_name, username, password) VALUES (?, ?, ?)");

            if ($stmt->execute([$full_name, $username, $hashedPassword])) {
                $message = "<div style='color:green;'>Admin added successfully.</div>";
            } else {
                $message = "<div style='color:red;'>Failed to add admin.</div>";
            }
        }

    } else {

        $message = "<div style='color:red;'>Please fill in all fields.</div>";

    }

}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <title>Add Admin - ESKIVUHILLS ACADEMY</title>

    <style>

        body{
            font-family:Arial,sans-serif;
            background:#f5f5f5;
        }

        .container{

            width:400px;
            margin:50px auto;
            background:#fff;
            padding:25px;
            border-radius:10px;
            box-shadow:0 0 10px rgba(0,0,0,.2);

        }

        h2{

            text-align:center;
            color:#0b5394;

        }

        input{

            width:100%;
            padding:12px;
            margin:10px 0;
            border:1px solid #ccc;
            border-radius:5px;

        }

        button{

            width:100%;
            padding:12px;
            background:#0b5394;
            color:white;
            border:none;
            border-radius:5px;
            cursor:pointer;
            font-size:16px;

        }

        button:hover{

            background:#073763;

        }

    </style>

</head>
<body>

<div class="container">

<h2>Add Administrator</h2>

<?php echo $message; ?>

<form method="POST">

    <input type="text" name="full_name" placeholder="Full Name" required>

    <input type="text" name="username" placeholder="Username" required>

    <input type="password" name="password" placeholder="Password" required>

    <button type="submit" name="save">Create Admin</button>

</form>

</div>

</body>
</html>