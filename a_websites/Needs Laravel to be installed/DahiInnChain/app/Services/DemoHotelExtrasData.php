<?php
// Dahiinn P8.S3 ID-0006 LOCKED R2

namespace App\Services;

/**
 * Lists for the demo hotel extras (sub-phase 8.3): stores, suppliers, stock items, assets, vendors, work orders, linen.
 * All money is in USD (written like 2.20).
 */
class DemoHotelExtrasData
{
    /** name, kind, location */
    public const STORES = [
        ['Main Store', 'main', 'Ground floor, loading bay'], ['Kitchen Store', 'kitchen', 'Kitchen, level 1'], ['Housekeeping Store', 'housekeeping', 'Level 2 service area'],
        ['Bar Store', 'bar', 'Bar cellar'], ['Maintenance Store', 'maintenance', 'Basement workshop'],
    ];

    /** name, contact, phone, email, address, payment terms (days), tax id, store index */
    public const SUPPLIERS = [
        ['Green Valley Produce Co.', 'Linda Ortega', '+1 212 555 0141', 'orders@greenvalley.example', '120 Market Street, New York, USA', 7, 'US-77-120411', 1],
        ['Atlantic Seafood & Meats Ltd', 'Graham Fletcher', '+44 20 7946 0152', 'sales@atlanticseafood.example', '14 Dock Road, Aberdeen, United Kingdom', 14, 'GB-318-4410', 1],
        ['Savanna Foods Trading', 'Wanjiru Kamau', '+254 20 555 0163', 'trade@savannafoods.example', 'Industrial Area, Nairobi, Kenya', 30, 'KE-P05-8841', 1],
        ['Kyoto Beverage Importers', 'Kenji Morita', '+81 75 555 0174', 'info@kyotobeverage.example', '5-2 Shijo-dori, Kyoto, Japan', 30, 'JP-T-4400-118', 3],
        ['Cape Wine & Spirits (Pty) Ltd', 'Thabo Nkosi', '+27 21 555 0185', 'cellar@capewine.example', 'Stellenbosch Road, Cape Town, South Africa', 21, 'ZA-410-557-12', 3],
        ['Sparkle Clean Supplies GmbH', 'Anja Keller', '+49 89 5550 196', 'verkauf@sparkleclean.example', 'Hafenstrasse 9, Hamburg, Germany', 30, 'DE-812-440-09', 2],
        ['Lagos Linen & Textiles', 'Chinedu Eze', '+234 803 555 0207', 'sales@lagoslinen.example', 'Apapa Industrial Estate, Lagos, Nigeria', 30, 'NG-TIN-5510-77', 2],
        ['Nordic Paper & Stationery AB', 'Erik Lindqvist', '+46 8 555 0218', 'order@nordicpaper.example', 'Kungsgatan 22, Stockholm, Sweden', 14, 'SE-5560-1234', 0],
        ['Sahara Tools & Hardware', 'Mahmoud Fathy', '+20 2 5550 0229', 'sales@saharatools.example', 'Nasr City, Cairo, Egypt', 30, 'EG-TAX-884-120', 4],
        ['Pacific Hotel Amenities Inc.', 'Jessica Tran', '+1 415 555 0230', 'orders@pacificamenities.example', '800 Harbor Way, San Francisco, USA', 45, 'US-94-7788120', 2],
    ];

