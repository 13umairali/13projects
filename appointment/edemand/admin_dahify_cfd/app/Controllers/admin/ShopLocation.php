<?php

namespace App\Controllers\admin;

use App\Controllers\admin\Admin;

/**
 * Shop Location (single shop setup)
 *
 * Admin page:   /admin/settings/shop-location   (type or pick the city, paste a Google Maps link)
 * Public feed:  /shop-location.json             (read by the website's shop-location.js)
 *
 * Rules used to find the map position (first match wins):
 *   1. Latitude + Longitude typed by the admin
 *   2. Coordinates found inside the pasted Google Maps link
 *      (short links such as maps.app.goo.gl are opened once on save to find them)
 *   3. Address + City text (Google searches it)
 */
class ShopLocation extends Admin
{
    private $db;
    private $superadmin;

    public function __construct()
    {
        parent::__construct();
        $this->superadmin = $this->session->get('email');
        $this->db = \Config\Database::connect();
        helper('function');
    }

    // ------------------------------------------------------------------
    //  ADMIN PAGE
    // ------------------------------------------------------------------
    public function index()
    {
        if (!$this->isLoggedIn || !$this->userIsAdmin) {
            return redirect('admin/login');
        }

        $saved = get_settings('shop_location', true);
        $this->data['shop'] = array_merge($this->defaults(), is_array($saved) ? $saved : []);
        $this->data['shop_embed'] = $this->buildEmbed($this->data['shop']);

        setPageInfo($this->data, 'Shop Location | ' . labels('admin_panel', 'Admin Panel'), 'shop_location');
        return view('backend/admin/template', $this->data);
    }

