<?php
// Dahiinn P1.S1 ID-0076 LOCKED R1

namespace App\Support;

/**
 * Seed values as plain arrays. EVERY country value is a starting point, marked "(verify)" in the product:
 * tax rates, e-invoicing status, emergency numbers and week start must be confirmed with a local expert.
 */
class SeedData
{
    /** code, English name, native name, direction */
    public static function languages(): array
    {
        return [
            ['en', 'English', 'English', 'ltr'],
            ['ar', 'Arabic', 'العربية', 'rtl'],
            ['ur', 'Urdu', 'اردو', 'rtl'],
            ['hi', 'Hindi', 'हिन्दी', 'ltr'],
            ['bn', 'Bengali', 'বাংলা', 'ltr'],
            ['pa', 'Punjabi (Gurmukhi)', 'ਪੰਜਾਬੀ', 'ltr'],
            ['pa-Arab', 'Punjabi (Shahmukhi)', 'پنجابی', 'rtl'],
            ['fa', 'Persian', 'فارسی', 'rtl'],
            ['ps', 'Pashto', 'پښتو', 'rtl'],
            ['tr', 'Turkish', 'Türkçe', 'ltr'],
            ['fr', 'French', 'Français', 'ltr'],
            ['de', 'German', 'Deutsch', 'ltr'],
            ['es', 'Spanish', 'Español', 'ltr'],
            ['pt', 'Portuguese', 'Português', 'ltr'],
            ['it', 'Italian', 'Italiano', 'ltr'],
            ['ru', 'Russian', 'Русский', 'ltr'],
            ['zh', 'Chinese (Simplified)', '简体中文', 'ltr'],
            ['ja', 'Japanese', '日本語', 'ltr'],
            ['ko', 'Korean', '한국어', 'ltr'],
            ['id', 'Indonesian', 'Bahasa Indonesia', 'ltr'],
            ['ms', 'Malay', 'Bahasa Melayu', 'ltr'],
            ['th', 'Thai', 'ไทย', 'ltr'],
            ['vi', 'Vietnamese', 'Tiếng Việt', 'ltr'],
            ['nl', 'Dutch', 'Nederlands', 'ltr'],
            ['pl', 'Polish', 'Polski', 'ltr'],
            ['sv', 'Swedish', 'Svenska', 'ltr'],
            ['el', 'Greek', 'Ελληνικά', 'ltr'],
            ['he', 'Hebrew', 'עברית', 'rtl'],
            ['sw', 'Swahili', 'Kiswahili', 'ltr'],
            ['ta', 'Tamil', 'தமிழ்', 'ltr'],
            ['fil', 'Filipino', 'Filipino', 'ltr'],
        ];
    }