    /** code, name, category, unit, reorder level, reorder quantity, cost, supplier index, tracks batches (expiry) */
    public const ITEMS = [
        ['FD-001', 'Tomatoes', 'food', 'kg', 40, 120, '2.20', 0, false], ['FD-002', 'Onions', 'food', 'kg', 40, 100, '1.10', 0, false], ['FD-003', 'Potatoes', 'food', 'kg', 60, 150, '0.95', 0, false],
        ['FD-004', 'Lettuce', 'food', 'pcs', 30, 80, '1.40', 0, false], ['FD-005', 'Fresh milk', 'food', 'l', 50, 120, '1.05', 0, true], ['FD-006', 'Eggs', 'food', 'pcs', 300, 900, '0.22', 0, false],
        ['FD-010', 'Chicken breast', 'food', 'kg', 30, 80, '6.80', 1, true], ['FD-011', 'Beef sirloin', 'food', 'kg', 20, 60, '14.50', 1, true], ['FD-012', 'Atlantic salmon', 'food', 'kg', 15, 40, '16.90', 1, true],
        ['FD-013', 'Lamb leg', 'food', 'kg', 15, 40, '12.40', 1, false],
        ['FD-020', 'Basmati rice', 'food', 'kg', 80, 200, '1.90', 2, false], ['FD-021', 'Wheat flour', 'food', 'kg', 60, 150, '0.80', 2, false], ['FD-022', 'Olive oil', 'food', 'l', 20, 60, '6.50', 2, false],
        ['FD-023', 'Sugar', 'food', 'kg', 40, 100, '0.95', 2, false], ['FD-024', 'Coffee beans', 'food', 'kg', 15, 40, '11.80', 2, false], ['FD-025', 'Tea bags', 'food', 'box', 20, 60, '3.20', 2, false],
        ['BV-001', 'Premium lager 330ml', 'beverage', 'bottle', 120, 480, '1.15', 3, false], ['BV-002', 'Single malt whisky 700ml', 'beverage', 'bottle', 12, 36, '28.00', 3, false],
        ['BV-003', 'Vodka 700ml', 'beverage', 'bottle', 12, 36, '17.50', 3, false], ['BV-004', 'London dry gin 700ml', 'beverage', 'bottle', 10, 30, '19.00', 3, false],
        ['BV-005', 'Sparkling water 500ml', 'beverage', 'bottle', 150, 600, '0.55', 3, false], ['BV-006', 'Cola 330ml', 'beverage', 'bottle', 150, 600, '0.45', 3, false],
        ['BV-010', 'Cabernet Sauvignon 750ml', 'beverage', 'bottle', 24, 96, '9.80', 4, false], ['BV-011', 'Chardonnay 750ml', 'beverage', 'bottle', 24, 96, '9.20', 4, false],
        ['BV-012', 'Champagne brut 750ml', 'beverage', 'bottle', 8, 24, '32.00', 4, false], ['BV-013', 'Dark rum 700ml', 'beverage', 'bottle', 8, 24, '15.50', 4, false],
        ['HK-001', 'Floor cleaner', 'housekeeping', 'l', 20, 60, '2.60', 5, false], ['HK-002', 'Glass cleaner', 'housekeeping', 'bottle', 20, 60, '1.90', 5, false],
        ['HK-003', 'Disinfectant', 'housekeeping', 'l', 20, 60, '3.10', 5, false], ['HK-004', 'Laundry detergent', 'housekeeping', 'kg', 40, 100, '2.40', 5, false], ['HK-005', 'Bin liners', 'housekeeping', 'pack', 30, 80, '2.20', 5, false],
        ['LN-001', 'Bed sheet (queen)', 'linen', 'pcs', 40, 120, '14.00', 6, false], ['LN-002', 'Bath towel', 'linen', 'pcs', 60, 200, '6.50', 6, false], ['LN-003', 'Pillowcase', 'linen', 'pcs', 60, 200, '2.80', 6, false],
        ['LN-004', 'Hand towel', 'linen', 'pcs', 60, 200, '3.20', 6, false], ['LN-005', 'Bathrobe', 'linen', 'pcs', 20, 60, '22.00', 6, false],
        ['ST-001', 'Printer paper (box of 5 reams)', 'stationery', 'box', 10, 30, '18.00', 7, false], ['ST-002', 'Guest registration card pad', 'stationery', 'pack', 10, 30, '4.50', 7, false],
        ['ST-003', 'Ballpoint pens (box of 50)', 'stationery', 'box', 5, 20, '6.00', 7, false], ['ST-004', 'Room key cards (pack of 100)', 'other', 'pack', 10, 30, '25.00', 7, false],
        ['MT-001', 'LED bulbs (box of 10)', 'maintenance', 'box', 10, 30, '24.00', 8, false], ['MT-002', 'Air-conditioner filters', 'maintenance', 'pcs', 10, 30, '12.00', 8, false],
        ['MT-003', 'Plumbing washers (pack)', 'maintenance', 'pack', 10, 40, '4.20', 8, false], ['MT-004', 'White paint', 'maintenance', 'l', 10, 40, '8.50', 8, false], ['MT-005', 'Door lock cylinders', 'maintenance', 'pcs', 5, 20, '21.00', 8, false],
        ['AM-001', 'Shampoo 30ml', 'housekeeping', 'pcs', 400, 1200, '0.18', 9, false], ['AM-002', 'Shower gel 30ml', 'housekeeping', 'pcs', 400, 1200, '0.18', 9, false], ['AM-003', 'Soap bar 25g', 'housekeeping', 'pcs', 400, 1200, '0.12', 9, false],
        ['AM-004', 'Guest slippers (pair)', 'housekeeping', 'pcs', 100, 400, '0.45', 9, false], ['AM-005', 'Dental kit', 'housekeeping', 'pcs', 150, 500, '0.22', 9, false],
    ];

