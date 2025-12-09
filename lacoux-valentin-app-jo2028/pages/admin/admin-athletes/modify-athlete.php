<?php
session_start();
require_once("../../../database/database.php");

// Vérifiez si l'utilisateur est connecté
if (!isset($_SESSION['login'])) {
    header('Location: ../../../index.php');
    exit();
}

// Vérifiez si l'ID de l'athlète est fourni dans l'URL
if (!isset($_GET['id_athlete'])) {
    $_SESSION['error'] = "ID de l'athlète manquant.";
    header("Location: manage-athletes.php");
    exit();
}

$id_athlete = filter_input(INPUT_GET, 'id_athlete', FILTER_VALIDATE_INT);

// Vérifiez si l'ID de l'athlète est un entier valide
if (!$id_athlete && $id_athlete !== 0) {
    $_SESSION['error'] = "ID de l'athlète invalide.";
    header("Location: manage-athletes.php");
    exit();
}

// Vider les messages de succès précédents
if (isset($_SESSION['success'])) {
    unset($_SESSION['success']);
}

// Récupérez les informations de l'athlète pour affichage dans le formulaire
try {
    $queryAthlete = "SELECT nom_athlete, prenom_athlete , id_pays, id_genre FROM ATHLETE WHERE id_athlete = :param_id_athlete";
    $statementAthlete = $connexion->prepare($queryAthlete);
    $statementAthlete->bindParam(":param_id_athlete", $id_athlete, PDO::PARAM_INT);
    $statementAthlete->execute();

    if ($statementAthlete->rowCount() > 0) {
        $athlete = $statementAthlete->fetch(PDO::FETCH_ASSOC);
    } else {
        $_SESSION['error'] = "Athlète non trouvé(e).";
        header("Location: manage-athletes.php");
        exit();
    }

    $queryCountries = "SELECT id_pays, nom_pays FROM PAYS ORDER BY nom_pays";
    $statementCountries = $connexion->prepare($queryCountries);
    $statementCountries->execute();
    $countries = $statementCountries->fetchAll(PDO::FETCH_ASSOC);

    $queryGenders = "SELECT id_genre, nom_genre FROM GENRE ORDER BY nom_genre";
    $statementGenders = $connexion->prepare($queryGenders);
    $statementGenders->execute();
    $genders = $statementGenders->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Erreur de base de données : " . $e->getMessage();
    header("Location: manage-athletes.php");
    exit();
}