    /**
     * code, name, currency, default time zone, phone prefix, date format, week start (0 Sun ... 6 Sat),
     * languages, tax label, standard tax rate %, e-invoice status, police, ambulance, fire
     */
    private static function countryRows(): array
    {
        return [
            ['PK', 'Pakistan', 'PKR', 'Asia/Karachi', '+92', 'd/m/Y', 1, 'ur,en,pa', 'Sales tax', 18, 'placeholder', '15', '1122', '16'],
            ['IN', 'India', 'INR', 'Asia/Kolkata', '+91', 'd/m/Y', 0, 'hi,en,bn,ta', 'GST', 18, 'placeholder', '100', '102', '101'],
            ['BD', 'Bangladesh', 'BDT', 'Asia/Dhaka', '+880', 'd/m/Y', 0, 'bn,en', 'VAT', 15, 'none', '999', '999', '999'],
            ['LK', 'Sri Lanka', 'LKR', 'Asia/Colombo', '+94', 'd/m/Y', 1, 'en,ta', 'VAT', 18, 'none', '119', '1990', '110'],
            ['NP', 'Nepal', 'NPR', 'Asia/Kathmandu', '+977', 'd/m/Y', 0, 'en,hi', 'VAT', 13, 'none', '100', '102', '101'],
            ['AE', 'United Arab Emirates', 'AED', 'Asia/Dubai', '+971', 'd/m/Y', 1, 'ar,en', 'VAT', 5, 'placeholder', '999', '998', '997'],
            ['SA', 'Saudi Arabia', 'SAR', 'Asia/Riyadh', '+966', 'd/m/Y', 0, 'ar,en', 'VAT', 15, 'clearance', '999', '997', '998'],
            ['QA', 'Qatar', 'QAR', 'Asia/Qatar', '+974', 'd/m/Y', 0, 'ar,en', 'No VAT yet', 0, 'none', '999', '999', '999'],
            ['KW', 'Kuwait', 'KWD', 'Asia/Kuwait', '+965', 'd/m/Y', 0, 'ar,en', 'No VAT yet', 0, 'none', '112', '112', '112'],
            ['OM', 'Oman', 'OMR', 'Asia/Muscat', '+968', 'd/m/Y', 0, 'ar,en', 'VAT', 5, 'none', '9999', '9999', '9999'],
            ['BH', 'Bahrain', 'BHD', 'Asia/Bahrain', '+973', 'd/m/Y', 0, 'ar,en', 'VAT', 10, 'none', '999', '999', '999'],
            ['JO', 'Jordan', 'JOD', 'Asia/Amman', '+962', 'd/m/Y', 0, 'ar,en', 'General sales tax', 16, 'placeholder', '911', '911', '911'],
            ['LB', 'Lebanon', 'LBP', 'Asia/Beirut', '+961', 'd/m/Y', 1, 'ar,fr,en', 'VAT', 11, 'none', '112', '140', '175'],
            ['IQ', 'Iraq', 'IQD', 'Asia/Baghdad', '+964', 'd/m/Y', 0, 'ar', 'No VAT', 0, 'none', '104', '122', '115'],
            ['IR', 'Iran', 'IRR', 'Asia/Tehran', '+98', 'Y/m/d', 6, 'fa', 'VAT', 10, 'placeholder', '110', '115', '125'],
            ['EG', 'Egypt', 'EGP', 'Africa/Cairo', '+20', 'd/m/Y', 6, 'ar,en', 'VAT', 14, 'clearance', '122', '123', '180'],
            ['MA', 'Morocco', 'MAD', 'Africa/Casablanca', '+212', 'd/m/Y', 1, 'ar,fr', 'VAT', 20, 'none', '19', '15', '15'],
            ['TN', 'Tunisia', 'TND', 'Africa/Tunis', '+216', 'd/m/Y', 1, 'ar,fr', 'VAT', 19, 'none', '197', '190', '198'],
            ['DZ', 'Algeria', 'DZD', 'Africa/Algiers', '+213', 'd/m/Y', 0, 'ar,fr', 'VAT', 19, 'none', '17', '14', '14'],
            ['TR', 'Turkey', 'TRY', 'Europe/Istanbul', '+90', 'd.m.Y', 1, 'tr,en', 'VAT', 20, 'clearance', '155', '112', '110'],
            ['GB', 'United Kingdom', 'GBP', 'Europe/London', '+44', 'd/m/Y', 1, 'en', 'VAT', 20, 'none', '999', '999', '999'],
            ['IE', 'Ireland', 'EUR', 'Europe/Dublin', '+353', 'd/m/Y', 1, 'en', 'VAT (hospitality rate differs)', 23, 'none', '112', '112', '112'],
            ['FR', 'France', 'EUR', 'Europe/Paris', '+33', 'd/m/Y', 1, 'fr', 'TVA', 20, 'placeholder', '17', '15', '18'],
            ['DE', 'Germany', 'EUR', 'Europe/Berlin', '+49', 'd.m.Y', 1, 'de', 'MwSt', 19, 'placeholder', '110', '112', '112'],
            ['ES', 'Spain', 'EUR', 'Europe/Madrid', '+34', 'd/m/Y', 1, 'es', 'IVA', 21, 'placeholder', '112', '112', '112'],
            ['IT', 'Italy', 'EUR', 'Europe/Rome', '+39', 'd/m/Y', 1, 'it', 'IVA', 22, 'clearance', '112', '118', '115'],
            ['NL', 'Netherlands', 'EUR', 'Europe/Amsterdam', '+31', 'd-m-Y', 1, 'nl', 'BTW', 21, 'none', '112', '112', '112'],
            ['PT', 'Portugal', 'EUR', 'Europe/Lisbon', '+351', 'd/m/Y', 1, 'pt', 'IVA', 23, 'placeholder', '112', '112', '112'],
            ['CH', 'Switzerland', 'CHF', 'Europe/Zurich', '+41', 'd.m.Y', 1, 'de,fr,it', 'VAT', 8.1, 'none', '117', '144', '118'],
            ['SE', 'Sweden', 'SEK', 'Europe/Stockholm', '+46', 'Y-m-d', 1, 'sv,en', 'Moms', 25, 'none', '112', '112', '112'],
            ['PL', 'Poland', 'PLN', 'Europe/Warsaw', '+48', 'd.m.Y', 1, 'pl', 'VAT', 23, 'placeholder', '997', '999', '998'],
            ['GR', 'Greece', 'EUR', 'Europe/Athens', '+30', 'd/m/Y', 1, 'el,en', 'VAT', 24, 'placeholder', '100', '166', '199'],
            ['RU', 'Russia', 'RUB', 'Europe/Moscow', '+7', 'd.m.Y', 1, 'ru', 'VAT', 20, 'none', '102', '103', '101'],
            ['US', 'United States', 'USD', 'America/New_York', '+1', 'm/d/Y', 0, 'en,es', 'Sales tax (varies by state)', 0, 'none', '911', '911', '911'],
            ['CA', 'Canada', 'CAD', 'America/Toronto', '+1', 'Y-m-d', 0, 'en,fr', 'GST/HST', 5, 'none', '911', '911', '911'],
            ['MX', 'Mexico', 'MXN', 'America/Mexico_City', '+52', 'd/m/Y', 0, 'es', 'IVA', 16, 'clearance', '911', '911', '911'],
            ['BR', 'Brazil', 'BRL', 'America/Sao_Paulo', '+55', 'd/m/Y', 0, 'pt', 'Municipal service tax (varies)', 0, 'clearance', '190', '192', '193'],
            ['CN', 'China', 'CNY', 'Asia/Shanghai', '+86', 'Y/m/d', 1, 'zh', 'VAT', 6, 'placeholder', '110', '120', '119'],
            ['JP', 'Japan', 'JPY', 'Asia/Tokyo', '+81', 'Y/m/d', 0, 'ja,en', 'Consumption tax', 10, 'none', '110', '119', '119'],
            ['KR', 'South Korea', 'KRW', 'Asia/Seoul', '+82', 'Y/m/d', 0, 'ko', 'VAT', 10, 'placeholder', '112', '119', '119'],
            ['SG', 'Singapore', 'SGD', 'Asia/Singapore', '+65', 'd/m/Y', 1, 'en,zh,ms,ta', 'GST', 9, 'placeholder', '999', '995', '995'],
            ['MY', 'Malaysia', 'MYR', 'Asia/Kuala_Lumpur', '+60', 'd/m/Y', 1, 'ms,en', 'Sales and service tax', 8, 'placeholder', '999', '999', '994'],
            ['ID', 'Indonesia', 'IDR', 'Asia/Jakarta', '+62', 'd/m/Y', 1, 'id,en', 'VAT', 11, 'placeholder', '110', '118', '113'],
            ['TH', 'Thailand', 'THB', 'Asia/Bangkok', '+66', 'd/m/Y', 0, 'th,en', 'VAT', 7, 'placeholder', '191', '1669', '199'],
            ['VN', 'Vietnam', 'VND', 'Asia/Ho_Chi_Minh', '+84', 'd/m/Y', 1, 'vi,en', 'VAT', 10, 'placeholder', '113', '115', '114'],
            ['PH', 'Philippines', 'PHP', 'Asia/Manila', '+63', 'm/d/Y', 0, 'fil,en', 'VAT', 12, 'none', '911', '911', '911'],
            ['AU', 'Australia', 'AUD', 'Australia/Sydney', '+61', 'd/m/Y', 1, 'en', 'GST', 10, 'none', '000', '000', '000'],
            ['KE', 'Kenya', 'KES', 'Africa/Nairobi', '+254', 'd/m/Y', 1, 'sw,en', 'VAT', 16, 'placeholder', '999', '999', '999'],
        ];
    }

