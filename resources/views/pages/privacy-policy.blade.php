<x-landing.layout title="Privacy Policy - Munch-a-Gram">
    <x-landing.header />

    <main style="max-width: 860px; margin: 3rem auto; padding: 2.5rem 1.75rem; background: #ffffff; border-radius: 16px; box-shadow: var(--box-shadow);">
        <h1 style="color: var(--color-mauve-taupe); margin-top: 0;">Privacy Policy</h1>
        <p style="color: #6b5b63; font-size: 0.95rem;">Last updated: {{ date('F Y') }}</p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 2rem;">1. Information We Collect</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            Munch-a-Gram collects only the information you provide when creating an account and using the app, including your name, username, email address, profile photo, and food/mood posts.
        </p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 1.5rem;">2. How We Use Your Information</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            Your information is used to operate your account, display your posts according to your privacy settings, send account verification or notification emails, and improve app reliability.
        </p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 1.5rem;">3. Privacy Controls &amp; Account Deletion</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            You can switch your account to private, control comment/like permissions, or delete your account at any time from the Settings screen inside the app.
        </p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 1.5rem;">4. Contact Us</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            For privacy questions or data deletion requests, please visit our <a href="{{ url('/support') }}" style="color: var(--color-mauve-taupe);">Support page</a>.
        </p>
    </main>

    <x-landing.footer />
</x-landing.layout>
