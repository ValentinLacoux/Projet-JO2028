<?php
session_start();
require_once("../../../database/database.php");

// Vérifiez si l'utilisateur est connecté
if (!isset($_SESSION['login'])) {
  header('Location: ../../../index.php');
  exit();
}

// Vérifiez si l'ID de l'administrateur est fourni dans l'URL
if (!isset($_GET['id_admin'])) {
  $_SESSION['error'] = "ID de l'administrateur manquant.";
  header("Location: manage-users.php");
  exit();
}

$id_admin = filter_input(INPUT_GET, 'id_admin', FILTER_VALIDATE_INT);

// Vérifiez si l'ID de l'administrateur est un entier valide
if (!$id_admin && $id_admin !== 0) {
  $_SESSION['error'] = "ID de l'administrateur invalide.";
  header("Location: manage-users.php");
  exit();
}

// Vider les messages de succès précédents
if (isset($_SESSION['success'])) {
  unset($_SESSION['success']);
}

// Récupérez les informations de l'administrateur pour affichage dans le formulaire
try {
  $queryAdmin = "SELECT id_admin, nom_admin, prenom_admin, login FROM ADMINISTRATEUR WHERE id_admin = :param_id_admin";
  $statementAdmin = $connexion->prepare($queryAdmin);
  $statementAdmin->bindParam(":param_id_admin", $id_admin, PDO::PARAM_INT);
  $statementAdmin->execute();

  if ($statementAdmin->rowCount() > 0) {
    $admin = $statementAdmin->fetch(PDO::FETCH_ASSOC);
  } else {
    $_SESSION['error'] = "Administrateur non trouvé.";
    header("Location: manage-users.php");
    exit();
  }
} catch (PDOException $e) {
  $_SESSION['error'] = "Erreur de base de données : " . $e->getMessage();
  header("Location: manage-users.php");
  exit();
}

// Vérifiez si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Assurez-vous d'obtenir des données sécurisées et filtrées
  $nom_admin = filter_input(INPUT_POST, 'nom_admin', FILTER_SANITIZE_SPECIAL_CHARS);
  $prenom_admin = filter_input(INPUT_POST, 'prenom_admin', FILTER_SANITIZE_SPECIAL_CHARS);
  $login = filter_input(INPUT_POST, 'login', FILTER_SANITIZE_SPECIAL_CHARS);
  $password = $_POST['password'] ?? ''; // Laisser non filtré ici, le hachage s'en chargera

  // Vérifiez si le nom de l'admin est vide
  if (empty($nom_admin)) {
    $_SESSION['error'] = "Le nom de l'admin ne peut pas être vide.";
    header("Location: modify-user.php?id_admin=$id_admin");
    exit();
  }

  // Vérifiez si le prenom de l'admin est vide
  if (empty($prenom_admin)) {
    $_SESSION['error'] = "Le prénom de l'admin ne peut pas être vide.";
    header("Location: modify-user.php?id_admin=$id_admin");
    exit();
  }

  // Vérifiez si le login est vide
  if (empty($login)) {
    $_SESSION['error'] = "Le login ne peut pas être vide.";
    header("Location: modify-user.php?id_admin=$id_admin");
    exit();
  }

  try {
    // Vérifiez si l'admin existe déjà
    $queryCheck = "SELECT id_admin FROM ADMINISTRATEUR WHERE login = :param_login AND id_admin <> :param_id_admin";
    $statementCheck = $connexion->prepare($queryCheck);
    $statementCheck->bindParam(":param_login", $login, PDO::PARAM_STR);
    $statementCheck->bindParam(":param_id_admin", $id_admin, PDO::PARAM_INT);
    $statementCheck->execute();


    if ($statementCheck->rowCount() > 0) {
      $_SESSION['error'] = "L'administrateur existe déjà.";
      header("Location: modify-user.php?id_admin=$id_admin");
      exit();
    }

    $password_to_save = $password;

    if (empty($password_to_save)) {
      // Récupère l'ancien mot de passe haché si le champ est vide
      $queryOldPass = "SELECT password FROM ADMINISTRATEUR WHERE id_admin = :param_id_admin";
      $statementOldPass = $connexion->prepare($queryOldPass);
      $statementOldPass->bindParam(':param_id_admin', $id_admin, PDO::PARAM_INT);
      $statementOldPass->execute();

      $old_pass = $statementOldPass->fetchColumn();

      if ($old_pass === false) {
        throw new PDOException("Impossible de récupérer l'ancien mot de passe.");
      }
      $password_to_save = $old_pass; // Utilise l'ancien hachage

    } else {
      // Hache le nouveau mot de passe s'il est fourni
      $password_to_save = password_hash($password_to_save, PASSWORD_BCRYPT);
    }

    // Requête pour mettre à jour l'administrateur  
    $connexion->beginTransaction();
    $query = "UPDATE ADMINISTRATEUR SET nom_admin = :param_nom_admin , prenom_admin = :param_prenom_admin, login = :param_login, password = :param_password WHERE id_admin = :param_id_admin";
    $statement = $connexion->prepare($query);
    $statement->bindParam(":param_nom_admin", $nom_admin, PDO::PARAM_STR);
    $statement->bindParam(":param_prenom_admin", $prenom_admin, PDO::PARAM_STR);
    $statement->bindParam(":param_login", $login, PDO::PARAM_STR);
    $statement->bindParam(":param_password", $password_to_save, PDO::PARAM_STR);
    $statement->bindParam(":param_id_admin", $id_admin, PDO::PARAM_INT);
    $success = $statement->execute();

    // Exécutez la requête
    if ($success) {
      $connexion->commit();
      $_SESSION['success'] = "L'administrateur a été modifié avec succès.";
      header("Location: manage-users.php");
      exit();
    } else {
      $connexion->rollBack();
      $_SESSION['error'] = "Erreur lors de la modification de l'administrateur.";
      header("Location: modify-user.php?id_admin=$id_admin");
      exit();
    }
  } catch (PDOException $e) {
    if ($connexion->inTransaction()) {
      $connexion->rollBack();
    }
    $_SESSION['error'] = "Erreur de base de données : " . $e->getMessage();
    header("Location: modify-user.php?id_admin=$id_admin");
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
  <title>Modifier un Administrateur - Jeux Olympiques - Los Angeles 2028</title>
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
    <h1>Modifier un Administrateur</h1>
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
    <form action="modify-user.php?id_admin=<?php echo $id_admin; ?>" method="post"
      onsubmit="return confirm('Êtes-vous sûr de vouloir modifier cet administrateur?')">
      <label for="nom_admin">Nom :</label>
      <input type="text" name="nom_admin" id="nom_admin" value="<?php echo htmlspecialchars($admin['nom_admin']); ?>"
        required>
      <label for="prenom_admin">Prénom :</label>
      <input type="text" name="prenom_admin" id="prenom_admin"
        value="<?php echo htmlspecialchars($admin['prenom_admin']); ?>" required>
      <label for="login">Login :</label>
      <input type="text" name="login" id="login" value="<?php echo htmlspecialchars($admin['login']); ?>" required>
      <label for="password">Nouveau mot de passe (laisser vide si inchangé) :</label>
      <input type="password" name="password" id="password" value="">
      <input type="submit" value="Modifier l'Administrateur">
    </form>
    <p class="paragraph-link">
      <a class="link-home" href="manage-users.php">Retour à la gestion des administrateurs</a>
    </p>
  </main>
  <footer>
    <figure>
      <img src="../../../img/logo-jo.png" alt="logo Jeux Olympiques - Los Angeles 2028">
    </figure>
  </footer>
</body>

</html>