<?php 
    session_start();
    $action = $_GET['action'] ?? null;
    if(isset($action)){
        switch($action){
            case "upgrade":
                
                header('Content-Type: application/json');
                echo json_encode(changerole());
                exit;
            case "checkrole":
                header('Content-Type: application/json');
                echo json_encode(checkrole());
                exit;
            default:
                echo json_encode(["err" => "Unknown action"]);
                break;
        }
        
    }
    function changerole(): bool{
        include "./includes/connect_db.php";

        if(!isset($_SESSION['id'])){
            return false;
        }

        [$role, $uselessk] = checkrole();
        $user_id = $_SESSION['id'];

        $newRole = ($role == 1) ? 2 : 1;

        $stmt = $connection->prepare(
            "UPDATE users SET user_role_id=? WHERE user_id=?"
        );

        $stmt->bind_param("ii", $newRole, $user_id);
        $stmt->execute();

        return true;
    }
    function checkrole(){
        include "./includes/connect_db.php";
        if(isset($_SESSION['id'])){
            $user_id = $_SESSION['id'];
            $stmt = $connection->prepare(
                "SELECT user_role_id FROM users WHERE user_id=?"
            );
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if($result && $result->num_rows>0){
                $row = $result->fetch_assoc();
                return [(int)$row['user_role_id'], true];
            }
            return[null, false];


            
        }
        else{
            return [null,false];
        }
    }

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulepszenie konta - FiszQuiz</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
</head>
<body>
    <header>
        <div class="left">
            <a class="logo_a" href="index.php"><img class="ikonki logo" src="assets/images/logo.png" alt="Logo"></a>
            <a class="none_decor" href="index.php"><p class="logo_text">FiszQuiz</p></a>
        </div>
        <nav class="right">
            <ul class="menu">
                <li id="account" class="ikonki"><img src="assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto"></li>
            </ul>
        </nav>
    </header>

    <main class="upgrade-main">
        <div class="back_container one_row">
            <div>
                <a href="account.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
        <div class="upgrade_flex">
            <div class="container_blue upgrade_blue">
                <div class="upgrade-flex">
                <p id="promo_text">Ładowanie...</p>
                <button id="upgrade" class="btn-upgrade"><p class="btn-upgrade-text">Pobieranie danych...</p></button>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer_container">
            <p class="kontakt">Kontakt:</p>
            <p class="telefon">tel: +48 671 692 137</p>
            <p class="adres">Główna siedziba: Chorzowska 5 Gliwice </p>
            <a class="email" href="mailto:jakis.mail@gmail.com">email: jakis.mail@gmail.com</a>            
            <p class="copyright">Copyright © 2025-2026 | Motorola Science Cup | Team Kursanci</p>
        </div>  
    </footer>

    <script>
        const promoText = document.getElementById("promo_text");
        const upgradeBtn = document.getElementById("upgrade");

        fetch(`upgrade.php?action=checkrole`)
        .then(response => response.json())
        .then(data => {
            const [role, correct] = data;
            if (correct) {
                if (role == 2) {
                    promoText.innerText = "Posiadasz już wersję PRO 😎 – teraz uczysz się bez ograniczeń\nGratulacje! Od teraz masz dostęp do pełnej wersji systemu.\n\n🔓 Dziękujemy za zaufanie.";
                    upgradeBtn.innerText = "Zakończ subskrypcję";
                } else {
                    promoText.innerText = "💎 Wersja PRO – ucz się szybciej i skuteczniej\nChcesz wycisnąć maksimum z nauki?\nWersja PRO została stworzona dla osób, które chcą uczyć się szybciej.\n\n🔓 Odblokuj pełny potencjał nauki.";
                    upgradeBtn.innerText = "Ulepsz do wersji PRO";
                }
            } else {
                window.location = "error.php";
            }
        })
        .catch(err => console.error("Błąd sieci:", err));

        upgradeBtn.addEventListener("click", () => {
            fetch(`upgrade.php?action=upgrade`)
            .then(response => response.json())
            .then(data => {
                if (data) window.location = "upgrade.php";
                else window.location = "error.php";
            })
            .catch(err => console.error("Błąd:", err));
        });
    </script>
    <script src="assets/js/profile_button.js"></script>
</body>
</html>
