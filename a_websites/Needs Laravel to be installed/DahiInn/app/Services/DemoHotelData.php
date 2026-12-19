<?php
// Dahiinn P8.S2 ID-0004 LOCKED R1

namespace App\Services;

/** Fixed lists for the demo hotel (sub-phase 8.2): names from many countries, the menu, the halls, the staff. All money is USD. */
class DemoHotelData
{
    public const SLUG = 'meridian-grand-hotel';
    public const PASSWORD = 'Meridian@Demo#2026';
    public const PREFIX = 'mer.';

    /** code, name, bed, occupancy, adults, children, size, view, nightly rent (USD), rooms (number => floor), amenities */
    public const ROOM_TYPES = [
        ['STD', 'Standard Queen', 'queen', 2, 2, 1, 24, 'city', '95.00', [101 => 1, 102 => 1, 103 => 1, 104 => 1, 105 => 1, 106 => 1, 107 => 1, 108 => 1, 109 => 1, 110 => 1, 111 => 1, 112 => 1, 113 => 1, 114 => 1], 'Wi-Fi, TV, work desk, tea and coffee'],
        ['SUP', 'Superior Twin', 'twin', 2, 3, 1, 28, 'garden', '125.00', [201 => 2, 202 => 2, 203 => 2, 204 => 2, 205 => 2, 206 => 2, 207 => 2, 208 => 2, 209 => 2, 210 => 2], 'Wi-Fi, TV, minibar, garden view'],
        ['DLX', 'Deluxe King', 'king', 2, 3, 2, 34, 'pool', '165.00', [301 => 3, 302 => 3, 303 => 3, 304 => 3, 305 => 3, 306 => 3, 307 => 3, 308 => 3, 309 => 3, 310 => 3], 'Wi-Fi, smart TV, minibar, bathtub, pool view'],
        ['EXE', 'Executive Suite', 'suite', 2, 3, 2, 52, 'sea', '260.00', [401 => 4, 402 => 4, 403 => 4, 404 => 4, 405 => 4, 406 => 4], 'Separate lounge, executive lounge access, sea view'],
        ['PRS', 'Presidential Suite', 'suite', 2, 4, 2, 110, 'sea', '520.00', [501 => 5, 502 => 5], 'Two bedrooms, dining room, butler service, private terrace'],
    ];

    /** code, name, meal plan, percent against the base rent */
    public const RATE_PLANS = [
        ['RO', 'Room only', 'room_only', 0],
        ['BB', 'Bed and breakfast', 'bb', 12],
        ['HB', 'Half board', 'hb', 28],
        ['CORP', 'Corporate rate', 'room_only', -12],
    ];

    /** code, company, contact, country phone prefix, discount % */
    public const COMPANIES = [
        ['PRT', 'Pacific Rim Trading Co.', 'Haruto Nakamura', '+81 3 5550 0142', '10'],
        ['AMG', 'Atlas Mining Group', 'Thandiwe Mokoena', '+27 11 555 0188', '10'],
        ['TCL', 'Thames Consulting LLP', 'Oliver Whitaker', '+44 20 7946 0155', '8'],
    ];

