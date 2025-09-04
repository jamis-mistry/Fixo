<div class="splash-screen" id="splash-screen">
    <div class="splash-logo">
        <i class="fas fa-wrench"></i> fix<span>O</span>
    </div>
    <div class="loader"></div>
</div>

<script>
    window.addEventListener('load', () => {
        const splashScreen = document.getElementById('splash-screen');
        const content = document.body; // Adjust selector based on page content

        setTimeout(() => {
            splashScreen.classList.add('hidden');
            content.style.display = 'block'; // Ensure content is visible

            setTimeout(() => {
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                    window.location.href = 'customer_dashboard.php';
                <?php elseif (isset($_SESSION['user_id']) && $_SESSION['role'] === 'provider'): ?>
                    window.location.href = 'provider_panel.php';
                <?php else: ?>
                    // No redirect for guests
                <?php endif; ?>
            }, 500);
        }, 2000);
    });
</script>

<style>
    .splash-screen {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #ff4d94 0%, #ff6f91 100%);
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: column;
        z-index: 2000;
        transition: opacity 0.5s ease;
    }
    .splash-screen.hidden {
        opacity: 0;
        visibility: hidden;
    }
    .splash-logo {
        font-size: 4rem;
        color: white;
        margin-bottom: 20px;
        animation: pulse 1.5s infinite;
    }
    .splash-logo i {
        margin-right: 10px;
    }
    .loader {
        border: 8px solid #f3f3f3;
        border-top: 8px solid #ffffff;
        border-radius: 50%;
        width: 50px;
        height: 50px;
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    body {
        display: none; /* Hide content until splash fades */
    }
</style>