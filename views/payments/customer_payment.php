<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$token = substr(md5($payment['id'] . Config::SESSION_USER_KEY), 0, 16);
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .payment-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .amount-display {
            font-size: 3rem;
            font-weight: bold;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card payment-card border-0">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex p-4 mb-3">
                                <i class="bi bi-credit-card text-primary" style="font-size: 3rem;"></i>
                            </div>
                            <h3 class="mb-2">Complete Payment</h3>
                            <p class="text-muted">Enter your Mobile PIN to complete the payment</p>
                        </div>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <div class="text-center mb-4 p-4 bg-light rounded">
                            <div class="text-muted small mb-2">Amount to Pay</div>
                            <div class="amount-display"><?= number_format($payment['amount'], 0) ?> RWF</div>
                            <div class="text-muted small mt-2">
                                Voucher: <code><?= htmlspecialchars(substr($payment['swap_voucher_id'], 0, 8)) ?></code>
                            </div>
                        </div>

                        <form method="POST" action="<?= $baseUrl ?>/payments/process">
                            <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                            
                            <div class="mb-4">
                                <label for="mobile_pin" class="form-label">
                                    <i class="bi bi-lock"></i> Mobile PIN <span class="text-danger">*</span>
                                </label>
                                <input type="password" 
                                       class="form-control form-control-lg text-center" 
                                       id="mobile_pin" 
                                       name="mobile_pin" 
                                       required 
                                       maxlength="10"
                                       placeholder="Enter your Mobile PIN"
                                       autocomplete="off">
                                <small class="form-text text-muted">
                                    Enter the PIN associated with your mobile money account
                                </small>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="bi bi-check-circle"></i> Complete Payment
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <small class="text-muted">
                                <i class="bi bi-shield-check"></i> Secure payment powered by HdevPayment
                            </small>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-4 text-white">
                    <small>
                        <i class="bi bi-info-circle"></i> 
                        If you have any issues, please contact support
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

