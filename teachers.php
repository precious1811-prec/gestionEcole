<?php
// Redirect to admin login
header('Location: admin.php');
exit;
?>

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['assign_teacher'])) {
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
    }
}

// Get teachers with assignments and blames
$teachers = $pdo->query("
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

// Get classes for assignment
$classes = $pdo->query("SELECT * FROM classes ORDER BY name")->fetchAll();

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
    <title>Gestion des Enseignants</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); min-height: 100vh; }
        .card { background: rgba(255, 255, 255, 0.95); border-radius: 15px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1); }
        .btn-custom { background: linear-gradient(45deg, #4facfe, #00f2fe); border: none; border-radius: 25px; color: white; }
        .btn-custom:hover { transform: scale(1.05); }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="text-center mb-5">
            <h1 class="display-4 text-white"><i class="fas fa-chalkboard-teacher"></i> Gestion des Enseignants</h1>
            <a href="index.php" class="btn btn-light"><i class="fas fa-home"></i> Accueil</a>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-user-plus"></i> Affecter un Enseignant</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Enseignant</label>
                                <select name="teacher_id" class="form-select" required>
                                    <option value="">Sélectionner un enseignant</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?php echo $teacher['id']; ?>"><?php echo $teacher['last_name'] . ' ' . $teacher['first_name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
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
                            <button type="submit" name="assign_teacher" class="btn btn-custom w-100">Affecter</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5><i class="fas fa-dollar-sign"></i> Mettre à Jour Salaire</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Enseignant</label>
                                <select name="teacher_id" class="form-select" required>
                                    <option value="">Sélectionner un enseignant</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?php echo $teacher['id']; ?>"><?php echo $teacher['last_name'] . ' ' . $teacher['first_name'] . ' - ' . number_format($teacher['salary'], 2) . ' CDF'; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nouveau Salaire (CDF)</label>
                                <input type="number" step="0.01" name="salary" class="form-control" required>
                            </div>
                            <button type="submit" name="update_salary" class="btn btn-custom w-100">Mettre à Jour</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-warning text-white">
                        <h5><i class="fas fa-exclamation-triangle"></i> Ajouter un Blâme</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Enseignant</label>
                                <select name="teacher_id" class="form-select" required>
                                    <option value="">Sélectionner un enseignant</option>
                                    <?php foreach ($teachers as $teacher): ?>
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
                            <button type="submit" name="add_blame" class="btn btn-custom w-100">Enregistrer</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5><i class="fas fa-users"></i> Liste des Enseignants</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Classes Assignées</th>
                                        <th>Salaire</th>
                                        <th>Blâmes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($teacher['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['first_name']); ?></td>
                                            <td><?php echo $teacher['assigned_classes'] ?: 'Aucune'; ?></td>
                                            <td><?php echo number_format($teacher['salary'], 2); ?> CDF</td>
                                            <td><?php echo $teacher['blames_count']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5><i class="fas fa-exclamation-circle"></i> Historique des Blâmes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($blames)): ?>
                            <p class="text-muted">Aucun blâme enregistré.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Enseignant</th>
                                            <th>Description</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($blames as $blame): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($blame['last_name'] . ' ' . $blame['first_name']); ?></td>
                                                <td><?php echo htmlspecialchars($blame['description']); ?> <span class="badge bg-<?php echo $blame['severity'] == 'severe' ? 'danger' : ($blame['severity'] == 'major' ? 'warning' : 'info'); ?>"><?php echo ucfirst($blame['severity']); ?></span></td>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>