    /** name, trade, contact, phone, email, contract until (days from today) */
    public const VENDORS = [
        ['Northern Cooling Services', 'hvac', 'Dale Henderson', '+1 212 555 0301', 'service@northerncooling.example', 240],
        ['Tanaka Electric Co.', 'electrical', 'Satoshi Tanaka', '+81 3 5550 0312', 'support@tanakaelectric.example', 190],
        ['Thames Plumbing & Drainage', 'plumbing', 'Rebecca Shaw', '+44 20 7946 0323', 'jobs@thamesplumbing.example', 120],
        ['Lagos Lift & Escalator Ltd', 'lift', 'Tunde Balogun', '+234 803 555 0334', 'service@lagoslift.example', 330],
        ['Nairobi Kitchen Technics', 'kitchen', 'Peter Mwangi', '+254 20 555 0345', 'repairs@nairobikitchen.example', 75],
        ['Berlin IT Solutions GmbH', 'it', 'Lukas Brandt', '+49 30 5550 356', 'helpdesk@berlinit.example', 280],
    ];

    /** code, name, category, location, room number, make and model, serial, vendor index, purchase (days from today), warranty until (days from today, null = none), status */
    public const ASSETS = [
        ['MA-001', 'Rooftop chiller no. 1', 'hvac', 'Roof plant room', '', 'Carrier 30XA-2214', 'CR-30XA-88411', 0, -900, -180, 'in_service'],
        ['MA-002', 'Rooftop chiller no. 2', 'hvac', 'Roof plant room', '', 'Carrier 30XA-2214', 'CR-30XA-88412', 0, -690, 40, 'in_service'],
        ['MA-003', 'Passenger lift A', 'lift', 'Lobby core', '', 'Otis Gen2 1600kg', 'OT-G2-55120', 3, -1500, -400, 'in_service'],
        ['MA-004', 'Passenger lift B', 'lift', 'Lobby core', '', 'Otis Gen2 1600kg', 'OT-G2-55121', 3, -1500, 200, 'in_service'],
        ['MA-005', 'Standby generator 500 kVA', 'generator', 'Basement generator room', '', 'Cummins C500D5', 'CU-C500-30987', 1, -1100, -300, 'in_service'],
        ['MA-006', 'Main kitchen combi oven', 'kitchen', 'Main kitchen', '', 'Rational iCombi Pro 20-1/1', 'RA-ICP-77120', 4, -400, 330, 'in_service'],
        ['MA-007', 'Walk-in cold room', 'kitchen', 'Main kitchen', '', 'Foster WIC-12', 'FO-WIC-20881', 4, -800, -60, 'in_service'],
        ['MA-008', 'Commercial washing machine', 'laundry', 'Laundry', '', 'Miele PW 6321', 'MI-PW-91002', 1, -700, 20, 'in_service'],
        ['MA-009', 'Commercial dryer', 'laundry', 'Laundry', '', 'Miele PT 8333', 'MI-PT-40018', 1, -600, 120, 'in_service'],
        ['MA-010', 'Wi-Fi core switch', 'it', 'Server room', '', 'Cisco Catalyst 9300', 'CS-C93-662100', 5, -300, 420, 'in_service'],
        ['MA-011', 'Reservation server', 'it', 'Server room', '', 'Dell PowerEdge R750', 'DL-R750-18820', 5, -500, 230, 'in_service'],
        ['MA-012', 'Pool circulation pump', 'plumbing', 'Pool plant room', '', 'Grundfos CR 32-4', 'GR-CR32-71200', 2, -700, -120, 'in_service'],
        ['MA-013', 'Room 305 air conditioner', 'hvac', 'Room 305', '305', 'Daikin FXMQ', 'DK-FXMQ-30511', 0, -400, 50, 'in_service'],
        ['MA-014', 'Lobby chandelier', 'electrical', 'Main lobby', '', 'Custom crystal 48-light', 'LC-48-0001', 1, -2000, null, 'in_service'],
    ];

