<div class="lang-switch" role="group" aria-label="Language">
    <form method="POST" action="{{ route('dashboard.locale') }}">
        @csrf
        <input type="hidden" name="locale" value="ar">
        <button type="submit" class="{{ app()->getLocale() === 'ar' ? 'active' : '' }}">العربية</button>
    </form>
    <form method="POST" action="{{ route('dashboard.locale') }}">
        @csrf
        <input type="hidden" name="locale" value="en">
        <button type="submit" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">English</button>
    </form>
</div>
