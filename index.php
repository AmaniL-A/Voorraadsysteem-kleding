<?php
// TIJDELIJK: inloggen staat uit zodat we het overzicht kunnen testen.
// Haal deze twee regels weg om de inlogpagina weer aan te zetten.
header('Location: overzicht.php');
exit;

session_start();

$titel = 'Inloggen · TFFS voorraadsysteem';
$fout  = '';
$email = '';

// Formulier verwerken: eerst controleren, daarna pas inloggen
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email'] ?? '');
    $wachtwoord = $_POST['wachtwoord'] ?? '';

    if ($email === '' || $wachtwoord === '') {
        $fout = 'Vul je e-mailadres en wachtwoord in.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fout = 'Vul een geldig e-mailadres in.';
    } else {
        // TODO: account ophalen uit de database, in dezelfde stijl als add_category_process.php:
        // require('database/config.php');
        // $query = "SELECT gebruikerId, wachtwoordHash FROM gebruiker WHERE email = :email";
        // $stmt = $conn->prepare($query);
        // $stmt->execute(["email" => $email]);
        // $gebruiker = $stmt->fetch();
        //
        // if ($gebruiker && password_verify($wachtwoord, $gebruiker['wachtwoordHash'])) {
        //     session_regenerate_id(true);
        //     $_SESSION['gebruikerId'] = $gebruiker['gebruikerId'];
        //     header('Location: overzicht.php');
        //     exit;
        // }

        $fout = 'E-mailadres of wachtwoord is onjuist.';
    }
}

include 'includes/head.php';
?>
<body class="inloggen">

<div class="merk merk--groot">
    <div class="merk__woord">
        <span class="merk__regel merk__regel--1"><span>This</span><span>is</span></span>
        <span class="merk__regel merk__regel--2">Free</span>
        <span class="merk__regel merk__regel--3">
            <span>Fashion</span>
            <img class="merk__logo" src="assets/img/zadkine-logo.jpg" alt="Zadkine">
        </span>
    </div>
    <p class="merk__sub">Shop · voorraadsysteem</p>
</div>

<div class="kaart">

    <div class="kaart__kop">
        <h1>Inloggen</h1>
        <p>Alleen voor studenten en docenten van <strong>International Business &amp; Fashion</strong>.</p>
    </div>

    <form class="formulier" method="post" action="" autocomplete="on">

        <?php if ($fout !== ''): ?>
            <p class="fout" role="alert"><?= htmlspecialchars($fout) ?></p>
        <?php endif; ?>

        <div class="veld">
            <label for="email">E-mailadres</label>
            <input type="email" id="email" name="email" placeholder="naam@voorbeeld.nl" value="<?= htmlspecialchars($email) ?>" required>
        </div>
        <div class="veld">
            <label for="wachtwoord">Wachtwoord</label>
            <input type="password" id="wachtwoord" name="wachtwoord" required>
        </div>
        <button type="submit" class="knop-wit">Inloggen</button>
        <a class="link-klein" href="wachtwoord-vergeten.php">Wachtwoord vergeten?</a>
    </form>

</div>

<p class="inloggen__voet">Geen account? Vraag het aan je docent.</p>

</body>
</html>
