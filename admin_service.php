<?php
require 'includes/db.php';

// Handle delete requests
if (isset($_GET['delete_service']) && isset($_GET['service_id'])) {
    $service_id = (int)$_GET['service_id'];
    try {
        $stmt = $conn->prepare("DELETE FROM services WHERE id = :id");
        $stmt->execute(['id' => $service_id]);
        $serviceSuccess = "Service deleted successfully!";
    } catch (PDOException $e) {
        $serviceError = "Failed to delete service: " . $e->getMessage();
    }
}

// Handle add/edit service
if (isset($_POST['add_service'])) {
    $icon = $_POST['icon'] ?? 'fas fa-tools';
    $name = $_POST['name'];
    $description_points = $_POST['description_points'] ?? [];
    // Filter out empty description points
    $description_points = array_filter($description_points, function($point) {
        return !empty(trim($point));
    });
    $description = json_encode(array_values($description_points));

    try {
        $stmt = $conn->prepare("INSERT INTO services (icon, name, description) VALUES (:icon, :name, :description)");
        $stmt->execute(['icon' => $icon, 'name' => $name, 'description' => $description]);
        $serviceSuccess = "Service added successfully!";
    } catch (PDOException $e) {
        $serviceError = "Failed to add service: " . $e->getMessage();
    }
}

if (isset($_POST['update_service']) && isset($_POST['service_id'])) {
    $service_id = (int)$_POST['service_id'];
    $icon = $_POST['icon'] ?? 'fas fa-tools';
    $name = $_POST['name'];
    $description_points = $_POST['description_points'] ?? [];
    // Filter out empty description points
    $description_points = array_filter($description_points, function($point) {
        return !empty(trim($point));
    });
    $description = json_encode(array_values($description_points));

    try {
        $stmt = $conn->prepare("UPDATE services SET icon = :icon, name = :name, description = :description WHERE id = :id");
        $stmt->execute(['icon' => $icon, 'name' => $name, 'description' => $description, 'id' => $service_id]);
        $serviceSuccess = "Service updated successfully!";
    } catch (PDOException $e) {
        $serviceError = "Failed to update service: " . $e->getMessage();
    }
}

// Fetch service for editing
$editService = null;
if (isset($_GET['edit_service']) && isset($_GET['service_id'])) {
    $service_id = (int)$_GET['service_id'];
    try {
        $stmt = $conn->prepare("SELECT * FROM services WHERE id = :id");
        $stmt->execute(['id' => $service_id]);
        $editService = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $serviceError = "Failed to load service for editing: " . $e->getMessage();
    }
}

