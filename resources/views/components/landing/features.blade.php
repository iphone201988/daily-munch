<style>
    /* Features Section */
    .features {
        padding: 100px 0;
        background-color: #fff;
    }

    .section-title {
        text-align: center;
        font-size: 2.5rem;
        color: var(--color-mauve-taupe);
        margin-bottom: 60px;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 40px;
    }

    .feature-card {
        background-color: var(--color-magnolia);
        padding: 40px 30px;
        border-radius: var(--border-radius);
        text-align: center;
        transition: var(--transition);
    }

    .feature-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--box-shadow);
        background-color: var(--color-languid-lavender);
    }

    .feature-icon {
        font-size: 3rem;
        color: var(--color-mauve-taupe);
        margin-bottom: 20px;
    }

    .feature-title {
        font-size: 1.5rem;
        margin-bottom: 15px;
        color: var(--color-mauve-taupe);
    }

    .feature-desc {
        color: #666;
    }
</style>

<section class="features">
    <div class="container">
        <h2 class="section-title">Why Munch-e-grams?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📸</div>
                <h3 class="feature-title">Share Moments</h3>
                <p class="feature-desc">Snap and share your latest culinary creations with a community that appreciates good food.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">❤️</div>
                <h3 class="feature-title">Connect & Engage</h3>
                <p class="feature-desc">Like, comment, and connect with fellow food enthusiasts. Build your foodie network.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🥗</div>
                <h3 class="feature-title">Discover Recipes</h3>
                <p class="feature-desc">Find inspiration for your next meal from thousands of user-submitted posts and recipes.</p>
            </div>
        </div>
    </div>
</section>
