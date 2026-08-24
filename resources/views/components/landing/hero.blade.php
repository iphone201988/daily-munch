<style>
    /* Hero Section */
    .hero {
        padding: 150px 0 100px;
        background: linear-gradient(135deg, var(--color-magnolia) 0%, var(--color-languid-lavender) 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
    }

    .hero-content {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 50px;
    }

    .hero-text {
        flex: 1;
    }

    .hero-title {
        font-size: 3.5rem;
        font-weight: 700;
        color: var(--color-mauve-taupe);
        margin-bottom: 20px;
        line-height: 1.2;
    }

    .hero-subtitle {
        font-size: 1.2rem;
        color: #555;
        margin-bottom: 30px;
    }

    .hero-image {
        flex: 1;
        display: flex;
        justify-content: flex-end;
        position: relative;
    }

    .hero-image img {
        max-width: 100%;
        height: auto;
        border-radius: var(--border-radius);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        animation: float 6s ease-in-out infinite;
    }

    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-15px); }
        100% { transform: translateY(0px); }
    }

    @media (max-width: 768px) {
        .hero-content {
            flex-direction: column;
            text-align: center;
            padding-top: 50px;
        }
        .hero-image {
            justify-content: center;
            margin-top: 40px;
        }
        .hero-title {
            font-size: 2.5rem;
        }
    }
</style>

<section class="hero">
    <div class="container hero-content">
        <div class="hero-text">
            <h1 class="hero-title">Share Your Culinary Journey</h1>
            <p class="hero-subtitle">Join the ultimate community for food lovers. Discover new recipes, share your favorite meals, and connect with foodies worldwide.</p>
            <a href="#join" class="btn" style="font-size: 1.1rem; padding: 15px 30px;">Get Started</a>
        </div>
        <div class="hero-image">
            <img src="{{ asset('images/hero_food_bowl.png') }}" alt="Delicious Food Bowl">
        </div>
    </div>
</section>
