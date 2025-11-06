<?php
// ya.php
// Place ce fichier à la racine du projet (même dossier que ya.html et ya2.html)
// CONFIG — modifie ces valeurs pour ta configuration MySQL
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';        // <-- ton mot de passe MySQL
$DB_NAME = 'hollow_threads';
$USE_COOKIES_REMEMBER = true; // si tu veux sauvegarder 'remember me' (cookie)

// --- Connexion MySQL (mysqli) ---
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    die("Erreur de connexion à la base de données: " . $conn->connect_error);
}

// Helper simple pour nettoyer l'affichage
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'register') {
    // Récupère et nettoie
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname'] ?? '');
    $age       = intval($_POST['age'] ?? 0);
    $sex       = $_POST['sex'] ?? '';
    $country   = trim($_POST['country'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $remember  = isset($_POST['remember']) ? true : false;

    // Validation serveur
    $errors = [];
    if ($firstname === '' || $lastname === '') $errors[] = "Prénom et nom obligatoires.";
    if ($age < 18 || $age > 25) $errors[] = "L'âge doit être entre 18 et 25.";
    if (!in_array($sex, ['male','female'])) $errors[] = "Sexe invalide.";
    if ($country === '') $errors[] = "Pays requis.";
    if (strlen($email) < 3) $errors[] = "Email/username trop court.";
    if (!preg_match('/.+@.+\..+/', $email) && !preg_match('/^[A-Za-z0-9._-]{3,}$/', $email)) {
        $errors[] = "Email ou username invalide.";
    }
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#\$%\^&\*]).{8,}$/', $password)) {
        $errors[] = "Mot de passe non conforme (8+ chars, 1 maj, 1 min, 1 chiffre, 1 spécial).";
    }

    if (!empty($errors)) {
        // Affiche erreurs et stop
        echo "<h3>Erreur d'inscription:</h3><ul>";
        foreach ($errors as $err) echo "<li>" . e($err) . "</li>";
        echo "</ul><p><a href='ya.html'>Retour</a></p>";
        exit;
    }

    // Vérifie unique email
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->fetch_assoc()) {
        echo "<p>❌ Cet email / username est déjà utilisé. <a href='ya.html'>Retour</a></p>";
        exit;
    }
    $stmt->close();

    // Hache le mot de passe
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (firstname, lastname, age, sex, country, email, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssissss", $firstname, $lastname, $age, $sex, $country, $email, $hash);

    if ($stmt->execute()) {
        // Optionnel : remember (cookie)
        if ($remember && $USE_COOKIES_REMEMBER) {
            setcookie('hollow_user', $email, time() + (30*24*3600), "/");
        } else {
            // laisser inchangé
        }
        echo "<p>✅ Inscription réussie ! Bienvenue, " . e($firstname) . ".</p>";
        echo "<p><a href='ya2.html'>Se connecter</a></p>";
    } else {
        echo "<p>❌ Erreur lors de l'insertion : " . e($stmt->error) . "</p>";
    }

    $stmt->close();
    $conn->close();
    exit;
}

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;

    if ($email === '' || $password === '') {
        echo "<p>Remplis tous les champs. <a href='ya2.html'>Retour</a></p>";
        exit;
    }

    $stmt = $conn->prepare("SELECT id, firstname, password_hash FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        if (password_verify($password, $row['password_hash'])) {
            // Login OK
            // Démarre session simple
            session_start();
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_firstname'] = $row['firstname'];

            if ($remember && $USE_COOKIES_REMEMBER) {
                setcookie('hollow_user', $email, time() + (30*24*3600), "/");
            }

            echo "<p>✅ Connexion réussie — Bienvenue, " . e($row['firstname']) . ".</p>";
            echo "<p><a href='dashboard.php'>Aller au Dashboard (exemple)</a></p>";
        } else {
            echo "<p>❌ Mot de passe incorrect. <a href='ya2.html'>Retour</a></p>";
        }
    } else {
        echo "<p>❌ Aucun utilisateur trouvé. <a href='ya.html'>S'inscrire</a></p>";
    }

    $stmt->close();
    $conn->close();
    exit;
}

// Si on arrive ici sans action, redirige vers la page d'accueil (inscription)
header('Location: ya.html');
exit;

// Connexion à la base de données
$conn = new mysqli('localhost', 'root', '', 'ya');

if ($conn->connect_error) {
  die("Erreur de connexion : " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = $_POST['username'];
  $email = $_POST['email'];
  $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

  $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('sss', $username, $email, $password);

  if ($stmt->execute()) {
    echo "success";
  } else {
    echo "Erreur : " . $stmt->error;
  }

  $stmt->close();
}
$conn->close();


?>
