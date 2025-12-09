<?php
session_start();

// Vérifiez si l'utilisateur est connecté
if (!isset($_SESSION['login'])) {
  header('Location: ../../../index.php');
  exit();
}

$login = $_SESSION['login'];
$nom_utilisateur = $_SESSION['nom_admin'];
$prenom_utilisateur = $_SESSION['prenom_admin'];

// Fonction pour vérifier le token CSRF
function checkCSRFToken()
{
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
      die('Token CSRF invalide.');
    }
  }
}

// Générer un token CSRF si ce n'est pas déjà fait
if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Génère un token CSRF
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
  <title>Liste des Epreuves - Jeux Olympiques - Los Angeles 2028</title>
</head>

<body>
  <header>
    <nav>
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
    <h1>Liste des Epreuves</h1>
    <div class="action-buttons">
      <button onclick="openAddEventForm()">Ajouter une Epreuve</button>
    </div>
    <!-- Tableau des Evènements -->
    <?php
    require_once("../../../database/database.php");

    try {
      // Requête pour récupérer la liste des évènements depuis la base de données
      $query = "SELECT *, DATE_FORMAT(e.date_epreuve,'%d/%m/%Y') AS date_epreuve_formatee FROM EPREUVE AS e
                INNER JOIN SPORT AS s ON e.id_sport = s.id_sport
                INNER JOIN LIEU AS l ON e.id_lieu = l.id_lieu
                ORDER BY id_epreuve ASC";
      $statement = $connexion->prepare($query);
      $statement->execute();

      // Vérifier s'il y a des résultats
      if ($statement->rowCount() > 0) {
        echo "<table><tr><th>Sport</th><th>Epreuve</th><th>Date</th><th>Heure</th><th>Lieu</th><th>Adresse</th><th>Code Postal</th><th>Ville</th><th>Modifier</th><th>Supprimer</th></tr>";

        // Afficher les données dans un tableau
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
          echo "<tr>";
          echo "<td>" . htmlspecialchars($row['nom_sport'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td>" . htmlspecialchars($row['nom_epreuve'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td>" . htmlspecialchars($row['date_epreuve_formatee'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td>" . htmlspecialchars($row['heure_epreuve'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td>" . htmlspecialchars($row['nom_lieu'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td>" . htmlspecialchars($row['adresse_lieu'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td>" . htmlspecialchars($row['cp_lieu'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td>" . htmlspecialchars($row['ville_lieu'], ENT_QUOTES, 'UTF-8') . "</td>";
          echo "<td><button onclick='openModifyEventForm({$row['id_epreuve']})'>Modifier</button></td>";
          echo "<td><button onclick='deleteEventConfirmation({$row['id_epreuve']})'>Supprimer</button></td>";
          echo "</tr>";
        }

        echo "</table>";
      } else {
        echo "<p>Aucun évènement trouvé.</p>";
      }
    } catch (PDOException $e) {
      echo "Erreur : " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
    ?>
    <p class="paragraph-link">
      <a class="link-home" href="../admin.php">Accueil administration</a>
    </p>
  </main>
  <footer>
    <figure>
      <img src="../../../img/logo-jo.png" alt="logo Jeux Olympiques - Los Angeles 2028">
    </figure>
  </footer>
  <script>
    function openAddEventForm() {
      window.location.href = 'add-event.php';
    }

    function openModifyEventForm(id_epreuve) {
      window.location.href = 'modify-event.php?id_epreuve=' + id_epreuve;
    }

    function deleteEventConfirmation(id_epreuve) {
      if (confirm("Êtes-vous sûr de vouloir supprimer cet évènement?")) {
        window.location.href = 'delete-event.php?id_epreuve=' + id_epreuve;
      }
    }
  </script>
</body>

</html>