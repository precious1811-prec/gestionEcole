<?php
// Redirect to admin login
header('Location: admin.php');
exit;
?>

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['register_student'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $birth_date = $_POST['birth_date'];
        $class_id = $_POST['class_id'];

        $stmt = $pdo->prepare("INSERT INTO students (first_name, last_name, birth_date, class_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$first_name, $last_name, $birth_date, $class_id]);
        $success = "Élève inscrit avec succès!";
    } elseif (isset($_POST['add_payment'])) {
        $student_id = $_POST['student_id'];
        $amount = $_POST['amount'];
        $description = $_POST['description'];

        $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, description) VALUES (?, ?, ?)");
        $stmt->execute([$student_id, $amount, $description]);

        // Update payment status
        $pdo->prepare("UPDATE students SET payment_status = 'paid' WHERE id = ?")->execute([$student_id]);
        $success = "Paiement enregistré!";
    }
}

// Get classes for dropdown
$classes = $pdo->query("SELECT * FROM classes ORDER BY name")->fetchAll();

// Get students by class
$students_by_class = [];
foreach ($classes as $class) {
    $stmt = $pdo->prepare("SELECT s.*, COUNT(p.id) as payments_count FROM students s LEFT JOIN payments p ON s.id = p.student_id WHERE s.class_id = ? GROUP BY s.id ORDER BY s.last_name");
    $stmt->execute([$class['id']]);
    $students_by_class[$class['id']] = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Élèves</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); min-height: 100vh; }
        .card { background: rgba(255, 255, 255, 0.95); border-radius: 15px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1); }
        .btn-custom { background: linear-gradient(45deg, #f093fb, #f5576c); border: none; border-radius: 25px; color: white; }
        .btn-custom:hover { transform: scale(1.05); }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="text-center mb-5">
            <h1 class="display-4 text-white"><i class="fas fa-user-graduate"></i> Gestion des Élèves</h1>
            <a href="index.php" class="btn btn-light"><i class="fas fa-home"></i> Accueil</a>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-plus"></i> Inscription d'un Élève</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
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
                            <button type="submit" name="register_student" class="btn btn-custom w-100">Inscrire</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5><i class="fas fa-money-bill"></i> Enregistrer un Paiement</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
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
                            <button type="submit" name="add_payment" class="btn btn-custom w-100">Enregistrer</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-info text-white">
                <h5><i class="fas fa-list"></i> Liste des Élèves par Classe</h5>
            </div>
            <div class="card-body">
                <?php foreach ($classes as $class): ?>
                    <h6 class="mt-4 text-primary"><?php echo $class['name']; ?> (<?php echo $class['level']; ?>)</h6>
                    <?php if (empty($students_by_class[$class['id']])): ?>
                        <p class="text-muted">Aucun élève dans cette classe.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Date de Naissance</th>
                                        <th>Statut Paiement</th>
                                        <th>Paiements</th>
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
                                            <td><?php echo $student['payments_count']; ?></td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>