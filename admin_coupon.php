<?php
require 'includes/db.php';

// Handle delete requests
if (isset($_GET['delete_coupon']) && isset($_GET['coupon_id'])) {
    $coupon_id = (int)$_GET['coupon_id'];
    try {
        $stmt = $conn->prepare("DELETE FROM coupons WHERE id = :id");
        $stmt->execute(['id' => $coupon_id]);
        $couponSuccess = "Coupon deleted successfully!";
    } catch (PDOException $e) {
        $couponError = "Failed to delete coupon: " . $e->getMessage();
    }
}

// Handle add/edit coupon
if (isset($_POST['add_coupon'])) {
    $code = trim($_POST['code']);
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval(str_replace(',', '', trim($_POST['discount_value'])));
    $expiry_date = $_POST['expiry_date'];
    $max_uses = (int)$_POST['max_uses'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $customer_id = $_POST['customer_id'] ?? null;

    if (empty($code) || empty($discount_type) || $discount_value <= 0 || empty($expiry_date) || $max_uses < 0) {
        $couponError = "All fields are required, and discount value must be positive.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO coupons (code, discount_type, discount_value, expiry_date, max_uses, used_count, is_active, customer_id, created_at) VALUES (:code, :discount_type, :discount_value, :expiry_date, :max_uses, 0, :is_active, :customer_id, NOW())");
            $stmt->execute(['code' => $code, 'discount_type' => $discount_type, 'discount_value' => $discount_value, 'expiry_date' => $expiry_date, 'max_uses' => $max_uses, 'is_active' => $is_active, 'customer_id' => $customer_id]);
            $couponSuccess = "Coupon added successfully!";
        } catch (PDOException $e) {
            $couponError = "Failed to add coupon: " . $e->getMessage();
        }
    }
}

if (isset($_POST['update_coupon']) && isset($_POST['coupon_id'])) {
    $coupon_id = (int)$_POST['coupon_id'];
    $code = trim($_POST['code']);
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval(str_replace(',', '', trim($_POST['discount_value'])));
    $expiry_date = $_POST['expiry_date'];
    $max_uses = (int)$_POST['max_uses'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $customer_id = $_POST['customer_id'] ?? null;

    if (empty($code) || empty($discount_type) || $discount_value <= 0 || empty($expiry_date) || $max_uses < 0) {
        $couponError = "All fields are required, and discount value must be positive.";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE coupons SET code = :code, discount_type = :discount_type, discount_value = :discount_value, expiry_date = :expiry_date, max_uses = :max_uses, is_active = :is_active, customer_id = :customer_id WHERE id = :id");
            $stmt->execute(['code' => $code, 'discount_type' => $discount_type, 'discount_value' => $discount_value, 'expiry_date' => $expiry_date, 'max_uses' => $max_uses, 'is_active' => $is_active, 'customer_id' => $customer_id, 'id' => $coupon_id]);
            $couponSuccess = "Coupon updated successfully!";
        } catch (PDOException $e) {
            $couponError = "Failed to update coupon: " . $e->getMessage();
        }
    }
}

// Fetch coupon for editing
$editCoupon = null;
if (isset($_GET['edit_coupon']) && isset($_GET['coupon_id'])) {
    $coupon_id = (int)$_GET['coupon_id'];
    try {
        $stmt = $conn->prepare("SELECT * FROM coupons WHERE id = :id");
        $stmt->execute(['id' => $coupon_id]);
        $editCoupon = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $couponError = "Failed to load coupon for editing: " . $e->getMessage();
    }
}

// Fetch all customers for the dropdown
$customers = [];
try {
    $stmt = $conn->prepare("SELECT id, email FROM users WHERE role = 'customer'");
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $customers = [];
}

// Fetch all coupons
try {
    $couponsStmt = $conn->prepare("SELECT c.*, u.email AS customer_email FROM coupons c LEFT JOIN users u ON c.customer_id = u.id ORDER BY c.created_at DESC");
    $couponsStmt->execute();
    $coupons = $couponsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $coupons = [];
}
?>

<h2>Manage Coupons</h2>
<?php if (isset($couponSuccess)): ?>
    <div class='alert alert-success'><?php echo htmlspecialchars($couponSuccess); ?></div>
