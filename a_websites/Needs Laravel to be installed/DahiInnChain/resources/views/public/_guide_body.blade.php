{{-- Dahiinn P8.S15 ID-0005 LOCKED R1 --}}
<div class="guide">
<nav class="guide-toc" aria-label="Contents">
    <strong>Contents</strong>
    <ol>
        <li><a href="#g-start">How to use this guide</a></li>
        <li><a href="#g-demo">Try the demo hotel first</a></li>
        <li><a href="#g-open">Open your own hotel and sign in</a></li>
        <li><a href="#g-around">Find your way around</a></li>
        <li><a href="#g-setup">First-day set-up</a></li>
        <li><a href="#g-stay">A guest stay, step by step</a></li>
        <li><a href="#g-hk">Housekeeping and laundry</a></li>
        <li><a href="#g-fb">Restaurant, kitchen and events</a></li>
        <li><a href="#g-stock">Purchasing and inventory</a></li>
        <li><a href="#g-money">Accounting and month-end</a></li>
        <li><a href="#g-people">Staff, HR and payroll</a></li>
        <li><a href="#g-other">Maintenance, transport, security, marketing, messages</a></li>
        <li><a href="#g-reports">Reports, charts, Power BI style views and printing</a></li>
        <li><a href="#g-access">People, roles and what each may do</a></li>
        <li><a href="#g-chain">Chains, several properties and the network</a></li>
        <li><a href="#g-phone">Phone, offline and the installed app</a></li>
        <li><a href="#g-owner">For the platform owner</a></li>
        <li><a href="#g-help">When something does not work</a></li>
        <li><a href="#g-map">Appendix: every module and screen</a></li>
    </ol>
</nav>

<section id="g-start">
    <h2>1. How to use this guide</h2>
    <p>Dahiinn is hotel management in the cloud. One system runs a single hotel, a chain with many properties, or a group. This guide is written for the people who use it every day: owners, managers, front desk, housekeeping, kitchen, store, accounts and HR. Each part says <em>what to open</em>, <em>what to press</em> and <em>what you should see</em>.</p>
    <ul>
        <li>Names in <strong>bold</strong> are screens or buttons exactly as they appear on the page.</li>
        <li>You only see what your role may use and what your hotel's plan includes. If a tile named here is missing, ask the owner or manager.</li>
        <li>The guide can be downloaded as one file (see the buttons at the top) and printed.</li>
    </ul>
</section>

<section id="g-demo">
    <h2>2. Try the demo hotel first</h2>
    <p>The demo is a complete hotel called Meridian Grand Hotel with rooms, guests, bookings, bills, staff and charts. You can click everywhere and change anything.</p>
    <ol>
        <li>Open the <strong>Login</strong> page and press the <strong>Demo hotel</strong> tab.</li>
        <li>Press <strong>Enter as ...</strong> next to a person (owner, manager, front desk and so on). No user ID or password is typed. The first visit takes a little while because your own private copy is being made.</li>
        <li>A band at the top says <strong>DEMO HOTEL - reset to default after {{ $hours }} hours</strong>. The copy is yours alone; nobody else sees what you change.</li>
        <li>The {{ $hours }} hours start when you make your first change (save, add or delete). Looking around does not start the clock. After that the copy is replaced by a fresh one. You can press <strong>Restore now</strong> in the band at any time.</li>
        <li>In the demo the password pages, the plan and payment pages and the network payout pages are switched off.</li>
    </ol>
    <p><strong>Take the demo into your own hotel.</strong> After you have opened your own hotel, owners and managers see <strong>Demo data</strong> at the top of Home. Tick what you want (hotel setup, customers, staff register, demo logins) and press <strong>Copy into my hotel</strong>. Nothing you already have is changed or deleted, and items that already exist are not doubled. The demo logins get temporary passwords that are shown once; download or print them at once.</p>
    @if ($demoReady)
        <p>On the front page you can also download the demo people (with their roles) and the demo staff register as spreadsheets.</p>
    @endif
</section>

<section id="g-open">
    <h2>3. Open your own hotel and sign in</h2>
    <ol>
        <li>On the front page press <strong>Start Trial</strong>, fill in the hotel name, e-mail and the other details, and send. The trial gives you a number of free days with the plan you picked.</li>
        <li>You receive the owner's user ID and a first password on the result page. Write them down.</li>
        <li>Open <strong>Sign in</strong>, type the user ID (or the e-mail) and the password. People created by a manager must choose a new password at their first sign-in.</li>
        <li>Too many wrong passwords lock that person for a while. Wait, or ask a manager to reset the password in <strong>Users &amp; Access</strong>.</li>
        <li>Use <strong>Sign out</strong> when you leave a shared computer.</li>
    </ol>
