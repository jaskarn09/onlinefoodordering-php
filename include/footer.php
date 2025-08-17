 <!-- Bootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
<footer class="footer bg-dark text-light pt-3">
    <div class="container">
        <div class="row g-3">
            <!-- Payment Options -->
            <div class="col-12 col-md-4">
                <h6 class="mb-2 text-warning">Payment Options</h6>
                <div class="d-flex flex-wrap gap-2">
                    <div class="payment-option">
                        <i class="bi bi-paypal text-primary" style="font-size: 24px;"></i>
                        <small class="ms-1">PayPal</small>
                    </div>
                    <div class="payment-option">
                        <i class="bi bi-credit-card-2-front text-info" style="font-size: 24px;"></i>
                        <small class="ms-1">Cards</small>
                    </div>
                    <div class="payment-option">
                        <i class="bi bi-currency-bitcoin text-warning" style="font-size: 24px;"></i>
                        <small class="ms-1">Bitcoin</small>
                    </div>
                </div>
            </div>
             
            <!-- Address -->
            <div class="col-12 col-md-4">
                <h6 class="mb-2 text-warning">
                    <i class="bi bi-geo-alt-fill me-2"></i>Address
                </h6>
                <p class="mb-0 small">
                    <i class="bi bi-building me-2"></i>Patiala, Punjab, 147004
                </p>
            </div>
             
            <!-- Social Media -->
            <div class="col-12 col-md-4">
                <h6 class="mb-2 text-warning">
                    <i class="bi bi-share me-2"></i>Connect With Us
                </h6>
                <div class="social-icons">
                    <a href="mailto:jsingh51_be23@thapar.edu" class="text-light me-3" title="Gmail">
                        <i class="bi bi-envelope-fill social-icon"></i>
                    </a>
                    <a href="https://www.linkedin.com/in/jaskaran-singh-8a42ab2b1/" class="text-light me-3" title="LinkedIn">
                        <i class="bi bi-linkedin social-icon"></i>
                    </a>
                    <a href="https://github.com/jaskarn09" class="text-light me-3" title="GitHub">
                        <i class="bi bi-github social-icon"></i>
                    </a>
                    <a href="#" class="text-light me-3" title="Instagram">
                        <i class="bi bi-instagram social-icon"></i>
                    </a>
                    <a href="#" class="text-light" title="Facebook">
                        <i class="bi bi-facebook social-icon"></i>
                    </a>
                </div>
            </div>
        </div>
         
        <!-- Bottom Bar -->
        <div class="text-center py-2 mt-3 border-top border-secondary">
            <small>
                <i class="bi bi-c-circle me-1"></i>
                2025 Your Company. All Rights Reserved.
            </small>
        </div>
    </div>
</footer>

<style>
    .social-icon {
        font-size: 20px;
        transition: all 0.3s ease;
    }
    
    .social-icon:hover {
        transform: scale(1.2);
        color: #ffc107 !important;
    }
    
    .payment-option {
        display: flex;
        align-items: center;
        margin-bottom: 8px;
        padding: 4px 8px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 4px;
        transition: background 0.3s ease;
    }
    
    .payment-option:hover {
        background: rgba(255, 255, 255, 0.2);
    }
    
    .footer {
        margin-top: 50px;
    }
    
    .bi-paypal:hover { color: #00457C !important; }
    .bi-credit-card-2-front:hover { color: #ff5f00 !important; }
    .bi-currency-bitcoin:hover { color: #f7931a !important; }
    .bi-envelope-fill:hover { color: #ea4335 !important; }
    .bi-linkedin:hover { color: #0077b5 !important; }
    .bi-github:hover { color: #333 !important; }
    .bi-instagram:hover { color: #e4405f !important; }
    .bi-facebook:hover { color: #1877f2 !important; }
</style>

</body>
</html>