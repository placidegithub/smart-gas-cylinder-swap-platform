<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<style>
    .login-wrapper {
        min-height: calc(100vh - 76px);
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        position: relative;
        overflow: hidden;
    }
    
    .login-wrapper::before {
        content: '';
        position: absolute;
        width: 500px;
        height: 500px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        top: -250px;
        right: -250px;
        animation: float 20s infinite ease-in-out;
    }
    
    .login-wrapper::after {
        content: '';
        position: absolute;
        width: 400px;
        height: 400px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        bottom: -200px;
        left: -200px;
        animation: float 15s infinite ease-in-out reverse;
    }
    
    @keyframes float {
        0%, 100% { transform: translate(0, 0) rotate(0deg); }
        50% { transform: translate(30px, 30px) rotate(180deg); }
    }
    
    .login-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        padding: 2.5rem;
        width: 100%;
        max-width: 450px;
        position: relative;
        z-index: 1;
        animation: slideUp 0.6s ease-out;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .login-header {
        text-align: center;
        margin-bottom: 2rem;
    }
    
    .login-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    
    .login-icon i {
        font-size: 2.5rem;
        color: white;
    }
    
    .login-title {
        font-size: 1.75rem;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 0.5rem;
    }
    
    .login-subtitle {
        color: #718096;
        font-size: 0.95rem;
    }
    
    .form-group-icon {
        margin-bottom: 1.5rem;
    }
    
    .input-wrapper {
        position: relative;
    }
    
    .input-icon {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: #667eea;
        font-size: 1.2rem;
        z-index: 2;
        pointer-events: none;
    }
    
    .form-group-icon input {
        padding-left: 3rem;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        height: 50px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    
    .form-group-icon input:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        outline: none;
    }
    
    .form-group-icon label {
        font-weight: 600;
        color: #4a5568;
        margin-bottom: 0.5rem;
        display: block;
        font-size: 0.9rem;
    }
    
    .login-btn {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        border-radius: 12px;
        height: 50px;
        font-weight: 600;
        font-size: 1rem;
        color: white;
        width: 100%;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        position: relative;
        overflow: hidden;
    }
    
    .login-btn::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }
    
    .login-btn:hover::before {
        width: 300px;
        height: 300px;
    }
    
    .login-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
    }
    
    .login-btn:active {
        transform: translateY(0);
    }
    
    .login-btn i {
        margin-right: 0.5rem;
    }
    
    .alert-danger {
        background: #fed7d7;
        border: 1px solid #fc8181;
        color: #c53030;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .alert-danger i {
        font-size: 1.2rem;
    }
    
    .form-hint {
        background: #edf2f7;
        border-radius: 10px;
        padding: 0.75rem;
        margin-top: 0.5rem;
        font-size: 0.85rem;
        color: #4a5568;
        border-left: 3px solid #667eea;
    }
    
    .form-hint strong {
        color: #667eea;
    }
    
    .form-hint code {
        background: #fff;
        padding: 0.2rem 0.5rem;
        border-radius: 4px;
        font-family: 'Courier New', monospace;
        color: #764ba2;
        font-weight: 600;
    }
</style>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-header">
            <div class="login-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h2 class="login-title">Staff Login</h2>
            <p class="login-subtitle">Access your dashboard securely</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $baseUrl ?>/login">
            <div class="form-group-icon">
                <label for="phone">
                    <i class="bi bi-person-fill"></i> Phone or Email
                </label>
                <div class="input-wrapper">
                    <i class="bi bi-person input-icon"></i>
                    <input type="text" class="form-control" id="phone" name="phone"
                           placeholder="+2507... or email@company.rw" required autofocus>
                </div>
            </div>
            
            <div class="form-group-icon">
                <label for="password">
                    <i class="bi bi-lock-fill"></i> Password
                </label>
                <div class="input-wrapper">
                    <i class="bi bi-key input-icon"></i>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Enter your password" required>
                </div>
                <?php
                // Show password hint only in development (localhost)
                $isDevelopment = (
                    strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false ||
                    strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false
                );
                if ($isDevelopment):
                ?>
                <!-- <div class="form-hint">
                    <i class="bi bi-info-circle"></i> 
                    <strong>Development Mode:</strong> Default admin password is <code>Admin@123</code>
                </div> -->
                <?php endif; ?>
            </div>
            
            <button type="submit" class="login-btn">
                <i class="bi bi-box-arrow-in-right"></i>
                Sign In
            </button>
        </form>
    </div>
</div>


