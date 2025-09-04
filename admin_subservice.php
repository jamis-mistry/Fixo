<?php
require 'includes/db.php';

$selectedServiceId = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;

// Handle delete requests
if (isset($_GET['delete_subservice']) && isset($_GET['subservice_id'])) {
    $subservice_id = (int)$_GET['subservice_id'];
    try {
        // Start a transaction to ensure data consistency
        $conn->beginTransaction();

        // Step 1: Find all products associated with the subservice
        $stmt = $conn->prepare("SELECT id FROM products WHERE subservice_id = :subservice_id");
        $stmt->execute(['subservice_id' => $subservice_id]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Step 2: Delete records from provider_products that reference these products
        if (!empty($products)) {
            $product_ids = array_column($products, 'id');
            $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
            $stmt = $conn->prepare("DELETE FROM provider_products WHERE product_id IN ($placeholders)");
            $stmt->execute($product_ids);
        }

        // Step 3: Delete the products associated with the subservice
        $stmt = $conn->prepare("DELETE FROM products WHERE subservice_id = :subservice_id");
        $stmt->execute(['subservice_id' => $subservice_id]);

        // Step 4: Delete the subservice
        $stmt = $conn->prepare("DELETE FROM subservices WHERE id = :id");
        $stmt->execute(['id' => $subservice_id]);

        // Commit the transaction
        $conn->commit();
        $subserviceSuccess = "Subservice and associated products deleted successfully!";
    } catch (PDOException $e) {
        // Roll back the transaction on error
        $conn->rollBack();
        $subserviceError = "Failed to delete subservice: " . $e->getMessage();
    }
}

// Handle add/edit subservice
if (isset($_POST['add_subservice']) && isset($_POST['service_id'])) {
    $service_id = (int)$_POST['service_id'];
    $name = trim($_POST['name']);

    if (empty($name)) {
        $subserviceError = "Subservice name is required.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO subservices (service_id, name) VALUES (:service_id, :name)");
            $stmt->execute(['service_id' => $service_id, 'name' => $name]);
            $subserviceSuccess = "Subservice added successfully!";
        } catch (PDOException $e) {
            $subserviceError = "Failed to add subservice: " . $e->getMessage();
        }
    }
}

if (isset($_POST['update_subservice']) && isset($_POST['subservice_id'])) {
    $subservice_id = (int)$_POST['subservice_id'];
    $name = trim($_POST['name']);

    if (empty($name)) {
        $subserviceError = "Subservice name is required.";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE subservices SET name = :name WHERE id = :id");
            $stmt->execute(['name' => $name, 'id' => $subservice_id]);
            $subserviceSuccess = "Subservice updated successfully!";
        } catch (PDOException $e) {
            $subserviceError = "Failed to update subservice: " . $e->getMessage();
        }
    }
}

// Fetch subservice for editing
$editSubservice = null;
if (isset($_GET['edit_subservice']) && isset($_GET['subservice_id'])) {
    $subservice_id = (int)$_GET['subservice_id'];
    try {
        $stmt = $conn->prepare("SELECT * FROM subservices WHERE id = :id");
        $stmt->execute(['id' => $subservice_id]);
        $editSubservice = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $subserviceError = "Failed to load subservice for editing: " . $e->getMessage();
    }
}

// Fetch subservices
$subservices = [];
if ($selectedServiceId > 0) {
    try {
        $stmt = $conn->prepare("SELECT * FROM subservices WHERE service_id = :service_id");
        $stmt->execute(['service_id' => $selectedServiceId]);
        $subservices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $subservices = [];
    }
}
?>

<h2>Manage Subservices for Service ID: <?php echo $selectedServiceId; ?></h2>
<?php if (isset($subserviceSuccess)): ?>
    <div class='alert alert-success'><?php echo htmlspecialchars($subserviceSuccess); ?></div>
<?php endif; ?>
<?php if (isset($subserviceError)): ?>
    <div class='alert alert-danger'><?php echo htmlspecialchars($subserviceError); ?></div>
<?php endif; ?>
<?php if (!$selectedServiceId): ?>
    <p>Please select a service from the sidebar to manage subservices.</p>
<?php else: ?>
    <div class="card p-4 mb-4">
        <h4><?php echo $editSubservice ? 'Edit Subservice' : 'Add New Subservice'; ?></h4>
        <form method="POST">
            <?php if ($editSubservice): ?>
                <input type="hidden" name="subservice_id" value="<?php echo htmlspecialchars($editSubservice['id']); ?>">
                <input type="hidden" name="update_subservice" value="1">
            <?php else: ?>
                <input type="hidden" name="service_id" value="<?php echo htmlspecialchars($selectedServiceId); ?>">
                <input type="hidden" name="add_subservice" value="1">
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label">Subservice Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($editSubservice ? $editSubservice['name'] : ''); ?>" required>
            </div>
            <button type="submit" class="btn <?php echo $editSubservice ? 'btn-update-subservice' : 'btn-add-subservice'; ?> w-100">
                <?php echo $editSubservice ? 'Update Subservice' : 'Add Subservice'; ?>
            </button>
        </form>
    </div>
    <h4>Existing Subservices</h4>
    <?php if (empty($subservices)): ?>
        <p>No subservices found for this service.</p>
    <?php else: ?>
        <div class="row">
            <?php foreach ($subservices as $subservice): ?>
                <div class="col-md-4 mb-3">
                    <div class="card p-3">
                        <h5><?php echo htmlspecialchars($subservice['name']); ?></h5>
                        <p class="card-text"><small>Created: <?php echo htmlspecialchars($subservice['created_at']); ?></small></p>
                        <div class="mt-2">
                            <a href="admin_panel.php?page=subservice&service_id=<?php echo htmlspecialchars($selectedServiceId); ?>&edit_subservice=1&subservice_id=<?php echo htmlspecialchars($subservice['id']); ?>" class="btn btn-edit">Edit</a>
                            <a href="admin_panel.php?page=subservice&service_id=<?php echo htmlspecialchars($selectedServiceId); ?>&delete_subservice=1&subservice_id=<?php echo htmlspecialchars($subservice['id']); ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this subservice? This will also delete associated products and provider assignments.');">Delete</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>