    /** name, country, gender, city. About 46 people: USA, UK, Japan, Africa and other countries. */
    public const GUESTS = [
        ['James Carter', 'US', 'male', 'Chicago'], ['Emily Johnson', 'US', 'female', 'Austin'], ['Michael Brooks', 'US', 'male', 'Seattle'], ['Sophia Ramirez', 'US', 'female', 'Denver'],
        ['Daniel Foster', 'US', 'male', 'Atlanta'], ['Olivia Bennett', 'US', 'female', 'Boston'], ['Ethan Walker', 'US', 'male', 'Portland'], ['Ava Mitchell', 'US', 'female', 'San Diego'],
        ['Oliver Whitaker', 'GB', 'male', 'London'], ['Amelia Hughes', 'GB', 'female', 'Manchester'], ['Harry Pemberton', 'GB', 'male', 'Bristol'], ['Charlotte Ainsley', 'GB', 'female', 'Edinburgh'],
        ['George Thornton', 'GB', 'male', 'Leeds'], ['Isla MacDonald', 'GB', 'female', 'Glasgow'],
        ['Haruto Nakamura', 'JP', 'male', 'Tokyo'], ['Yui Tanaka', 'JP', 'female', 'Osaka'], ['Ren Kobayashi', 'JP', 'male', 'Kyoto'], ['Sakura Watanabe', 'JP', 'female', 'Nagoya'],
        ['Kenji Yamamoto', 'JP', 'male', 'Fukuoka'], ['Hina Sato', 'JP', 'female', 'Sapporo'],
        ['Chidi Okafor', 'NG', 'male', 'Lagos'], ['Amara Nwosu', 'NG', 'female', 'Abuja'], ['Kwame Mensah', 'GH', 'male', 'Accra'], ['Ama Boateng', 'GH', 'female', 'Kumasi'],
        ['Wanjiru Kamau', 'KE', 'female', 'Nairobi'], ['Brian Otieno', 'KE', 'male', 'Mombasa'], ['Thandiwe Mokoena', 'ZA', 'female', 'Johannesburg'], ['Pieter van der Merwe', 'ZA', 'male', 'Cape Town'],
        ['Fatima El-Sayed', 'EG', 'female', 'Cairo'], ['Tewodros Bekele', 'ET', 'male', 'Addis Ababa'], ['Aminata Diallo', 'SN', 'female', 'Dakar'], ['Youssef Benali', 'MA', 'male', 'Casablanca'],
        ['Priya Sharma', 'IN', 'female', 'Mumbai'], ['Arjun Mehta', 'IN', 'male', 'Delhi'], ['Mateus Oliveira', 'BR', 'male', 'Sao Paulo'], ['Camila Souza', 'BR', 'female', 'Rio de Janeiro'],
        ['Lukas Schneider', 'DE', 'male', 'Munich'], ['Claire Dubois', 'FR', 'female', 'Lyon'], ['Omar Al-Mansoori', 'AE', 'male', 'Dubai'], ['Wei Zhang', 'CN', 'male', 'Shanghai'],
        ['Min-jun Park', 'KR', 'male', 'Seoul'], ['Sofia Hernandez', 'MX', 'female', 'Monterrey'], ['Liam O\'Connor', 'AU', 'male', 'Sydney'], ['Emma Tremblay', 'CA', 'female', 'Montreal'],
        ['Giulia Romano', 'IT', 'female', 'Milan'], ['Carlos Navarro', 'ES', 'male', 'Valencia'], ['Elif Yilmaz', 'TR', 'female', 'Istanbul'], ['Erik Lindqvist', 'SE', 'male', 'Stockholm'],
    ];

