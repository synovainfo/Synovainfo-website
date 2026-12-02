{{-- Spam trap: hidden from people and screen readers; bots tend to fill it. --}}
<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
    <label for="{{ \App\Support\FormGuard::HONEYPOT }}">Leave this field empty</label>
    <input type="text" name="{{ \App\Support\FormGuard::HONEYPOT }}" id="{{ \App\Support\FormGuard::HONEYPOT }}" value="" tabindex="-1" autocomplete="off">
</div>