    /** title, details, priority, trade, asset code, room number, place, reported by (staff name), reported (days), due (days), vendor index, technician (staff name), end state,
     *  cost, what was done / reason, started (days), finished (days) */
    public const WORK_ORDERS = [
        ['Room 112 air conditioner not cooling', 'Guest reported the room stays warm.', 'high', 'hvac', '', '112', '', 'Kwame Asante', -17, -15, 0, 'Carlos Mendes', 'completed', '180.00', 'Cleaned the coil and refilled the refrigerant. Room is cold again.', -16, -15],
        ['LED retrofit of lobby lights', 'Replace old halogen spots in the lobby ceiling with LED.', 'normal', 'electrical', 'MA-014', '', '', 'Jin-woo Kim', -16, -10, 1, 'Carlos Mendes', 'completed', '420.00', 'All 36 spots replaced with LED. Power use is lower.', -14, -12],
        ['Lift A door sensor fault', 'Doors close on guests and reopen.', 'urgent', 'lift', 'MA-003', '', '', 'Charlotte Pemberton', -14, -13, 3, 'Jin-woo Kim', 'completed', '650.00', 'Replaced the door sensor and tested 50 cycles.', -14, -13],
        ['Combi oven error E14', 'Oven stops with error E14 during breakfast service.', 'high', 'kitchen', 'MA-006', '', '', 'Antoine Laurent', -13, -12, 4, 'Carlos Mendes', 'completed', '310.00', 'Steam generator descaled and sensor replaced.', -13, -12],
        ['Room 204 leaking tap', 'Basin tap drips all night.', 'normal', 'plumbing', '', '204', '', 'Grace Wanjiku', -12, -10, null, 'Carlos Mendes', 'completed', '25.00', 'Replaced the cartridge and washers.', -12, -11],
        ['Pool pump is noisy', 'Loud humming from the pool plant room.', 'normal', 'plumbing', 'MA-012', '', '', 'Kofi Boateng', -11, -8, 2, 'Jin-woo Kim', 'completed', '240.00', 'Bearing replaced and pump realigned.', -10, -9],
        ['Room 407 TV shows no signal', 'TV box not responding.', 'low', 'it', '', '407', '', 'Sofia Martinez', -10, -8, null, 'Carlos Mendes', 'completed', '0.00', 'Set-top box restarted and cable reseated.', -10, -10],
        ['Wi-Fi dead zone on the third floor', 'Weak signal near rooms 305 to 310.', 'high', 'it', 'MA-010', '', '', 'Hannah Mueller', -9, -7, 5, 'Jin-woo Kim', 'completed', '150.00', 'Added an access point and changed the channel plan.', -9, -8],
        ['Replace bulbs in level 2 corridor', 'Six bulbs are out.', 'low', 'electrical', '', '', 'Level 2 corridor', 'Maria Santos', -8, -6, null, 'Carlos Mendes', 'completed', '36.00', 'Six LED bulbs fitted.', -8, -8],
        ['Generator monthly load test', 'Monthly run under load for 30 minutes.', 'normal', 'general', 'MA-005', '', '', 'Jin-woo Kim', -7, -6, null, 'Carlos Mendes', 'completed', '0.00', 'Ran 30 minutes under load. Fuel and oil levels are good.', -7, -7],
        ['Room 310 bathroom door lock', 'Lock sticks and the door will not open from inside.', 'normal', 'carpentry', '', '310', '', 'Fatuma Juma', -6, -4, null, 'Carlos Mendes', 'completed', '45.00', 'Lock cylinder replaced from stores.', -6, -5],
        ['Laundry dryer belt replacement', 'Drum turns slowly.', 'normal', 'general', 'MA-009', '', '', 'Mei Lin Chen', -5, -2, 1, 'Jin-woo Kim', 'completed', '95.00', 'New drive belt fitted.', -4, -3],
        ['Room 305 air conditioner fan noise', 'Rattling noise when the fan runs fast.', 'high', 'hvac', 'MA-013', '305', '', 'Sofia Martinez', -2, 1, 0, 'Carlos Mendes', 'in_progress', '', '', -1, null],
        ['Chiller no. 2 service', 'Service before the warranty ends.', 'normal', 'hvac', 'MA-002', '', '', 'Jin-woo Kim', -3, 5, 0, 'Jin-woo Kim', 'in_progress', '', '', -1, null],
        ['Lift B annual inspection', 'Yearly safety inspection by the lift company.', 'normal', 'lift', 'MA-004', '', '', 'Yusuf Hassan', -2, 3, 3, 'Jin-woo Kim', 'in_progress', '', '', 0, null],
        ['Cold room compressor fault', 'Temperature rises at night.', 'urgent', 'kitchen', 'MA-007', '', '', 'Antoine Laurent', -4, -1, 4, 'Carlos Mendes', 'on_hold', '', 'Waiting for the compressor part from the supplier (arrives in 5 days).', -3, null],
        ['Room 208 ceiling water damage', 'Stain on the ceiling after a pipe leak above.', 'high', 'general', '', '208', '', 'Maria Santos', -6, 4, null, 'Carlos Mendes', 'on_hold', '', 'Waiting for the ceiling to dry before the painter comes.', -5, null],
        ['Replace worn carpet in level 4 corridor', 'Carpet is frayed near the lift.', 'low', 'general', '', '', 'Level 4 corridor', 'Charlotte Pemberton', -1, 10, null, '', 'open', '', '', null, null],
        ['Pool deck lights flicker', 'Three lights flicker in the evening.', 'normal', 'electrical', '', '', 'Pool deck', 'Tendai Moyo', 0, 3, 1, '', 'open', '', '', null, null],
        ['Garden irrigation timer', 'Sprinklers run at noon instead of morning.', 'low', 'general', '', '', 'Garden', 'Kofi Boateng', -2, 7, null, 'Kofi Boateng', 'open', '', '', null, null],
        ['Ballroom projector lamp', 'Image is dim. A conference is booked this week.', 'high', 'it', '', '', 'Grand Ballroom', 'Naomi Sato', 0, 2, 5, '', 'open', '', '', null, null],
        ['Repaint lobby wall', 'Scuff marks near the entrance.', 'low', 'general', '', '', 'Main lobby', 'Charlotte Pemberton', -10, 5, null, '', 'cancelled', '', 'Postponed to next quarter by the manager.', null, null],
    ];