    /** name, category, price USD, station, meal (breakfast, lunch, dinner, bar) */
    public const MENU = [
        ['Continental Breakfast', 'main', '16.00', 'kitchen', 'breakfast'], ['American Breakfast', 'main', '20.00', 'kitchen', 'breakfast'], ['Full English Breakfast', 'main', '21.00', 'kitchen', 'breakfast'],
        ['Japanese Breakfast Set', 'main', '24.00', 'kitchen', 'breakfast'], ['Pancakes with Maple Syrup', 'main', '14.00', 'pastry', 'breakfast'], ['Fresh Fruit Plate', 'side', '11.00', 'kitchen', 'breakfast'],
        ['Coffee or Tea', 'beverage', '5.00', 'bar', 'breakfast'], ['Fresh Orange Juice', 'beverage', '6.00', 'bar', 'breakfast'],
        ['Club Sandwich', 'main', '17.00', 'kitchen', 'lunch'], ['Caesar Salad', 'starter', '15.00', 'kitchen', 'lunch'], ['Grilled Chicken Burger', 'main', '19.00', 'kitchen', 'lunch'],
        ['Margherita Pizza', 'main', '18.00', 'kitchen', 'lunch'], ['Chicken Biryani', 'main', '21.00', 'kitchen', 'lunch'], ['Jollof Rice with Chicken', 'main', '20.00', 'kitchen', 'lunch'],
        ['Chicken Teriyaki Bowl', 'main', '22.00', 'kitchen', 'lunch'], ['Soft Drink', 'beverage', '4.00', 'bar', 'lunch'], ['Mineral Water', 'beverage', '3.00', 'bar', 'lunch'],
        ['Grilled Ribeye Steak', 'main', '46.00', 'kitchen', 'dinner'], ['Pan-Seared Salmon', 'main', '38.00', 'kitchen', 'dinner'], ['Lamb Tagine', 'main', '36.00', 'kitchen', 'dinner'],
        ['Butter Chicken', 'main', '29.00', 'kitchen', 'dinner'], ['Seafood Linguine', 'main', '34.00', 'kitchen', 'dinner'], ['Vegetable Curry', 'main', '24.00', 'kitchen', 'dinner'],
        ['Tiramisu', 'dessert', '12.00', 'pastry', 'dinner'], ['Chocolate Fondant', 'dessert', '12.00', 'pastry', 'dinner'],
        ['Whisky Sour', 'beverage', '14.00', 'bar', 'bar'], ['Gin and Tonic', 'beverage', '12.00', 'bar', 'bar'], ['Red Wine (glass)', 'beverage', '13.00', 'bar', 'bar'],
        ['White Wine (glass)', 'beverage', '13.00', 'bar', 'bar'], ['Craft Beer', 'beverage', '8.00', 'bar', 'bar'], ['Mojito', 'beverage', '13.00', 'bar', 'bar'],
        ['Espresso Martini', 'beverage', '15.00', 'bar', 'bar'], ['Single Malt Whisky', 'beverage', '18.00', 'bar', 'bar'], ['Mocktail of the Day', 'beverage', '9.00', 'bar', 'bar'],
    ];

    /** name, section, seats */
    public const TABLES = [
        ['Restaurant 1', 'restaurant', 2], ['Restaurant 2', 'restaurant', 2], ['Restaurant 3', 'restaurant', 4], ['Restaurant 4', 'restaurant', 4], ['Restaurant 5', 'restaurant', 4],
        ['Restaurant 6', 'restaurant', 6], ['Restaurant 7', 'restaurant', 6], ['Terrace 1', 'terrace', 4], ['Terrace 2', 'terrace', 4], ['Bar 1', 'bar', 4], ['Bar 2', 'bar', 4], ['Bar 3', 'bar', 2],
    ];

    /** name, capacity, rent USD */
    public const HALLS = [['Grand Ballroom', 300, '3500.00'], ['Emerald Hall', 120, '1500.00'], ['Garden Terrace', 80, '1200.00'], ['Boardroom', 24, '450.00']];

    /** name, price per guest, minimum guests, what is included */
    public const EVENT_PACKAGES = [
        ['Wedding Gold', '95.00', 80, 'Four-course dinner, wedding cake, floral decoration, sound system'],
        ['Corporate Conference', '48.00', 20, 'Projector, coffee breaks, buffet lunch, Wi-Fi for all guests'],
        ['Gala Dinner', '75.00', 50, 'Five-course dinner, live band, stage lighting'],
        ['Social Celebration', '42.00', 20, 'Buffet dinner, birthday cake, music playlist'],
    ];

