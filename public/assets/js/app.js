document.addEventListener('DOMContentLoaded', () => {
    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[char]));

    // Day 9 pattern: dashboard values refresh asynchronously; server values remain as fallback.
    const stats = document.querySelector('#home-stats');
    if (stats) {
        fetch(stats.dataset.statsUrl, { headers: { Accept: 'application/json' } })
            .then((response) => response.json())
            .then((payload) => {
                if (!payload.ok) return;
                Object.entries(payload.data).forEach(([key, value]) => {
                    const node = stats.querySelector(`[data-stat="${key}"]`);
                    if (node) node.textContent = value ?? 0;
                });
            })
            .catch(() => { /* Keep server-rendered counters visible if the API is unavailable. */ });
    }

    const form = document.querySelector('#trip-filter-form');
    const results = document.querySelector('#trip-results');
    if (!form || !results) return;

    const search = document.querySelector('#trip-search');
    const date = document.querySelector('#trip-date');
    const maxFare = document.querySelector('#max-fare');
    const availability = document.querySelector('#availability-filter');
    const count = document.querySelector('#trip-count');
    const status = document.querySelector('#trip-status');
    const modal = document.querySelector('#trip-detail-modal');
    let timer;

    function apiUrl() {
        const url = new URL(results.dataset.apiUrl, window.location.href);
        const params = new URLSearchParams({
            q: search.value.trim(),
            date: date.value,
            max_fare: maxFare.value,
            availability: availability.value
        });
        url.search = params.toString();
        return url;
    }

    function make(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function makeCard(trip, csrfToken, canBook, loggedIn) {
        const card = make('article', 'trip-card');
        card.dataset.tripId = trip.trip_id;

        const route = make('div', 'trip-route');
        route.append(make('strong', '', trip.origin), make('span', '', '→'), make('strong', '', trip.destination));
        card.append(route);
        card.append(make('p', 'muted', `Driver: ${trip.driver_name}`));

        const meta = make('div', 'trip-meta');
        meta.append(make('span', '', trip.departure_time), make('span', '', `${trip.seats_left} seats left`));
        card.append(meta);

        const bottom = make('div', 'trip-bottom');
        bottom.append(make('strong', 'fare', `${Number(trip.fare).toLocaleString()} RWF / seat`));
        const detail = make('button', 'text-button js-trip-details', 'Details');
        detail.type = 'button';
        detail.dataset.origin = trip.origin;
        detail.dataset.destination = trip.destination;
        detail.dataset.driver = trip.driver_name;
        detail.dataset.departure = trip.departure_time;
        detail.dataset.seats = trip.seats_left;
        detail.dataset.fare = Number(trip.fare).toLocaleString();
        bottom.append(detail);
        card.append(bottom);

        if (canBook && Number(trip.seats_left) > 0) {
            const bookingForm = make('form', 'book-inline js-book-form');
            bookingForm.method = 'post';
            bookingForm.action = results.dataset.bookUrl.replace('api%2Fbookings%2Fcreate', 'bookings%2Fcreate');
            const token = make('input'); token.type = 'hidden'; token.name = '_csrf'; token.value = csrfToken;
            const tripId = make('input'); tripId.type = 'hidden'; tripId.name = 'trip_id'; tripId.value = trip.trip_id;
            const seats = make('input'); seats.type = 'number'; seats.name = 'seats_booked'; seats.value = '1'; seats.min = '1'; seats.max = '8'; seats.setAttribute('aria-label', 'Seats to book');
            const button = make('button', 'btn small-btn primary', 'Book seats'); button.type = 'submit';
            bookingForm.append(token, tripId, seats, button);
            card.append(bookingForm);
        } else if (!loggedIn) {
            const login = make('a', '', 'Log in to book →');
            login.href = 'index.php?route=login';
            card.append(login);
        }
        return card;
    }

    async function loadTrips() {
        status.textContent = 'Searching rides…';
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(apiUrl(), { headers: { Accept: 'application/json' } });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.error || 'Could not load rides.');
            const data = payload.data;
            results.replaceChildren();
            count.textContent = `${data.count} ride(s) found`;
            if (!data.trips.length) {
                results.append(make('div', 'empty-state', 'No matching rides found. Try clearing a filter or searching another route.'));
            } else {
                data.trips.forEach((trip) => results.append(makeCard(trip, data.csrf_token, data.can_book, data.logged_in)));
            }
            results.dataset.csrf = data.csrf_token;
            status.textContent = '';
        } catch (error) {
            status.textContent = error.message;
            status.className = 'live-status error-text';
        } finally {
            results.removeAttribute('aria-busy');
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        loadTrips();
    });
    [search, date, maxFare].forEach((input) => {
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(loadTrips, 300);
        });
    });
    availability.addEventListener('change', loadTrips);

    // Modal detail view: closes from close buttons, overlay, or Escape.
    function closeModal() { modal.hidden = true; }
    modal.querySelectorAll('[data-modal-close]').forEach((button) => button.addEventListener('click', closeModal));
    modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !modal.hidden) closeModal(); });

    results.addEventListener('click', (event) => {
        const button = event.target.closest('.js-trip-details');
        if (!button) return;
        document.querySelector('#trip-modal-title').textContent = `${button.dataset.origin} → ${button.dataset.destination}`;
        document.querySelector('#modal-driver').textContent = button.dataset.driver;
        document.querySelector('#modal-departure').textContent = button.dataset.departure;
        document.querySelector('#modal-seats').textContent = button.dataset.seats;
        document.querySelector('#modal-fare').textContent = `${button.dataset.fare} RWF per seat`;
        modal.hidden = false;
        modal.querySelector('[data-modal-close]').focus();
    });

    // Progressive enhancement: without JS, the same form posts to the normal PHP route.
    results.addEventListener('submit', async (event) => {
        const bookingForm = event.target.closest('.js-book-form');
        if (!bookingForm) return;
        event.preventDefault();
        const button = bookingForm.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Booking…';
        status.className = 'live-status';
        try {
            const response = await fetch(results.dataset.bookUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': bookingForm.querySelector('[name="_csrf"]').value
                },
                body: JSON.stringify({
                    trip_id: Number(bookingForm.querySelector('[name="trip_id"]').value),
                    seats_booked: Number(bookingForm.querySelector('[name="seats_booked"]').value)
                })
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.error || 'Booking failed.');
            status.textContent = 'Booking confirmed. Open My Bookings to review it.';
            status.className = 'live-status success-text';
            await loadTrips();
        } catch (error) {
            status.textContent = error.message;
            status.className = 'live-status error-text';
            button.disabled = false;
            button.textContent = 'Book seats';
        }
    });

    // Server-rendered results are immediately usable; first filter change uses the JSON API.
});
