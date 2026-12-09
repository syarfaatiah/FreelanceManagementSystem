<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

if(isset($_POST['approve_withdrawal'])){

    $withdrawal_id = $_POST['withdrawal_id'];
    $freelancer_id = $_POST['freelancer_id'];

    $db->begin_transaction();

    try{

        $stmt = $db->prepare("
            UPDATE withdrawal
            SET withdrawal_status = 'Paid'
            WHERE withdrawal_id = ?
        ");

        $stmt->bind_param(
            's',
            $withdrawal_id
        );

        $stmt->execute();

        $stmt2 = $db->prepare("
            UPDATE payment
            SET payment_status = 'Paid'
            WHERE freelancer_id = ?
            AND payment_status = 'Withdraw Requested'
        ");

        $stmt2->bind_param(
            's',
            $freelancer_id
        );

        $stmt2->execute();

        $db->commit();

    }catch(Exception $e){

        $db->rollback();
        die($e->getMessage());

    }

    header(
        "Location: admin_withdrawal_management.php"
    );

    exit();
}

if(isset($_POST['reject_withdrawal'])){

    $withdrawal_id = $_POST['withdrawal_id'];
    $freelancer_id = $_POST['freelancer_id'];

    $db->begin_transaction();

    try{

        $stmt = $db->prepare("
            UPDATE withdrawal
            SET withdrawal_status = 'Rejected'
            WHERE withdrawal_id = ?
        ");

        $stmt->bind_param(
            's',
            $withdrawal_id
        );

        $stmt->execute();

        $stmt2 = $db->prepare("
            UPDATE payment
            SET payment_status = 'Available'
            WHERE freelancer_id = ?
            AND payment_status = 'Withdraw Requested'
        ");

        $stmt2->bind_param(
            's',
            $freelancer_id
        );

        $stmt2->execute();

        $db->commit();

    }catch(Exception $e){

        $db->rollback();
        die($e->getMessage());

    }

    header(
        "Location: admin_withdrawal_management.php"
    );

    exit();
}

$stmt = $db->prepare("
    SELECT *
    FROM withdrawal
    ORDER BY withdrawal_date DESC
");

$stmt->execute();

$withdrawals =
$stmt->get_result()->fetch_all(
    MYSQLI_ASSOC
);

$page_title = 'Withdrawal Management';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">

<h2>Withdrawal Management</h2>

<table class="table">

<thead>
<tr>
    <th>Withdrawal ID</th>
    <th>Freelancer</th>
    <th>Amount</th>
    <th>Bank</th>
    <th>Account</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php foreach($withdrawals as $w): ?>

<tr>

    <td>
        <?= $w['withdrawal_id'] ?>
    </td>

    <td>
        <?= $w['freelancer_id'] ?>
    </td>

    <td>
        RM<?= number_format(
            $w['withdrawal_amount'],
            2
        ) ?>
    </td>

    <td>
        <?= sanitize(
            $w['bank_name']
        ) ?>
    </td>

    <td>
        <?= sanitize(
            $w['account_number']
        ) ?>
    </td>

    <td>
        <?= $w['withdrawal_status'] ?>
    </td>

    <td>

    <?php if(
        $w['withdrawal_status']
        == 'Pending'
    ): ?>

        <form
            method="POST"
            style="display:inline;"
        >

            <input
                type="hidden"
                name="withdrawal_id"
                value="<?= $w['withdrawal_id'] ?>"
            >

            <input
                type="hidden"
                name="freelancer_id"
                value="<?= $w['freelancer_id'] ?>"
            >

            <button
                type="submit"
                name="approve_withdrawal"
                class="btn btn-success btn-sm">

                Approve

            </button>

        </form>

        <form
            method="POST"
            style="display:inline;"
        >

            <input
                type="hidden"
                name="withdrawal_id"
                value="<?= $w['withdrawal_id'] ?>"
            >

            <input
                type="hidden"
                name="freelancer_id"
                value="<?= $w['freelancer_id'] ?>"
            >

            <button
                type="submit"
                name="reject_withdrawal"
                class="btn btn-danger btn-sm">

                Reject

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