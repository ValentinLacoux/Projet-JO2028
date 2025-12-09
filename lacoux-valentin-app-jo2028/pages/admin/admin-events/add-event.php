<?php
session_start();
require_once("../../../database/database.php");

// Vérifiez si l'utilisateur est connecté
if (!isset($_SESSION['login'])) {
  header('Location: ../../../index.php');
  exit();
}

// Générer un token CSRF si ce n'est pas déjà fait
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Génère un token CSRF sécurisé
}

try {
  $querySports = "SELECT id_sport, nom_sport FROM SPORT ORDER BY nom_sport";
  $statementSports = $connexion->prepare($querySports);
  $statementSports->execute();
  $sports = $statementSports->fetchAll(PDO::FETCH_ASSOC);

  $queryPlaces = "SELECT id_lieu, nom_lieu, ville_lieu, adresse_lieu, cp_lieu FROM LIEU ORDER BY nom_lieu";
  $statementPlaces = $connexion->prepare($queryPlaces);
  $statementPlaces->execute();
  $places = $statementPlaces->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $_SESSION['error'] = "Erreur de base de données lors du chargement des listes : " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
  header("Location: manage-events.php");
  exit();
}

// Vérifiez si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Assurez-vous d'obtenir des données sécurisées et filtrées
  $id_sport = filter_input(INPUT_POST, 'id_sport', FILTER_VALIDATE_INT);
  $nom_epreuve = filter_input(INPUT_POST, 'nom_epreuve', FILTER_SANITIZE_SPECIAL_CHARS);
  $date_epreuve = filter_input(INPUT_POST, 'date_epreuve', FILTER_SANITIZE_SPECIAL_CHARS);
  $heure_epreuve = filter_input(INPUT_POST, 'heure_epreuve', FILTER_SANITIZE_SPECIAL_CHARS);
  $id_lieu = filter_input(INPUT_POST, 'id_lieu', FILTER_VALIDATE_INT);

  // Vérification du token CSRF
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Token CSRF invalide.";
    header("Location: add-event.php");
    exit();
  }

  // Vérifiez si le nom du sport est vide
  if (empty($id_sport)) {
    $_SESSION['error'] = "Le sport ne peut pas être vide.";
    header("Location: add-event.php");
    exit();
  }

  // Vérifiez si le nom de l'épreuve est vide
  if (empty($nom_epreuve)) {
    $_SESSION['error'] = "Le nom de l'épreuve ne peut pas être vide.";
    header("Location: add-event.php");
    exit();
  }

  // Vérifiez si la date de l'épreuve est vide
  if (empty($date_epreuve)) {
    $_SESSION['error'] = "La date de l'épreuve ne peut pas être vide.";
    header("Location: add-event.php");
    exit();
  }

  // Vérifiez si l'heure de l'épreuve est vide
  if (empty($heure_epreuve)) {
    $_SESSION['error'] = "L'heure de l'épreuve ne peut pas être vide.";
    header("Location: add-event.php");
    exit();
  }

  // Vérifiez si lieu de l'épreuve est vide
  if (empty($id_lieu)) {
    $_SESSION['error'] = "Le lieu de l'épreuve ne peut pas être vide.";
    header("Location: add-event.php");
    exit();
  }

  try {
    // Vérifiez si l'épreuve existe déjà
    $queryCheck = "SELECT id_epreuve FROM EPREUVE WHERE nom_epreuve = :param_nom_epreuve AND id_sport = :param_id_sport";
    $statementCheck = $connexion->prepare($queryCheck);
    $statementCheck->bindParam(":param_nom_epreuve", $nom_epreuve, PDO::PARAM_STR);
    $statementCheck->bindParam(":param_id_sport", $id_sport, PDO::PARAM_INT);
    $statementCheck->execute();

    if ($statementCheck->rowCount() > 0) {
      $_SESSION['error'] = "L'épreuve existe déjà.";
      header("Location: add-event.php");
      exit();
    } else {
      // Requête pour ajouter une epreuve
      $connexion->beginTransaction();
      $query = "INSERT INTO EPREUVE (id_sport, nom_epreuve, date_epreuve, heure_epreuve, id_lieu) VALUES (:param_id_sport, :param_nom_epreuve, :param_date_epreuve, :param_heure_epreuve, :param_id_lieu)";
      $statement = $connexion->prepare($query);
      $statement->bindParam(":param_id_sport", $id_sport, PDO::PARAM_INT);
      $statement->bindParam(":param_nom_epreuve", $nom_epreuve, PDO::PARAM_STR);
      $statement->bindParam(":param_date_epreuve", $date_epreuve, PDO::PARAM_STR);
      $statement->bindParam(":param_heure_epreuve", $heure_epreuve, PDO::PARAM_STR);
      $statement->bindParam(":param_id_lieu", $id_lieu, PDO::PARAM_INT);
      $success = $statement->execute();

      // Exécutez la requête
      if ($success) {
        $connexion->commit();
        $_SESSION['success'] = "L'épreuve a été ajoutée avec succès.";
        header("Location: manage-events.php");
        exit();
      } else {
        $connexion->rollBack();
        $_SESSION['error'] = "Erreur lors de l'ajout de l'épreuve.";
        header("Location: add-event.php");
        exit();
      }
    }
  } catch (PDOException $e) {
    if ($connexion->inTransaction()) {
      $connexion->rollBack();
    }
    $_SESSION['error'] = "Erreur de base de données : " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    header("Location: add-event.php");
    exit();
  }
}