// Fetch all services
try {
    $servicesStmt = $conn->prepare("SELECT * FROM services");
    $servicesStmt->execute();
    $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f7fa;
            color: #1a2526;
            line-height: 1.6;
            font-family: 'Poppins', sans-serif;
        }

        .card {
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .btn-add-service, .btn-update-service {
            background: rgb(248, 66, 108);
            color: white;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-add-service:hover, .btn-update-service:hover {
            background: rgb(243, 81, 119);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(243, 81, 119, 0.5);
        }

        .btn-edit {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-edit:hover {
            background: #45a049;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .add-point-btn {
            color: #ff4d94;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .add-point-btn:hover {
            color: #ff6f91;
        }

        .description-point {
            position: relative;
        }

        .remove-point-btn {
            padding: 5px 10px;
            font-size: 0.85rem;
        }

        .d-flex {
            display: flex;
        }

        .align-items-center {
            align-items: center;
        }

        .me-2 {
            margin-right: 10px;
        }

        .service-list {
            list-style: none;
            padding: 0;
        }

        .service-list li {
            margin-bottom: 8px;
            font-size: 0.95rem;
            color: #6c757d;
        }

        .pink-arrow {
            color: #ff4d94;
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h2>Manage Services</h2>
        <?php if (isset($serviceSuccess)): ?>
            <div class='alert alert-success'><?php echo htmlspecialchars($serviceSuccess); ?></div>
        <?php endif; ?>
        <?php if (isset($serviceError)): ?>
            <div class='alert alert-danger'><?php echo htmlspecialchars($serviceError); ?></div>
        <?php endif; ?>
        <div class="card p-4 mb-4">
            <h4><?php echo $editService ? 'Edit Service' : 'Add New Service'; ?></h4>
            <form method="POST" <?php if ($editService) echo 'id="edit-form"'; ?>>
                <?php if ($editService): ?>
                    <input type="hidden" name="service_id" value="<?php echo htmlspecialchars($editService['id']); ?>">
                    <input type="hidden" name="update_service" value="1">
                <?php else: ?>
                    <input type="hidden" name="add_service" value="1">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Icon (Font Awesome Class)</label>
                    <input type="text" name="icon" class="form-control" value="<?php echo htmlspecialchars($editService ? $editService['icon'] : 'fas fa-tools'); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Service Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($editService ? $editService['name'] : ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description Points</label>
                    <div id="description-points">
                        <?php
                        $points = $editService ? json_decode($editService['description'] ?? '[]', true) : [];
                        if (empty($points)) {
                            echo '<div class="description-point d-flex align-items-center"><input type="text" name="description_points[]" class="form-control mb-2 me-2" placeholder="Enter a description point"></div>';
                        } else {
                            foreach ($points as $index => $point) {
                                echo '<div class="description-point d-flex align-items-center">';
                                echo '<input type="text" name="description_points[]" class="form-control mb-2 me-2" value="' . htmlspecialchars($point) . '">';
                                if ($index > 0) {
                                    echo '<button type="button" class="btn btn-danger btn-sm remove-point-btn" onclick="removeDescriptionPoint(this)">Remove</button>';
                                }
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                    <a href="#" class="add-point-btn" onclick="addDescriptionPoint(event)">+ Add another point</a>
                </div>
                <button type="submit" class="btn <?php echo $editService ? 'btn-update-service' : 'btn-add-service'; ?> w-100">
                    <?php echo $editService ? 'Update Service' : 'Add Service'; ?>
                </button>
            </form>
        </div>
        <h4>Existing Services</h4>
        <?php if (empty($services)): ?>
            <p>No services found.</p>
        <?php else: ?>
            <div class="row">
                <?php foreach ($services as $service): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card p-3">
                            <h5><i class="<?php echo htmlspecialchars($service['icon'] ?? 'fas fa-tools'); ?>"></i> <?php echo htmlspecialchars($service['name']); ?></h5>
                            <ul class="service-list">
                                <?php
                                $points = json_decode($service['description'] ?? '[]', true);
                                if ($points) {
                                    foreach ($points as $point) {
                                        echo "<li><span class='pink-arrow'>→</span>" . htmlspecialchars($point) . "</li>";
                                    }
                                }
                                ?>
                            </ul>
                            <div class="mt-2">
                                <a href="admin_panel.php?page=service&edit_service=1&service_id=<?php echo htmlspecialchars($service['id']); ?>" class="btn btn-edit">Edit</a>
                                <a href="admin_panel.php?page=service&delete_service=1&service_id=<?php echo htmlspecialchars($service['id']); ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this service?');">Delete</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and Popper.js -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    <script>
        function addDescriptionPoint(event) {
            event.preventDefault();

            const pointDiv = document.createElement('div');
            pointDiv.className = 'description-point d-flex align-items-center';

            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'description_points[]';
            input.className = 'form-control mb-2 me-2';
            input.placeholder = 'Enter a description point';

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-danger btn-sm remove-point-btn';
            removeBtn.textContent = 'Remove';
            removeBtn.onclick = function() { removeDescriptionPoint(this); };

            pointDiv.appendChild(input);
            pointDiv.appendChild(removeBtn);

            const container = document.getElementById('description-points');
            container.appendChild(pointDiv);
        }

        function removeDescriptionPoint(button) {
            const pointDiv = button.parentElement;
            pointDiv.remove();
        }
    </script>
</body>
</html>