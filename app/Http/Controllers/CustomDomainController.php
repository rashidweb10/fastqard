<?php

/*
 |--------------------------------------------------------------------------
 | GoBiz vCard SaaS
 |--------------------------------------------------------------------------
 | Developed by NativeCode © 2021 - https://nativecode.in
 | All rights reserved
 | Unauthorized distribution is prohibited
 |--------------------------------------------------------------------------
*/

namespace App\Http\Controllers;

use App\BusinessCard;
use App\BusinessField;
use App\CardAppointmentTime;
use App\Category;
use App\Classes\ServiceWorker;
use App\Currency;
use App\Helpers\StorageHelper;
use App\Plan;
use App\ServiceBooking;
use App\Services\Analytics\VisitTracker;
use App\Services\GoBizCommonService;
use App\Setting;
use App\StoreBusinessHour;
use App\StoreCategory;
use App\StoreProduct;
use App\Testimonial;
use Artesaos\SEOTools\Facades\JsonLd;
use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\SEOTools;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use App\Support\Store\StoreTheme;
use App\Support\ShareMessage;

class CustomDomainController extends Controller
{

    // Custom domain routing logic
    public function customDomain(Request $request)
    {
        // Queries
        $config = GoBizCommonService::config();
        $plans = GoBizCommonService::plans();

        // Get the current domain or customdomain from the request with remove www.
        $host = str_replace('www.', '', $request->getHost());

        // Get business details
        $card_details = DB::table('business_cards')->where('custom_domain', $host)->where('card_status', 'activated')->where('status', '1')->first();
        $currentUser = 0;

        if (!$card_details) {
            return abort(404);
        }

        // Check theme_id is null
        if (is_null($card_details->theme_id)) {
            return redirect()
                ->route('user.cards')
                ->with('failed', trans('Theme not selected'));
        }

        // Check invalid theme for store card
        if (
            $card_details->theme_id === '588969111160' &&
            $card_details->card_type === 'store'
        ) {
            return redirect()
                ->route('user.cards')
                ->with('failed', trans('Invalid Theme'));
        }

        // Check if card is activated
        if (!$card_details) {
            return view('errors.404');
        }

        // Check storage folder
        if (!File::isDirectory('storage')) {
            File::link(storage_path('app/public'), public_path('storage'));
        }

        if (isset($card_details)) {
            $currentUser = DB::table('users')->where('user_id', $card_details->user_id)->where('status', 1)->where('plan_validity', '>=', Carbon::now())->count();
        }

        // Check if the host is the main domain
        if ($currentUser == 1 && $host === $card_details->custom_domain) {
            // Check whatsapp number exists
            $whatsAppNumberExists = BusinessField::where('card_id', $card_details->card_id)->where('type', 'wa')->exists();

            // Save visitor
            app(VisitTracker::class)->record($request, $card_details);

            if (isset($card_details)) {
                if ($card_details->card_type == "store") {
                    $enquiry_button = '#';

                    $business_card_details = DB::table('business_cards')->where('business_cards.card_id', $card_details->card_id)
                        ->join('users', 'business_cards.user_id', '=', 'users.user_id')
                        ->join('themes', 'business_cards.theme_id', '=', 'themes.theme_id')
                        ->select('business_cards.*', 'users.plan_details', 'themes.theme_code', 'themes.theme_css', 'themes.theme_js')
                        ->first();

                    if ($business_card_details) {
                        // Product query with has_variants support for custom domains
                        $products = StoreProduct::join('store_categories', 'store_products.category_id', '=', 'store_categories.category_id')
                            ->where('store_products.card_id', $card_details->card_id)
                            ->where('store_categories.user_id', $business_card_details->user_id)
                            ->where('store_products.product_status', 'instock')
                            ->where('store_categories.status', 1)
                            ->select(
                                'store_products.id',
                                'store_products.product_id',
                                'store_products.product_name',
                                'store_products.product_image',
                                'store_products.product_short_description',
                                'store_products.regular_price',
                                'store_products.sales_price',
                                'store_products.badge',
                                'store_products.product_status',
                                'store_products.has_variants',
                                'store_categories.category_name',
                                'store_categories.thumbnail',
                                'store_categories.category_id'
                            )
                            ->selectSub(StoreProduct::minVariantPriceQuery(), 'min_variant_price')
                            ->groupBy(
                                'store_products.id',
                                'store_products.product_id',
                                'store_products.product_name',
                                'store_products.product_image',
                                'store_products.product_short_description',
                                'store_products.regular_price',
                                'store_products.sales_price',
                                'store_products.badge',
                                'store_products.product_status',
                                'store_products.has_variants',
                                'store_categories.category_name',
                                'store_categories.thumbnail',
                                'store_categories.category_id'
                            );

                        // Filter: Price Range
                        if ($request->filled('min') && $request->filled('max')) {
                            $min = (float) $request->input('min');
                            $max = (float) $request->input('max');
                            $products->whereBetween('store_products.sales_price', [$min, $max]);
                        }

                        // Filter: Search Query
                        if ($request->filled('query')) {
                            $products->where('store_products.product_name', 'like', '%' . $request->get('query') . '%');
                        }

                        // Filter: Category
                        if ($request->filled('category')) {
                            $products->where('store_categories.category_name', ucfirst($request->get('category')));
                        }

                        // Sorting
                        switch ($request->get('sort')) {
                            case 'price_asc':
                                $products->orderBy('store_products.sales_price', 'asc');
                                break;
                            case 'price_desc':
                                $products->orderBy('store_products.sales_price', 'desc');
                                break;
                            case 'name_asc':
                                $products->orderBy('store_products.product_name', 'asc');
                                break;
                            case 'name_desc':
                                $products->orderBy('store_products.product_name', 'desc');
                                break;
                            default:
                                $products->orderBy('store_products.id', 'asc');
                        }

                        // Delivery Options
                        $deliveryOptions = json_decode($business_card_details->delivery_options);

                        // Business Hours
                        $businessHours = StoreBusinessHour::where('store_id', $business_card_details->card_id)->first();

                        // Paginate
                        $products = $products->paginate($request->filled('category') ? 9 : 8)->withQueryString();

                        // Get categories
                        $getCategories = DB::table('store_products')->select('category_id')->groupBy('category_id')->where('card_id', $card_details->card_id)->where('user_id', $business_card_details->user_id);
                        $categories    = StoreCategory::where('store_id', $card_details->card_id)->get();

                        $settings = GoBizCommonService::settings();
                        $config   = GoBizCommonService::config();

                        // Decode plan and SEO config only once
                        $planDetails = json_decode($business_card_details->plan_details, true);
                        $seoConfig = json_decode($business_card_details->seo_configurations ?? '{}');

                        // Start URL
                        $subdomainURL = $business_card_details->custom_domain ? $business_card_details->custom_domain : route('vcard.profile', $business_card_details->card_url);
                        $startUrl = str_replace("http://", "https://", $subdomainURL);

                        // Meta Title Logic
                        $siteTitle = $config[0]->config_value ?? '';
                        $baseTitle = $seoConfig->meta_title ?? $business_card_details->title;
                        $metaTitle = isset($planDetails['hide_branding']) && $planDetails['hide_branding'] == "1"
                            ? $baseTitle
                            : $baseTitle . ' - ' . $siteTitle;

                        // Set Meta Titles
                        SEOTools::setTitle($metaTitle);
                        SEOMeta::setTitle($metaTitle);
                        OpenGraph::setTitle($metaTitle);
                        JsonLd::setTitle($metaTitle);
                        SEOMeta::addMeta('article:section', $metaTitle, 'property');

                        // Set Description
                        $description = $seoConfig->meta_description ?? $business_card_details->sub_title;
                        SEOTools::setDescription($description);
                        SEOMeta::setDescription($description);
                        OpenGraph::setDescription($description);
                        JsonLd::setDescription($description);

                        // Set Keywords
                        if (!empty($seoConfig->meta_keywords)) {
                            SEOMeta::addKeyword($seoConfig->meta_keywords);
                        } else {
                            SEOMeta::addKeyword([$metaTitle, "$metaTitle vcard online"]);
                        }

                        // Add Canonical URL
                        SEOMeta::setCanonical(url()->current());

                        // Set Favicon or Profile Image
                        $imageUrl = !empty($seoConfig->favicon) ? url($seoConfig->favicon) : url($business_card_details->profile);
                        SEOTools::addImages([$imageUrl]);
                        OpenGraph::addImage([$imageUrl]);
                        JsonLd::addImage([$imageUrl]);

                        // Set OpenGraph URL
                        OpenGraph::setUrl(url($startUrl));

                        // PWA
                        $icons = [
                            '512x512' => [
                                'path'    => url($business_card_details->profile),
                                'purpose' => 'any',
                            ],
                        ];

                        $splash = [
                            '640x1136'  => url($business_card_details->profile),
                            '750x1334'  => url($business_card_details->profile),
                            '828x1792'  => url($business_card_details->profile),
                            '1125x2436' => url($business_card_details->profile),
                            '1242x2208' => url($business_card_details->profile),
                            '1242x2688' => url($business_card_details->profile),
                            '1536x2048' => url($business_card_details->profile),
                            '1668x2224' => url($business_card_details->profile),
                            '1668x2388' => url($business_card_details->profile),
                            '2048x2732' => url($business_card_details->profile),
                        ];

                        $shortcuts = [
                            [
                                'name'        => $business_card_details->title,
                                'description' => $business_card_details->sub_title,
                                'url'         => $startUrl,
                                'icons'       => [
                                    "src"     => url($business_card_details->profile),
                                    "purpose" => "any",
                                ],
                            ],
                        ];

                        $fill = [
                            "name"        => $business_card_details->title,
                            "short_name"  => $business_card_details->title,
                            "start_url"   => $startUrl,
                            "theme_color" => "#ffffff",
                            "icons"       => $icons,
                            "splash"      => $splash,
                            "shortcuts"   => $shortcuts,
                        ];

                        $out = $this->generateNew($fill);

                        // Save JSON manifest file
                        $manifest = StorageHelper::uploadImage(
                            json_encode($out),
                            'manifest',
                            'custom-' . $business_card_details->card_id . '.json'
                        );

                        // Generate service worker
                        $generateServiceWorker = new ServiceWorker();
                        $generateServiceWorker->generateServiceWorker($business_card_details->card_id, $startUrl);

                        $plan_details  = json_decode($business_card_details->plan_details, true);
                        $store_details = json_decode($business_card_details->description, true);

                        if ($store_details['whatsapp_no'] != null) {
                            $enquiry_button = $store_details['whatsapp_no'];
                        }

                        $whatsapp_msg = $store_details['whatsapp_msg'];
                        $currency     = $store_details['currency'];

                        // Get currency symbol
                        $currency = Currency::where('iso_code', $currency)->first();
                        $currency = $currency->symbol;

                        $url           = URL::to('/');
                        $business_name = $card_details->title;
                        $profile       = URL::to('/') . "/" . $business_card_details->cover;

                        $shareContent = $config[30]->config_value;
                        $shareContent = str_replace("{ business_name }", $business_name, $shareContent);
                        $shareContent = str_replace("{ business_url }", $url, $shareContent);
                        $shareContent = ShareMessage::replaceCardDetails($shareContent, $card_details->title, $card_details->web_url);
                        $shareContent = str_replace("{ appName }", $config[0]->config_value, $shareContent);

                        if ($plan_details['hide_branding'] == "1") {
                            $shareContent = str_replace("{ appName }", $business_name, $shareContent);
                        } else {
                            $shareContent = str_replace("{ appName }", $config[0]->config_value, $shareContent);
                        }

                        $shareContent = ShareMessage::replaceAccountContactDetails($shareContent, $business_card_details->user_id);
                        $url          = urlencode($url);
                        $shareContent = urlencode($shareContent);

                        $locale = Session::get('locale') ?? $business_card_details->card_lang ?? config('app.locale');
                        App::setLocale($locale);

                        $qr_url = "https://chart.googleapis.com/chart?chs=250x250&cht=qr&chl=" . $url;

                        $shareComponent['facebook'] = "https://www.facebook.com/sharer/sharer.php?u=$url&quote=$shareContent";
                        $shareComponent['twitter']  = "https://twitter.com/intent/tweet?text=$shareContent";
                        $shareComponent['linkedin'] = "https://www.linkedin.com/shareArticle?mini=true&url=$url";
                        $shareComponent['telegram'] = "https://telegram.me/share/url?text=$shareContent&url=$url";
                        $shareComponent['whatsapp'] = "https://api.whatsapp.com/send/?phone&text=$shareContent";

                        if ($plan_details['password_protected'] != 1) {
                            BusinessCard::where('card_id', $business_card_details->card_id)->update(['password' => null]);
                            Session::get('password_protected') == false;
                        }

                        $datas = compact('card_details', 'plan_details', 'store_details', 'categories', 'business_card_details', 'products', 'settings', 'shareComponent', 'shareContent', 'config', 'enquiry_button', 'whatsapp_msg', 'currency', 'manifest', 'whatsAppNumberExists', 'deliveryOptions', 'businessHours');
                        return view('templates.stores.' . StoreTheme::resolve($business_card_details->theme_code)->view . '.index', $datas);
                    } else {
                        return redirect()->route('user.edit.card', $card_details->id)->with('failed', trans('Please fill out the basic business details.'));
                    }
                } else {
                    $enquiry_button = "#";

                    $business_card_details = DB::table('business_cards')->where('business_cards.card_id', $card_details->card_id)
                        ->join('users', 'business_cards.user_id', '=', 'users.user_id')
                        ->join('themes', 'business_cards.theme_id', '=', 'themes.theme_id')
                        ->select('business_cards.*', 'users.plan_details', 'themes.theme_code', 'themes.theme_css', 'themes.theme_js')
                        ->first();

                    if ($business_card_details) {
                        $feature_details   = DB::table('business_fields')->where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();
                        $service_details   = DB::table('services')->where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();
                        $product_details   = DB::table('vcard_products')->where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();
                        $galleries_details = DB::table('galleries')->where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();
                        $testimonials      = Testimonial::where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();
                        $payment_details   = DB::table('payments')->where('card_id', $card_details->card_id)->get();
                        $business_hours    = DB::table('business_hours')->where('card_id', $card_details->card_id)->first();
                        $make_enquiry      = DB::table('business_fields')->where('card_id', $card_details->card_id)->where('type', 'wa')->first();
                        $iframes           = DB::table('business_fields')->where('type', 'iframe')->where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();
                        $customTexts       = DB::table('business_fields')->where('type', 'text')->where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();

                        $appointmentSlots = CardAppointmentTime::where('card_id', $card_details->card_id)->orderBy('id', 'asc')->get();

                        $appointmentEnabled = false;
                        $appointment_slots  = [
                            'monday'    => [],
                            'tuesday'   => [],
                            'wednesday' => [],
                            'thursday'  => [],
                            'friday'    => [],
                            'saturday'  => [],
                            'sunday'    => [],
                        ];

                        foreach ($appointmentSlots as $slot) {
                            $day  = strtolower($slot->day);
                            $time = $slot->time_slots;

                            if (array_key_exists($day, $appointment_slots)) {
                                $appointment_slots[$day][] = $time;
                                $appointment_slots[$day][] = $slot->price;
                            }

                            $appointmentEnabled = true;
                            $appointment_slots['title'] = $appointmentSlots[0]->title;
                        }

                        $appointment_slots = json_encode($appointment_slots);

                        $service_booking_details = ServiceBooking::where('vcard_id', $card_details->card_id)->first();

                        if ($make_enquiry != null) {
                            $enquiry_button = $make_enquiry->content;
                        }

                        $settings = GoBizCommonService::settings();
                        $config   = GoBizCommonService::config();

                        $planDetails = json_decode($business_card_details->plan_details, true);
                        $seoConfig = json_decode($business_card_details->seo_configurations ?? '{}');

                        $subdomainURL = $business_card_details->custom_domain ? $business_card_details->custom_domain : route('vcard.profile', $business_card_details->card_url);
                        $startUrl = str_replace("http://", "https://", $subdomainURL);

                        $siteTitle = $config[0]->config_value ?? '';
                        $baseTitle = $seoConfig->meta_title ?? $business_card_details->title;
                        $metaTitle = isset($planDetails['hide_branding']) && $planDetails['hide_branding'] == "1"
                            ? $baseTitle
                            : $baseTitle . ' - ' . $siteTitle;

                        SEOTools::setTitle($metaTitle);
                        SEOMeta::setTitle($metaTitle);
                        OpenGraph::setTitle($metaTitle);
                        JsonLd::setTitle($metaTitle);
                        SEOMeta::addMeta('article:section', $metaTitle, 'property');

                        $description = $seoConfig->meta_description ?? $business_card_details->sub_title;
                        SEOTools::setDescription($description);
                        SEOMeta::setDescription($description);
                        OpenGraph::setDescription($description);
                        JsonLd::setDescription($description);

                        if (!empty($seoConfig->meta_keywords)) {
                            SEOMeta::addKeyword($seoConfig->meta_keywords);
                        } else {
                            SEOMeta::addKeyword([$metaTitle, "$metaTitle vcard online"]);
                        }

                        SEOMeta::setCanonical(url()->current());

                        $imageUrl = !empty($seoConfig->favicon) ? url($seoConfig->favicon) : url($business_card_details->profile);
                        SEOTools::addImages([$imageUrl]);
                        OpenGraph::addImage([$imageUrl]);
                        JsonLd::addImage([$imageUrl]);
                        OpenGraph::setUrl(url($startUrl));

                        $icons = [
                            '512x512' => [
                                'path'    => url($business_card_details->profile),
                                'purpose' => 'any',
                            ],
                        ];

                        $splash = [
                            '640x1136'  => url($business_card_details->profile),
                            '750x1334'  => url($business_card_details->profile),
                            '828x1792'  => url($business_card_details->profile),
                            '1125x2436' => url($business_card_details->profile),
                            '1242x2208' => url($business_card_details->profile),
                            '1242x2688' => url($business_card_details->profile),
                            '1536x2048' => url($business_card_details->profile),
                            '1668x2224' => url($business_card_details->profile),
                            '1668x2388' => url($business_card_details->profile),
                            '2048x2732' => url($business_card_details->profile),
                        ];

                        $shortcuts = [
                            [
                                'name'        => $business_card_details->title,
                                'description' => $business_card_details->sub_title,
                                'url'         => $startUrl,
                                'icons'       => [
                                    "src"     => url($business_card_details->profile),
                                    "purpose" => "any",
                                ],
                            ],
                        ];

                        $fill = [
                            "name"        => $business_card_details->title,
                            "short_name"  => $business_card_details->title,
                            "start_url"   => $startUrl,
                            "theme_color" => "#ffffff",
                            "icons"       => $icons,
                            "splash"      => $splash,
                            "shortcuts"   => $shortcuts,
                        ];

                        $out = $this->generateNew($fill);

                        $manifest = StorageHelper::uploadImage(
                            json_encode($out),
                            'manifest',
                            'custom-' . $business_card_details->card_id . '.json'
                        );

                        $generateServiceWorker = new ServiceWorker();
                        $generateServiceWorker->generateServiceWorker($business_card_details->card_id, $startUrl);

                        $plan_details = json_decode($business_card_details->plan_details, true);

                        $url           = URL::to('/');
                        $business_name = $card_details->title;
                        $profile       = URL::to('/') . "/" . $business_card_details->cover;

                        $shareContent = $config[30]->config_value;
                        $shareContent = str_replace("{ business_name }", $business_name, $shareContent);
                        $shareContent = str_replace("{ business_url }", $url, $shareContent);
                        $shareContent = ShareMessage::replaceCardDetails($shareContent, $card_details->title, $card_details->web_url);

                        if ($plan_details['hide_branding'] == "1") {
                            $shareContent = str_replace("{ appName }", $business_name, $shareContent);
                        } else {
                            $shareContent = str_replace("{ appName }", $config[0]->config_value, $shareContent);
                        }

                        $shareContent = ShareMessage::replaceAccountContactDetails($shareContent, $business_card_details->user_id);
                        $url          = urlencode($url);
                        $shareContent = urlencode($shareContent);

                        $locale = Session::get('locale') ?? $business_card_details->card_lang ?? config('app.locale');
                        App::setLocale($locale);

                        $qr_url = "https://chart.googleapis.com/chart?chs=250x250&cht=qr&chl=" . $url;

                        $shareComponent['facebook'] = "https://www.facebook.com/sharer/sharer.php?u=$url&quote=$shareContent";
                        $shareComponent['twitter']  = "https://twitter.com/intent/tweet?text=$shareContent";
                        $shareComponent['linkedin'] = "https://www.linkedin.com/shareArticle?mini=true&url=$url";
                        $shareComponent['telegram'] = "https://telegram.me/share/url?text=$shareContent&url=$url";
                        $shareComponent['whatsapp'] = "https://api.whatsapp.com/send/?phone&text=$shareContent";

                        // Old YouTube values (full URLs, channel links) render as embeds or link buttons
                        $feature_details = normalize_card_youtube($business_card_details, $feature_details);

                        $datas = compact('card_details', 'plan_details', 'business_card_details', 'feature_details', 'service_details', 'product_details', 'galleries_details', 'testimonials', 'payment_details', 'appointmentEnabled', 'appointment_slots', 'business_hours', 'settings', 'shareComponent', 'shareContent', 'config', 'enquiry_button', 'iframes', 'customTexts', 'manifest', 'whatsAppNumberExists', 'service_booking_details');

                        try {
                            $google_wallet_details = DB::table('google_wallets_vcard')->where('card_id', $business_card_details->card_id)->first();

                            if ($google_wallet_details) {
                                $wallet_url = url()->to('/') . "/user/google-wallet/redirect/wallet?id=" . $google_wallet_details->google_wallet_id;
                                $google_wallet_details->wallet_link = $wallet_url;
                            }

                            $datas['google_wallet_details'] = $google_wallet_details;
                        } catch (\Throwable $th) {
                        }

                        if ($plan_details['password_protected'] != 1) {
                            BusinessCard::where('card_id', $business_card_details->card_id)->update(['password' => null]);
                            Session::get('password_protected') == false;
                        }

                        return view('templates.cards.' . $business_card_details->theme_code . '.index', $datas);
                    } else {
                        return redirect()->route('user.edit.card', $card_details->id)->with('failed', trans('Please fill out the basic business details.'));
                    }
                }
            } else {
                http_response_code(404);
                return view('errors.404');
            }
        }

        if (!$card_details) {
            abort(404, trans('Vcard not found.'));
        }

        return view('vcard.show', compact('vcard'));
    }

