<?php
session_start();
require_once("../../../database/database.php");

// Vérifiez si l'utilisateur est connecté
if (!isset($_SESSION['login'])) {
    header('Location: ../../../index.php');
    exit();
}

// Vérifiez si l'ID de l'athlète et de l'épreuve sont fournis dans l'URL
if (!isset($_GET['id_epreuve']) || !isset($_GET['id_athlete'])) {
    $_SESSION['error'] = "ID de l'athlète ou de l'épreuve manquants.";
    header("Location: manage-results.php");
    exit();
}

$id_athlete = filter_input(INPUT_GET, 'id_athlete', FILTER_VALIDATE_INT);
$id_epreuve = filter_input(INPUT_GET, 'id_epreuve', FILTER_VALIDATE_INT);

// Vérification que les IDs sont des entiers valides
if ($id_epreuve === false || $id_athlete === false) {
    $_SESSION['error'] = "ID de l'athlète ou de l'épreuve invalide.";
    header("Location: manage-results.php");
    exit();
}

// Vider les messages de succès précédents
if (isset($_SESSION['success'])) {
    unset($_SESSION['success']);
}

// Récupérez les informations du sport pour affichage dans le formulaire
try {
    $queryResult = "SELECT * FROM PARTICIPER WHERE id_athlete = :param_id_athlete AND id_epreuve = :param_id_epreuve";
    $statementResult = $connexion->prepare($queryResult);
    $statementResult->bindParam(":param_id_athlete", $id_athlete, PDO::PARAM_INT);
    $statementResult->bindParam(":param_id_epreuve", $id_epreuve, PDO::PARAM_INT);
    $statementResult->execute();

    if ($statementResult->rowCount() > 0) {
        $result = $statementResult->fetch(PDO::FETCH_ASSOC);
    } else {
        $_SESSION['error'] = "Résultat non trouvé.";
        header("Location: manage-results.php");
        exit();
    }

    $queryAthletes = "SELECT * FROM ATHLETE as a
                      INNER JOIN GENRE as g ON a.id_genre = g.id_genre
                      INNER JOIN PAYS as p ON a.id_pays = p.id_pays
                      ORDER BY nom_athlete";
    $statementAthletes = $connexion->prepare($queryAthletes);
    $statementAthletes->execute();
    $athletes = $statementAthletes->fetchAll(PDO::FETCH_ASSOC);

    $queryEvents = "SELECT id_epreuve, nom_epreuve FROM EPREUVE ORDER BY nom_epreuve";
    $statementEvents = $connexion->prepare($queryEvents);
    $statementEvents->execute();
    $events = $statementEvents->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Erreur de base de données : " . $e->getMessage();
    header("Location: manage-results.php");
    exit();
}

