<?php
session_start();
require_once("../../../database/database.php");

// Protection CSRF
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = "Token CSRF invalide.";
        header('Location: ../../../index.php');
        exit();
    }
}

// Vérifiez si l'utilisateur est connecté
if (!isset($_SESSION['login'])) {
    header('Location: ../../../index.php');
    exit();
}

// Génération du token CSRF si ce n'est pas déjà fait
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Génère un token CSRF sécurisé
}

// Vérifiez si l'ID de l'athlète et de l'épreuve sont fournis dans l'URL
if (!isset($_GET['id_epreuve']) || !isset($_GET['id_athlete'])) {
    $_SESSION['error'] = "ID de l'athlète ou de l'épreuves manquants.";
    header("Location: manage-results.php");
    exit();
} else {
    $id_athlete = filter_input(INPUT_GET, 'id_athlete', FILTER_VALIDATE_INT);
    $id_epreuve = filter_input(INPUT_GET, 'id_epreuve', FILTER_VALIDATE_INT);

    // Vérification que les IDs sont des entiers valides
    if ($id_epreuve === false || $id_athlete === false) {
        $_SESSION['error'] = "ID de l'athlète ou de l'épreuve invalide.";
        header("Location: manage-results.php");
        exit();
    } else {
        try {
            // Début de transaction
            $connexion->beginTransaction();
            // Préparez la requête SQL pour supprimer le résultat
            $query = "DELETE FROM PARTICIPER WHERE id_athlete = :param_id_athlete AND id_epreuve = :param_id_epreuve";

            // Exécutez la requête SQL avec le paramètre
            $statement = $connexion->prepare($query);
            $statement->bindParam(':param_id_athlete', $id_athlete, PDO::PARAM_INT);
            $statement->bindParam(':param_id_epreuve', $id_epreuve, PDO::PARAM_INT);
            $success = $statement->execute();

            if ($success) {
                $connexion->commit(); // On valide définitivement en cas de réussite de la suppression
                $_SESSION['success'] = "Le résultat a été supprimé avec succès.";  // Message de succès
            } else {
                $connexion->rollBack(); // Annulation si problème lors de la suppression
                $_SESSION['error'] = "Erreur lors de la suppression du résultat.";
            }

            // Redirigez vers la page précédente après la suppression
            header('Location: manage-results.php');
            exit();
        } catch (PDOException $e) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            $_SESSION['error'] = "Erreur lors de la suppression du sport : " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            header('Location: manage-results.php');
            exit();
        }
    }
}

// Afficher les erreurs en PHP (fonctionne à condition d’avoir activé l’option en local)
error_reporting(E_ALL);
ini_set("display_errors", 1);
?>