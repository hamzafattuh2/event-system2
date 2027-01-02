<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Evento · Events</title>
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
nav.row{justify-content:start;padding-top:20px}nav small{margin-left:auto}nav [aria-pressed=false]{background:transparent;color:#125b53}
.alt{background:#e2f2eb;color:#12554b}.alt:hover,nav [aria-pressed=false]:hover{background:#c2e6d9;color:#103d39}
.danger{background:#d12738}.danger:hover{background:#ae1726}
#identity{font-weight:600}#wallet:not(:empty){border-radius:24px;padding:7px 14px;background:#ffedbe;color:#594007}
select{font:inherit;padding:10px;border-radius:8px}summary{cursor:pointer}details{margin:12px 0}
#tickets{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(445px,100%),1fr));gap:18px}
.ticket{display:grid;grid-template-columns:minmax(0,1fr) 150px;padding:0;overflow:hidden;background:#103e3e;color:white;box-shadow:0 6px 16px #11383212;border:0;margin:0}
.ticket>div{padding:22px;display:flex;flex-direction:column;align-items:start}
.ticket h2{line-height:1.15;overflow-wrap:anywhere;max-width:100%;margin:16px 0}
.ticket small,.ticket time{color:#c6eee1;font-size:14px}
.ticket b{background:#ffcb6b;color:#303521;padding:5px 12px;border-radius:8px;font-size:20px}
.ticket aside{background:white;color:#174e48;border-left:2px dashed #acc7bf;display:grid;place-content:center;text-align:center;font-size:13px;font-weight:600}
.ticket img{width:140px;max-width:100%}.ticket a{color:inherit}.ticket p{max-width:100%;margin:4px 0 20px}
.ticket footer{margin-top:auto;display:flex;gap:12px;align-items:center;flex-wrap:wrap}
@media(max-width:520px){body{padding:14px}.ticket{grid-template-columns:1fr}.ticket aside{border:0;border-top:2px dashed #acc7bf;padding:10px}.ticket img{width:175px}}
</style>
<header><strong>◩ Evento</strong><div class="row"><small id="wallet"></small><span id="identity"></span><button id="account">Sign in</button></div></header>
<nav class="row"><button id="browse" aria-pressed="true">Events</button><button id="mine" aria-pressed="false" hidden>My Bookings</button><small>Damascus · UTC+3</small></nav>
<h1 id="pageTitle">Find your next event</h1>
<section id="tickets" hidden></section>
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
<label>Location<input name="location" maxlength="255" placeholder="Venue, city" required></label>
<label>Ticket price in credits (0 for free)<input name="ticket_price" type="number" min="0" max="100000000" required></label>
<label>Date and time (Damascus, UTC+3)<input name="event_date" type="datetime-local" required></label>
<label>Seats<input name="total_seats" type="number" min="1" max="500" required></label>
<button>Save event</button>
</form>
<section id="picker"><small>Choose a seat · Gray seats are taken</small><div id="seats"></div>
<p id="cost"></p><details id="simulation"><summary>Simulate payment</summary><label>Outcome<select id="scenario"><option value="normal">Normal checkout</option><option value="decline">Declined payment</option><option value="timeout">Timeout after debit</option></select></label></details>
<button id="pay" disabled>Confirm</button></section>
<output id="error"></output>
</dialog>
<script src="/evento.js"></script>
</html>