</section>

<section id="g-around">
    <h2>4. Find your way around</h2>
    <ul>
        <li><strong>Home</strong> shows one tile for each module you may use. Press a tile to open its dashboard and its screens.</li>
        <li>The side menu lists the same modules. On a phone the menu opens with the menu button.</li>
        <li>Every screen has <strong>Back</strong> and <strong>Home</strong> buttons on the right of the top bar.</li>
        <li>If you work in several properties, use the property switch at the top to choose one property or all of them together.</li>
        <li><strong>Settings</strong> holds the colour theme, layout and the tree that switches modules and sub-features on or off for your hotel.</li>
        <li>The bell shows notifications and approvals waiting for you. The help assistant answers questions about using the system.</li>
        <li>Lists have a search box, filters and an export. Press a row to open the record; press <strong>Add</strong> to make a new one.</li>
    </ul>
</section>

<section id="g-setup">
    <h2>5. First-day set-up</h2>
    <p>Do these in this order. The quickest start is to copy the demo setup (see part 2) and then correct it.</p>
    <ol>
        <li><strong>Hotel Profile &gt; Hotel Details</strong>: name, address, phone, e-mail and logo. They appear on printed pages and letters.</li>
        <li><strong>Chain &amp; Properties &gt; Properties</strong>: check your property, currency, time zone and language.</li>
        <li><strong>Rooms &amp; Rates</strong>: add <strong>Room Types</strong>, then <strong>Rooms</strong> (each with a type and a floor), then <strong>Rate Plans</strong>, <strong>Seasons</strong>, <strong>Rates</strong> and <strong>Packages</strong>. Open <strong>Inventory Calendar</strong> to see availability by day.</li>
        <li><strong>Users &amp; Access &gt; Users</strong>: add your people and give each a role (see part 14). Give every person their own login.</li>
        <li><strong>Settings</strong>: tick only the modules and sub-features you will really use. Untick the rest so staff see a short, clean Home.</li>
        <li><strong>Activity &gt; Document Templates</strong>: check the wording of registration cards, folios, letters and payslips.</li>
        <li>Enter the opening guests, corporate accounts and agents, or copy them from the demo.</li>
    </ol>
</section>

<section id="g-stay">
    <h2>6. A guest stay, step by step</h2>
    <h3>Before arrival</h3>
    <ol>
        <li><strong>Reservations &gt; Reservations &gt; Add</strong>. Pick or add the guest, the dates, the room type and the rate plan. The price is worked out from your rates.</li>
        <li>On the booking press <strong>Confirm the booking</strong>. A deposit can be taken with <strong>Take a deposit</strong>.</li>
        <li>Online and channel bookings arrive in <strong>Online Bookings</strong>. Group bookings use <strong>Group Blocks</strong>; a full hotel can use the <strong>Waitlist</strong>.</li>
        <li>A guest who cancels or does not come is recorded with <strong>Cancel the reservation</strong> or <strong>Guest did not arrive (no-show)</strong>. They appear in <strong>Cancellations &amp; No-shows</strong>.</li>
    </ol>
    <h3>Arrival</h3>
    <ol>
        <li><strong>Front Desk &gt; Arrivals</strong> lists today's guests. A guest without a booking is entered with <strong>Walk-in</strong>.</li>
        <li>Press <strong>Check in</strong> on the booking. Confirm the guest details, choose a clean room and save. The registration card can be printed.</li>
    </ol>
    <h3>During the stay</h3>
    <ol>
        <li><strong>In-House</strong> lists everybody staying. <strong>Move room</strong> changes the room and keeps the bill together.</li>
        <li>Open <strong>Guest folio</strong> to add charges (room, restaurant, minibar, laundry and others) and to take payments. Charges can be moved between folio windows or voided with a reason.</li>
        <li>Room service and restaurant orders can be posted to the room.</li>
    </ol>
    <h3>Departure</h3>
    <ol>
        <li><strong>Front Desk &gt; Departures</strong>, then <strong>Check out</strong>. Check the folio, take the final payment and close the folio.</li>
        <li>Print the invoice. A company guest can be billed to the corporate account (see <strong>City Ledger</strong> in Accounting). The room becomes dirty and appears for housekeeping.</li>
    </ol>
    <h3>End of day</h3>
    <ol>
        <li>Hand the shift over with <strong>Shift Handover</strong>; the next person acknowledges it.</li>
        <li><strong>Night Audit</strong>: look at the checks, fix anything open, then close the day. Close the audit every night so the day's figures are complete.</li>
    </ol>
