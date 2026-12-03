<x-landing.layout title="Terms & Conditions - Munch-a-Gram">
    <x-landing.header />

    <main style="max-width: 860px; margin: 3rem auto; padding: 2.5rem 1.75rem; background: #ffffff; border-radius: 16px; box-shadow: var(--box-shadow);">
        <h1 style="color: var(--color-mauve-taupe); margin-top: 0;">Terms &amp; Conditions</h1>
        <p style="color: #6b5b63; font-size: 0.95rem;">Last updated: {{ date('F Y') }}</p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 2rem;">1. Acceptance of Terms</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            By creating an account or using Munch-a-Gram, you agree to these Terms &amp; Conditions.
        </p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 1.5rem;">2. User Content &amp; Conduct</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            You are responsible for the photos, videos, and text you post. You agree not to upload unlawful, abusive, or infringing content.
        </p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 1.5rem;">3. Account Termination</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            We reserve the right to suspend or remove accounts that violate these terms. You may also delete your account at any time from the app.
        </p>

        <h2 style="color: #2d1f26; font-size: 1.2rem; margin-top: 1.5rem;">4. Contact</h2>
        <p style="color: #4a3d43; line-height: 1.7;">
            Need help? Visit our <a href="{{ url('/support') }}" style="color: var(--color-mauve-taupe);">Support page</a>.
        </p>
    </main>

    <x-landing.footer />
</x-landing.layout>