// Afficher les erreurs en PHP (fonctionne à condition d’avoir activé l’option en local)
error_reporting(E_ALL);
ini_set("display_errors", 1);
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
  <title>Ajouter une Epreuve - Jeux Olympiques - Los Angeles 2028</title>
  <style>
    /* Ajoutez votre style CSS ici */
  </style>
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
    <h1>Ajouter une Epreuve</h1>
    <?php
    if (isset($_SESSION['error'])) {
      echo '<p style="color: red;">' . htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8') . '</p>';
      unset($_SESSION['error']);
    }
    if (isset($_SESSION['success'])) {
      echo '<p style="color: green;">' . htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8') . '</p>';
      unset($_SESSION['success']);
    }
    ?>
    <form action="add-event.php" method="post"
      onsubmit="return confirm('Êtes-vous sûr de vouloir ajouter cette épreuve ?')">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
      <label for="nom_sport">Nom du Sport :</label>
      <select name="id_sport" id="nom_sport" required>
        <?php foreach ($sports as $sport): ?>
          <option value="<?php echo htmlspecialchars($sport['id_sport'], ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars($sport['nom_sport'], ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select> <br><br>
      <label for="nom_epreuve">Nom de l'Epreuve :</label>
      <input type="text" name="nom_epreuve" id="nom_epreuve" required>
      <label for="date_epreuve">Date de l'Epreuve</label>
      <input type="date" name="date_epreuve" id="date_epreuve">
      <label for="heure_epreuve">Heure de l'Epreuve</label>
      <input type="time" name="heure_epreuve" id="heure_epreuve">
      <label for="nom_lieu">Nom du Lieu :</label>
      <select name="id_lieu" id="nom_lieu">
        <?php foreach ($places as $place): ?>
          <option value="<?php echo htmlspecialchars($place['id_lieu'], ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars($place['nom_lieu'], ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select> <br><br>
      <input type="submit" value="Ajouter l'épreuve">
    </form>
    <p class="paragraph-link">
      <a class="link-home" href="manage-events.php">Retour à la gestion des épreuves</a>
    </p>
  </main>
  <footer>
    <figure>
      <img src="../../../img/logo-jo.png" alt="logo Jeux Olympiques - Los Angeles 2028">
    </figure>
  </footer>
</body>

</html>