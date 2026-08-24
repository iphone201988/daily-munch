<style>
    /* Call to Action */
    .cta {
        padding: 100px 0;
        text-align: center;
        background-color: var(--color-languid-lavender);
    }

    .cta-title {
        font-size: 2.5rem;
        color: var(--color-mauve-taupe);
        margin-bottom: 20px;
    }
</style>

<section class="cta" id="join">
    <div class="container">
        <h2 class="cta-title">Ready to dive in?</h2>
        <p style="margin-bottom: 30px; color: #555;">Create your account today and start sharing.</p>
        @if (Route::has('register'))
            <a href="{{ route('register') }}" class="btn" style="font-size: 1.1rem; padding: 15px 40px;">Join Now</a>
        @else
            <a href="/register" class="btn" style="font-size: 1.1rem; padding: 15px 40px;">Join Now</a>
        @endif
    </div>
</section>