    /** event name, client, phone, hall index, package index, guests, days from today (negative = past), status, start, end, extras [[description, qty, unit price USD]] */
    public const EVENTS = [
        ['Okafor-Williams Wedding Reception', 'Chidi Okafor', '+234 803 555 0111', 0, 0, 180, -16, 'completed', '17:00', '23:30', [['Floral decoration upgrade', 1, '1800.00'], ['Photography corner', 1, '650.00']]],
        ['Tanaka Corp Annual Conference', 'Yui Tanaka', '+81 6 5550 0173', 1, 1, 85, -11, 'completed', '09:00', '17:00', [['Interpreter service', 2, '420.00'], ['Extra projector', 1, '150.00']]],
        ['Sterling and Co Charity Gala Dinner', 'Olivia Bennett', '+1 617 555 0136', 0, 2, 140, -7, 'completed', '19:00', '23:00', [['Live band', 1, '2200.00'], ['Stage lighting', 1, '700.00']]],
        ['Mwangi 50th Birthday Celebration', 'Wanjiru Kamau', '+254 20 555 0149', 2, 3, 55, -4, 'completed', '18:00', '22:30', [['Birthday cake 4 kg', 1, '180.00'], ['DJ and sound', 1, '600.00']]],
        ['Global Health Leaders Summit', 'Priya Sharma', '+91 22 5550 0127', 1, 1, 95, -1, 'completed', '08:30', '16:30', [['Registration desk staff', 3, '120.00']]],
        ['Patel-Johnson Engagement Party', 'Arjun Mehta', '+91 11 5550 0166', 2, 3, 60, 6, 'confirmed', '18:30', '22:30', [['Stage decoration', 1, '900.00']]],
        ['Nakamura Foundation Annual Gala', 'Haruto Nakamura', '+81 3 5550 0142', 0, 2, 200, 13, 'confirmed', '19:00', '23:30', [['Live orchestra', 1, '3200.00'], ['Red carpet entrance', 1, '500.00']]],
        ['Mokoena-Van der Merwe Wedding', 'Thandiwe Mokoena', '+27 11 555 0188', 0, 0, 150, 21, 'confirmed', '16:00', '23:00', [['Floral decoration upgrade', 1, '1500.00']]],
        ['Smith Family Reunion Dinner', 'Emily Johnson', '+1 512 555 0163', 2, 3, 40, 9, 'tentative', '17:00', '21:00', []],
        ['Hughes Product Launch', 'Amelia Hughes', '+44 161 555 0198', 1, 1, 70, 3, 'cancelled', '10:00', '15:00', []],
    ];

    /** user code suffix, full name, role key, country */
    public const USERS = [
        ['owner', 'Margaret Ellison', 'chain_owner', 'US'], ['gm', 'Hiroshi Takahashi', 'property_gm', 'JP'], ['fom', 'Charlotte Pemberton', 'front_office_manager', 'GB'],
        ['desk1', 'Kwame Asante', 'front_desk_agent', 'GH'], ['desk2', 'Sofia Martinez', 'front_desk_agent', 'MX'], ['cashier', 'Aisha Bello', 'cashier', 'NG'],
        ['hk.sup', 'Maria Santos', 'housekeeping_supervisor', 'BR'], ['hk1', 'Grace Wanjiku', 'housekeeper', 'KE'], ['chef', 'Antoine Laurent', 'chef_fb_manager', 'FR'],
        ['waiter1', 'Daniel Okonkwo', 'waiter', 'NG'], ['bar1', 'Lucas Fernandez', 'waiter', 'ES'], ['acct', 'Priya Nair', 'chief_accountant', 'IN'],
        ['hr', 'Emma Thompson', 'hr_manager', 'GB'], ['sec', 'Yusuf Hassan', 'security_manager', 'EG'], ['maint', 'Jin-woo Kim', 'maintenance_manager', 'KR'],
        ['store', 'Zanele Dlamini', 'storekeeper', 'ZA'], ['purch', 'Anders Svensson', 'purchasing_officer', 'SE'], ['mkt', 'Naomi Sato', 'marketing_manager', 'JP'],
    ];