    public function save()
    {
        if (!$this->isLoggedIn || !$this->userIsAdmin) {
            return redirect('admin/login');
        }

        if (
            $this->superadmin !== 'superadmin@gmail.com' &&
            defined('ALLOW_MODIFICATION') && ALLOW_MODIFICATION == 0
        ) {
            return $this->back(labels(DEMO_MODE_ERROR, DEMO_MODE_ERROR), 'error');
        }

        try {
            $old = array_merge($this->defaults(), (array) get_settings('shop_location', true));

            // The global sanitizer HTML-encodes inputs, so decode before using them.
            $get = function ($key) {
                $v = $this->request->getPost($key);
                return trim(html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            };

            $new = [
                'enabled'     => $this->request->getPost('enabled') ? 1 : 0,
                'name'        => mb_substr($get('name'), 0, 120),
                'city'        => mb_substr($get('city'), 0, 80),
                'address'     => mb_substr($get('address'), 0, 250),
                'phone'       => mb_substr($get('phone'), 0, 40),
                'maps_url'    => $get('maps_url'),
                'lat'         => $get('lat'),
                'lng'         => $get('lng'),
                'use_default' => $this->request->getPost('use_default') ? 1 : 0,
            ];

            // ---- validate the link ----
            if ($new['maps_url'] !== '') {
                if (!$this->isAllowedMapsUrl($new['maps_url'])) {
                    return $this->back('Please paste a valid Google Maps link (google.com/maps, maps.app.goo.gl or goo.gl/maps).', 'error');
                }
            }

            // ---- validate typed coordinates ----
            if ($new['lat'] !== '' || $new['lng'] !== '') {
                if (!is_numeric($new['lat']) || !is_numeric($new['lng']) || abs((float) $new['lat']) > 90 || abs((float) $new['lng']) > 180) {
                    return $this->back('Latitude must be between -90 and 90, and longitude between -180 and 180.', 'error');
                }
            }

            // ---- rule 2: find coordinates from the link when none typed ----
            $autoFound = false;
            if ($new['lat'] === '' && $new['lng'] === '' && $new['maps_url'] !== '') {
                $p = $this->extractLatLng($new['maps_url']);
                if (!$p) {
                    $p = $this->extractLatLng($this->resolveShortLink($new['maps_url']));
                }
                if ($p) {
                    $new['lat'] = $p['lat'];
                    $new['lng'] = $p['lng'];
                    $autoFound = true;
                }
            }
            if ($new['lat'] !== '') {
                $new['lat'] = number_format((float) $new['lat'], 6, '.', '');
                $new['lng'] = number_format((float) $new['lng'], 6, '.', '');
            }

            // ---- optional: make it the website's default location ----
            $syncMsg = '';
            $web = get_settings('web_settings', true);
            $web = is_array($web) ? $web : [];
            if ($new['use_default']) {
                if ($new['lat'] === '') {
                    return $this->back('To use this as the website default location, coordinates are needed. Paste the full Google Maps link or type Latitude and Longitude.', 'error');
                }
                $web['default_latitude'] = $new['lat'];
                $web['default_longitude'] = $new['lng'];
                $web['disable_landing_page_settings_status'] = 1;
                foreach (['rating_section_status', 'faq_section_status', 'category_section_status', 'process_flow_status'] as $k) {
                    $web[$k] = 0;
                }
                $this->update_setting('web_settings', json_encode($web));
                $syncMsg = ' Website default location updated.';
            } elseif (!empty($old['use_default'])) {
                $web['disable_landing_page_settings_status'] = 0;
                $web['default_latitude'] = '';
                $web['default_longitude'] = '';
                $this->update_setting('web_settings', json_encode($web));
                $syncMsg = ' Website default location turned off.';
            }

            $this->update_setting('shop_location', json_encode($new));

            $msg = 'Shop location saved.' . $syncMsg;
            if ($autoFound) {
                $msg .= ' Coordinates found from your link: ' . $new['lat'] . ', ' . $new['lng'] . '.';
            } elseif ($new['lat'] === '' && $new['maps_url'] !== '') {
                $msg .= ' (No coordinates could be read from the link. The map will use the address/city text. For an exact pin, type Latitude and Longitude.)';
            }
            return $this->back($msg, 'success');
        } catch (\Throwable $th) {
            log_message('error', 'ShopLocation::save ' . $th->getMessage());
            return $this->back('Something went wrong while saving. Please try again.', 'error');
        }
    }

    // ------------------------------------------------------------------
    //  PUBLIC FEED used by the website  (GET /shop-location.json)
    // ------------------------------------------------------------------
    public function publicJson()
    {
        $s = get_settings('shop_location', true);
        $s = array_merge($this->defaults(), is_array($s) ? $s : []);

        $out = ['enabled' => false];
        if (!empty($s['enabled'])) {
            $embed = $this->buildEmbed($s);
            $out = [
                'enabled'   => $embed !== '',
                'name'      => $s['name'],
                'city'      => $s['city'],
                'address'   => $s['address'],
                'phone'     => $s['phone'],
                'maps_url'  => $s['maps_url'],
                'lat'       => $s['lat'],
                'lng'       => $s['lng'],
                'embed_url' => $embed,
            ];
        }

        return $this->response
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Cache-Control', 'public, max-age=60')
            ->setJSON($out);
    }

    // ------------------------------------------------------------------
    //  helpers
    // ------------------------------------------------------------------
    private function defaults(): array
    {
        return [
            'enabled' => 1, 'name' => '', 'city' => '', 'address' => '', 'phone' => '',
            'maps_url' => '', 'lat' => '', 'lng' => '', 'use_default' => 0,
        ];
    }

    private function buildEmbed(array $s): string
    {
        if ($s['lat'] !== '' && $s['lng'] !== '') {
            $q = $s['lat'] . ',' . $s['lng'];
        } else {
            $q = trim($s['address'] . ' ' . $s['city']);
        }
        return $q === '' ? '' : 'https://www.google.com/maps?q=' . rawurlencode($q) . '&z=16&output=embed';
    }

    private function isAllowedMapsUrl(string $url): bool
    {
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return (bool) preg_match('/(^|\.)(google\.[a-z.]+|goo\.gl|g\.co)$/', $host);
    }

    private function extractLatLng(?string $url): ?array
    {
        if (!$url) {
            return null;
        }
        $url = urldecode($url);
        if (preg_match('/!3d(-?\d+\.?\d*)!4d(-?\d+\.?\d*)/', $url, $m)) {
            return ['lat' => $m[1], 'lng' => $m[2]];
        }
        if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m)) {
            return ['lat' => $m[1], 'lng' => $m[2]];
        }
        if (preg_match('/[?&](?:q|query|ll|destination)=(-?\d+\.\d+)[, +]+(-?\d+\.\d+)/', $url, $m)) {
            return ['lat' => $m[1], 'lng' => $m[2]];
        }
        return null;
    }

    /** Opens a short Google link once and returns the final address (or ''). */
    private function resolveShortLink(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (!preg_match('/(^|\.)(goo\.gl|g\.co)$/', $host) && $host !== 'maps.app.goo.gl') {
            return '';
        }
        if (!function_exists('curl_init')) {
            return '';
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 6,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_NOBODY         => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; ShopLocation/1.0)',
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        @curl_exec($ch);
        $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        // (no curl_close(): it is deprecated in PHP 8.5 and does nothing since PHP 8.0)
        return $final;
    }

    private function back(string $message, string $type)
    {
        $_SESSION['toastMessage'] = $message;
        $_SESSION['toastMessageType'] = $type;
        $this->session->markAsFlashdata(['toastMessage', 'toastMessageType']);
        return redirect()->to('admin/settings/shop-location')->withCookies();
    }

    private function update_setting($variable, $value)
    {
        $builder = $this->db->table('settings');
        $builder->where('variable', $variable);
        if (exists(['variable' => $variable], 'settings')) {
            $this->db->transStart();
            $builder->update(['value' => $value]);
            $this->db->transComplete();
        } else {
            $this->db->transStart();
            $builder->insert(['variable' => $variable, 'value' => $value]);
            $this->db->transComplete();
        }
        return $this->db->transStatus();
    }
}