// Vérifiez si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Assurez-vous d'obtenir des données sécurisées et filtrées
    $nom_athlete = filter_input(INPUT_POST, 'nom_athlete', FILTER_SANITIZE_SPECIAL_CHARS);
    $prenom_athlete = filter_input(INPUT_POST, 'prenom_athlete', FILTER_SANITIZE_SPECIAL_CHARS);
    $id_pays = filter_input(INPUT_POST, 'id_pays', FILTER_VALIDATE_INT);
    $id_genre = filter_input(INPUT_POST, 'id_genre', FILTER_VALIDATE_INT);

    // Vérifiez si le nom de l'athlète est vide
    if (empty($nom_athlete)) {
        $_SESSION['error'] = "Le nom de l'athlète ne peut pas être vide.";
        header("Location: modify-athlete.php?id_athlete=$id_athlete");
        exit();
    }

    // Vérifiez si le prenom de l'athlète est vide
    if (empty($prenom_athlete)) {
        $_SESSION['error'] = "Le prenom de l'athlète ne peut pas être vide.";
        header("Location: modify-athlete.php?id_athlete=$id_athlete");
        exit();
    }

    // Vérifiez si l'id du pays est vide
    if (empty($id_pays)) {
        $_SESSION['error'] = "L'id du pays de l'athlète ne peut pas être vide.";
        header("Location: modify-athlete.php?id_athlete=$id_athlete");
        exit();
    }

    // Vérifiez si l'id du genre est vide
    if (empty($id_genre)) {
        $_SESSION['error'] = "L'id du genre de l'athlète ne peut pas être vide.";
        header("Location: modify-athlete.php?id_athlete=$id_athlete");
        exit();
    }

    try {
        // Vérifiez si l'athlète existe déjà
        $queryCheck = "SELECT id_athlete FROM ATHLETE WHERE nom_athlete = :param_nom_athlete AND prenom_athlete = :param_prenom_athlete AND id_athlete <> :param_id_athlete";
        $statementCheck = $connexion->prepare($queryCheck);
        $statementCheck->bindParam(":param_nom_athlete", $nom_athlete, PDO::PARAM_STR);
        $statementCheck->bindParam(":param_prenom_athlete", $prenom_athlete, PDO::PARAM_STR);
        $statementCheck->bindParam(":param_id_athlete", $id_athlete, PDO::PARAM_INT);
        $statementCheck->execute();

        if ($statementCheck->rowCount() > 0) {
            $_SESSION['error'] = "L'athlète existe déjà.";
            header("Location: modify-athlete.php?id_athlete=$id_athlete");
            exit();
        }

        $connexion->beginTransaction();
        // Requête pour mettre à jour l'athlète
        $query = "UPDATE ATHLETE SET nom_athlete = :param_nom_athlete , prenom_athlete = :param_prenom_athlete , id_pays = :param_id_pays , id_genre = :param_id_genre WHERE id_athlete = :param_id_athlete";
        $statement = $connexion->prepare($query);
        $statement->bindParam(":param_nom_athlete", $nom_athlete, PDO::PARAM_STR);
        $statement->bindParam(":param_prenom_athlete", $prenom_athlete, PDO::PARAM_STR);
        $statement->bindParam(":param_id_pays", $id_pays, PDO::PARAM_INT);
        $statement->bindParam(":param_id_genre", $id_genre, PDO::PARAM_INT);
        $statement->bindParam(":param_id_athlete", $id_athlete, PDO::PARAM_INT);
        $success = $statement->execute();

        // Exécutez la requête
        if ($success) {
            $connexion->commit();
            $_SESSION['success'] = "L'athlète a été modifié(e) avec succès.";
            header("Location: manage-athletes.php");
            exit();
        } else {
            $connexion->rollBack();
            $_SESSION['error'] = "Erreur lors de la modification de l'athlète.";
            header("Location: modify-athlete.php?id_athlete=$id_athlete");
            exit();
        }
    } catch (PDOException $e) {
        if ($connexion->inTransaction()) {
            $connexion->rollBack();
        }
        $_SESSION['error'] = "Erreur de base de données : " . $e->getMessage();
        header("Location: modify-athlete.php?id_athlete=$id_athlete");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../../css/normalize.css">
    <link rel="stylesheet" href="../../../css/styles-computer.css">
    <link rel="stylesheet" href="../../../css/styles-responsive.css">
    <link rel="shortcut icon" href="../../../img/favicon.ico" type="image/x-icon">
    <title>Modifier un(e) Athlète - Jeux Olympiques - Los Angeles 2028</title>
</head>

<body>
    <header>
        <nav>
            <!-- Menu vers les pages sports, events, et results -->
            <ul class="menu">
                <li><a href="../admin.php">Accueil Administration</a></li>
                <li><a href="../admin-sports/manage-sports.php">Gestion Sports</a></li>
                <li><a href="../admin-places/manage-places.php">Gestion Lieux</a></li>
                <li><a href="../admin-countries/manage-countries.php">Gestion Pays</a></li>
                <li><a href="../admin-events/manage-events.php">Gestion Calendrier</a></li>
                <li><a href="../admin-athletes/manage-athletes.php">Gestion Athlètes</a></li>
                <li><a href="../admin-results/manage-results.php">Gestion Résultats</a></li>
                <li><a href="../../logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>
    <main>
        <h1>Modifier un(e) Athlète</h1>
        <!-- Affichage des messages d'erreur ou de succès -->
        <?php
        if (isset($_SESSION['error'])) {
            echo '<p style="color: red;">' . $_SESSION['error'] . '</p>';
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
            echo '<p style="color: green;">' . $_SESSION['success'] . '</p>';
            unset($_SESSION['success']);
        }
        ?>
        <form action="modify-athlete.php?id_athlete=<?php echo $id_athlete; ?>" method="post"
            onsubmit="return confirm('Êtes-vous sûr de vouloir modifier cet(te) athlète?')">
            <label for="nom_athlete">Nom de l'Athlète :</label>
            <input type="text" name="nom_athlete" id="nom_athlete" required
                value="<?php echo htmlspecialchars($athlete['nom_athlete']); ?>">
            <label for="prenom_athlete">Prenom de l'Athlète :</label>
            <input type="text" name="prenom_athlete" id="prenom_athlete" required
                value="<?php echo htmlspecialchars($athlete['prenom_athlete']); ?>"> <label for="nom_pays">Pays de
                l'athlète :</label>
            <select name="id_pays" id="nom_pays" required>
                <?php foreach ($countries as $country): ?>
                    <option value="<?php echo htmlspecialchars($country['id_pays'], ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo ($country['id_pays'] == $athlete['id_pays']) ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($country['nom_pays'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select> <br><br>
            <label for="nom_genre">Genre de l'athlète :</label>
            <select name="id_genre" id="nom_genre" required>
                <?php foreach ($genders as $gender): ?>
                    <option value="<?php echo htmlspecialchars($gender['id_genre'], ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo ($gender['id_genre'] == $athlete['id_genre']) ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($gender['nom_genre'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select> <br><br>
            <input type="submit" value="Modifier l'Athlète">
        </form>
        <p class="paragraph-link">
            <a class="link-home" href="manage-athletes.php">Retour à la gestion des athlètes</a>
        </p>
    </main>
    <footer>
        <figure>
            <img src="../../../img/logo-jo.png" alt="logo Jeux Olympiques - Los Angeles 2028">
        </figure>
    </footer>
</body>

</html>