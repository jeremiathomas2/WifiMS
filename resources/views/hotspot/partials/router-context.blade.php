{{--
  RouterOS substitutions. These values are filled in by the hotspot server
  when it serves login.html, then posted back to Laravel with the form so the
  app can return credentials to the correct router and original destination.
--}}
<input type="hidden" name="login_url" value="$(link-login-only)">
<input type="hidden" name="dst" value="$(link-orig)">
<input type="hidden" name="popup" value="$(popup)">
<input type="hidden" name="mac" value="$(mac)">
<input type="hidden" name="ip" value="$(ip)">
<input type="hidden" name="ssid" value="$(ssid-name)">
