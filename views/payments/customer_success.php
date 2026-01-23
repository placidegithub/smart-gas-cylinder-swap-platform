<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> | Smart Gas Cylinder Swap</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .success-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card success-card border-0">
                    <div class="card-body p-5 text-center">
                        <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex p-4 mb-4">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                        </div>
                        <h2 class="mb-3">Payment Successful!</h2>
                        <p class="text-muted mb-4">
                            Your payment of <strong><?= number_format($payment['amount'], 0) ?> RWF</strong> has been completed successfully.
                        </p>
                        
                        <div class="alert alert-info text-start">
                            <h6><i class="bi bi-info-circle"></i> Payment Details</h6>
                            <div class="small">
                                <strong>Payment ID:</strong> #<?= $payment['id'] ?><br>
                                <strong>Voucher ID:</strong> <code><?= htmlspecialchars(substr($payment['swap_voucher_id'], 0, 8)) ?></code><br>
                                <strong>Amount:</strong> <?= number_format($payment['amount'], 0) ?> RWF<br>
                                <strong>Completed:</strong> <?= date('F d, Y H:i', strtotime($payment['completed_at'] ?? $payment['created_at'])) ?>
                            </div>
                        </div>

                        <p class="text-muted small">
                            You will receive a confirmation SMS shortly. Thank you for using our service!
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