    private static function extraZones(string $code, string $default): array
    {
        return match ($code) {
            'US' => ['America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles'],
            'CA' => ['America/Toronto', 'America/Winnipeg', 'America/Edmonton', 'America/Vancouver'],
            'BR' => ['America/Sao_Paulo', 'America/Manaus'],
            'AU' => ['Australia/Sydney', 'Australia/Perth', 'Australia/Adelaide'],
            'RU' => ['Europe/Moscow', 'Asia/Yekaterinburg', 'Asia/Vladivostok'],
            'MX' => ['America/Mexico_City', 'America/Tijuana'],
            'ID' => ['Asia/Jakarta', 'Asia/Makassar'],
            default => [$default],
        };
    }

    /** @return array<int,array<string,mixed>> */
    public static function countries(): array
    {
        $out = [];
        foreach (self::countryRows() as $r) {
            [$code, $name, $cur, $tz, $phone, $date, $week, $langs, $taxLabel, $rate, $einv, $pol, $amb, $fire] = $r;
            $note = null;
            if ($einv === 'clearance') {
                $note = 'Invoices may have to be cleared or reported to the tax authority (verify the current rules). Dahiinn keeps a placeholder until confirmed.';
            } elseif ($einv === 'placeholder') {
                $note = 'A national e-invoicing scheme exists or is planned (verify). Dahiinn keeps a placeholder until the exact rules are confirmed.';
            }
            $methods = ['cash', 'card', 'bank_transfer'];
            if (in_array($code, ['PK', 'IN', 'BD', 'LK', 'NP', 'ID', 'PH', 'KE', 'TH', 'VN', 'MY', 'SG', 'CN'], true)) {
                $methods[] = 'mobile_wallet';
            }
            $out[] = [
                'code' => $code,
                'name' => $name,
                'currency_code' => $cur,
                'default_timezone' => $tz,
                'timezones' => self::extraZones($code, $tz),
                'languages' => explode(',', $langs),
                'phone_prefix' => $phone,
                'date_format' => $date,
                'week_start' => $week,
                'tax_defaults' => ['label' => $taxLabel, 'standard_rate' => $rate, 'note' => 'Starting point only (verify with a local accountant).'],
                'emergency_numbers' => ['police' => $pol, 'ambulance' => $amb, 'fire' => $fire],
                'payment_defaults' => ['methods' => $methods],
                'einvoice_status' => $einv,
                'einvoice_note' => $note,
            ];
        }
        return $out;
    }

