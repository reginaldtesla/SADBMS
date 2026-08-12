@php
    $googleLabel = $googleLabel ?? 'Continue with Google';
@endphp
<a href="{{ route('google.redirect') }}" class="google-auth-btn">
    <svg class="google-auth-icon" viewBox="0 0 24 24" aria-hidden="true">
        <path fill="#4285F4" d="M23.49 12.27c0-.82-.07-1.64-.23-2.43H12v4.6h6.46a5.52 5.52 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.55-5.17 3.55-8.8z"/>
        <path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.95-2.93l-3.88-3c-1.08.74-2.47 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.28v3.09A12 12 0 0 0 12 24z"/>
        <path fill="#FBBC05" d="M5.27 14.27A7.2 7.2 0 0 1 4.89 12c0-.79.14-1.55.38-2.27V6.64H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.36l3.99-3.09z"/>
        <path fill="#EA4335" d="M12 4.75c1.76 0 3.35.6 4.6 1.8l3.44-3.44C17.95 1.14 15.23 0 12 0 7.31 0 3.23 2.69 1.28 6.64l3.99 3.09C6.22 6.86 8.87 4.75 12 4.75z"/>
    </svg>
    <span>{{ $googleLabel }}</span>
</a>