</section>

<section id="g-hk">
    <h2>7. Housekeeping and laundry</h2>
    <ol>
        <li><strong>Room Status Board</strong> shows every room as clean, dirty, inspected, out of order or out of service. The supervisor can turn dirty rooms into cleaning tasks with one button.</li>
        <li><strong>Task Assignment</strong>: give tasks to housekeepers. The housekeeper opens the task, cleans and presses finish; a dirty room becomes clean.</li>
        <li>Only a supervisor can mark a room <strong>inspected</strong> (<strong>Inspections</strong>).</li>
        <li><strong>Minibar</strong> posts what a guest used to the folio. <strong>Laundry</strong> and <strong>Linen Stock</strong> track guest laundry and linen. <strong>Lost &amp; Found</strong> records items and who claimed them.</li>
    </ol>
</section>

<section id="g-fb">
    <h2>8. Restaurant, kitchen and events</h2>
    <ul>
        <li><strong>Kitchen &amp; Restaurant</strong>: set up <strong>Tables</strong> and the <strong>Menu</strong>, take orders at the <strong>POS</strong>, follow them on the <strong>Kitchen Display</strong>, and post a bill to a room or take payment. <strong>Recipes &amp; Costing</strong> shows the cost of each dish.</li>
        <li><strong>Banquets &amp; Events</strong>: record the <strong>Enquiry</strong>, make the <strong>Event Booking</strong> (hall, date, guests, package), prepare the <strong>Event Order</strong> for the kitchen and floor, and send the <strong>Event Bill</strong>.</li>
    </ul>
</section>

<section id="g-stock">
    <h2>9. Purchasing and inventory</h2>
    <ol>
        <li><strong>Inventory &amp; Stores</strong>: add <strong>Items</strong> and <strong>Stores</strong>. Use <strong>Receive</strong>, <strong>Issue</strong> and <strong>Transfer</strong> for every movement; <strong>Stock Count</strong> and <strong>Adjustments</strong> correct differences; <strong>Reorder Alerts</strong> tells you what is low.</li>
        <li><strong>Purchasing &amp; Suppliers</strong>: <strong>Purchase Request</strong> (a department asks), <strong>Approvals</strong> (a manager agrees), <strong>Purchase Order</strong> (sent to the supplier), <strong>Goods Receipt</strong> (stock arrives), <strong>Supplier Bill</strong> and <strong>Supplier Payment</strong>.</li>
        <li>Suppliers can use the supplier portal to see their orders.</li>
    </ol>
</section>

<section id="g-money">
    <h2>10. Accounting and month-end</h2>
    <ol>
        <li>Folios, supplier bills, payroll and receipts post to the books automatically. Check them in <strong>Ledger</strong> and <strong>Journal Vouchers</strong>.</li>
        <li>Daily: <strong>Receipts</strong>, <strong>Payments</strong>, <strong>Expenses</strong> and the <strong>Bank &amp; Cash Book</strong>.</li>
        <li>Month-end: check the <strong>Trial Balance</strong>, then print <strong>Profit &amp; Loss</strong>, <strong>Income &amp; Expenditure</strong> and the <strong>Balance Sheet</strong>; close the month with <strong>Period Closing</strong>.</li>
        <li>Also here: <strong>Tax</strong>, <strong>Budgets</strong>, <strong>Cash Flow</strong> (1 and 3 year), <strong>Invoices</strong>, <strong>Credit Notes</strong>, <strong>City Ledger</strong> for company accounts, <strong>Fixed Assets</strong> and <strong>Consolidation</strong> for chains.</li>
    </ol>
</section>

<section id="g-people">
    <h2>11. Staff, HR and payroll</h2>
    <ol>
        <li><strong>Staff Register</strong> holds one record per employee. <strong>Contracts</strong> hold the terms.</li>
        <li>Hiring: <strong>Job Advertisements</strong>, <strong>Applications</strong>, <strong>Interviews</strong>, <strong>Offers</strong>, <strong>Appointment Letters</strong>.</li>
        <li>Every month: <strong>Attendance &amp; Rosters</strong> and <strong>Leave</strong>, then <strong>Payroll</strong>. A pay run makes the payslips, which can be printed one by one or as a list.</li>
        <li>Also: <strong>Training</strong>, <strong>Appraisal</strong>, <strong>Disciplinary</strong> and <strong>Exit</strong>.</li>
        <li>A staff record is not a login. To let a person sign in, add them in <strong>Users &amp; Access</strong>.</li>
    </ol>
</section>