<?php endif; ?>
<?php if (isset($couponError)): ?>
    <div class='alert alert-danger'><?php echo htmlspecialchars($couponError); ?></div>
<?php endif; ?>
<div class="card p-4 mb-4">
    <h4><?php echo $editCoupon ? 'Edit Coupon' : 'Add New Coupon'; ?></h4>
    <form method="POST">
        <?php if ($editCoupon): ?>
            <input type="hidden" name="coupon_id" value="<?php echo htmlspecialchars($editCoupon['id']); ?>">
            <input type="hidden" name="update_coupon" value="1">
        <?php else: ?>
            <input type="hidden" name="add_coupon" value="1">
        <?php endif; ?>
        <div class="mb-3">
            <label class="form-label">Coupon Code</label>
            <input type="text" name="code" class="form-control" value="<?php echo htmlspecialchars($editCoupon ? $editCoupon['code'] : ''); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Discount Type</label>
            <select name="discount_type" class="form-control" required>
                <option value="percentage" <?php echo $editCoupon && $editCoupon['discount_type'] === 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                <option value="fixed" <?php echo $editCoupon && $editCoupon['discount_type'] === 'fixed' ? 'selected' : ''; ?>>Fixed Amount</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Discount Value</label>
            <input type="number" name="discount_value" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($editCoupon ? $editCoupon['discount_value'] : '0.00'); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control" value="<?php echo htmlspecialchars($editCoupon ? $editCoupon['expiry_date'] : date('Y-m-d', strtotime('+30 days'))); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Maximum Uses</label>
            <input type="number" name="max_uses" class="form-control" min="0" value="<?php echo htmlspecialchars($editCoupon ? $editCoupon['max_uses'] : '0'); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Assign to Customer</label>
            <select name="customer_id" class="form-control">
                <option value="">General Coupon (All Customers)</option>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?php echo htmlspecialchars($customer['id']); ?>" <?php echo $editCoupon && $editCoupon['customer_id'] == $customer['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($customer['email']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3 form-check">
            <input type="checkbox" name="is_active" class="form-check-input" <?php echo $editCoupon && $editCoupon['is_active'] ? 'checked' : ''; ?>>
            <label class="form-check-label">Active</label>
        </div>
        <button type="submit" class="btn <?php echo $editCoupon ? 'btn-update-coupon' : 'btn-add-coupon'; ?> w-100">
            <?php echo $editCoupon ? 'Update Coupon' : 'Add Coupon'; ?>
        </button>
    </form>
</div>
<h4>Existing Coupons</h4>
<?php if (empty($coupons)): ?>
    <p>No coupons found.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Discount Type</th>
                    <th>Discount Value</th>
                    <th>Expiry Date</th>
                    <th>Max Uses</th>
                    <th>Used Count</th>
                    <th>Active</th>
                    <th>Customer</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td><span class="coupon-code"><?php echo htmlspecialchars($coupon['code']); ?></span></td>
                        <td><?php echo htmlspecialchars($coupon['discount_type']); ?></td>
                        <td><?php echo htmlspecialchars($coupon['discount_type'] === 'percentage' ? $coupon['discount_value'] . '%' : '₹' . number_format($coupon['discount_value'], 2)); ?></td>
                        <td><?php echo htmlspecialchars($coupon['expiry_date']); ?></td>
                        <td><?php echo htmlspecialchars($coupon['max_uses']); ?></td>
                        <td><?php echo htmlspecialchars($coupon['used_count']); ?></td>
                        <td><?php echo $coupon['is_active'] ? 'Yes' : 'No'; ?></td>
                        <td><?php echo $coupon['customer_email'] ? htmlspecialchars($coupon['customer_email']) : 'All Customers'; ?></td>
                        <td><?php echo htmlspecialchars($coupon['created_at']); ?></td>
                        <td>
                            <a href="admin_panel.php?page=coupon&edit_coupon=1&coupon_id=<?php echo htmlspecialchars($coupon['id']); ?>" class="btn btn-edit">Edit</a>
                            <a href="admin_panel.php?page=coupon&delete_coupon=1&coupon_id=<?php echo htmlspecialchars($coupon['id']); ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this coupon?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>