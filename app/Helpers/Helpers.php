<?php
/*
    |--------------------------------------------------------------------------
    | Detect Active URL Segment Function
    |--------------------------------------------------------------------------
    |
    | Compare given url segment with current url and return output if they match.
    | Very useful for navigation, marking if the link is active.
    |
    */

use App\Models\Setting;
use Illuminate\Support\Facades\Session;

/**
 * Check if current user is Super Admin (ID = 1 only)
 */
function isSuperAdmin(): bool
{
    return auth()->check() && auth()->user()->id == 1;
}

/**
 * Check user permission directly from database (fresh check)
 */
function canAccessFresh($permission): bool
{
    if (!auth()->check()) {
        return false;
    }

    // Super Admin bypass
    if (auth()->user()->id == 1) {
        return true;
    }

    // Get fresh user with roles and permissions from database
    $user = \App\Models\User::with(['roles.permissions'])->find(auth()->id());

    if (!$user) {
        return false;
    }

    // Check if user has the permission through any role
    foreach ($user->roles as $role) {
        foreach ($role->permissions as $perm) {
            if ($perm->name === $permission) {
                return true;
            }
        }
    }

    return false;
}


function campInventory()
{
    return $campInventory = [
        'حمام كرفان (Caravan toilet)' => 1,
        'معطر اليدين (Hand freshener)' => 8,
        'شمعة + كريم لوشن (Candle + lotion)' => 1,
        'مزهرية ورد حمام + مناديل (Flower tissue + vase)' => 1,
        'معطر الجو (Toilet air freshener)' => 9,
        'حفرة البالوعة (Drain hole)' => 1,
        'كيس قمامة + بروش حمام (Garbage bag + bathroom brooch)' => 11,
        'محلول البالوعة (B.T Chemical)' => 1,
        'صابون غسيل اليد (Hand washing soap)' => 7,
        'تعبئة خزان الماء (Filling water tank)' => 1,
        'معطر المرحاض (Toilet freshener)' => 10,
        'البرونزي (Bronze)' => 12,
        'جنريتر (Generator)' => 13,
        'دبة بترول (Petrol tank)' => 14,
        'إضاءة صفراء (Yellow lighting)' => 16,
        'رواق (Covered porch)' => 15,
        'كشاف أبيض (White flashlight)' => 17,
        'توصيلات (Connections)' => 18,
        'ستاند المخيم (Camp stand)' => 19,
        'إضاءة ستراب (Strap lighting)' => 20,
        'إضاءة زينة 1 (Decorative lighting 1)' => 21,
        'إضاءة زينة 2 (Decorative lighting 2)' => 22,
        'عشب صناعي (Artificial grass)' => 23,
        'جلسة أرضية (Floor sitting)' => 25,
        'سجاد (Carpets)' => 24,
        'طقم جلسة (Sitting set)' => 26,
        'طاولة خشب كبير (Large wooden table)' => 27,
        'طاولة خشب صغيرة (Small wooden table)' => 28,
        'مزهرية ورد كبير (Large rose vase)' => 29,
        'مناديل (Tissues)' => 30
    ];
}

function paymentMethod($select = null)
{
    $rows =  [
        'cash',
        'visa',
        'payment_link'
    ];

    if ($select) {
        foreach ($rows as $row) {
            if ($row == $select) {
                return $row;
            }
        }
        return null;
    }

    return $rows;
}

function statements($select = null)
{
    $rows =  [
        'deposit',
        'complete the amount',
        'the_insurance',
        'full_camp_amount'
    ];

    if ($select) {
        foreach ($rows as $row) {
            if ($row == $select) {
                return $row;
            }
        }
        return null;
    }

    return $rows;
}
 function itemStatuses(): array
    {
        return [
            'fully_damaged_replace' => 'dashboard.item_status_fully_damaged_replace',
            'partially_damaged' => 'dashboard.item_status_partially_damaged',
            'maintenance_repair' => 'dashboard.item_status_maintenance_repair',
            'other' => 'dashboard.item_status_other',
        ];
    }