<section id="g-other">
    <h2>12. Maintenance, transport, security, marketing and messages</h2>
    <ul>
        <li><strong>Maintenance &amp; Assets</strong>: <strong>Work Orders</strong> for repairs, a <strong>Preventive Schedule</strong>, an <strong>Assets</strong> list, <strong>Vendors</strong> and <strong>Warranty</strong>.</li>
        <li><strong>Transport</strong>: <strong>Vehicles</strong>, <strong>Drivers</strong>, <strong>Trips</strong>, <strong>Airport Pickups</strong> and <strong>Pricing</strong>.</li>
        <li><strong>Security</strong>: <strong>Visitors</strong>, <strong>Incidents</strong>, <strong>Patrols</strong>, <strong>Key Events</strong>, <strong>Access Log</strong>.</li>
        <li><strong>Marketing</strong>: <strong>Campaigns</strong>, <strong>Templates</strong>, <strong>Segments</strong>, <strong>Social Posts</strong>, <strong>Promotions</strong>, <strong>Website Widget</strong>.</li>
        <li><strong>Messages &amp; Calls</strong>: staff <strong>Chat</strong>, <strong>Call Log</strong>, <strong>Notices &amp; Broadcasts</strong>, <strong>Document Transfer</strong> and <strong>Reminders</strong>.</li>
        <li>Other modules may be on your plan: Channel Manager, Revenue Management, Spa &amp; Leisure and Service Standards. See the appendix for their screens.</li>
    </ul>
</section>

<section id="g-reports">
    <h2>13. Reports, charts, Power BI style views and printing</h2>
    <ol>
        <li><strong>Reports &amp; Analytics</strong> has the daily and monthly figures: occupancy, ADR and RevPAR, revenue by department, daily and monthly flash and more.</li>
        <li>Open <strong>Settings</strong> and then <strong>Charts &amp; Power BI</strong>. This separate section shows every module as charts and tables (bars, lines, areas, donuts and more) with a table or matrix next to the charts. The Power BI style features are: KPI cards with a target, the change and a trend line; period slicers; click a bar or slice to filter the rest of the page; drill down to a month; and full screen. The owner can switch these features on or off in Settings.</li>
        <li>Use <strong>Save view</strong> to keep the period and your filter choices under a name and open them again later. Saved views are kept in your own browser.</li>
        <li><strong>Printing.</strong> Press <strong>Print</strong>. A window asks for three things: the list, the charts, or both; the period (today, this month, this year or a date range); and then prints on A4 with your hotel name, address and phone on the left and the logo on the right. Charts can also be printed alone, without text.</li>
        <li>Payslips, guest letters and invoices use the same print window and letterhead.</li>
        <li>Lists can be exported as a CSV or Excel file (<strong>Export</strong> on the list).</li>
        <li><strong>Power BI connector (owners and managers).</strong> Open <strong>Power BI</strong> at the top of Home. Give the key a name, choose how long it works (30, 90, 180 or 365 days), choose the properties and tick the tables, then press <strong>Make the key</strong>. The key is shown <strong>once</strong>: copy it and keep it like a password. Only a one-way fingerprint is stored here, so a lost key cannot be read again: revoke it and make a new one. The key can only <strong>read</strong>, only the tables you ticked, only the properties you chose, and stops at once when it expires or you revoke it.</li>
        <li><strong>Using the key.</strong> In Power BI Desktop choose <em>Get data &gt; Web</em>, paste a table address from the page, choose <em>Anonymous</em>, then <em>Connect</em> and <em>Load</em>. In Excel choose <em>Data &gt; Get Data &gt; From Other Sources &gt; From Web</em>. Each address also works as JSON (change <code>.csv</code> to <code>.json</code>). Join the tables in Model view with the id columns. Names, phones, e-mails, ID and bank numbers, addresses and free text are never given out, only ids. Scheduled refresh in Power BI online needs the system to be reachable from the internet.</li>
    </ol>
</section>

