<?php
// Dahiinn P8.S9 ID-0007 LOCKED R1

namespace App\Support;

/**
 * System options of the Settings page. Each option is stored as a setting row (key "opt.<name>") at chain or property level,
 * inherits downwards and can be locked by head office. Values here are the built-in defaults ("default, owner to confirm").
 * type: choice | number | language | timezone
 */
class SettingOptions
{
    public static function all(): array
    {
        $yes = ['on' => 'On', 'off' => 'Off'];
        return [
            'language' => ['label' => 'Default language', 'type' => 'language', 'default' => 'en', 'hint' => 'English is the default. This changes the screens only for people who have not chosen their own language in My Account.', 'group' => 'Language and time'],
            'timezone' => ['label' => 'Default time zone', 'type' => 'timezone', 'default' => 'UTC', 'hint' => 'Starting zone for people without their own zone (a property has its own zone as well).', 'group' => 'Language and time'],
            'week_start' => ['label' => 'Week starts on', 'type' => 'choice', 'default' => '1', 'choices' => ['0' => 'Sunday', '1' => 'Monday', '6' => 'Saturday'], 'group' => 'Language and time'],
            'clock' => ['label' => 'Clock', 'type' => 'choice', 'default' => '24', 'choices' => ['24' => '24-hour', '12' => '12-hour (am/pm)'], 'group' => 'Language and time'],
            'date_format' => ['label' => 'Date format', 'type' => 'choice', 'default' => 'd/m/Y', 'choices' => ['d/m/Y' => 'day/month/year', 'm/d/Y' => 'month/day/year', 'Y-m-d' => 'year-month-day', 'd.m.Y' => 'day.month.year'], 'group' => 'Language and time'],
            'calendar' => ['label' => 'Second calendar beside Gregorian', 'type' => 'choice', 'default' => 'none', 'choices' => ['none' => 'None', 'hijri' => 'Hijri', 'persian' => 'Persian (Solar Hijri)', 'bikram' => 'Bikram Sambat'], 'hint' => 'The choice is stored now; the second date appears on screens from the sub-phases that show dates.', 'group' => 'Language and time'],
            'theme' => ['label' => 'Default theme', 'type' => 'choice', 'default' => 'auto', 'choices' => ['auto' => 'Follow the device', 'light' => 'Light', 'dark' => 'Dark'], 'hint' => 'Each person can choose his own on My Account or with the theme button.', 'group' => 'Look'],
            'charts_on' => ['label' => 'Charts and graphs', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'Switches every chart, the Chart Gallery and the dashboards on or off. When off they are also blocked on the server.', 'group' => 'Charts'],
            'chart_palette' => ['label' => 'Colour theme (Ocean, Emerald, Sunset, Violet, Slate)', 'type' => 'choice', 'default' => 'ocean', 'choices' => ['ocean' => 'Ocean', 'emerald' => 'Emerald', 'sunset' => 'Sunset', 'violet' => 'Violet', 'slate' => 'Slate'], 'hint' => 'Colours the charts and the whole platform. Light or dark is set by Default theme above.', 'group' => 'Look'],
            'chart_band' => ['label' => 'Charts at the front of each section', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'A band of charts above the sub-features of every section (Rooms, Guests, Billing and so on). When off it is also blocked on the server.', 'group' => 'Charts'],
            'chart_powerbi' => ['label' => 'Power BI style features', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'KPI cards with target, change and trend line, period slicers, click-to-filter, drill-down to a month and full screen. When off, the server ignores filters and sends plain figures.', 'group' => 'Charts'],
            'chart_target_occupancy' => ['label' => 'Occupancy target (percent)', 'type' => 'number', 'default' => '70', 'min' => 10, 'max' => 100, 'hint' => 'Shown as a target bar on the occupancy figure card.', 'group' => 'Charts'],
            'chart_export' => ['label' => 'Chart export (PNG, SVG, CSV)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'The export buttons on each chart. The Print buttons stay.', 'group' => 'Charts'],
            'chart_top_n' => ['label' => 'Largest items shown in a chart (the rest become Other)', 'type' => 'number', 'default' => '8', 'min' => 3, 'max' => 20, 'group' => 'Charts'],
            'chart_max_points' => ['label' => 'Most points drawn in one chart', 'type' => 'number', 'default' => '400', 'min' => 10, 'max' => 2000, 'hint' => 'Longer lists are cut by the server.', 'group' => 'Charts'],
            'chart_t_area' => ['label' => 'Chart type: smooth area line', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_mirror' => ['label' => 'Chart type: mirrored bars', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_tubes' => ['label' => 'Chart type: tube meters', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_rings' => ['label' => 'Chart type: stacked rings', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_hbars' => ['label' => 'Chart type: progress bars', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_donut' => ['label' => 'Chart type: ring (donut)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_gauge' => ['label' => 'Chart type: half-circle gauge', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_radar' => ['label' => 'Chart type: radar', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_barline' => ['label' => 'Chart type: bars with a line', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_mountains' => ['label' => 'Chart type: mountain curves', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_monthbars' => ['label' => 'Chart type: monthly bars', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_saved_views' => ['label' => 'Saved views (period and filters kept under a name)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'A person can save the slicer and click choices of the overview under a name. They are kept in that person\'s browser. Needs Power BI style features.', 'group' => 'Charts'],
            'chart_t_funnel' => ['label' => 'Chart type: funnel', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_waterfall' => ['label' => 'Chart type: waterfall', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_bullet' => ['label' => 'Chart type: bars against a target', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_heatmap' => ['label' => 'Chart type: heat map', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_table' => ['label' => 'Chart type: table with colour rules', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_matrix' => ['label' => 'Chart type: matrix with totals', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_tabs' => ['label' => 'Chart type: tabs and the phase wheel', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'ai_assistant' => ['label' => 'Help assistant (AI)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'Also needs a plan that includes it and an API key on the server; without a key a built-in keyword help is used.', 'group' => 'Features'],
            'offline_mode' => ['label' => 'Offline mode', 'type' => 'choice', 'default' => 'off', 'choices' => $yes, 'hint' => 'Stored now; the offline queue arrives in sub-phase 1.4.', 'group' => 'Features'],
            'print' => ['label' => 'Print', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'pdf' => ['label' => 'PDF', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'export' => ['label' => 'Excel / CSV export', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'import' => ['label' => 'Excel / CSV import', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'sensitive_export' => ['label' => 'Who may export sensitive fields', 'type' => 'choice', 'default' => 'owner', 'choices' => ['nobody' => 'Nobody', 'owner' => 'Owner only', 'managers' => 'Owner and managers'], 'hint' => 'Sensitive fields: ID numbers, phone numbers, salaries, bank details. Every export is logged from sub-phase 1.4.', 'group' => 'Privacy'],
            'chat_retention_days' => ['label' => 'Keep chat messages (days)', 'type' => 'number', 'default' => '365', 'min' => 30, 'max' => 3650, 'group' => 'Privacy'],
            'call_retention_days' => ['label' => 'Keep call log (days)', 'type' => 'number', 'default' => '365', 'min' => 30, 'max' => 3650, 'group' => 'Privacy'],
            'tax_mode' => ['label' => 'Prices and tax', 'type' => 'choice', 'default' => 'exclusive', 'choices' => ['exclusive' => 'Tax added on top', 'inclusive' => 'Tax included in the price'], 'hint' => 'Default for new rates; each rate plan can differ from sub-phase 2.1.', 'group' => 'Money'],
        ];
    }

    public static function key(string $name): string
    {
        return 'opt.' . $name;
    }

    public static function defaultOf(string $name): string
    {
        return (string) (self::all()[$name]['default'] ?? '');
    }

    /** Returns the cleaned value, or null when it is not valid for this option. */
    public static function clean(string $name, $value): ?string
    {
        $o = self::all()[$name] ?? null;
        if ($o === null || !is_scalar($value)) {
            return null;
        }
        $v = trim((string) $value);
        switch ($o['type']) {
            case 'choice':
                return array_key_exists($v, $o['choices']) ? $v : null;
            case 'number':
                if (!ctype_digit($v)) {
                    return null;
                }
                return ((int) $v >= $o['min'] && (int) $v <= $o['max']) ? (string) (int) $v : null;
            case 'timezone':
                return in_array($v, \DateTimeZone::listIdentifiers(), true) ? $v : null;
            case 'language':
                return preg_match('/^[A-Za-z]{2,3}(-[A-Za-z]{2,4})?$/', $v) ? $v : null;
        }
        return null;
    }
}
