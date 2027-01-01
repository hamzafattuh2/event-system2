const $ = id => document.getElementById(id)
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
    $('admin').hidden = !user?.is_admin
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
        for(const key of ['title','description','total_seats']) fields[key].value = event[key]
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
    current = event.id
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
    const receipt = await api('post/bookings','POST',{event_id:current,seat_id:selected})
    $('modal').close()
    $('notice').textContent = 'Booking #'+receipt.id+' confirmed · '+receipt.transaction_id
    await refresh()
}
async function refresh() {
    const events = await api('get/events')
    $('events').textContent = events.length?'':'No events scheduled yet.'
    for(const event of events) {
        const card = element('article','')
        const controls = element('div','','row')
        const book = action(event.available_seats?'Choose seat':'Sold out',()=>pick(event),'')
        book.disabled = !event.available_seats
        controls.append(element('small',event.available_seats+' of '+event.total_seats+' seats left'),book)
        if(user?.is_admin) controls.append(action('Edit',()=>edit(event)),action('Delete',async ()=>{
            if(!confirm('Delete this event and all its bookings?')) return
            await api('admin/events/'+event.id,'DELETE')
            await refresh()
        },'danger'))
        card.append(element('time',event.date+' UTC'),element('h2',event.title),element('p',event.description),controls)
        $('events').append(card)
    }
    if(user?.is_admin) {
        const bookings = await api('admin/bookings')
        $('history').textContent = bookings.length+' bookings'
        for(const b of bookings) $('history').append(element('p',[b.event.title,b.seat.seat_number,b.user.email,b.payment_status,b.transaction_id].join(' · ')))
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