    public function generateNew($fill)
    {
        $basicManifest = [
            'name' => $fill['name'],
            'short_name' => $fill['short_name'],
            'start_url' => $fill['start_url'],
            'background_color' => '#ffffff',
            'theme_color' => '#000000',
            'display' => 'standalone',
            'status_bar' => "black",
            'splash' => $fill['splash']
        ];

        foreach ($fill['icons'] as $size => $file) {
            $fileInfo = pathinfo($file['path']);
            $basicManifest['icons'][] = [
                'src' => $file['path'],
                'type' => 'image/' . $fileInfo['extension'],
                'sizes' => $size,
                'purpose' => $file['purpose']
            ];
        }

        if ($fill['shortcuts']) {
            foreach ($fill['shortcuts'] as $shortcut) {

                if (array_key_exists("icons", $shortcut)) {
                    $fileInfo = pathinfo($shortcut['icons']['src']);
                    $icon = [
                        'src' => $shortcut['icons']['src'],
                        'type' => 'image/' . $fileInfo['extension'],
                        'sizes' => $size,
                        'purpose' => $shortcut['icons']['purpose']
                    ];
                } else {
                    $icon = [];
                }

                $basicManifest['shortcuts'][] = [
                    'name' => trans($shortcut['name']),
                    'description' => trans($shortcut['description']),
                    'url' => $shortcut['url'],
                    'icons' => [
                        $icon
                    ]
                ];
            }
        }
        return $basicManifest;
    }
}