    /** Four public plans. Prices are placeholders: "default, owner to confirm". Amounts are in USD cents. */
    public static function plans(): array
    {
        return [
            [
                'code' => 'starter', 'name' => 'Starter', 'sort_order' => 1,
                'description' => 'For one small hotel getting started.',
                'price_minor' => 4900, 'max_properties' => 1, 'max_rooms' => 40, 'max_users' => 10, 'max_channels' => 2,
                'highlights' => ['1 property, up to 40 rooms', 'Up to 10 staff users', 'Reservations, front desk and housekeeping', '2 channel connections'],
            ],
            [
                'code' => 'pro', 'name' => 'Pro', 'sort_order' => 2,
                'description' => 'For growing hotels and small groups.',
                'price_minor' => 12900, 'max_properties' => 3, 'max_rooms' => 150, 'max_users' => 40, 'max_channels' => 5,
                'highlights' => ['Up to 3 properties, 150 rooms', 'Up to 40 staff users', 'Restaurant, stores and purchasing', '5 channel connections'],
            ],
            [
                'code' => 'business', 'name' => 'Business', 'sort_order' => 3,
                'description' => 'For chains and busy resorts.',
                'price_minor' => 29900, 'max_properties' => 10, 'max_rooms' => 600, 'max_users' => 150, 'max_channels' => 10,
                'highlights' => ['Up to 10 properties, 600 rooms', 'Up to 150 staff users', 'Accounting, payroll and group reports', '10 channel connections'],
            ],
            [
                'code' => 'enterprise', 'name' => 'Enterprise', 'sort_order' => 4,
                'description' => 'For large chains. No limits on properties, rooms or users.',
                'price_minor' => 79900, 'max_properties' => null, 'max_rooms' => null, 'max_users' => null, 'max_channels' => null,
                'highlights' => ['Unlimited properties, rooms and users', 'Unlimited channel connections', 'Priority support', 'Custom onboarding'],
            ],
        ];
    }
}
