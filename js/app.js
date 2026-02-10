document.getElementById('login-button').onclick = login;
document.getElementById('show-register-button').onclick = () => setAuthenticationUI(true);
document.getElementById('register-button').onclick = register;
document.getElementById('show-login-button').onclick = () => setAuthenticationUI(false);
document.getElementById('logout-button').onclick = logout;
document.getElementById('prev-month-button').onclick = () => setCurrentMonth(-1);
document.getElementById('next-month-button').onclick = () => setCurrentMonth(1);
document.getElementById('new-event-button').onclick = () => showEventModal(null);
document.getElementById('close-event-modal').onclick = () => hide('calendar-event-modal');
document.getElementById('save-event-button').onclick = () => saveEvent();
document.getElementById('delete-event-button').onclick = () => deleteEvent();
document.getElementById('event-type-input').onchange = () => updateEventModal();
document.getElementById('event-add-guest-button').onclick = addGuest;

var user = null;

/*
 * HELPER FUNCTIONS
 */
async function apiCall(endpoint, method = 'GET', data = {}) {
    let body = method === 'GET' ? null : JSON.stringify(data);
    let resp = await fetch('/api' + endpoint, { 
        method: method,
        headers: {
            'Content-Type': 'application/json'
        },
        body: body
    });

    if(resp.status === 401) {
        setAuthenticatedUI(false);
        throw new Error('Utente non autenticato');
    }

    if(resp.status >= 400 && resp.status < 500) {
        let errorData = await resp.json();
        throw new Error(errorData.message || 'Errore nella richiesta');
    }

    if(resp.status !== 200) {
        try {
            let errorData = await resp.json();
            alert('Errore del server: ' + (errorData.message || resp.status));
            throw new Error('Chiamata API fallita: ' + (errorData.message || resp.status));
        } catch {
            alert('Errore del server: ' + resp.status);
            throw new Error('Chiamata API fallita con stato ' + resp.status);
        }
    }

    let respData = await resp.json();
    return respData;
}

function show(id) {
    document.getElementById(id).style.display = 'block';
}

function hide(id) {
    document.getElementById(id).style.display = 'none';
}

Date.prototype.addDays = function (d) {
    this.setDate(this.getDate() + d);
    return this;
}

Date.prototype.subDays = function (d) {
    this.setDate(this.getDate() - d);
    return this;
}

/* 
 * AUTHENTICATION FUNCTIONS
 */
function login() {
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;

    apiCall('/auth/login.php', 'POST', { email: email, password: password })
        .then(data => {
            if(data.status == "success") {
                setAuthenticatedUI(true, data.data.name);
                user = data.data;
            } else {
                alert('Login failed: ' + data.message);
                document.getElementById('password').value = '';
            }
        })
        .catch(error => {
            console.error('Error fetching data:', error);
        });
}

function checkAccount() {
    apiCall('/auth/account.php')
        .then(data => {
            if(data.status === "success") {
                setAuthenticatedUI(true, data.user.name);
                user = data.user;
            }
        });
}

checkAccount();

function logout() {
    apiCall('/auth/logout.php', 'POST')
        .then(data => {
            if(data.status == "success") {
                setAuthenticatedUI(false);
                user = null;
            } else {
                alert('Logout failed: ' + data.message);
            }
        });
};

function register() {
    const name = document.getElementById('reg-name').value;
    const surname = document.getElementById('reg-surname').value;
    const email = document.getElementById('reg-email').value;
    const password = document.getElementById('reg-password').value;
    const phone = document.getElementById('reg-phone').value;

    apiCall('/auth/signup.php', 'POST', { name: name, surname: surname, email: email, phone: phone, password: password })
        .then(data => {
            if(data.status == "success") {
                alert('Registration successful! You can now log in.');
                document.getElementById('registration-form').reset();
            }
        })
        .catch(error => {
            alert('Error fetching data: ' + error);
        });
}

function setAuthenticatedUI(isAuthenticated, name = ''  ) {
    if(isAuthenticated) {
        document.getElementById('username').textContent = name;
        document.getElementById('login-form').style.display = 'none';
        document.getElementById('registration-form').style.display = 'none';
        document.getElementById('authenticated').style.display = 'block';
        document.getElementById('password').value = '';
        setCurrentMonth(0);
    } else {
        setAuthenticationUI(false);
        document.getElementById('authenticated').style.display = 'none';
    }
}

function setAuthenticationUI(registration) {
    if(registration) {
        document.getElementById('login-form').style.display = 'none';
        document.getElementById('registration-form').style.display = 'flex';
    } else {
        document.getElementById('login-form').style.display = 'flex';
        document.getElementById('registration-form').style.display = 'none';
    }
}


/*
 * CALENDAR FUNCTIONS
 */
var currentDate = new Date();

