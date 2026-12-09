<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

if(isset($_POST['approve_payment'])){

    $payment_id = $_POST['payment_id'];

    $stmt = $db->prepare("
        UPDATE payment
        SET payment_status = 'Available'
        WHERE payment_id = ?
    ");

    $stmt->bind_param('s', $payment_id);
    $stmt->execute();

    header("Location: admin_payment_management.php");
    exit();
}

$stmt = $db->prepare("
    SELECT *
    FROM payment
    ORDER BY payment_date DESC
");

$stmt->execute();
$payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Payment Management';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <h2>Payment Management</h2>

    <table class="table">
        <thead>
            <tr>
                <th>Payment ID</th>
                <th>Order ID</th>
                <th>Freelancer</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach($payments as $p): ?>

            <tr>

                <td><?= $p['payment_id'] ?></td>

                <td><?= $p['order_id'] ?></td>

                <td><?= $p['freelancer_id'] ?></td>

                <td>
                    RM<?= number_format($p['payment_amount'],2) ?>
                </td>

                <td>
                    <?= $p['payment_status'] ?>
                </td>

                <td>

                    <?php if($p['payment_status']=='Pending'): ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="payment_id"
                                value="<?= $p['payment_id'] ?>"
                            >

                            <button
                                type="submit"
                                name="approve_payment"
                                class="btn btn-success btn-sm">

                                Approve

                            </button>

                        </form>

                    <?php else: ?>

                        -

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>