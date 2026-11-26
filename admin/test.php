    <?php
    $hash = '$2y$10$FLiCdkoJClSWGMrNL953lOn8juBZ4NP0HjmcqropsME3Kik007xwi'; // your actual hash
    $password = 'isaie@123'; // the plain password you want to test
    if (password_verify($password, $hash)) {
        echo "Password is correct!";
    } else {
        echo "Wrong password.";
    }
    ?>