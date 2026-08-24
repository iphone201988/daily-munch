<style>
    /* Navigation */
    header {
        background-color: transparent;
        padding: 20px 0;
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 100;
    }

    .nav-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .logo {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-mauve-taupe);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .nav-links {
        display: flex;
        gap: 20px;
        align-items: center;
    }

    .nav-links a {
        font-weight: 600;
        color: var(--color-mauve-taupe);
        transition: var(--transition);
    }

    .nav-links a:hover {
        color: var(--color-pink-lavender);
    }
    
    @media (max-width: 768px) {
        .nav-links {
            display: none; /* simple mobile fallback */
        }
    }
</style>

<header>
    <div class="container nav-container">
        <div class="logo">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            Munch-e-grams
        </div>
        <div class="nav-links">
            @if (Route::has('login'))
                @auth
                    <a href="{{ url('/home') }}">Home</a>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn">Sign Up</a>
                    @endif
                @endauth
            @endif
        </div>
    </div>
</header>
