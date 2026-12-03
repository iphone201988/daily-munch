<style>
    /* Footer */
    footer {
        background-color: var(--color-mauve-taupe);
        color: var(--color-magnolia);
        padding: 40px 0;
        text-align: center;
    }

    .footer-links {
        margin-top: 20px;
        display: flex;
        justify-content: center;
        gap: 20px;
    }

    .footer-links a {
        color: var(--color-pink-lavender);
        transition: var(--transition);
    }
    
    .footer-links a:hover {
        color: #fff;
    }
</style>

<footer>
    <div class="container">
        <div class="logo" style="justify-content: center; color: var(--color-magnolia); margin-bottom: 15px;">
            Munch-e-grams
        </div>
        <p>&copy; {{ date('Y') }} Munch-e-grams. All rights reserved.</p>
        <div class="footer-links">
            <a href="{{ url('/privacy-policy') }}">Privacy Policy</a>
            <a href="{{ url('/terms-and-conditions') }}">Terms of Service</a>
            <a href="{{ url('/support') }}">Support</a>
        </div>
    </div>
</footer>
