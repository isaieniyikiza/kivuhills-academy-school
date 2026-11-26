```php
<?php
// ======================================================
// TEACHERS PAGE
// Project: KIVUHILLS ACADEMY
// Database: esnyacyina
// ======================================================

require_once __DIR__ . '/db.php';


// ======================================================
// DATABASE SETTINGS
// ======================================================

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {

    // Get all teachers
    $stmt = $pdo->query("
        SELECT
            id,
            full_name,
            username,
            profile_image,
            created_at
        FROM teachers
        ORDER BY id DESC
    ");

    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die(
        "Database error: " .
        htmlspecialchars($e->getMessage())
    );
}


// ======================================================
// PHOTO PATH FUNCTION
// ======================================================

function getTeacherPhoto($photo)
{
    if (empty($photo)) {
        return null;
    }

    /*
     * Database example:
     *
     * uploads/teacher_profile/c535a920bb7cc7e8ac04fe649cdad8af.jpg
     *
     * Browser path:
     *
     * admin/uploads/teacher_profile/c535a920bb7cc7e8ac04fe649cdad8af.jpg
     */

    return 'admin/' . ltrim($photo, '/');
}

?>

<!DOCTYPE html>

<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Teachers | KIVUHILLS ACADEMY</title>


    <!-- ==================================================
         CSS
    =================================================== -->

    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            padding: 30px;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background: #f4f6f9;

            color: #222;
        }


        .container {

            width: 100%;

            max-width: 1250px;

            margin: auto;
        }


        /* ================================================
           HEADER
        ================================================= */

        .header {

            background: white;

            padding: 25px;

            border-radius: 15px;

            margin-bottom: 25px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.06);
        }


        .header h1 {

            margin: 0;

            font-size: 28px;

            color: #222;
        }


        .header p {

            margin: 8px 0 0;

            color: #777;

            font-size: 15px;
        }


        .teacher-count {

            display: inline-block;

            margin-top: 15px;

            padding: 8px 15px;

            background: #eef2ff;

            color: #3949ab;

            border-radius: 20px;

            font-weight: bold;

            font-size: 14px;
        }


        /* ================================================
           TABLE CARD
        ================================================= */

        .teachers-card {

            background: white;

            border-radius: 15px;

            overflow: hidden;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.06);
        }


        .table-wrapper {

            width: 100%;

            overflow-x: auto;
        }


        table {

            width: 100%;

            min-width: 800px;

            border-collapse: collapse;
        }


        /* ================================================
           TABLE HEADER
        ================================================= */

        th {

            padding: 16px;

            text-align: left;

            background: #f8f9fc;

            color: #555;

            font-size: 13px;

            font-weight: 600;

            border-bottom:
                1px solid #e9e9e9;
        }


        /* ================================================
           TABLE BODY
        ================================================= */

        td {

            padding: 15px 16px;

            border-bottom:
                1px solid #eeeeee;

            vertical-align: middle;
        }


        tr:hover {

            background: #fafbff;
        }


        /* ================================================
           ID
        ================================================= */

        .teacher-id {

            font-weight: bold;

            color: #555;
        }


        /* ================================================
           PROFILE IMAGE
        ================================================= */

        .profile {

            width: 60px;

            height: 60px;

            border-radius: 50%;

            object-fit: cover;

            display: block;

            border:
                3px solid #eeeeee;
        }


        .no-photo {

            width: 60px;

            height: 60px;

            border-radius: 50%;

            background: #e8ebf0;

            display: flex;

            align-items: center;

            justify-content: center;

            text-align: center;

            color: #777;

            font-size: 11px;
        }


        /* ================================================
           TEACHER NAME
        ================================================= */

        .teacher-name {

            font-size: 16px;

            font-weight: bold;

            color: #222;
        }


        /* ================================================
           USERNAME
        ================================================= */

        .username {

            display: inline-block;

            padding: 6px 10px;

            background: #f1f3f8;

            border-radius: 7px;

            color: #555;

            font-size: 13px;
        }


        /* ================================================
           DATE
        ================================================= */

        .date {

            color: #666;

            font-size: 13px;
        }


        /* ================================================
           EMPTY STATE
        ================================================= */

        .empty {

            padding: 70px 20px;

            text-align: center;

            color: #777;
        }


        .empty h3 {

            margin-bottom: 8px;

            color: #444;
        }


        .empty p {

            margin: 0;
        }


        /* ================================================
           ERROR
        ================================================= */

        .error {

            padding: 20px;

            background: #ffe5e5;

            color: #b00020;

            border-radius: 10px;
        }


        /* ================================================
           MOBILE
        ================================================= */

        @media (max-width: 700px) {

            body {

                padding: 10px;
            }


            .header {

                padding: 20px;
            }


            .header h1 {

                font-size: 23px;
            }

        }

    </style>

</head>


<body>


<div class="container">


    <!-- ==================================================
         PAGE HEADER
    =================================================== -->

    <div class="header">

        <h1>
            Teachers
        </h1>

        <p>
            KIVUHILLS ACADEMY — Registered Teachers
        </p>

        <div class="teacher-count">

            <?= count($teachers) ?>

            Teacher<?= count($teachers) == 1 ? '' : 's' ?>

        </div>

    </div>


    <!-- ==================================================
         TEACHERS TABLE
    =================================================== -->

    <div class="teachers-card">


        <?php if (empty($teachers)): ?>


            <!-- NO TEACHERS -->

            <div class="empty">

                <h3>
                    No teachers found
                </h3>

                <p>
                    There are currently no teachers
                    registered in the database.
                </p>

            </div>


        <?php else: ?>


            <div class="table-wrapper">


                <table>


                    <thead>

                        <tr>

                            <th>
                                ID
                            </th>

                            <th>
                                Photo
                            </th>

                            <th>
                                Full Name
                            </th>

                            <th>
                                Username
                            </th>

                            <th>
                                Created At
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php foreach ($teachers as $teacher): ?>


                        <tr>


                            <!-- =================================
                                 ID
                            ================================== -->

                            <td>

                                <span class="teacher-id">

                                    <?= htmlspecialchars(
                                        $teacher['id'] ?? ''
                                    ) ?>

                                </span>

                            </td>


                            <!-- =================================
                                 PHOTO
                            ================================== -->

                            <td>

                                <?php

                                $photo =
                                    $teacher['profile_image']
                                    ?? '';

                                $photoUrl =
                                    getTeacherPhoto($photo);

                                ?>


                                <?php if ($photoUrl): ?>


                                    <img
                                        src="<?= htmlspecialchars(
                                            $photoUrl
                                        ) ?>"

                                        alt="Teacher Profile"

                                        class="profile"

                                        onerror="
                                            this.style.display='none';
                                            this.nextElementSibling.style.display='flex';
                                        "
                                    >


                                    <div
                                        class="no-photo"
                                        style="display:none;"
                                    >
                                        No Photo
                                    </div>


                                <?php else: ?>


                                    <div class="no-photo">

                                        No Photo

                                    </div>


                                <?php endif; ?>


                            </td>


                            <!-- =================================
                                 FULL NAME
                            ================================== -->

                            <td>

                                <div class="teacher-name">

                                    <?= htmlspecialchars(
                                        $teacher['full_name']
                                        ?? ''
                                    ) ?>

                                </div>

                            </td>


                            <!-- =================================
                                 USERNAME
                            ================================== -->

                            <td>

                                <span class="username">

                                    @<?= htmlspecialchars(
                                        $teacher['username']
                                        ?? ''
                                    ) ?>

                                </span>

                            </td>


                            <!-- =================================
                                 CREATED DATE
                            ================================== -->

                            <td>

                                <span class="date">

                                    <?= htmlspecialchars(
                                        $teacher['created_at']
                                        ?? ''
                                    ) ?>

                                </span>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                    </tbody>


                </table>


            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>
```
