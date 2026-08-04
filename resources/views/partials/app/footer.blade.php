<footer class="footer">
    <div class="footer-text">© 2026 OnLink Net - WiFi Subscription Management System · Mwanza, Tanzania</div>
    <div class="footer-links">
        <a href="{{ route('reports.index') }}">Reports</a>
        <a href="{{ route('settings.general') }}">Settings</a>
        <form method="POST" action="{{ route('logout') }}" class="footer-inline-form">
            @csrf
            <button type="submit" class="footer-link-button">Logout</button>
        </form>
    </div>
</footer>
