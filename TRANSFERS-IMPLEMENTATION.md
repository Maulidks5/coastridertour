# Coast Rider Tours transfer corrections

## Root causes and changes

The previous page used the verified-price query to populate its location options, so two active but unverified destinations disappeared. The combobox also cut results after the first seven. Airport fields came from the general-purpose form and hotel, date and flight fields appeared only after the request action. The pricing service selected capacity tiers using a seven-seat standard.

The corrected page separates selectable destinations from eligible prices. The dropdown offers every active destination, aliases and an Other Destination option. The clean calculator defaults to Arrival, with Departure and Round Trip tabs. Hotel, date, time and flight number are visible in the main calculator. Guest contact, child seats and special requirements use the existing enquiry form.

The server sets the standard maximum to six passengers. At seven or more it returns `CUSTOM_QUOTE`, while retaining independent larger-vehicle records for Admin quotations. Verified rates feed the landing page, calculator and homepage service card. Each enquiry and quote retains its own price snapshot.

## Database changes

The migration extends `transport_routes` with service type, directional route and catalogue keys, USD price, vehicle and luggage capacities, vehicle category, child-seat availability, verification and featured flags, image and package content. It extends `transport_requests` with a unique submission key, accommodation name, return flight number and Admin quote snapshot. Proposed inclusions and exclusions use the existing `site_settings` table.

The corrective migration added pickup and destination alias fields and changed the existing supplied standard records from seven seats to six. It retained route IDs, prices and verification flags. Nine archived legacy rates remain in the database. All 29 ZNZ arrival destinations are public options, with 27 verified rates and two On Request entries. The USD 200 six-seat layover package is public. Rerunning the seeder retains Admin edits to existing catalogue rates.

## Airport arrival rates verified

Prices are one way from Zanzibar International Airport and apply to one private vehicle carrying up to six passengers, subject to luggage and vehicle capacity.

| Destination | USD per vehicle | Publication |
|---|---:|---|
| Stone Town | 20 | Public |
| Chukwani | 15 | On Request · pending price verification |
| Mtoni | 25 | Public |
| Kibweni | 25 | Public |
| Bububu | 30 | Public |
| H/Matt / Mangrove | 40 | On Request · pending destination name verification |
| Mangapwani | 50 | Public |
| Sea Cliff | 50 | Public |
| Kiwengwa | 60 | Public |
| Pwani Mchangani | 65 | Public |
| Matemwe | 70 | Public |
| Mkokotoni | 60 | Public |
| Nungwi | 75 | Public |
| Kendwa | 75 | Public |
| Pongwe | 60 | Public |
| Chwaka | 50 | Public |
| Uroa | 50 | Public |
| Tunguu | 40 | Public |
| Unguja Ukuu | 50 | Public |
| Jozani | 50 | Public |
| Paje | 60 | Public |
| Bwejuu | 65 | Public |
| Dongwe | 75 | Public |
| Michamvi | 80 | Public |
| Pingwe | 80 | Public |
| Jambiani | 75 | Public |
| Makunduchi | 80 | Public |
| Kizimkazi | 75 | Public |
| Fumba | 45 | Public |

## Calculation and workflow checks

| Scenario | Verified result |
|---|---|
| ZNZ → Nungwi with one through six passengers | USD 75 per vehicle for each count. Children and infants are included in the passenger count. |
| ZNZ → Nungwi with seven passengers | Custom quote immediately. Returning to six restores USD 75. A separately configured 12-seat rate remains available to Admin for a manual quote. |
| Unconfigured Nungwi → ZNZ or round trip | Quote required. The round trip still identifies the known USD 75 outbound leg. |
| Verified two-leg route and optional charges | A test-only USD 82.50 departure, USD 7.50 night fee and USD 4 child seat produced a USD 169 subtotal with the USD 75 arrival. Unknown luggage and child-seat requirements stayed pending. |
| Configured vehicle cannot carry the luggage | Quote required when the requested pieces exceed the configured capacity. |
| City and Spice layover | USD 200 vehicle subtotal for up to six. Seven or more requires a custom quotation. Entrance fees, meals and itinerary changes remain pending. |
| Admin changes or archives a rate | New estimates and homepage prices reflect the change. A previous USD 75 enquiry and its USD 78.25 Admin quote remain intact. |
| Enquiry, duplicate submit and access | A request creates one reference and one notification. The test rejects client pricing, prevents duplicate price records and enforces Admin permissions. |
| Chrome at 390, 820 and 1440 px | Checked default Arrival, all 29 destinations plus Other Destination, search by every name, alias and keyboard selection, visible hotel and date fields, four supplied prices, six-to-seven-to-six changes, both On Request destinations, popular cards, an unconfigured return, the structured WhatsApp message and enquiry inheritance. The temporary browser database also tested enquiry submission and Admin editing. A browser-only rate change from USD 75 to USD 77.25 updated the calculator and preserved the earlier USD 75 enquiry. |

The full PHPUnit suite passed all 37 tests with 960 assertions. TypeScript, PHP syntax checks and the production asset build passed. The seven seeded Safari packages and all 13 Zanzibar catalogue packages passed regression coverage. The local database contains 13 published Zanzibar catalogue tours and eight published Safari records in total. The transfer migration and seeder did not change those records.

## Modified files

- Route catalogue, pricing and enquiries · [TransportController.php](app/Http/Controllers/TransportController.php), [TransferPricing.php](app/Support/TransferPricing.php), [TransportRoute.php](app/Models/TransportRoute.php), [TransportRequest.php](app/Models/TransportRequest.php) and [routes/web.php](routes/web.php)
- Admin · [TransportRouteController.php](app/Http/Controllers/Admin/TransportRouteController.php), [TransportRequestController.php](app/Http/Controllers/Admin/TransportRequestController.php), [Routes.tsx](resources/js/Pages/Admin/Transport/Routes.tsx), [Show.tsx](resources/js/Pages/Admin/Transport/Show.tsx), [AdminLayout.tsx](resources/js/Components/AdminLayout.tsx) and [HandleInertiaRequests.php](app/Http/Middleware/HandleInertiaRequests.php)
- Public page and homepage · [Transport.tsx](resources/js/Pages/Transport.tsx), [GuestCountField.tsx](resources/js/Components/GuestCountField.tsx), [Home.tsx](resources/js/Pages/Home.tsx) and [HomeController.php](app/Http/Controllers/HomeController.php)
- Database · [corrective capacity and alias migration](database/migrations/2026_12_17_000003_correct_transfer_standard_capacity.php), [transfer catalogue migration](database/migrations/2026_12_17_000002_upgrade_transport_route_catalogue.php) and [CoastRiderTransferRoutesSeeder.php](database/seeders/CoastRiderTransferRoutesSeeder.php) and [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)
- Tests · [TransfersPricingTest.php](tests/Feature/TransfersPricingTest.php) and [ExampleTest.php](tests/Feature/ExampleTest.php)
- Photos · [Matemwe](public/images/transfers/matemwe.webp), [Jambiani](public/images/transfers/jambiani.webp) and [photo credits](public/images/transfers/CREDITS.json). The public page also includes photographer and license links.

## Business confirmations

- Confirm the USD 15 Chukwani rate and the official name for H/Matt / Mangrove.
- Add independently verified departure, ferry and hotel-to-hotel rates as applicable. Groups of seven or more, larger vehicles and trips requiring multiple vehicles go through the custom-quote workflow.
- Verify luggage and child-seat capacity, any applicable fees, and the proposed inclusions and exclusions in Admin. Layover admission, meals and schedule remain subject to confirmation.

The implementation and database changes are local.
