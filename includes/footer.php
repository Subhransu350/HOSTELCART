<?php // includes/footer.php ?>

<footer class="footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <span>🛒 HostelCart</span>
            <p>Your one-stop hostel shopping companion</p>
        </div>
        <div class="footer-links">
            <a href="/hostel_cart/shop.php">Shop</a>
            <a href="/hostel_cart/orders.php">Orders</a>
            <a href="/hostel_cart/cart.php">Cart</a>
        </div>
        <div class="footer-social" style="margin-top: 15px;">
            <a href="#" id="social-facebook" style="color:white; margin:0 10px; font-size:1.2rem; text-decoration:none;"><i class="fab fa-facebook-f"></i></a>
            <a href="#" id="social-twitter" style="color:white; margin:0 10px; font-size:1.2rem; text-decoration:none;"><i class="fab fa-twitter"></i></a>
            <a href="#" id="social-instagram" style="color:white; margin:0 10px; font-size:1.2rem; text-decoration:none;"><i class="fab fa-instagram"></i></a>
            <a href="#" id="social-linkedin" style="color:white; margin:0 10px; font-size:1.2rem; text-decoration:none;"><i class="fab fa-linkedin-in"></i></a>
        </div>
        <div class="footer-copy" style="margin-top: 20px;">
            <p>&copy; <?= date('Y') ?> HostelCart. Made by subhransu</p>
        </div>
    </div>
</footer>

<div id="toast" class="toast"></div>

<!-- Floating Back Button -->
<button onclick="history.back()" style="position:fixed; bottom:20px; right:20px; background:var(--primary); color:white; border:none; padding:12px 16px; border-radius:50px; cursor:pointer; box-shadow:var(--shadow); display:flex; align-items:center; gap:8px; font-weight:bold; z-index:999;">
    <i class="fas fa-arrow-left"></i> Back
</button>


<!-- Home Page Offer Modal -->
<style>
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(8px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 10000;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.modal-overlay.show {
    display: flex;
    opacity: 1;
}
.modal-container {
    background: white;
    width: 90%;
    max-width: 500px;
    border-radius: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    transform: scale(0.8);
    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.modal-overlay.show .modal-container {
    transform: scale(1);
}
.modal-close {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 32px;
    height: 32px;
    background: rgba(0, 0, 0, 0.1);
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    color: #1A1A2E;
    z-index: 10;
    transition: 0.2s;
}
.modal-close:hover {
    background: #f44336;
    color: white;
}
.modal-banner {
    background: linear-gradient(135deg, #FF6B35 0%, #e55a25 100%);
    padding: 40px 20px;
    text-align: center;
    color: white;
}
.modal-banner i {
    font-size: 3.5rem;
    margin-bottom: 15px;
    display: block;
}
.modal-body {
    padding: 30px;
    text-align: center;
}
.modal-body h2 {
    font-size: 1.8rem;
    font-weight: 900;
    color: #1A1A2E;
    margin-bottom: 10px;
}
.modal-body p {
    color: #888;
    font-size: 1rem;
    margin-bottom: 25px;
    line-height: 1.5;
}
.modal-btn {
    width: 100%;
    background: #FF6B35;
    color: white;
    padding: 15px;
    border-radius: 14px;
    font-weight: 800;
    font-size: 1.1rem;
    border: none;
    cursor: pointer;
    transition: 0.2s;
    text-decoration: none;
    display: block;
}
.modal-btn:hover {
    background: #e55a25;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(255, 107, 53, 0.3);
}
</style>
<div class="modal-overlay" id="offerModal">
    <div class="modal-container">
        <button class="modal-close" id="closeModal">&times;</button>
        <div class="modal-banner">
            <i class="fas fa-gift"></i>
            <h3>NEW STUDENT OFFER!</h3>
        </div>
        <div class="modal-body">
            <h2>Get ₹50 FREE Bonus!</h2>
            <p>Add ₹500 or more to your HostelCart wallet today and get an instant ₹50 bonus. Limited time offer for new students!</p>
            <button class="modal-btn" onclick="location.href='/hostel_cart/profile.php'">Add Money Now</button>
        </div>
    </div>
</div>

<script src="/hostel_cart/js/main.js"></script>
</body>
</html>