function addonStatements($select = null)
{
    $rows =  [
        'deposit',
        'complete the amount',
        'the_insurance',
        'full_addon_amount'
    ];

    if ($select) {
        foreach ($rows as $row) {
            if ($row == $select) {
                return $row;
            }
        }
        return null;
    }

    return $rows;
}

function warehouseStatements($select = null)
{
    $rows =  [
        'deposit',
        'complete the amount',
        'the_insurance',
        'full_warehouse_amount'
    ];

    if ($select) {
        foreach ($rows as $row) {
            if ($row == $select) {
                return $row;
            }
        }
        return null;
    }

    return $rows;
}

function isActiveURLSegment($pageSlug, $segment, $output = "active")
{
    if (Request::segment($segment) == $pageSlug) return $output;
}



function isActivePanelSegment($pageSlug, $segment, $output = "show")
{
    if (Request::segment($segment) == $pageSlug) return $output;
}


function settings($key): string|null
{
    $setting = Setting::where('key', $key)->first();
    if ($setting) {
        return $setting->value;
    } else {
        return null;
    }
}

// invoices
// settings

/*
|--------------------------------------------------------------------------
| Detect Active Route Function
|--------------------------------------------------------------------------
|
| Compare given route with current route and return output if they match.
| Very useful for navigation, marking if the link is active.
|
*/
function isActiveRoute($route, $output = "active")
{
    if (Route::currentRouteName() == $route) return $output;
}

/*
|--------------------------------------------------------------------------
| Detect Active Routes Function
|--------------------------------------------------------------------------
|
| Compare given routes with current route and return output if they match.
| Very useful for navigation, marking if the link is active.
|
*/
function areActiveRoutes(array $routes, $output = "active show")
{
    foreach ($routes as $route) {
        if (Route::currentRouteName() == $route) return $output;
    }
}

/*
|--------------------------------------------------------------------------
| Format SEO Page Slug Function
|--------------------------------------------------------------------------
|
| Used to format the SEO Page Slug and return the formatted slug for
| translations.
|
*/
function formatSEOPageSlug($pageSlug)
{
    return __('general.seo_' . str_replace("-", "_", $pageSlug) . '_title');
}


function lang()
{
    return App()->getLocale();
}

function generateRandomCode()
{
    return '1234';
    return rand(1111, 4444);
}

if (!function_exists('languages')) {
    function languages()
    {
        return ['ar', 'en', 'ps'];
    }
}

if (!function_exists('defaultLang')) {
    function defaultLang()
    {
        return 'ar';
    }
}



/**
 * Get ordered statuses for dashboard display
 */
function getOrderedStatuses()
{
    return [
        'approved',
        'completed',
        'pending_and_show_price',
        'pending_and_Initial_reservation',
        'delayed',
        'canceled'
    ];
}

/**
 * Get the appropriate badge color for order status
 */
function getStatusBadgeColor($status)
{
    $colors = [
        'pending' => 'warning',
        'approved' => 'primary',
        'completed' => 'success',
        'canceled' => 'danger',
        'delayed' => 'info',
        'pending_and_show_price' => 'info',
        'pending_and_Initial_reservation' => 'info',
    ];

    return $colors[$status] ?? 'secondary';
}

function pushNotification($tokens, $data, $platforms)
{

    $url = 'https://fcm.googleapis.com/fcm/send';
    $SERVER_API_KEY = Setting::where('key', 'firebase_key')->first()->value;

    // $SERVER_API_KEY = 'AAAAi0Y_HnY:APA91bGeuHqUXsXiwWMDlJ-tenEOiKmRZ7pfifFPvI0XUzUiIRD6togg468docAR0gdTpY40Yvr50I8610Fdm9jG3RT-iYakNLthfVcxViBSJ6lIzt5gVh77Y_4VY3oqYyP64Svx6QxR';

    // $data = [
    //     "registration_ids" => $tokens,
    //     "notification" => [
    //         'title'                  => $data['title_'.lang()],
    //         'body'                   => $data['body_'.lang()] ,
    //         'data'                   => json_encode(array('type' => $data['type'] ,'order_id' => $data['order_id']??null ,'provider_id' => $data['provider_id'] ??null,'delegate_id' => $data['delegate_id']??null,'status' => $data['status']??null)),
    //         'sound'                  => 'default',
    //     ]
    // ];

    foreach ($platforms as $device_type) {
        if ($device_type == 'ios') {
            $Notify_data = [
                "registration_ids" => $tokens,
                "notification" => [
                    "title"    => $data['title_' . lang()],
                    "body"     =>  $data['body_' . lang()],
                    "mutable_content" => true,
                    'sound'    => true,
                ],
                'data'  => $data
            ];
        } else {
            $Notify_data = [
                "registration_ids" => $tokens,
                'data'  => $data
            ];
        }
    }
    $dataString = json_encode($Notify_data);

    $headers = [
        'Authorization: key=' . $SERVER_API_KEY,
        'Content-Type: application/json',
    ];

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $dataString);

    $response = curl_exec($ch);

    return response()->json();
}

