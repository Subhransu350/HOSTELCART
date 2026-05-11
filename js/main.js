// main.js

// User dropdown toggle (click + hover with delay)
document.addEventListener('DOMContentLoaded', function() {
    const userBtn = document.querySelector('.user-btn');
    const userDropdown = document.querySelector('.user-dropdown');
    if (userBtn && userDropdown) {
        let closeTimeout = null;

        // Click to toggle
        userBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            clearTimeout(closeTimeout);
            userDropdown.classList.toggle('open');
        });

        // Keep open on hover (with delay to bridge gaps)
        userDropdown.addEventListener('mouseenter', function() {
            clearTimeout(closeTimeout);
            userDropdown.classList.add('open');
        });

        userDropdown.addEventListener('mouseleave', function() {
            closeTimeout = setTimeout(function() {
                userDropdown.classList.remove('open');
            }, 300);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userDropdown.contains(e.target)) {
                clearTimeout(closeTimeout);
                userDropdown.classList.remove('open');
            }
        });
    }
});

// Toast notification
function showToast(message, type = 'default') {
    const toast = document.getElementById('toast');
    toast.textContent = '';
    const icon = document.createElement('span');
    icon.textContent = type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️';
    const text = document.createElement('span');
    text.textContent = message;
    toast.appendChild(icon);
    toast.appendChild(text);
    toast.className = 'toast ' + type + ' show';
    setTimeout(() => { toast.className = 'toast'; }, 3000);
}

// Add to cart
function addToCart(productId, btn) {
    btn.disabled = true;
    fetch('/hostel_cart/ajax/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=add&product_id=' + productId
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            // Update cart count badge
            const badge = document.querySelector('.cart-badge');
            if (badge) {
                badge.textContent = data.cart_count;
            } else {
                const cartBtn = document.querySelector('.cart-btn');
                if (cartBtn) {
                    const b = document.createElement('span');
                    b.className = 'cart-badge';
                    b.textContent = data.cart_count;
                    cartBtn.appendChild(b);
                }
            }
            // Replace add btn with qty controls
            if (data.qty >= 1) {
                const container = btn.parentElement;
                container.innerHTML = buildQtyControls(productId, data.qty);
            }
        } else {
            showToast(data.message || 'Error adding to cart', 'error');
        }
    })
    .catch(() => showToast('Network error', 'error'))
    .finally(() => { btn.disabled = false; });
}

function buildQtyControls(productId, qty) {
    return `<div class="qty-controls" id="qty-${productId}">
        <button class="qty-btn" onclick="updateQty(${productId}, -1)">−</button>
        <span class="qty-num" id="qnum-${productId}">${qty}</span>
        <button class="qty-btn" onclick="updateQty(${productId}, 1)">+</button>
    </div>`;
}

function updateQty(productId, delta) {
    fetch('/hostel_cart/ajax/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update&product_id=${productId}&delta=${delta}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const badge = document.querySelector('.cart-badge');
            if (badge) badge.textContent = data.cart_count;
            const qnum = document.getElementById('qnum-' + productId);
            if (data.qty <= 0) {
                const container = document.getElementById('qty-' + productId);
                if (container) {
                    container.outerHTML = `<button class="add-btn" onclick="addToCart(${productId}, this)"><i class="fas fa-plus"></i> Add</button>`;
                }
            } else if (qnum) {
                qnum.textContent = data.qty;
            }
            // Update cart page totals if on cart page
            if (typeof updateCartUI === 'function') updateCartUI(data);
        } else {
            showToast(data.message, 'error');
        }
    });
}

// Remove from cart
function removeFromCart(productId) {
    if (!confirm('Remove this item?')) return;
    fetch('/hostel_cart/ajax/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=remove&product_id=${productId}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Item removed', 'default');
            location.reload();
        }
    });
}

// Payment option toggle
document.querySelectorAll('.pay-opt').forEach(opt => {
    opt.addEventListener('click', () => {
        document.querySelectorAll('.pay-opt').forEach(o => o.classList.remove('active'));
        opt.classList.add('active');
        opt.querySelector('input').checked = true;
    });
});

// Home Page Offer Modal
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('offerModal');
    const closeBtn = document.getElementById('closeModal');
    // Basic home page detection
    const isHomePage = window.location.pathname.endsWith('/hostel_cart/') || 
                       window.location.pathname.endsWith('/index.php') || 
                       window.location.pathname === '/hostel_cart/';

    if (modal && closeBtn && isHomePage) {
        // Show after 1.5s delay if not shown this session
        if (!sessionStorage.getItem('offerShown')) {
            setTimeout(() => {
                modal.classList.add('show');
            }, 1500);
        }

        closeBtn.addEventListener('click', () => {
            modal.classList.remove('show');
            sessionStorage.setItem('offerShown', 'true');
        });

        // Close on clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('show');
                sessionStorage.setItem('offerShown', 'true');
            }
        });
    }
});