function setCurrentMonth(offset) {
    currentDate.setMonth(currentDate.getMonth() + offset);
    renderCalendar(currentDate.getFullYear(), currentDate.getMonth() + 1);
    document.getElementById('calendar-current-month').innerText = currentDate.toLocaleString('it-IT', { month: 'long', year: 'numeric' });
}

function renderCalendar(year, month) {
    const calendarDiv = document.getElementById('calendar');
    calendarDiv.innerHTML = '';
    let date = new Date(year, month - 1, 1);

    let dayOfWeek = date.getDay() - 1; // 0 (Sun) to 6 (Sat)
    if(dayOfWeek < 0) dayOfWeek = 6; // Adjust for Sunday
    
    let monthLength = new Date(year, month, 0).getDate();

    let printedCells = dayOfWeek;

    for(let i = 0; i < 7; i++) {
        let headerDiv = document.createElement('div');
        headerDiv.className = 'calendar-header';
        headerDiv.innerText = ['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'][i];
        calendarDiv.appendChild(headerDiv);
    }

    // Print previous month's trailing days
    let prevMonth = month - 1 === 0 ? 12 : month - 1;
    for(let i = 0; i < dayOfWeek; i++) {
        calendarDiv.appendChild(getDayDiv(prevMonth, new Date(year, month - 1, 0).getDate() - dayOfWeek + i + 1, true));
    }

    // Print current month's days
    for(let i = 1; i <= monthLength; i++) {
        calendarDiv.appendChild(getDayDiv(month, i));
        printedCells++;
    }

    // Print next month's leading days
    let nextMonth = (month % 12) + 1;
    for(let i = 0; i + printedCells < 42; i++) {
        calendarDiv.appendChild(getDayDiv(nextMonth, i + 1, true));
    }

    fetchEvents(year, month);
}

