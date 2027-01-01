<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Seatbook · Events</title>
<style>
*{box-sizing:border-box}body{margin:auto;max-width:1080px;padding:24px;background:#f6f5ef;color:#172e32;font:16px/1.5 system-ui}
header,.row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
header{border-bottom:1px solid #ccd4cf;padding-bottom:18px}strong{font-size:24px;letter-spacing:-1px}
h1{font-size:clamp(36px,6vw,64px);letter-spacing:-.05em;line-height:1.05;margin:36px 0 24px}
button,input,textarea{font:inherit;padding:10px 14px;border:1px solid #ccd4cf;border-radius:9px;max-width:100%}
button{background:#115f54;color:white;border:0;cursor:pointer;font-weight:600}button:hover{background:#193b40}button:disabled{background:#ddd;color:#666;cursor:default}
.alt{background:#d9ebe4;color:#164b41}.danger{background:#943833}
article,dialog,section.panel{background:white;border:1px solid #dfe2dc;border-radius:18px;padding:22px;margin-bottom:16px}
dialog{margin:auto;width:min(520px,94vw);color:inherit}dialog::backdrop{background:#102c32aa}
form,label{display:grid;gap:8px}form{gap:16px}input,textarea{width:100%}h2,p{margin:8px 0 16px}p{overflow-wrap:anywhere}
time,small{color:#17665b;font-weight:600}#seats{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0}
#seats button[aria-pressed=true]{background:#ffbc54;color:#172e32}
[hidden]{display:none!important}output{display:block;color:#90392b;overflow-wrap:anywhere}#notice{color:#115f54;font-weight:bold}
</style>
<header><strong>◩ Seatbook</strong><div class="row"><span id="identity"></span><button id="account">Sign in</button></div></header>
<h1>Find your next event</h1>
<output id="notice"></output>
<section class="panel" id="admin" hidden>
<div class="row"><h2>Admin dashboard</h2><button id="add">Create event</button></div>
<details><summary>Booking history</summary><div id="history"></div></details>
</section>
<main id="events">Loading events…</main>
<dialog id="modal">
<div class="row"><h2 id="heading"></h2><button class="alt" id="closeModal" aria-label="Close">×</button></div>
<form id="auth">
<label hidden id="nameField">Name<input name="name" autocomplete="name"></label>
<label>Email<input name="email" type="email" autocomplete="email" required></label>
<label>Password<input type="password" name="password" minlength="8" required></label>
<label hidden id="confirmField">Confirm password<input type="password" name="password_confirmation"></label>
<button id="submitAuth">Sign in</button><button type="button" class="alt" id="toggle">Create account</button>
</form>
<form id="editor">
<label>Title<input name="title" maxlength="255" required></label>
<label>Description<textarea name="description" required></textarea></label>
<label>Date and time (UTC)<input name="event_date" type="datetime-local" required></label>
<label>Seats<input name="total_seats" type="number" min="1" max="500" required></label>
<button>Save event</button>
</form>
<section id="picker"><small>Choose a seat · Gray seats are taken</small><div id="seats"></div>
<button id="pay" disabled>Confirm & pay 100 (mock)</button></section>
<output id="error"></output>
</dialog>
<script src="/seatbook.js"></script>
</html>