// ========== REVIEW / RATING SYSTEM ==========

const starLabels = ['', 'Terrible', 'Poor', 'Average', 'Good', 'Excellent!'];

function openReviewModal(productId, orderId, productName, icon) {
    document.getElementById('reviewProductId').value = productId;
    document.getElementById('reviewOrderId').value = orderId;
    document.getElementById('reviewProductName').textContent = productName;
    document.getElementById('reviewProductIcon').textContent = icon;
    document.getElementById('reviewRating').value = 0;
    document.getElementById('reviewText').value = '';
    document.getElementById('starLabel').textContent = 'Tap a star to rate';
    document.getElementById('reviewSubmitBtn').disabled = true;

    // Reset stars
    document.querySelectorAll('#starPicker i').forEach(s => {
        s.className = 'far fa-star';
        s.classList.remove('selected', 'hovered');
    });

    const modal = document.getElementById('reviewModal');
    modal.classList.add('show');
}

function closeReviewModal() {
    const modal = document.getElementById('reviewModal');
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.classList.remove('show');
        modal.style.opacity = '';
    }, 300);
}

// Star picker interactions
document.addEventListener('DOMContentLoaded', function() {
    const picker = document.getElementById('starPicker');
    if (!picker) return;

    const stars = picker.querySelectorAll('i');

    stars.forEach(star => {
        star.addEventListener('mouseenter', function() {
            const rating = parseInt(this.dataset.rating);
            stars.forEach(s => {
                const r = parseInt(s.dataset.rating);
                s.classList.toggle('hovered', r <= rating);
            });
            document.getElementById('starLabel').textContent = starLabels[rating];
        });

        star.addEventListener('click', function() {
            const rating = parseInt(this.dataset.rating);
            document.getElementById('reviewRating').value = rating;
            document.getElementById('reviewSubmitBtn').disabled = false;
            stars.forEach(s => {
                const r = parseInt(s.dataset.rating);
                if (r <= rating) {
                    s.className = 'fas fa-star selected';
                } else {
                    s.className = 'far fa-star';
                }
            });
            document.getElementById('starLabel').textContent = starLabels[rating] + ' - ' + rating + '/5';
        });
    });

    picker.addEventListener('mouseleave', function() {
        const selected = parseInt(document.getElementById('reviewRating').value);
        stars.forEach(s => {
            const r = parseInt(s.dataset.rating);
            s.classList.remove('hovered');
            if (selected > 0) {
                s.className = r <= selected ? 'fas fa-star selected' : 'far fa-star';
            }
        });
        document.getElementById('starLabel').textContent = selected > 0
            ? starLabels[selected] + ' - ' + selected + '/5'
            : 'Tap a star to rate';
    });

    // Close modal on overlay click
    const reviewModal = document.getElementById('reviewModal');
    if (reviewModal) {
        reviewModal.addEventListener('click', function(e) {
            if (e.target === this) closeReviewModal();
        });
    }
});

function submitReview() {
    const productId = document.getElementById('reviewProductId').value;
    const orderId = document.getElementById('reviewOrderId').value;
    const rating = document.getElementById('reviewRating').value;
    const reviewText = document.getElementById('reviewText').value;
    const btn = document.getElementById('reviewSubmitBtn');

    if (rating < 1) {
        showToast('Please select a rating', 'error');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

    fetch('/hostel_cart/ajax/review.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=submit&product_id=${productId}&order_id=${orderId}&rating=${rating}&review_text=${encodeURIComponent(reviewText)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            closeReviewModal();

            // Replace the "Rate" button with filled stars
            const rateButtons = document.querySelectorAll('.rate-btn');
            rateButtons.forEach(rBtn => {
                const onclickStr = rBtn.getAttribute('onclick') || '';
                if (onclickStr.includes(productId + ',') && onclickStr.includes(orderId + ',')) {
                    let starsHtml = '<span class="review-badge rated" title="Rated ' + rating + '/5">';
                    for (let i = 1; i <= 5; i++) {
                        starsHtml += i <= rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                    }
                    starsHtml += '</span>';
                    rBtn.outerHTML = starsHtml;
                }
            });
        } else {
            showToast(data.message || 'Failed to submit review', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Review';
        }
    })
    .catch(() => {
        showToast('Network error. Please try again.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Review';
    });
}