    /** title, asset code, frequency, start (days from today), checklist, vendor index */
    public const SCHEDULES = [
        ['Chiller quarterly service', 'MA-001', 'quarterly', -4, 'Check pressures, clean condenser, test alarms.', 0],
        ['Generator monthly test run', 'MA-005', 'monthly', 15, 'Run 30 minutes under load. Check fuel, oil and coolant.', 1],
        ['Lift monthly service', 'MA-003', 'monthly', 6, 'Lubricate, test doors and emergency phone.', 3],
        ['Combi oven descaling', 'MA-006', 'monthly', -1, 'Run the descale cycle and check seals.', 4],
        ['Cold room temperature check', 'MA-007', 'weekly', 2, 'Log temperature. Clean the coils.', 4],
        ['Pool pump inspection', 'MA-012', 'monthly', 12, 'Check bearings, seals and pressure.', 2],
        ['Server room backup test', 'MA-011', 'monthly', 20, 'Restore one backup and record the result.', 5],
        ['Washing machine service', 'MA-008', 'quarterly', 30, 'Check drum, pumps and door seal.', 1],
    ];

    /** item, par level, clean in store, in use, in laundry, damaged */
    public const LINEN = [
        ['Bed sheet (queen)', 240, 96, 118, 22, 4], ['Bed sheet (twin)', 120, 52, 40, 12, 2], ['Duvet cover', 200, 88, 84, 18, 3], ['Pillowcase', 480, 210, 196, 40, 9],
        ['Bath towel', 520, 214, 224, 58, 12], ['Hand towel', 420, 180, 160, 36, 7], ['Bath mat', 160, 70, 62, 14, 3], ['Bathrobe', 90, 38, 34, 8, 2],
        ['Banquet tablecloth (white)', 80, 44, 20, 10, 1], ['Napkin (cloth)', 600, 320, 180, 60, 14],
    ];

    /** housekeeping staff who take the tasks */
    public const ATTENDANTS = ['Grace Wanjiku', 'Fatuma Juma', 'Maria Santos', 'Mei Lin Chen'];

    public const PURPOSES = ['leisure', 'leisure', 'leisure', 'business', 'business', 'family', 'other'];

    /** Working hours by department: check-in, check-out */
    public const HOURS = [
        'management' => ['08:30', '17:30'], 'front_office' => ['07:00', '15:00'], 'accounts' => ['09:00', '17:00'], 'housekeeping' => ['06:30', '14:30'],
        'food_beverage' => ['11:00', '19:00'], 'kitchen' => ['06:00', '14:00'], 'hr_admin' => ['09:00', '17:00'], 'security' => ['14:00', '22:00'],
        'maintenance' => ['08:00', '16:00'], 'sales_marketing' => ['09:00', '17:00'],
    ];
}
