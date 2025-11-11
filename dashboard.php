<?php
require_once 'auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Persistent Login System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        .dashboard-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 2rem;
            max-width: 800px;
            margin: 0 auto;
        }
        .welcome-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f0f0f0;
        }
        .welcome-header i {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        .info-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .btn-logout {
            background: #dc3545;
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        .btn-logout:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-card">
            <div class="welcome-header">
                <i class="bi bi-person-check-fill"></i>
                <h2 class="mb-2">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                <p class="text-muted mb-0">You are successfully logged in</p>
            </div>
            
            <div class="info-card">
                <h5 class="mb-3"><i class="bi bi-info-circle me-2"></i>Your Account Information</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <strong><i class="bi bi-person me-2"></i>Username:</strong>
                        <p class="mb-0"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <strong><i class="bi bi-envelope me-2"></i>Email:</strong>
                        <p class="mb-0"><?php echo htmlspecialchars($_SESSION['email']); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="alert alert-info">
                <i class="bi bi-shield-check me-2"></i>
                <strong>Persistent Login Active:</strong> 
                <?php if (isset($_COOKIE['remember_token'])): ?>
                    Your session will remain active for 30 days. You can close your browser and return later without logging in again.
                <?php else: ?>
                    You are logged in for this session only. Check "Remember me" on login to enable persistent login.
                <?php endif; ?>
            </div>
            
            <div class="text-center">
                <a href="logout.php" class="btn btn-danger btn-logout">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

