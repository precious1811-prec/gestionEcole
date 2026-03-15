<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin.php');
    exit;
}

require_once 'db.php';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    if ($_GET['ajax'] === 'get_salary_history' && isset($_GET['teacher_id'])) {
        $teacher_id = $_GET['teacher_id'];

        $stmt = $pdo->prepare("
            SELECT month, year, amount, status, payment_date
            FROM teacher_salaries
            WHERE teacher_id = ?
            ORDER BY year DESC, month DESC
        ");
        $stmt->execute([$teacher_id]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'history' => $history]);
        exit;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_student'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $birth_date = $_POST['birth_date'];
        $class_id = $_POST['class_id'];

        $stmt = $pdo->prepare("INSERT INTO students (first_name, last_name, birth_date, class_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$first_name, $last_name, $birth_date, $class_id]);
        $success = "Élève ajouté!";
    } elseif (isset($_POST['add_payment'])) {
        $student_id = $_POST['student_id'];
        $amount = $_POST['amount'];
        $description = $_POST['description'];

        $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, description) VALUES (?, ?, ?)");
        $stmt->execute([$student_id, $amount, $description]);

        // Update payment status
        $pdo->prepare("UPDATE students SET payment_status = 'paid' WHERE id = ?")->execute([$student_id]);
        $success = "Paiement enregistré!";
    } elseif (isset($_POST['add_teacher'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $salary = $_POST['salary'];

        $stmt = $pdo->prepare("INSERT INTO teachers (first_name, last_name, salary) VALUES (?, ?, ?)");
        $stmt->execute([$first_name, $last_name, $salary]);
        $success = "Enseignant ajouté!";
    } elseif (isset($_POST['assign_teacher'])) {
        $teacher_id = $_POST['teacher_id'];
        $class_id = $_POST['class_id'];

        $stmt = $pdo->prepare("INSERT INTO teacher_assignments (teacher_id, class_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE assignment_date = CURRENT_DATE");
        $stmt->execute([$teacher_id, $class_id]);
        $success = "Enseignant affecté avec succès!";
    } elseif (isset($_POST['update_salary'])) {
        $teacher_id = $_POST['teacher_id'];
        $salary = $_POST['salary'];

        $pdo->prepare("UPDATE teachers SET salary = ? WHERE id = ?")->execute([$salary, $teacher_id]);
        $success = "Salaire mis à jour!";
    } elseif (isset($_POST['add_blame'])) {
        $teacher_id = $_POST['teacher_id'];
        $description = $_POST['description'];
        $severity = $_POST['severity'];

        $pdo->prepare("INSERT INTO blames (teacher_id, description, severity) VALUES (?, ?, ?)")->execute([$teacher_id, $description, $severity]);
        $success = "Blâme enregistré!";
    } elseif (isset($_POST['update_teacher_assignment'])) {
        $teacher_id = $_POST['teacher_id'];
        $class_id = $_POST['class_id'];

        // Vérifier si l'enseignant est déjà affecté à une autre classe
        $stmt = $pdo->prepare("SELECT class_id FROM teacher_assignments WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        $current_assignment = $stmt->fetch();

        // Vérifier si la classe cible est déjà occupée par un autre enseignant
        $class_occupied = false;
        if ($class_id) {
            $stmt = $pdo->prepare("SELECT teacher_id FROM teacher_assignments WHERE class_id = ? AND teacher_id != ?");
            $stmt->execute([$class_id, $teacher_id]);
            $occupying_teacher = $stmt->fetch();
            $class_occupied = $occupying_teacher !== false;
        }

        if ($class_occupied) {
            $error = "Cette classe est déjà occupée par un autre enseignant. Veuillez choisir une autre classe.";
        } else {
            // Supprimer l'ancienne affectation
            $pdo->prepare("DELETE FROM teacher_assignments WHERE teacher_id = ?")->execute([$teacher_id]);

            // Ajouter la nouvelle affectation si une classe est sélectionnée
            if ($class_id) {
                $pdo->prepare("INSERT INTO teacher_assignments (teacher_id, class_id) VALUES (?, ?)")->execute([$teacher_id, $class_id]);
            }

            $success = "Affectation mise à jour avec succès!";
        }
    } elseif (isset($_POST['delete_student'])) {
        $student_id = $_POST['student_id'];
        $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$student_id]);
        
        $success = "Élève supprimé!";
    } elseif (isset($_POST['delete_teacher'])) {
        $teacher_id = $_POST['teacher_id'];
        $pdo->prepare("DELETE FROM teachers WHERE id = ?")->execute([$teacher_id]);
        $success = "Enseignant supprimé!";
    } elseif (isset($_POST['mark_salary_paid'])) {
        $teacher_id = $_POST['teacher_id'];
        $month = $_POST['month'];
        $year = $_POST['year'];

        // Get teacher salary
        $stmt = $pdo->prepare("SELECT salary FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        $teacher = $stmt->fetch();

        if ($teacher) {
            // Insert or update salary payment
            $pdo->prepare("INSERT INTO teacher_salaries (teacher_id, month, year, amount, status) VALUES (?, ?, ?, ?, 'paid')
                           ON DUPLICATE KEY UPDATE status = 'paid', payment_date = CURRENT_DATE")
                 ->execute([$teacher_id, $month, $year, $teacher['salary']]);
            $success = "Paiement de salaire enregistré pour " . date('F Y', mktime(0, 0, 0, $month, 1, $year)) . "!";
        }
    }
}

// Get data for display
$classes = $pdo->query("SELECT * FROM classes ORDER BY name")->fetchAll();
$students = $pdo->query("SELECT s.*, c.name as class_name FROM students s JOIN classes c ON s.class_id = c.id ORDER BY s.last_name")->fetchAll();
$teachers = $pdo->query("SELECT t.*, c.name as assigned_class FROM teachers t LEFT JOIN teacher_assignments ta ON t.id = ta.teacher_id LEFT JOIN classes c ON ta.class_id = c.id ORDER BY t.last_name")->fetchAll();

// Get students by class
$students_by_class = [];
foreach ($classes as $class) {
    $stmt = $pdo->prepare("SELECT s.*, COUNT(p.id) as payments_count, COALESCE(SUM(p.amount), 0) as total_payments FROM students s LEFT JOIN payments p ON s.id = p.student_id WHERE s.class_id = ? GROUP BY s.id ORDER BY s.last_name");
    $stmt->execute([$class['id']]);
    $students_by_class[$class['id']] = $stmt->fetchAll();
}

// Get teachers with assignments and blames
$teachers_full = $pdo->query("
    SELECT t.*, 
           GROUP_CONCAT(c.name SEPARATOR ', ') as assigned_classes,
           COUNT(b.id) as blames_count
    FROM teachers t 
    LEFT JOIN teacher_assignments ta ON t.id = ta.teacher_id 
    LEFT JOIN classes c ON ta.class_id = c.id
    LEFT JOIN blames b ON t.id = b.teacher_id
    GROUP BY t.id
    ORDER BY t.last_name
")->fetchAll();

// Get blames
$blames = $pdo->query("
    SELECT b.*, t.first_name, t.last_name, c.name as class_name
    FROM blames b 
    JOIN teachers t ON b.teacher_id = t.id 
    LEFT JOIN teacher_assignments ta ON t.id = ta.teacher_id
    LEFT JOIN classes c ON ta.class_id = c.id
    ORDER BY b.blame_date DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panneau d'Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-bg: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
            --secondary-bg: linear-gradient(135deg, #ffffff 0%, #e8f4fd 100%);
            --card-bg: rgba(255, 255, 255, 0.95);
            --text-color: #2c3e50;
            --border-color: rgba(0, 123, 255, 0.1);
            --btn-primary: linear-gradient(45deg, #007bff, #0056b3);
            --btn-success: linear-gradient(45deg, #28a745, #1e7e34);
            --btn-info: linear-gradient(45deg, #17a2b8, #117a8b);
            --btn-warning: linear-gradient(45deg, #ffc107, #e0a800);
            --btn-danger: linear-gradient(45deg, #dc3545, #bd2130);
            --btn-secondary: linear-gradient(45deg, #6c757d, #545b62);
            --btn-dark: linear-gradient(45deg, #343a40, #23272b);
            --btn-light: linear-gradient(45deg, #f8f9fa, #e9ecef);
            --accent-red: #ff6b6b;
        }

        [data-theme="dark"] {
            --primary-bg: linear-gradient(135deg, #1a1a1a 0%, #2d3748 100%);
            --secondary-bg: linear-gradient(135deg, #2d3748 0%, #1a1a1a 100%);
            --card-bg: rgba(45, 55, 72, 0.95);
            --text-color: #ffffff;
            --border-color: rgba(255, 255, 255, 0.1);
            --btn-primary: linear-gradient(45deg, #4dabf7, #339af0);
            --btn-success: linear-gradient(45deg, #51cf66, #40c057);
            --btn-info: linear-gradient(45deg, #74c0fc, #339af0);
            --btn-warning: linear-gradient(45deg, #ffd43b, #fab005);
            --btn-danger: linear-gradient(45deg, #ff8787, #ff6b6b);
            --btn-secondary: linear-gradient(45deg, #868e96, #6c757d);
            --btn-dark: linear-gradient(45deg, #495057, #343a40);
            --btn-light: linear-gradient(45deg, #495057, #343a40);
            --accent-red: #ff8787;
        }

        body {
            background: var(--primary-bg);
            min-height: 100vh;
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .card {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .btn-custom {
            background: var(--btn-primary);
            border: none;
            border-radius: 25px;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
        }

        .btn-danger-custom {
            background: var(--btn-danger);
            border: none;
            border-radius: 25px;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-danger-custom:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.3);
        }

        .action-btn {
            transition: all 0.3s ease;
            min-height: 120px;
            border: none;
            color: white;
            margin-bottom: 10px;
        }

        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .action-btn[data-action="addStudent"] { background: var(--btn-primary); }
        .action-btn[data-action="addPayment"] { background: var(--btn-success); }
        .action-btn[data-action="viewStudents"] { background: var(--btn-info); }
        .action-btn[data-action="addTeacher"] { background: var(--btn-warning); }
        .action-btn[data-action="assignTeacher"] { background: var(--btn-secondary); }
        .action-btn[data-action="updateSalary"] { background: var(--btn-danger); }
        .action-btn[data-action="addBlame"] { background: linear-gradient(45deg, var(--accent-red), #ff5252); color: white; }
        .action-btn[data-action="viewTeachers"] { background: var(--btn-light); color: var(--text-color); }
        .action-btn[data-action="manageSalaries"] { background: linear-gradient(45deg, #00d4aa, #00b894); color: white; }

        .modal-content {
            border-radius: 15px;
            background: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
        }

        .modal-header {
            border-radius: 15px 15px 0 0;
            border-bottom: 1px solid var(--border-color);
        }

        .form-control, .form-select {
            background: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            background: var(--card-bg);
            color: var(--text-color);
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .table {
            color: var(--text-color);
        }

        .table-striped > tbody > tr:nth-of-type(odd) {
            background: rgba(0, 123, 255, 0.05);
        }

        [data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) {
            background: rgba(255, 255, 255, 0.05);
        }

        .alert {
            border-radius: 10px;
        }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 50px;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .theme-toggle:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }

        .theme-toggle i {
            font-size: 24px;
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        [data-theme="dark"] .theme-toggle i.fa-sun {
            display: none;
        }

        [data-theme="dark"] .theme-toggle i.fa-moon {
            display: inline;
        }

        .theme-toggle i.fa-sun {
            display: inline;
        }

        [data-theme="dark"] .theme-toggle i.fa-sun {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h1 class="display-4 text-white"><i class="fas fa-cog"></i> Panneau d'Administration</h1>
            <div class="d-flex align-items-center">
                <a href="index.php" class="btn btn-light me-2"><i class="fas fa-home"></i> Accueil</a>
                <a href="logout.php" class="btn btn-outline-light me-3"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                <div class="theme-toggle" id="themeToggle" title="Basculer le mode sombre/clair">
                    <i class="fas fa-sun"></i>
                    <i class="fas fa-moon"></i>
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Grille des boutons principaux -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <button class="btn btn-primary btn-lg w-100 action-btn" data-action="addStudent">
                    <i class="fas fa-user-plus fa-2x mb-2"></i><br>
                    Ajouter Élève
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-success btn-lg w-100 action-btn" data-action="addPayment">
                    <i class="fas fa-money-bill fa-2x mb-2"></i><br>
                    Enregistrer Paiement
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-info btn-lg w-100 action-btn" data-action="viewStudents">
                    <i class="fas fa-users fa-2x mb-2"></i><br>
                    Voir Élèves
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-warning btn-lg w-100 action-btn" data-action="addTeacher">
                    <i class="fas fa-chalkboard-teacher fa-2x mb-2"></i><br>
                    Ajouter Enseignant
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-secondary btn-lg w-100 action-btn" data-action="assignTeacher">
                    <i class="fas fa-user-check fa-2x mb-2"></i><br>
                    Affecter Enseignant
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-danger btn-lg w-100 action-btn" data-action="updateSalary">
                    <i class="fas fa-dollar-sign fa-2x mb-2"></i><br>
                    Modifier Salaire
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-dark btn-lg w-100 action-btn" data-action="addBlame">
                    <i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>
                    Ajouter Blâme
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-light btn-lg w-100 action-btn" data-action="viewTeachers">
                    <i class="fas fa-list fa-2x mb-2"></i><br>
                    Voir Enseignants
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-success btn-lg w-100 action-btn" data-action="manageSalaries">
                    <i class="fas fa-calendar-alt fa-2x mb-2"></i><br>
                    Rémunérations Mensuelles
                </button>
            </div>
        </div>

        <!-- Section dynamique pour afficher les formulaires/actions -->
        <div id="actionContent" class="d-none">
            <!-- Le contenu sera chargé ici dynamiquement -->
        </div>

        <!-- Modales pour chaque action -->

        <!-- Modal Ajouter Élève -->
        <div class="modal fade" id="addStudentModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-plus"></i> Ajouter un Élève</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date de Naissance</label>
                                <input type="date" name="birth_date" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Classe</label>
                                <select name="class_id" class="form-select" required>
                                    <option value="">Sélectionner une classe</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?php echo $class['id']; ?>"><?php echo $class['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="add_student" class="btn btn-primary">Ajouter</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Enregistrer Paiement -->
        <div class="modal fade" id="addPaymentModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-money-bill"></i> Enregistrer un Paiement</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Élève</label>
                                <select name="student_id" class="form-select" required>
                                    <option value="">Sélectionner un élève</option>
                                    <?php
                                    $all_students = $pdo->query("SELECT s.id, s.first_name, s.last_name, c.name as class_name FROM students s JOIN classes c ON s.class_id = c.id ORDER BY s.last_name")->fetchAll();
                                    foreach ($all_students as $student):
                                    ?>
                                        <option value="<?php echo $student['id']; ?>"><?php echo $student['last_name'] . ' ' . $student['first_name'] . ' (' . $student['class_name'] . ')'; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Montant</label>
                                <input type="number" step="0.01" name="amount" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <input type="text" name="description" class="form-control">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="add_payment" class="btn btn-success">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Voir Élèves -->
        <div class="modal fade" id="viewStudentsModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-users"></i> Liste des Élèves par Classe</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <?php foreach ($classes as $class): ?>
                            <h6 class="mt-4 text-primary"><?php echo $class['name']; ?> (<?php echo $class['level']; ?>)</h6>
                            <?php if (empty($students_by_class[$class['id']])): ?>
                                <p class="text-muted">Aucun élève dans cette classe.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-sm">
                                        <thead>
                                            <tr>
                                                <th>Nom</th>
                                                <th>Prénom</th>
                                                <th>Date de Naissance</th>
                                                <th>Statut Paiement</th>
                                                <th>Total Payé</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($students_by_class[$class['id']] as $student): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($student['last_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['first_name']); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($student['birth_date'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $student['payment_status'] == 'paid' ? 'success' : ($student['payment_status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                                            <?php echo ucfirst($student['payment_status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo number_format($student['total_payments'], 2); ?> CDF</td>
                                                    <td>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                                            <button type="submit" name="delete_student" class="btn btn-danger-custom btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet élève ?')">Supprimer</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Ajouter Enseignant -->
        <div class="modal fade" id="addTeacherModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-chalkboard-teacher"></i> Ajouter un Enseignant</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Salaire (CDF)</label>
                                <input type="number" step="0.01" name="salary" class="form-control" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="add_teacher" class="btn btn-warning">Ajouter</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Affecter Enseignant -->
        <div class="modal fade" id="assignTeacherModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-check"></i> Affecter un Enseignant</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Contraintes d'affectation :</strong><br>
                            • Un enseignant ne peut être affecté qu'à une seule classe<br>
                            • Une classe ne peut avoir qu'un seul enseignant
                        </div>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Enseignant</label>
                                <select name="teacher_id" class="form-select" required>
                                    <option value="">Sélectionner un enseignant</option>
                                    <?php
                                    // Récupérer les enseignants non affectés ou leur affectation actuelle
                                    $assigned_teachers = $pdo->query("SELECT teacher_id, class_id FROM teacher_assignments")->fetchAll(PDO::FETCH_KEY_PAIR);
                                    foreach ($teachers_full as $teacher):
                                        $is_assigned = isset($assigned_teachers[$teacher['id']]);
                                        $assignment_text = $is_assigned ? ' (actuellement affecté)' : ' (disponible)';
                                    ?>
                                        <option value="<?php echo $teacher['id']; ?>">
                                            <?php echo $teacher['last_name'] . ' ' . $teacher['first_name'] . $assignment_text; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Classe</label>
                                <select name="class_id" class="form-select" required>
                                    <option value="">Sélectionner une classe</option>
                                    <?php
                                    // Récupérer les classes occupées
                                    $occupied_classes = $pdo->query("SELECT class_id, teacher_id FROM teacher_assignments")->fetchAll(PDO::FETCH_KEY_PAIR);
                                    foreach ($classes as $class):
                                        $is_occupied = isset($occupied_classes[$class['id']]);
                                        $occupation_text = $is_occupied ? ' (occupée)' : ' (libre)';
                                    ?>
                                        <option value="<?php echo $class['id']; ?>">
                                            <?php echo $class['name'] . $occupation_text; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                <button type="submit" name="update_teacher_assignment" class="btn btn-secondary">Affecter</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Modifier Salaire -->
        <div class="modal fade" id="updateSalaryModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-dollar-sign"></i> Modifier Salaire</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Enseignant</label>
                                <select name="teacher_id" class="form-select" required>
                                    <option value="">Sélectionner un enseignant</option>
                                    <?php foreach ($teachers_full as $teacher): ?>
                                        <option value="<?php echo $teacher['id']; ?>"><?php echo $teacher['last_name'] . ' ' . $teacher['first_name'] . ' - ' . number_format($teacher['salary'], 2) . ' CDF'; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nouveau Salaire (CDF)</label>
                                <input type="number" step="0.01" name="salary" class="form-control" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="update_salary" class="btn btn-danger">Mettre à Jour</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Ajouter Blâme -->
        <div class="modal fade" id="addBlameModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Ajouter un Blâme</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Enseignant</label>
                                <select name="teacher_id" class="form-select" required>
                                    <option value="">Sélectionner un enseignant</option>
                                    <?php foreach ($teachers_full as $teacher): ?>
                                        <option value="<?php echo $teacher['id']; ?>"><?php echo $teacher['last_name'] . ' ' . $teacher['first_name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Sévérité</label>
                                <select name="severity" class="form-select" required>
                                    <option value="minor">Mineur</option>
                                    <option value="major">Majeur</option>
                                    <option value="severe">Sévère</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="add_blame" class="btn btn-dark">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Voir Enseignants -->
        <div class="modal fade" id="viewTeachersModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-list"></i> Liste des Enseignants</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Classes Assignées</th>
                                        <th>Salaire</th>
                                        <th>Blâmes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($teachers_full as $teacher): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($teacher['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['first_name']); ?></td>
                                            <td><?php echo $teacher['assigned_classes'] ?: 'Aucune'; ?></td>
                                            <td><?php echo number_format($teacher['salary'], 2); ?> CDF</td>
                                            <td><?php echo $teacher['blames_count']; ?></td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                                    <button type="submit" name="delete_teacher" class="btn btn-danger-custom btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet enseignant ?')">Supprimer</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <hr>
                        <h6 class="text-danger"><i class="fas fa-exclamation-circle"></i> Historique des Blâmes</h6>
                        <?php if (empty($blames)): ?>
                            <p class="text-muted">Aucun blâme enregistré.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>Enseignant</th>
                                            <th>Description</th>
                                            <th>Sévérité</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($blames as $blame): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($blame['last_name'] . ' ' . $blame['first_name']); ?></td>
                                                <td><?php echo htmlspecialchars($blame['description']); ?></td>
                                                <td><span class="badge bg-<?php echo $blame['severity'] == 'severe' ? 'danger' : ($blame['severity'] == 'major' ? 'warning' : 'info'); ?>"><?php echo ucfirst($blame['severity']); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Gérer Rémunérations Mensuelles -->
        <div class="modal fade" id="manageSalariesModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-calendar-alt"></i> Rémunérations Mensuelles des Enseignants</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-4">
                            <label class="form-label">Sélectionner un Enseignant</label>
                            <select id="salaryTeacherSelect" class="form-select">
                                <option value="">Choisir un enseignant</option>
                                <?php foreach ($teachers_full as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>" data-salary="<?php echo $teacher['salary']; ?>">
                                        <?php echo $teacher['last_name'] . ' ' . $teacher['first_name'] . ' - ' . number_format($teacher['salary'], 2) . ' CDF/mois'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="salaryManagementSection" style="display: none;">
                            <h6 id="selectedTeacherInfo" class="text-primary mb-3"></h6>

                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">Marquer comme payé</h6>
                                    <form id="markPaidForm" method="POST">
                                        <input type="hidden" name="teacher_id" id="markPaidTeacherId">
                                        <div class="mb-3">
                                            <label class="form-label">Mois</label>
                                            <select name="month" class="form-select" required>
                                                <option value="">Sélectionner un mois</option>
                                                <option value="1">Janvier</option>
                                                <option value="2">Février</option>
                                                <option value="3">Mars</option>
                                                <option value="4">Avril</option>
                                                <option value="5">Mai</option>
                                                <option value="6">Juin</option>
                                                <option value="7">Juillet</option>
                                                <option value="8">Août</option>
                                                <option value="9">Septembre</option>
                                                <option value="10">Octobre</option>
                                                <option value="11">Novembre</option>
                                                <option value="12">Décembre</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Année</label>
                                            <select name="year" class="form-select" required>
                                                <option value="">Sélectionner une année</option>
                                                <?php
                                                $currentYear = date('Y');
                                                for ($year = $currentYear - 1; $year <= $currentYear + 1; $year++) {
                                                    echo "<option value='$year'>$year</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <button type="submit" name="mark_salary_paid" class="btn btn-success">Marquer comme Payé</button>
                                    </form>
                                </div>

                                <div class="col-md-6">
                                    <h6 class="mb-3">Historique des Paiements</h6>
                                    <div id="salaryHistory" class="table-responsive">
                                        <p class="text-muted">Sélectionnez un enseignant pour voir l'historique</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gestion du thème sombre/clair
        document.addEventListener('DOMContentLoaded', function() {
            const themeToggle = document.getElementById('themeToggle');
            const html = document.documentElement;

            // Vérifier la préférence sauvegardée
            const savedTheme = localStorage.getItem('theme') || 'light';
            if (savedTheme === 'dark') {
                html.setAttribute('data-theme', 'dark');
            }

            // Gestionnaire du bouton toggle
            themeToggle.addEventListener('click', function() {
                const currentTheme = html.getAttribute('data-theme');
                const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

                html.setAttribute('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
            });

            // Gestion des boutons d'action pour les modals
            const actionButtons = document.querySelectorAll('.action-btn');

            actionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const action = this.getAttribute('data-action');
                    const modalId = action + 'Modal';
                    const modal = new bootstrap.Modal(document.getElementById(modalId));
                    modal.show();
                });
            });

            // Gestion du modal des rémunérations
            const salaryTeacherSelect = document.getElementById('salaryTeacherSelect');
            const salaryManagementSection = document.getElementById('salaryManagementSection');
            const selectedTeacherInfo = document.getElementById('selectedTeacherInfo');
            const markPaidTeacherId = document.getElementById('markPaidTeacherId');
            const salaryHistory = document.getElementById('salaryHistory');

            salaryTeacherSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const teacherId = this.value;
                const teacherName = selectedOption.text.split(' - ')[0];
                const salary = selectedOption.getAttribute('data-salary');

                if (teacherId) {
                    selectedTeacherInfo.textContent = `Enseignant: ${teacherName} - Salaire mensuel: ${parseFloat(salary).toLocaleString('fr-FR')} CDF`;
                    markPaidTeacherId.value = teacherId;
                    salaryManagementSection.style.display = 'block';

                    // Charger l'historique des paiements
                    loadSalaryHistory(teacherId);
                } else {
                    salaryManagementSection.style.display = 'none';
                }
            });

            function loadSalaryHistory(teacherId) {
                // Charger l'historique via AJAX
                fetch('admin_dashboard.php?ajax=get_salary_history&teacher_id=' + teacherId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            let html = '<table class="table table-striped table-sm"><thead><tr><th>Mois</th><th>Année</th><th>Montant</th><th>Statut</th><th>Date de Paiement</th></tr></thead><tbody>';

                            if (data.history.length === 0) {
                                html += '<tr><td colspan="5" class="text-center text-muted">Aucun paiement enregistré</td></tr>';
                            } else {
                                data.history.forEach(payment => {
                                    const monthNames = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
                                    const statusBadge = payment.status === 'paid' ? '<span class="badge bg-success">Payé</span>' : '<span class="badge bg-warning">En attente</span>';
                                    html += `<tr>
                                        <td>${monthNames[payment.month - 1]}</td>
                                        <td>${payment.year}</td>
                                        <td>${parseFloat(payment.amount).toLocaleString('fr-FR')} CDF</td>
                                        <td>${statusBadge}</td>
                                        <td>${payment.payment_date || '-'}</td>
                                    </tr>`;
                                });
                            }

                            html += '</tbody></table>';
                            salaryHistory.innerHTML = html;
                        } else {
                            salaryHistory.innerHTML = '<div class="alert alert-danger">Erreur lors du chargement de l\'historique</div>';
                        }
                    })
                    .catch(error => {
                        salaryHistory.innerHTML = '<div class="alert alert-danger">Erreur de connexion</div>';
                    });
            }
        });
    </script>
</body>
</html>