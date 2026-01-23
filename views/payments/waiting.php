<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$amount = (float)($payment['amount'] ?? 0);
$amountFormatted = number_format($amount, 0, '.', ',');
$paymentId = $payment['id'] ?? 0;
$voucherId = $voucher['id'] ?? '';
?>

<div class="row">
    <div class="col-lg-6 mx-auto">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-warning text-dark text-center">
                <h4 class="mb-0">
                    <i class="bi bi-hourglass-split"></i> Waiting for Payment
                </h4>
            </div>
            <div class="card-body text-center py-5">
                <!-- Animated spinner -->
                <div class="mb-4">
                    <div class="spinner-border text-primary" style="width: 4rem; height: 4rem;" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>

                <!-- Status message -->
                <div id="status-message" class="mb-4">
                    <h5 class="text-primary pulse-text"><?= htmlspecialchars($message) ?></h5>
                    <p class="text-muted">Amount: <strong><?= $amountFormatted ?> RWF</strong></p>
                </div>

                <!-- Payment details -->
                <div class="bg-light rounded p-3 mb-4">
                    <p class="mb-1"><strong>Voucher:</strong> <?= htmlspecialchars(substr($voucherId, 0, 8)) ?>...</p>
                    <p class="mb-1"><strong>Customer:</strong> <?= htmlspecialchars($voucher['customer_name'] ?? 'N/A') ?></p>
                    <p class="mb-0"><strong>Phone:</strong> <?= htmlspecialchars($payment['customer_phone'] ?? 'N/A') ?></p>
                </div>

                <!-- Status indicator -->
                <div id="payment-status" class="mb-4">
                    <span class="badge bg-warning fs-5 px-4 py-2">
                        <i class="bi bi-clock"></i> <span id="status-text">Pending</span>
                    </span>
                </div>

                <!-- Instructions -->
                <div class="alert alert-info text-start">
                    <h6><i class="bi bi-info-circle"></i> Instructions:</h6>
                    <ol class="mb-0">
                        <li>Customer should check their phone for payment prompt</li>
                        <li>Enter Mobile Money PIN to confirm payment</li>
                        <li>Page will update automatically when payment is confirmed</li>
                    </ol>
                </div>

                <!-- Action buttons -->
                <div class="d-flex gap-2 justify-content-center mt-4">
                    <button type="button" id="check-now-btn" class="btn btn-primary" onclick="checkPaymentNow()">
                        <i class="bi bi-arrow-clockwise"></i> Check Now
                    </button>
                    <a href="<?= $baseUrl ?>/payments/process?voucher_id=<?= urlencode($voucherId) ?>&payment_id=<?= $paymentId ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Try Again
                    </a>
                    <a href="<?= $baseUrl ?>/vouchers/view?id=<?= urlencode($voucherId) ?>" class="btn btn-outline-dark">
                        <i class="bi bi-skip-forward"></i> Skip (Pay Later)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.pulse-text {
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}
.spinner-border {
    animation: spinner-border 1s linear infinite;
}
</style>

<script>
const paymentId = <?= json_encode($paymentId) ?>;
const voucherId = <?= json_encode($voucherId) ?>;
const baseUrl = <?= json_encode($baseUrl) ?>;

let checkInterval = null;
let checkCount = 0;
const maxChecks = 60; // Check for up to 5 minutes (60 * 5 seconds)

function updateStatus(status, message) {
    const statusBadge = document.getElementById('payment-status').querySelector('.badge');
    const statusText = document.getElementById('status-text');
    const statusMessage = document.getElementById('status-message').querySelector('h5');
    
    statusText.textContent = status;
    
    if (status === 'completed' || status === 'success') {
        statusBadge.className = 'badge bg-success fs-5 px-4 py-2';
        statusMessage.textContent = 'Payment Completed Successfully!';
        statusMessage.className = 'text-success';
    } else if (status === 'failed' || status === 'cancelled') {
        statusBadge.className = 'badge bg-danger fs-5 px-4 py-2';
        statusMessage.textContent = 'Payment ' + status.charAt(0).toUpperCase() + status.slice(1);
        statusMessage.className = 'text-danger';
    } else {
        statusBadge.className = 'badge bg-warning fs-5 px-4 py-2';
    }
}

function checkPaymentStatus() {
    checkCount++;
    
    fetch(`${baseUrl}/api/payments/status?id=${paymentId}`)
        .then(response => response.json())
        .then(data => {
            console.log('Payment status:', data);
            
            if (data.success && data.payment) {
                if (data.payment.is_completed) {
                    // Payment completed!
                    clearInterval(checkInterval);
                    updateStatus('completed', 'Payment completed!');
                    
                    // Show success and redirect
                    setTimeout(() => {
                        window.location.href = `${baseUrl}/vouchers/view?id=${encodeURIComponent(voucherId)}`;
                    }, 2000);
                    
                } else if (data.payment.status === 'failed') {
                    clearInterval(checkInterval);
                    updateStatus('failed', 'Payment failed');
                    
                } else if (data.payment.status === 'cancelled') {
                    clearInterval(checkInterval);
                    updateStatus('cancelled', 'Payment cancelled');
                }
            }
            
            // Stop checking after max attempts
            if (checkCount >= maxChecks) {
                clearInterval(checkInterval);
                updateStatus('timeout', 'Payment verification timed out. Please check manually.');
            }
        })
        .catch(error => {
            console.error('Error checking payment:', error);
        });
}

function checkPaymentNow() {
    const btn = document.getElementById('check-now-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Checking...';
    
    checkPaymentStatus();
    
    setTimeout(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Check Now';
    }, 2000);
}

// Start polling every 5 seconds
checkInterval = setInterval(checkPaymentStatus, 5000);

// Also check immediately after 2 seconds
setTimeout(checkPaymentStatus, 2000);

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (checkInterval) {
        clearInterval(checkInterval);
    }
});
</script>
