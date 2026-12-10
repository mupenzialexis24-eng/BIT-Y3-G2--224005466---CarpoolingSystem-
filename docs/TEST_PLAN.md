# Test plan — Online Carpooling System

Run tests using two browser sessions or separate accounts (driver and passenger). Reset the database between tests if you need the original seed data.

| # | Test | Steps / input | Expected result | Type |
|---|---|---|---|---|
| 1 | Successful registration | Register a new email, valid username and password of 8+ characters | Account created and user logged in | Positive |
| 2 | Duplicate email | Register again using an existing email | Validation message; no duplicate row | Negative |
| 3 | Invalid email | Submit `not-an-email` | Server rejects the form | Negative |
| 4 | Weak password | Submit a password shorter than 8 characters | Server rejects the form | Negative |
| 5 | Successful login | Use a valid email and password | Session starts and dashboard links appear | Positive |
| 6 | Invalid login | Use a wrong password | Generic login error; no session | Negative |
| 7 | Publish trip | Driver enters route, future departure, seats and fare | Trip appears in trip list and My Trips | Positive |
| 8 | Invalid trip | Set seats to 0 or departure in the past | Server-side validation prevents save | Negative |
| 9 | Live search | Type `Huye` in the trip search field | Fetch request returns matching JSON and updates results | Positive |
| 10 | Book seats | Passenger books 2 seats on a trip with enough capacity | Booking appears in My Bookings | Positive |
| 11 | Overbooking | Attempt to reserve more seats than remain | Booking rejected; no extra seats allocated | Negative |
| 12 | Update booking | Change a confirmed booking from 1 to 2 seats where capacity permits | Booking seat count changes | Positive |
| 13 | Cancel booking | Cancel a confirmed booking | Status changes to cancelled | Positive |
| 14 | Save payment record | Select own confirmed booking and Mobile Money | Payment record appears; no real transfer occurs | Positive |
| 15 | CSRF protection | Remove or alter `_csrf` in a POST request | Request rejected with HTTP 419 | Negative |
| 16 | Ownership protection | Passenger attempts to open a driver's edit route or another passenger's booking | Access denied or record not found | Negative |
| 17 | SQL injection attempt | Enter `' OR 1=1 --` in search/login fields | Treated as ordinary text; no data exposure | Negative |
| 18 | Responsive layout | Open pages on phone-width viewport | Navigation, forms and cards fit screen | Positive |

# screenshots
 registration
![alt text](<Screenshot 2026-12-10 170710.png>)
 duplicate email
![alt text](<Screenshot 2026-12-10 170757.png>)
 live search 
![alt text](<Screenshot 2026-12-10 171223.png>)
 responsive layout
![alt text](<Screenshot 2026-12-10 171346.png>)

# project demo video
https://drive.google.com/file/d/1ZCrefcy9SjcUP306uqahv0-HTtM9HC-b/view?usp=drive_link