function reservationBoardWeekday(?string $date): string
{
    if (! $date) {
        return '';
    }

    $day = \Carbon\Carbon::createFromFormat('Y-m-d', $date);
    if (app()->getLocale() === 'ps') {
        return __('reservation_board.weekdays.'.$day->format('l'));
    }

    return $day->locale(app()->getLocale())->translatedFormat('l');
}

function translateCampName(string $name, ?array $translations = null): string
{
    $translations ??= \App\Services\ReservationNameTranslations::lookup('camps', [$name]);
    return $translations[$name] ?? $name;
}

/**
 * Translate text to the target language
 *
 * @param string $text Text to translate
 * @param string $targetLang Target language code (default: 'en')
 * @param string|null $sourceLang Source language code (optional, auto-detect if not provided)
 * @param bool $preserveParams Whether to preserve parameters in format :param
 * @return string
 */
function translateText(?string $text = '', string $targetLang = 'ar', ?string $sourceLang = null, bool $preserveParams = true): string | null
{
    try {
        if (session()->has('lang')) {
           $targetLang = session()->get('lang');
        } else {
            $targetLang = defaultLang();
        }
        return \App\Helpers\TranslationHelper::translate($text, $targetLang, $sourceLang, $preserveParams) ?? $text;
    } catch (\Exception $e) {
        \Log::error('Translation failed: ' . $e->getMessage());
        return $text; // Return original text if translation fails
    }
}

/**
 * Get list of supported languages
 *
 * @param string|null $displayLang Language code to display names in (e.g., 'en')
 * @return array
 */
function getSupportedLanguages(?string $displayLang = null): array
{
    return \App\Helpers\TranslationHelper::getSupportedLanguages($displayLang);
}

/**
 * Detect language of the given text
 *
 * @param string $text
 * @return string|null Language code if detected, null otherwise
 */
function detectLanguage(?string $text = ''): ?string
{
    return \App\Helpers\TranslationHelper::detectLanguage($text);
}

/**
 * Get translation using Lang facade
 * Shorthand for Illuminate\Support\Facades\Lang::get()
 *
 * @param string $key Translation key
 * @param array $replace Replacement values for placeholders
 * @param string|null $locale Specific locale to use (optional)
 * @return string|array|null
 */
if (!function_exists('trans_get')) {
    function trans_get(string $key, array $replace = [], ?string $locale = null)
    {
        if ($locale === "opposite_locale") {
            $locale = app()->getLocale() == 'ar' ? 'en' : 'ar';
        }
        return \Illuminate\Support\Facades\Lang::get($key, $replace, $locale);
    }
}

/**
 * Check if translation key exists
 * 
 * @param string $key Translation key
 * @param string|null $locale Specific locale to check (optional)
 * @return bool
 */
if (!function_exists('trans_has')) {
    function trans_has(string $key, ?string $locale = null): bool
    {
        return \Illuminate\Support\Facades\Lang::has($key, $locale);
    }
}

/**
 * Get translation with choice/pluralization
 * 
 * @param string $key Translation key
 * @param int|array $number Number for pluralization
 * @param array $replace Replacement values
 * @param string|null $locale Specific locale to use (optional)
 * @return string
 */
if (!function_exists('trans_choice')) {
    function trans_choice(string $key, $number, array $replace = [], ?string $locale = null): string
    {
        return \Illuminate\Support\Facades\Lang::choice($key, $number, $replace, $locale);
    }
}