function getDayDiv(month, day, foreign = false) {
    let dayDiv = document.createElement('div');
    dayDiv.className = 'calendar-cell' + (foreign ? ' calendar-cell-foreign' : '');
    dayDiv.id = `day-${month}-${day}`;
    dayDiv.innerHTML = '<div class="calendar-cell-day">' + (day) + '</div>';
    dayDiv.onclick = (e) => {
        showEventModal(null);
        document.getElementById('event-date-start-input').value = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}T09:00`;
    }
    return dayDiv;
}

function fetchEvents(year, month) {
    let start_date = new Date(year, month - 1, 1).subDays(7);
    let end_date = new Date(year, month - 1, 1).addDays(40);

    apiCall(`/agenda/events.php?start_date=${start_date.toISOString().split('T')[0]}&end_date=${end_date.toISOString().split('T')[0]}`).then(data => {
        if(data.status === "success") {
            data.data.forEach(event => {
                let eventDate = new Date(event.start_datetime);
                const dayDiv = document.getElementById(`day-${eventDate.getMonth() + 1}-${eventDate.getDate()}`);
                if(dayDiv !== null) {
                    const eventDiv = document.createElement('div');

                    eventDiv.className = 'calendar-event';
                    eventDiv.innerText = event.description;
                    eventDiv.id = `${event.id}`;
                    eventDiv.onclick = (e) => {
                        e.stopPropagation();
                        showEventModal(event.id);
                    }

                    dayDiv.appendChild(eventDiv);
                }
            });
        }
    });
}

/*
 * EVENT FUNCTIONS
 */
function showEventModal(eventId) {
    resetEventModal();
    document.getElementById('event-id-input').value = eventId;

    document.getElementById('event-modal-title').innerText = (eventId ? 'Modifica Evento' : 'Nuovo Evento');

    document.getElementById('event-modal-alert').style.display = 'none';
    document.querySelectorAll('#event-form .form-input, #event-form .guest-remove').forEach(input => input.disabled = false);
    document.querySelectorAll('#event-form button').forEach(button => button.style.display = 'block');

    if(eventId) {
        let type = eventId[0] == 'r' ? 'reminder' : 'appointment';
        document.getElementById('event-type-input').value = type;
        updateEventModal();

        apiCall(`/agenda/${type}s.php?id=${eventId.substring(1)}`).then(data => {
            if(data.status !== "success") return;

            let event = data.data;

            document.getElementById('event-description-input').value = event.description;

            if(type === 'reminder') {
                document.getElementById('event-date-start-input').value = event.datetime.slice(0,16);
                document.getElementById('event-recurrency-input').value = event.recurrency ?? 0;
            } else {
                document.getElementById('event-date-start-input').value = event.start_datetime.slice(0,16);
                document.getElementById('event-date-end-input').value = event.end_datetime.slice(0,16);
                document.getElementById('event-guests-serialized').value = JSON.stringify(event.guests.map(g => g.id));
                event.guests.forEach(g => _addGuestCard(g));


                document.querySelectorAll('#event-form .form-input, #event-form .guest-remove').forEach(input => input.disabled = !event.can_edit);
                document.querySelectorAll('#event-form button').forEach(button => button.style.display = event.can_edit ? 'block' : 'none');

                if(!event.can_edit) {
                    document.getElementById('event-modal-alert').style.display = 'block';
                    document.getElementById('event-modal-alert').innerText = 'Non hai i permessi per modificare questo evento';
                } else {
                    document.getElementById('event-modal-alert').style.display = 'none';
                }
            }
        });
    }

    if(!eventId) {
        document.getElementById('delete-event-button').style.display = 'none';
    }

    show('calendar-event-modal');
}

function updateEventModal() {
    let type = document.getElementById('event-type-input').value;
    if(type === 'reminder') {
        document.getElementById('event-modal-reminder').style.display = 'block';
        document.getElementById('event-modal-appointment').style.display = 'none';
    } else {
        document.getElementById('event-modal-appointment').style.display = 'block';
        document.getElementById('event-modal-reminder').style.display = 'none';
    }
}
updateEventModal();

function resetEventModal() {
    document.getElementById('event-id-input').value = '';
    document.getElementById('event-description-input').value = '';
    document.getElementById('event-date-start-input').value = '';
    document.getElementById('event-date-end-input').value = '';
    document.getElementById('event-recurrency-input').value = '0';
    document.getElementById('event-guests-serialized').value = '[]';
    document.getElementById('event-guests-list').innerHTML = '';
    document.getElementById('event-guest-email-input').value = '';
}

function addGuest() {
    let guestList = JSON.parse(document.getElementById('event-guests-serialized').value);
    let guestEmail = document.getElementById('event-guest-email-input').value;

    if(!guestEmail) return;

    if(guestEmail == user.email) {
        alert('Non puoi invitare te stesso');
        return;
    }

    apiCall(`/agenda/users.php?email=${guestEmail}`).then(data => {
        if(guestList.includes(data.data.id)) {
            alert('Utente già invitato');
            return;
        }

        guestList.push(data.data.id);
        document.getElementById('event-guests-serialized').value = JSON.stringify(guestList);

        _addGuestCard(data.data);
    }).catch(error => {
        alert('Errore: ' + error);
    });
}

function removeGuest(guestId) {
    let guestList = JSON.parse(document.getElementById('event-guests-serialized').value);
    guestList = guestList.filter(id => id !== guestId);
    document.getElementById('event-guests-serialized').value = JSON.stringify(guestList);
    document.getElementById(`guest-remove-${guestId}`).parentElement.remove();
}

function _addGuestCard(guest) {
    document.getElementById('event-guests-list').innerHTML += `<div class="guest-item"><div class="guest-meta"><span class="guest-name">${guest.name} ${guest.surname}</span><span class="guest-email">${guest.email}</span></div><button type="button" id="guest-remove-${guest.id}" class="guest-remove" aria-label="Rimuovi invitato">&times;</button></div>`;
    document.getElementById(`guest-remove-${guest.id}`).onclick = () => removeGuest(guest.id);
}

function saveEvent() {
    let eventId = document.getElementById('event-id-input').value.substring(1);
    let type = document.getElementById('event-type-input').value;

    let method = eventId ? 'PUT' : 'POST';

    let data;

    if(type == 'appointment') {
        data = {
            id: eventId,
            description: document.getElementById('event-description-input').value,
            start_datetime: document.getElementById('event-date-start-input').value,
            end_datetime: document.getElementById('event-date-end-input').value,
            venue: '',
            guests: JSON.parse(document.getElementById('event-guests-serialized').value)
        }
    } else {
        data = {
            id: eventId,
            description: document.getElementById('event-description-input').value,
            datetime: document.getElementById('event-date-start-input').value,
            recurrency: document.getElementById('event-recurrency-input').value
        }
    }

    apiCall(`/agenda/${type}s.php`, method, data).then(data => {
        if(data.status === "success") {
            hide('calendar-event-modal');
            setCurrentMonth(0);
        } else {
            alert('Error saving event: ' + data.message);
        }
    }).catch(error => {
        alert('Errore: ' + error);
    });
}

function deleteEvent() {
    let eventId = document.getElementById('event-id-input').value.substring(1);
    let type = document.getElementById('event-type-input').value;

    if(!confirm('Sei sicuro di voler eliminare questo evento?')) return;

    apiCall(`/agenda/${type}s.php?id=${eventId}`, 'DELETE').then(data => {
        if(data.status === "success") {
            hide('calendar-event-modal');
            setCurrentMonth(0);
        } else {
            alert('Error deleting event: ' + data.message);
        }
    }).catch(error => {
        alert('Errore: ' + error);
    });
}