// Vérifiez si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Assurez-vous d'obtenir des données sécurisées et filtrées
    $id_athlete = filter_input(INPUT_POST, 'id_athlete_hidden', FILTER_VALIDATE_INT);
    $id_epreuve = filter_input(INPUT_POST, 'id_epreuve_hidden', FILTER_VALIDATE_INT);
    $resultat = filter_input(INPUT_POST, 'resultat', FILTER_SANITIZE_SPECIAL_CHARS);

    // Vérifiez si le résultat est vide
    if (empty($resultat)) {
        $_SESSION['error'] = "Le résultat ne peut pas être vide.";
        header("Location: modify-result.php?id_athlete=$id_athlete&id_epreuve=$id_epreuve");
        exit();
    }

    // Vérifiez si l'id de l'athlète est vide
    if (empty($id_athlete)) {
        $_SESSION['error'] = "L'id_athlete ne peut pas être vide.";
        header("Location: modify-result.php?id_athlete=$id_athlete&id_epreuve=$id_epreuve");
        exit();
    }

    // Vérifiez si l'id de l'épreuve est vide
    if (empty($id_epreuve)) {
        $_SESSION['error'] = "L'id_epreuve ne peut pas être vide.";
        header("Location: modify-result.php?id_athlete=$id_athlete&id_epreuve=$id_epreuve");
        exit();
    }

    try {
        $connexion->beginTransaction();
        // Requête pour mettre à jour le résultat
        $query = "UPDATE PARTICIPER SET resultat = :param_resultat WHERE id_epreuve = :param_id_epreuve AND id_athlete = :param_id_athlete";
        $statement = $connexion->prepare($query);
        $statement->bindParam(":param_resultat", $resultat, PDO::PARAM_STR);
        $statement->bindParam(":param_id_epreuve", $id_epreuve, PDO::PARAM_INT);
        $statement->bindParam(":param_id_athlete", $id_athlete, PDO::PARAM_INT);
        $success = $statement->execute();

        // Exécutez la requête
        if ($success) {
            $connexion->commit();
            $_SESSION['success'] = "Le résultat a été modifié avec succès.";
            header("Location: manage-results.php");
            exit();
        } else {
            $connexion->rollBack();
            $_SESSION['error'] = "Erreur lors de la modification du résultat.";
            header("Location: modify-result.php?id_athlete=$id_athlete&id_epreuve=$id_epreuve");
            exit();
        }
    } catch (PDOException $e) {
        if ($connexion->inTransaction()) {
            $connexion->rollBack();
        }
        $_SESSION['error'] = "Erreur de base de données : " . $e->getMessage();
        header("Location: modify-result.php?id_athlete=$id_athlete&id_epreuve=$id_epreuve");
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
    <title>Modifier un Résultat - Jeux Olympiques - Los Angeles 2028</title>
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
        <h1>Modifier un Résultat</h1>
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
        <form action="modify-result.php?id_athlete=<?php echo $id_athlete; ?>&id_epreuve=<?php echo $id_epreuve; ?>"
            method="post" onsubmit="return confirm('Êtes-vous sûr de vouloir modifier ce résultat?')">
            <input type="hidden" name="id_athlete_hidden" value="<?php echo htmlspecialchars($id_athlete, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="id_epreuve_hidden" value="<?php echo htmlspecialchars($id_epreuve, ENT_QUOTES, 'UTF-8'); ?>">
            <label for="id_athlete">Athlète :</label>
            <select name="id_athlete" id="id_athlete" required disabled>
                <?php foreach ($athletes as $athlete): ?>
                    <option value="<?php echo htmlspecialchars($athlete['id_athlete'], ENT_QUOTES, 'UTF-8'); ?>" 
                        <?php echo ($athlete['id_athlete']==$result['id_athlete']) ? 'selected' : '' ; ?>>
                        <?= htmlspecialchars($athlete['nom_athlete'] . ' ' . $athlete['prenom_athlete'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select> <br><br>
            <label for="id_epreuve">Epreuve :</label>
            <select name="id_epreuve" id="id_epreuve" required disabled>
                <?php foreach ($events as $event): ?>
                    <option value="<?php echo htmlspecialchars($event['id_epreuve'], ENT_QUOTES, 'UTF-8'); ?>" 
                        <?php echo ($event['id_epreuve']==$result['id_epreuve']) ? 'selected' : '' ; ?>>
                        <?= htmlspecialchars($event['nom_epreuve'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select> <br><br>
            <label for="resultat">Résultat :</label>
            <input type="text" name="resultat" id="resultat" value="<?php echo htmlspecialchars($result['resultat'], ENT_QUOTES, 'UTF-8'); ?>" required>
            <input type="submit" value="Modifier le Sport">
        </form>
        <p class="paragraph-link">
            <a class="link-home" href="manage-results.php">Retour à la gestion des résultats</a>
        </p>
    </main>
    <footer>
        <figure>
            <img src="../../../img/logo-jo.png" alt="logo Jeux Olympiques - Los Angeles 2028">
        </figure>
    </footer>
</body>

</html>