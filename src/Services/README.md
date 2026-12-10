# Services layer

Services contain business rules and reusable validation, as specified by the Day 8 course notes.

- `Validator.php`: server-side input validation reusable by controllers.
- `BookingService.php`: coordinates booking rules and the multi-model database transaction that adjusts available seats.

Services do not render views or send HTTP redirects. Controllers remain responsible for HTTP request/response coordination.
