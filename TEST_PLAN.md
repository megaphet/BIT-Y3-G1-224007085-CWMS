# Manual Test Plan

Run these scenarios against a disposable local database with the project schema and seed data loaded. Create a test customer and admin account as needed.

| ID | Scenario | Steps | Expected result | Status |
|---|---|---|---|---|
| T01 | Register a customer | Submit unique username, email, and a policy-compliant password. | Account is created; stored password is hashed; user can sign in. | Pass — isolated HTTP test |
| T02 | Reject duplicate registration | Register again using an existing username or email. | Submission is rejected with a useful conflict message; no duplicate account is created. | Pass — isolated HTTP test |
| T03 | Sign in successfully | Sign in with a valid customer account. | Session is established and customer dashboard opens. | Pass — isolated HTTP test |
| T04 | Reject invalid credentials | Submit a valid username with an incorrect password. | Sign-in fails without establishing a session. | Pass — isolated HTTP test |
| T05 | Enforce administrator role | Sign in as a customer and request `/admin/dashboard.php` directly. | Request is denied with HTTP 403. | Pass — isolated HTTP test |
| T06 | Reject missing CSRF token | Submit a state-changing form without its CSRF token. | Request is rejected with HTTP 400 and no data changes. | Pass — isolated HTTP test |
| T07 | Create a vehicle | As a customer, add a vehicle with valid plate, owner, phone, and type. | Vehicle appears in the customer vehicle list and admin vehicle search. | Pass — isolated HTTP test |
| T08 | Reject invalid vehicle data | Submit a vehicle with an invalid phone or too-short plate. | Server rejects the data and shows a validation error. | Pass — isolated HTTP test |
| T09 | Request a booking | Choose the customer's vehicle, a service, and a future date/time. | A pending booking appears in booking history with the selected service and amount. | Pass — isolated HTTP test |
| T10 | Reject past booking time | Submit a booking with a past appointment time. | Server rejects the request; no booking is created. | Pass — isolated HTTP test |
| T11 | Protect booking ownership | Attempt to reschedule or cancel another customer's booking. | The action is rejected; the other customer's booking is unchanged. | Pass — isolated HTTP test |
| T12 | Exercise service CRUD | As admin, create a service, update it, read it in the list, then delete it. | Each operation succeeds and the list reflects the changes. | Pass — isolated HTTP test |
| T13 | Preserve referenced services | Attempt to delete a service that has bookings. | Deletion is blocked and existing bookings remain intact. | Pass — isolated HTTP test |
| T14 | Exercise booking CRUD | As admin, create a booking, update its status/time, read it in the list, then delete it. | Each operation succeeds and the list reflects the changes. | Partial — controller CRUD and list read pass via POST; admin Add booking UI trigger is commented out. |
| T15 | Search services through JSON | Request `/api/services.php?q=wash`, then `/api/services.php?q=zzzz`. | Both responses are JSON HTTP 200; the first has matches and the second has an empty `services` array. | Pass — local smoke test |
| T16 | Validate JSON search input | Request `/api/services.php?q=b`, an over-100-character `q`, and `/api/services.php?q%5B%5D=bad`. | A single-character term returns matching results with HTTP 200; an overlong term returns JSON HTTP 422; a non-string query returns JSON HTTP 400. | Pass — local smoke test |
| T17 | Search services in the browser | Type `deluxe` into the home-page service search. | Results update without a page reload to the matching service; URL query becomes `?q=deluxe`. | Pass — local browser check |
| T18 | Verify server-rendered fallback | Open `/index.php?q=wash` with JavaScript disabled. | The home page renders matching services from the server. | Pass — local HTTP smoke test |
| T19 | Continue booking after sign-in | As a guest, click a service's “Book Now” button, then sign in with a customer account. | The customer is taken to the booking modal with that service preselected. | Pass — local browser check; service preselected after sign-in |
| T20 | Sort homepage services by price | On the home page, select low-to-high and high-to-low price sorting. | Results reorder without a page reload and preserve the selected sort in the URL. | Pass — local browser/API check |
| T21 | Sort homepage services by maturity | Select oldest-first and newest-first maturity sorting. | Results reorder by service ID ascending and descending, respectively. | Pass — local browser/API check |
| T22 | Sort homepage services by duration | Select shortest-first and longest-first duration sorting. | Results reorder by duration ascending and descending, respectively. | Pass — local browser/API check |
| T23 | Exercise full vehicle CRUD | As a customer, add a vehicle, update its details, view it in the list, then delete it after removing its bookings. | Add/update/read/delete all succeed for the customer's own vehicle; invalid data and duplicate plates are rejected. | Pass — local browser check |
| T24 | Exercise customer account CRUD | As admin, create a customer account, update its username/email/password, read the updated account, then delete it. | Each operation succeeds; the password remains hashed; the account is removed. | Pass — isolated HTTP test |
| T25 | Conditionally delete an admin vehicle | As admin, attempt deletion for a vehicle with no bookings, one with only canceled/completed bookings, and one with a pending or confirmed booking. | The first two vehicles and their booking records are deleted; the active-booking vehicle remains and the page explains the restriction after the deletion attempt. | Not run |

## Evidence notes

T01–T14 and T24 were run against a disposable MySQL database (`cwms_manual_tests_2c13cda7`) using the local PHP 8.2.12 built-in server at `http://127.0.0.1:8081/`; the existing `cwms` database was not used. T19 was checked in a browser against that same isolated server. T15–T18 and T20–T23 are prior local smoke/browser checks. T14's booking CRUD handler operations and list read succeeded, but its admin UI create control is unavailable, so end-to-end UI CRUD remains incomplete.
