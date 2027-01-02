const $ = id => document.getElementById(id)
let personal = false
const credits = n => Number(n).toLocaleString('en-US')+' credits'
const instant = date => new Date(date.replace(' ','T')+'+03:00')
const when = date => instant(date).toLocaleString('en-US',{timeZone:'Asia/Damascus',month:'short',day:'numeric',year:'numeric',hour:'numeric',minute:'2-digit',hour12:true})
function view(mine) {
    personal = mine
    $('tickets').hidden = !mine
    $('events').hidden = mine
    $('admin').hidden = mine || !user?.is_admin
    $('pageTitle').textContent = mine?'My Bookings':'Find your next event'
    $('browse').setAttribute('aria-pressed',String(!mine))
    $('mine').setAttribute('aria-pressed',String(mine))
}
$('mine').onclick = () => { view(true); refresh() }
$('browse').onclick = () => { view(false); refresh() }
function renderTickets(data) {
    user.balance = Number(data.balance)
    $('wallet').textContent = credits(user.balance)
    $('tickets').textContent = data.tickets.length?'':'No tickets yet. Choose an event to reserve your first seat.'
    for(const ticket of data.tickets) {
        const card = element('article','','ticket')
        const info = element('div','')
        const stub = element('aside','')
        const image = element('img','')
        image.src = ticket.qr
        image.alt = 'QR code for booking #'+ticket.id
        const link = element('a','Download QR')
        link.href = ticket.qr
        link.download = 'Evento-'+ticket.id+'.svg'
        stub.append(image,link)
        const footer = element('footer','')
        footer.append(element('b','Seat '+ticket.seat.seat_number),element('small',credits(ticket.amount_paid)))
        info.append(element('small','✓ CONFIRMED   ·   #'+ticket.id), element('h2',ticket.event.title),
            element('time',when(ticket.event.event_date)),element('p',ticket.event.location),footer)
        card.append(info,stub)
        $('tickets').append(card)
    }
}
let token = sessionStorage.getItem('token'), user, editing, selected, current
async function api(path, method='GET', body) {
    const headers = {Accept:'application/json','Content-Type':'application/json'}
    if(token) headers.Authorization = 'Bearer '+token
    const response = await fetch('/api/'+path,{method,headers,body:JSON.stringify(body)})
    if(response.status === 401 && token) session(null)
    if(response.status >= 500) throw Error('Service unavailable. Check the database connection.')
    const result = await response.json()
    if(!response.ok) throw Error(result.message || 'Request failed')
    return result.data
}
function session(data) {
    user = data?.user
    token = data?.access_token
    if(token) sessionStorage.setItem('token',token)
    else sessionStorage.removeItem('token')
    $('account').textContent = user ? 'Sign out' : 'Sign in'
    $('identity').textContent = user?.name || ''
    $('mine').hidden = !user
    $('tickets').replaceChildren()
    $('wallet').textContent = ''
    view(false)
    $('history').replaceChildren()
    $('events').replaceChildren()
}
function element(tag,text,style='') {
    const item = document.createElement(tag)
    item.textContent = text
    item.className = style
    return item
}
function action(text,fn,style='alt') {
    const button = element('button',text,style)
    button.onclick = fn
    return button
}
function show(id,title) {
    for(const panel of ['auth','editor','picker']) $(panel).hidden = panel !== id
    $('heading').textContent = title
    $('error').textContent = ''
    $('modal').showModal()
}
window.onunhandledrejection = e => {
    $($('modal').open?'error':'notice').textContent = e.reason.message
}
$('closeModal').onclick = () => $('modal').close()
function auth(register=false) {
    $('nameField').hidden = $('confirmField').hidden = !register
    $('auth').elements.name.required = $('auth').elements.password_confirmation.required = register
    $('toggle').textContent = register?'Already registered? Sign in':'Create account'
    $('submitAuth').textContent = register?'Create account':'Sign in'
    show('auth',$('submitAuth').textContent)
}
$('toggle').onclick = () => auth($('nameField').hidden)
$('account').onclick = async () => {
    if(!user) return auth()
    await api('logout','POST')
    session(null)
    $('notice').textContent = ''
    await refresh()
}
$('auth').onsubmit = async e => {
    e.preventDefault()
    session(await api($('nameField').hidden?'login':'register','POST',Object.fromEntries(new FormData(e.target))))
    e.target.reset()
    $('modal').close()
    await refresh()
}
function edit(event) {
    editing = event?.id
    $('editor').reset()
    if(event) {
        const fields = $('editor').elements
        for(const key of ['title','description','total_seats','location','ticket_price']) fields[key].value = event[key]
        fields.event_date.value = event.date.replace(' ','T').slice(0,16)
    }
    show('editor',event?'Edit event':'Create event')
}
$('add').onclick = () => edit()
$('editor').onsubmit = async e => {
    e.preventDefault()
    const data = Object.fromEntries(new FormData(e.target))
    data.event_date = data.event_date.replace('T',' ')+':00'
    await api('admin/events'+(editing?'/'+editing:''),editing?'PUT':'POST',data)
    $('modal').close()
    await refresh()
}
async function pick(event) {
    if(!user) return auth()
    const seats = await api('events/'+event.id+'/seats')
    current = event
    $('scenario').value = 'normal'
    $('simulation').hidden = !event.ticket_price
    $('cost').textContent = when(event.date)+' · '+event.location+' · Wallet: '+credits(user.balance)
    $('pay').textContent = event.ticket_price?'Pay '+credits(event.ticket_price):'Confirm free ticket'
    $('pay').disabled = true
    $('seats').replaceChildren()
    for(const seat of seats) {
        const button = action(seat.seat_number,()=>{
            selected = seat.id
            for(const b of $('seats').children) b.setAttribute('aria-pressed',String(b===button))
            $('pay').disabled = false
        })
        button.disabled = !!seat.is_booked
        $('seats').append(button)
    }
    show('picker',event.title)
}
$('pay').onclick = async () => {
    $('pay').disabled = true
    $('error').textContent = ''
    let receipt
    try {
        receipt = await api('post/bookings','POST',{event_id:current.id,seat_id:selected,expected_price:current.ticket_price,scenario:$('scenario').value})
    } catch (error) {
        $('error').textContent = error.message
        $('pay').disabled = false
        await refresh()
        return
    }
    $('modal').close()
    $('notice').textContent = 'Booking #'+receipt.id+' confirmed.'
    view(true)
    await refresh()
}
async function refresh() {
    const active = token
    const [events,data] = await Promise.all([api('get/events'),user?api('my-bookings'):null])
    if(active!==token) return
    if(data) renderTickets(data)
    $('events').textContent = events.length?'':'No events scheduled yet.'
    for(const event of events) {
        const card = element('article','')
        const controls = element('div','','row')
        const book = action(event.available_seats?'Choose seat':'Sold out',()=>pick(event),'')
        book.disabled = !event.available_seats
        if(instant(event.date)<=new Date()) {
            book.disabled = true
            book.textContent = 'Booking closed'
        }
        controls.append(element('small',event.available_seats+' of '+event.total_seats+' seats left'),book)
        if(user?.is_admin) controls.append(action('Edit',()=>edit(event)),action('Delete',async ()=>{
            if(!confirm('Delete this event and refund all paid bookings?')) return
            await api('admin/events/'+event.id,'DELETE')
            await refresh()
        },'danger'))
        card.append(element('time',when(event.date)),element('h2',event.title),element('small',event.location+' · '+(event.ticket_price?credits(event.ticket_price):'Free')),element('p',event.description),controls)
        $('events').append(card)
    }
    if(user?.is_admin) {
        const bookings = await api('admin/bookings')
        $('history').textContent = bookings.length+' bookings'
        for(const b of bookings) $('history').append(element('p',[b.event.title,b.seat.seat_number,b.user.email,credits(b.amount_paid),b.payment_status,b.transaction_id].join(' · ')))
    }
}
async function init() {
    if(token) {
        try { session({user:await api('profile'),access_token:token}) }
        catch(error) { if(token) throw error }
    }
    await refresh()
}
init()