    /** name, department, designation, country, monthly salary USD */
    public const STAFF = [
        ['Margaret Ellison', 'management', 'Owner and Managing Director', 'US', '9000.00'], ['Hiroshi Takahashi', 'management', 'General Manager', 'JP', '6500.00'],
        ['Charlotte Pemberton', 'front_office', 'Front Office Manager', 'GB', '3800.00'], ['Kwame Asante', 'front_office', 'Front Desk Agent', 'GH', '2100.00'],
        ['Sofia Martinez', 'front_office', 'Front Desk Agent', 'MX', '2100.00'], ['Aisha Bello', 'accounts', 'Cashier', 'NG', '2000.00'],
        ['Maria Santos', 'housekeeping', 'Housekeeping Supervisor', 'BR', '2600.00'], ['Grace Wanjiku', 'housekeeping', 'Room Attendant', 'KE', '1500.00'],
        ['Fatuma Juma', 'housekeeping', 'Room Attendant', 'TZ', '1500.00'], ['Mei Lin Chen', 'housekeeping', 'Laundry Attendant', 'CN', '1500.00'],
        ['Antoine Laurent', 'food_beverage', 'Executive Chef', 'FR', '4800.00'], ['Daniel Okonkwo', 'food_beverage', 'Restaurant Waiter', 'NG', '1700.00'],
        ['Lucas Fernandez', 'food_beverage', 'Bartender', 'ES', '1900.00'], ['Amina Yusuf', 'food_beverage', 'Restaurant Waitress', 'KE', '1700.00'],
        ['Rajesh Patel', 'kitchen', 'Sous Chef', 'IN', '3000.00'], ['Giovanni Rossi', 'kitchen', 'Pastry Chef', 'IT', '2900.00'], ['Samuel Adeyemi', 'kitchen', 'Line Cook', 'NG', '1800.00'],
        ['Priya Nair', 'accounts', 'Chief Accountant', 'IN', '3600.00'], ['Emma Thompson', 'hr_admin', 'HR Manager', 'GB', '3500.00'],
        ['Yusuf Hassan', 'security', 'Security Manager', 'EG', '3000.00'], ['Tendai Moyo', 'security', 'Security Officer', 'ZA', '1600.00'],
        ['Jin-woo Kim', 'maintenance', 'Maintenance Manager', 'KR', '3200.00'], ['Carlos Mendes', 'maintenance', 'Technician', 'BR', '1900.00'],
        ['Zanele Dlamini', 'food_beverage', 'Storekeeper', 'ZA', '1800.00'], ['Anders Svensson', 'accounts', 'Purchasing Officer', 'SE', '2800.00'],
        ['Naomi Sato', 'sales_marketing', 'Marketing Manager', 'JP', '3400.00'], ['Isabella Rossi', 'sales_marketing', 'Sales Executive', 'IT', '2400.00'],
        ['Ibrahim Traore', 'front_office', 'Concierge', 'SN', '2000.00'], ['Hannah Mueller', 'front_office', 'Night Auditor', 'DE', '2300.00'], ['Kofi Boateng', 'maintenance', 'Gardener', 'GH', '1300.00'],
    ];

    /** Nationality text used for phone numbers: country => prefix. */
    public const PHONE = ['US' => '+1 212 555 01', 'GB' => '+44 20 7946 01', 'JP' => '+81 3 5550 01', 'NG' => '+234 803 555 01', 'GH' => '+233 24 555 01', 'KE' => '+254 20 555 01', 'ZA' => '+27 11 555 01',
        'EG' => '+20 2 5550 01', 'ET' => '+251 11 555 01', 'SN' => '+221 33 555 01', 'MA' => '+212 5 5550 01', 'IN' => '+91 22 5550 01', 'BR' => '+55 11 5550 01', 'DE' => '+49 89 5550 01', 'FR' => '+33 1 5550 01',
        'AE' => '+971 4 555 01', 'CN' => '+86 21 5550 01', 'KR' => '+82 2 555 01', 'MX' => '+52 81 5550 01', 'AU' => '+61 2 5550 01', 'CA' => '+1 514 555 01', 'IT' => '+39 02 5550 01', 'ES' => '+34 96 555 01',
        'TR' => '+90 212 555 01', 'SE' => '+46 8 555 01', 'TZ' => '+255 22 555 01'];
}
