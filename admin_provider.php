<?php
require 'includes/db.php';

// Handle delete requests
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        // Begin a transaction to ensure data consistency
        $conn->beginTransaction();

        // Step 1: Delete related records in booking_service_assignments
        $stmt = $conn->prepare("DELETE FROM booking_service_assignments WHERE provider_id = :id");
        $stmt->execute(['id' => $id]);

        // Step 2: Delete related records in provider_products
        $stmt = $conn->prepare("DELETE FROM provider_products WHERE provider_id = :id");
        $stmt->execute(['id' => $id]);

        // Step 3: Delete the provider from the users table
        $stmt = $conn->prepare("DELETE FROM users WHERE id = :id AND role = 'provider'");
        $stmt->execute(['id' => $id]);

        // Commit the transaction
        $conn->commit();
        $deleteSuccess = "Provider deleted successfully!";
    } catch (PDOException $e) {
        // Roll back the transaction on error
        $conn->rollBack();
        $deleteError = "Failed to delete provider: " . $e->getMessage();
    }
}

// Fetch providers
try {
    $providersStmt = $conn->prepare("SELECT id, email, role FROM users WHERE role = 'provider'");
    $providersStmt->execute();
    $providers = $providersStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $providers = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Providers</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fa;
            color: #1a2526;
            line-height: 1.6;
            font-family: 'Poppins', sans-serif;
        }

        .container {
            margin-top: 80px;
            max-width: 1200px;
        }

        h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #ff4d94;
            margin-bottom: 20px;
            border-bottom: 3px solid #ff4d94;
            padding-bottom: 8px;
            position: relative;
        }

        h2::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 0;
            width: 50px;
            height: 3px;
            background: linear-gradient(90deg, #ff4d94, #ff6f91);
            border-radius: 3px;
        }

        .table-responsive {
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            padding: 20px;
        }

        .table thead {
            background: #ff4d94;
            color: white;
        }

        .table th, .table td {
            vertical-align: middle;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .alert {
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .alert-success {
            background: #e6f4ea;
            color: #28a745;
        }

        .alert-danger {
            background: #f8d7da;
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Providers</h2>
        <?php if (isset($deleteSuccess)): ?>
            <div class='alert alert-success'><?php echo htmlspecialchars($deleteSuccess); ?></div>
        <?php endif; ?>
        <?php if (isset($deleteError)): ?>
            <div class='alert alert-danger'><?php echo htmlspecialchars($deleteError); ?></div>
        <?php endif; ?>
        <?php if (empty($providers)): ?>
            <p>No providers found.</p>
        <?php else: ?>
            <div class='table-responsive'>
                <table class='table table-striped'>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($providers as $provider): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($provider['id']); ?></td>
                                <td><?php echo htmlspecialchars($provider['email']); ?></td>
                                <td><?php echo htmlspecialchars($provider['role']); ?></td>
                                <td>
                                    <a href='admin_panel.php?page=provider&delete=1&id=<?php echo htmlspecialchars($provider['id']); ?>' class='btn btn-delete' onclick='return confirm("Are you sure you want to delete this provider? This will also delete all related booking assignments and products.");'>Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
</body>
</html>