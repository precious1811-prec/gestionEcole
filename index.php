<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion d'École Primaire</title>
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
            --accent-red: #ff6b6b;
        }

        [data-theme="dark"] {
            --primary-bg: linear-gradient(135deg, #1a1a1a 0%, #2d3748 100%);
            --secondary-bg: linear-gradient(135deg, #2d3748 0%, #1a1a1a 100%);
            --card-bg: rgba(45, 55, 72, 0.95);
            --text-color: #ffffff;
            --border-color: rgba(255, 255, 255, 0.1);
            --btn-primary: linear-gradient(45deg, #4dabf7, #339af0);
            --accent-red: #ff8787;
        }

        body {
            background: var(--primary-bg);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .hero-section {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 3rem;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .btn-custom {
            background: var(--btn-primary);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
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
    <div class="theme-toggle" id="themeToggle" title="Basculer le mode sombre/clair">
        <i class="fas fa-sun"></i>
        <i class="fas fa-moon"></i>
    </div>

    <div class="hero-section text-white">
        <h1 class="display-4 mb-4"><i class="fas fa-school"></i> Gestion d'École Primaire</h1>
        <p class="lead mb-4">Système de gestion sécurisé pour écoles primaires congolaises</p>
        <p class="mb-4">Accès réservé à l'administrateur uniquement.</p>
        <a href="admin.php" class="btn btn-custom btn-lg">Accéder au Système</a>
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
        });
    </script>
</body>
</html>