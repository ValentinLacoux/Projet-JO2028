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

// Vérifiez si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Assurez-vous d'obtenir des données sécurisées et filtrées
  $nom_admin = filter_input(INPUT_POST, 'nom_admin', FILTER_SANITIZE_SPECIAL_CHARS);
  $prenom_admin = filter_input(INPUT_POST, 'prenom_admin', FILTER_SANITIZE_SPECIAL_CHARS);
  $login = filter_input(INPUT_POST, 'login', FILTER_SANITIZE_SPECIAL_CHARS);
  $password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_SPECIAL_CHARS);


  // Vérification du token CSRF
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Token CSRF invalide.";
    header("Location: add-user.php");
    exit();
  }

  // Vérifiez si le nom de l'admin est vide
  if (empty($nom_admin)) {
    $_SESSION['error'] = "Le nom de l'admin ne peut pas être vide.";
    header("Location: add-user.php");
    exit();
  }

  // Vérifiez si le prenom de l'admin est vide
  if (empty($prenom_admin)) {
    $_SESSION['error'] = "Le prénom de l'admin ne peut pas être vide.";
    header("Location: add-user.php");
    exit();
  }

  // Vérifiez si le login est vide
  if (empty($login)) {
    $_SESSION['error'] = "Le login ne peut pas être vide.";
    header("Location: add-user.php");
    exit();
  }

  // Vérifiez si le mot de passe est vide
  if (empty($password)) {
    $_SESSION['error'] = "Le mot de passe ne peut pas être vide.";
    header("Location: add-user.php");
    exit();
  }

  try {
    // Vérifiez si l'admin existe déjà
    $queryCheck = "SELECT id_admin FROM ADMINISTRATEUR WHERE nom_admin = :param_nom_admin AND prenom_admin = :param_prenom_admin";
    $statementCheck = $connexion->prepare($queryCheck);
    $statementCheck->bindParam(":param_nom_admin", $nom_admin, PDO::PARAM_STR);
    $statementCheck->bindParam(":param_prenom_admin", $prenom_admin, PDO::PARAM_STR);
    $statementCheck->execute();

    if ($statementCheck->rowCount() > 0) {
      $_SESSION['error'] = "L'admin existe déjà.";
      header("Location: add-user.php");
      exit();
    } else {
      // Requête pour ajouter un sport
      $connexion->beginTransaction();
      $query = "INSERT INTO ADMINISTRATEUR (nom_admin, prenom_admin, login, password) VALUES (:param_nom_admin, :param_prenom_admin, :param_login, :param_password)";
      $statement = $connexion->prepare($query);
      $statement->bindParam(":param_nom_admin", $nom_admin, PDO::PARAM_STR);
      $statement->bindParam(":param_prenom_admin", $prenom_admin, PDO::PARAM_STR);
      $statement->bindParam(":param_login", $login, PDO::PARAM_STR);
      $password_hash = password_hash($password, PASSWORD_BCRYPT);
      $statement->bindParam(":param_password", $password_hash, PDO::PARAM_STR);
      $success = $statement->execute();

      // Exécutez la requête
      if ($success) {
        $connexion->commit();
        $_SESSION['success'] = "L'admin a été ajouté avec succès.";
        header("Location: manage-users.php");
        exit();
      } else {
        $connexion->rollBack();
        $_SESSION['error'] = "Erreur lors de l'ajout de l'admin.";
        header("Location: add-user.php");
        exit();
      }
    }
  } catch (PDOException $e) {
    if ($connexion->inTransaction()) {
      $connexion->rollBack();
    }
    $_SESSION['error'] = "Erreur de base de données : " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    header("Location: add-user.php");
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
  <title>Ajouter un Utilisateur - Jeux Olympiques - Los Angeles 2028</title>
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
    <h1>Ajouter un Utilisateur</h1>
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
    <form action="add-user.php" method="post"
      onsubmit="return confirm('Êtes-vous sûr de vouloir ajouter cet utilisateur ?')">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
      <label for="nom_admin">Nom de l'utilisateur :</label>
      <input type="text" name="nom_admin" id="nom_admin" required>
      <label for="prenom_admin">Prénom de l'utilisateur :</label>
      <input type="text" name="prenom_admin" id="prenom_admin" required>
      <label for="login">Login :</label>
      <input type="text" name="login" id="login" required>
      <label for="password">Password :</label>
      <input type="password" name="password" id="password" required>
      <input type="submit" value="Ajouter l'Utilisateur">
    </form>
    <p class="paragraph-link">
      <a class="link-home" href="manage-users.php">Retour à la gestion des utilisateurs</a>
    </p>
  </main>
  <footer>
    <figure>
      <img src="../../../img/logo-jo.png" alt="logo Jeux Olympiques - Los Angeles 2028">
    </figure>
  </footer>
</body>

</html>