<section id="g-access">
    <h2>14. People, roles and what each may do</h2>
    <p>Every person has one role. A role has a level (higher number = more authority), and a person can only create or change people ranked <em>below</em> them. The owner can fine-tune what each role may view, add, edit, delete and approve in <strong>Users &amp; Access &gt; Roles &amp; Permissions</strong>. <strong>Sign-in History</strong> shows who signed in and from where. The <strong>Activity Log</strong> shows who changed what, and nobody can erase a line from it.</p>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Role</th><th>Level</th><th>Works at</th></tr></thead>
        <tbody>
        @foreach ($roles as $r)
            <tr><td>{{ $r['label'] }}</td><td>{{ $r['rank'] }}</td><td>{{ $r['scope'] === 'account' ? 'The whole hotel or chain' : ($r['scope'] === 'properties' ? 'Chosen properties' : ($r['scope'] === 'network' ? 'The partner network' : 'One property')) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <p>Big changes (for example deleting some records) can need an <strong>approval</strong> from a manager. Approvals wait under <strong>Activity &gt; Approvals</strong> and in the bell.</p>
</section>

<section id="g-chain">
    <h2>15. Chains, several properties and the network</h2>
    <ul>
        <li>Add more hotels under <strong>Chain &amp; Properties &gt; Properties</strong>. Group <strong>Regions/Clusters</strong>, compare properties in <strong>Property Comparison</strong> and see the group in the <strong>Chain Dashboard</strong>.</li>
        <li><strong>All-property CSV.</strong> If your role reaches two or more properties, <strong>All-property CSV</strong> appears at the top of Home. <em>Export:</em> choose a list, tick properties (or none for all you may export) and download one file whose first column is <strong>Property</strong>. <em>Import:</em> download the empty file for a list, fill it with the property name or code in the first column, then upload it; each line is saved in the property it names, with the same checks as the normal import. Bad lines are listed by line number and the good ones are saved. You can only use properties your role allows, encrypted fields (ID and bank numbers) are never in these files, and the limit is 2000 lines per file.</li>
        <li><strong>Locked Settings</strong> are set by the chain and cannot be changed by a single property. <strong>Transfers</strong> move stock or staff between properties.</li>
        <li><strong>Network &amp; Referrals</strong>: share an <strong>Invitation Link</strong>; hotels that join through it earn <strong>Network Earnings</strong> into the <strong>Wallet</strong>; ask for a <strong>Payout</strong>.</li>
    </ul>
</section>

<section id="g-phone">
    <h2>16. Phone, offline and the installed app</h2>
    <ul>
        <li>The pages fit a phone screen. In the phone's browser choose <strong>Add to home screen</strong> to install Dahiinn like an app.</li>
        <li>If the connection drops, the app shows an offline page. Wait for the connection and try again; anything not yet saved must be entered again.</li>
        <li>After an update, close and open the app once so it loads the new files.</li>
    </ul>
</section>

<section id="g-owner">
    <h2>17. For the platform owner</h2>
    <ul>
        <li>Sign in to the platform console to see all hotels, their plans, trials and invoices. You can extend a trial, mark an invoice paid or void it, and review network payments, referrals, tasks and payouts.</li>
        <li><strong>Platform &gt; Demo</strong>: switch the demo on or off, set the most private copies at the same time and the hours before restore, see the copies and remove finished or all copies. On the server, <code>php artisan Dahiinn:demo-purge</code> removes finished copies and <code>php artisan Dahiinn:demo-hotel</code> builds the original demo hotel once.</li>
        <li>Private demo copies appear in the hotel list with a name such as "Meridian Grand Hotel (demo xxxxx)".</li>
        <li>The audit log is a chain; its lines are never deleted, not even when a demo copy is removed.</li>
    </ul>
</section>

<section id="g-help">
    <h2>18. When something does not work</h2>
    <ul>
        <li><strong>I cannot sign in.</strong> Check the user ID or e-mail and the capital letters of the password. After several wrong tries wait a while, or ask a manager to reset the password.</li>
        <li><strong>A tile or button is missing.</strong> Your role, your plan or the Settings tree does not include it. Ask the owner.</li>
        <li><strong>The page looks old after an update.</strong> Reload the page (Ctrl+F5). If it still looks old, run <code>php artisan cache:clear</code> and <code>php artisan view:clear</code> on the server.</li>
        <li><strong>A number looks wrong.</strong> Make sure the Night Audit of the previous days is closed and look at the Activity Log to see who changed what.</li>
        <li><strong>Something I typed was lost.</strong> A page that waited too long may have expired; press Back, reload and enter it again.</li>
        <li><strong>The server (installer) says a step failed.</strong> Copy the whole screen and send it; every installer is safe to run again.</li>
    </ul>
</section>

<section id="g-map">
    <h2>Appendix: every module and screen</h2>
    <p>This list is made from the system itself, so it is always up to date. Which ones you see depends on your role, plan and Settings.</p>
    <div class="guide-map">
    @foreach ($modules as $m)
        <div class="guide-mod">
            <h3>{{ $m['label'] }}</h3>
            @if (count($m['features']))
                <p>{{ implode(' · ', $m['features']) }}</p>
            @else
                <p>Opens its own page.</p>
            @endif
        </div>
    @endforeach
    </div>
</section>
</div>
