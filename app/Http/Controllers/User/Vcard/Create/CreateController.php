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

namespace App\Http\Controllers\User\Vcard\Create;

use App\BusinessCard;
use App\Services\ReservedLinks;
use App\Helpers\StorageHelper;
use App\Http\Controllers\Controller;
use App\Setting;
use App\Support\GoogleMapsUrlResolver;
use App\Theme;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */

    // Create Card
    public function CreateCard(Request $request)
    {
        // New business card type
        $new_business_card_type = null;

        if (
            Schema::hasTable('business_card_types') &&
            ! in_array($request->query('type'), ['business', 'custom', 'personal'])
        ) {
            $new_business_card_type = DB::table('business_card_types')
                ->where('business_card_type', $request->query('type'))
                ->where('status', 1)
                ->select(
                    'business_card_type',
                    'business_card_type_name',
                    'business_card_type_image',
                    'business_card_themes'
                )
                ->first();

            if ($new_business_card_type) {
                $new_business_card_type->business_card_themes = json_decode(
                    $new_business_card_type->business_card_themes,
                    true
                );
            }
        }

        // Queries
        if ($request->query('type') == "business") {
            $themes = Theme::where('theme_description', 'vCard')->whereNotIn('theme_id', ["588969111014", "588969111015", "588969111016", "588969111017", "588969111018", "588969111019", "588969111020", "588969111021", "588969111147"])->orderBy('id', 'desc')->where('status', 1)->get();
        } else if ($request->query('type') == "personal") {
            $themes = Theme::where('theme_description', 'vCard')->whereIn('theme_id', ["588969111014", "588969111015", "588969111016", "588969111017", "588969111018", "588969111019", "588969111020", "588969111021"])->orderBy('id', 'desc')->where('status', 1)->get();
        } else {
            // Get themes
            $themes = $new_business_card_type
                ? Theme::where('theme_description', 'vCard')
                ->whereIn('theme_id', $new_business_card_type->business_card_themes ?? [])
                ->where('status', 1)
                ->orderByDesc('id')
                ->get()
                : collect();
        }

        $settings = Setting::where('status', 1)->first();
        $cards    = BusinessCard::where('user_id', Auth::user()->user_id)->where('card_type', 'vcard')->where('card_status', 'activated')->count();

        // Active plan details in user
        $plan         = DB::table('users')->where('user_id', Auth::user()->user_id)->where('status', 1)->first();
        $plan_details = json_decode($plan->plan_details);

        $config = DB::table('config')->get();

        // Check unlimited cards
        if ($plan_details->no_of_vcards == 999) {
            $no_cards = 999999;
        } else {
            $no_cards = $plan_details->no_of_vcards;
        }

        // Generate card ID
        $cardId = uniqid();

        // Set session
        session(['cardId' => $cardId]);

        // Chech vcard creation limit
        if ($cards < $no_cards) {
            return view('user.pages.cards.create-card', compact('themes', 'settings', 'plan_details', 'config', 'cardId'));
        } else {
            return redirect()->route('user.cards')->with('failed', trans('The maximum limit has been exceeded. Please upgrade your plan.'));
        }
    }

    // Save card
    public function saveBusinessCard(Request $request)
    {
        // Validator
        $validator = Validator::make($request->all(), [
            'theme_id'    => 'required',
            'card_lang'   => 'required',
            'logo'        => 'required',
            'title'       => 'required',
            'cover_type'  => 'required',
            'subtitle'    => 'required',
            'web_url'     => 'nullable|url|max:2048',
            'google_maps_url' => [
                'nullable',
                'url:https',
                'max:2048',
                fn($attribute, $value, $fail) => $value && !GoogleMapsUrlResolver::supports($value)
                    ? $fail(__('Please enter a valid Google Maps URL.'))
                    : null,
            ],
            'description' => 'required',
        ]);

        // Validate alert
        if ($validator->fails()) {
            return back()->with('failed', $validator->messages()->all()[0])->withInput();
        }

        // Check theme_id is store
        $themeExists = Theme::where('theme_id', $request->theme_id)->where('theme_description', 'vCard')->where('status', 1)->count();

        if ($themeExists == 0) {
            return back()->with('failed', trans('Invalid Theme'));
        }

        // Get card ID from Laravel session
        $cardId = session('cardId');

        // Get user details and plan details
        $user_details = User::where('user_id', Auth::user()->user_id)->first();
        $plan_details = json_decode($user_details->plan_details, true);

        // Get Personalized Link based on subscribed plan
        if (!empty($plan_details['personalized_link'])) {
            $personalized_link = $request->link ?: $cardId;
        } else {
            $personalized_link = $cardId;
        }

        // Remove spaces
        $personalized_link = trim($personalized_link);

        // Remove https:// or http://
        $personalized_link = str_replace(
            ['https://', 'http://'],
            '',
            $personalized_link
        );

        // Remove www.
        $personalized_link = str_replace('www.', '', $personalized_link);

        // Convert accented characters to ASCII
        $personalized_link = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $personalized_link
        );

        // Remove all characters except letters, numbers, and hyphens
        $personalized_link = preg_replace(
            '/[^a-zA-Z0-9-]/',
            '',
            $personalized_link
        );

        // Convert to lowercase
        $personalized_link = strtolower($personalized_link);

        // Card URL
        $card_url = $personalized_link;

        // a page of the site already uses this link (login, user, admin, ...)
        if (ReservedLinks::contains($card_url)) {
            return redirect()->back()->with('failed', trans(ReservedLinks::MESSAGE))->withInput();
        }

        // Queries
        $cards = BusinessCard::where('user_id', Auth::user()->user_id)
            ->where('card_type', 'vcard')
            ->where('card_status', 'activated')
            ->count();

        $current_card = BusinessCard::where('card_url', $card_url)
            ->where('card_status', '!=', 'deleted')
            ->count();


        // Ger purchased plan details
        if ($plan_details['no_of_vcards'] == 999) {
            $no_cards = 999999;
        } else {
            $no_cards = $plan_details['no_of_vcards'];
        }

        // Check card URL is available
        if ($current_card == 0) {
            // Checking, If the user plan allowed card creation is less than created card.
            if ($cards < $no_cards) {
                try {
                    // Check banner image
                    $cover = null;
                    if ($request->has('cover')) {
                        $cover = $request->cover;
                    }

                    //Cover Type - Validation
                    $cover_type = "none"; // Default Value
                    if (in_array($request->cover_type, ["youtube", "youtube-ap", "vimeo", "vimeo-ap", "photo"], true)) {
                        $cover_type = $request->cover_type;
                        // Cover URL no need to update for photo type.
                        if ($request->cover_type != "photo") {
                            if ($request->cover_type == "youtube" || $request->cover_type == "youtube-ap") {
                                // Remove the "https://youtube.com/watch?v=" from the URL
                                try {
                                    // Without www
                                    $cover = str_replace("https://youtube.com/watch?v=", "", $request->cover_url);
                                    // With www
                                    $cover = str_replace("https://www.youtube.com/watch?v=", "", $cover);
                                } catch (\Exception $e) {
                                    $cover = str_replace("https://youtu.be/", "", $request->cover_url);
                                    // With www
                                    $cover = str_replace("https://www.youtu.be/", "", $cover);
                                }
                            }
                            // Vimeo URL
                            if ($request->cover_type == "vimeo" || $request->cover_type == "vimeo-ap") {
                                // Remove the "https://vimeo.com/" from the URL
                                try {
                                    $cover = str_replace("https://vimeo.com/", "", $request->cover_url);
                                    // With www
                                    $cover = str_replace("https://www.vimeo.com/", "", $cover);
                                } catch (\Exception $e) {
                                    $cover = str_replace("https://vimeo.com/album/", "", $request->cover_url);
                                    // With www
                                    $cover = str_replace("https://www.vimeo.com/album/", "", $cover);
                                }
                            }
                        }
                    }

                    // Save
                    $card              = new BusinessCard();
                    $card->card_id     = $cardId;
                    $card->user_id     = Auth::user()->user_id;
                    $card->type        = $request->type;
                    $card->theme_id    = $request->theme_id;
                    $card->card_lang   = $request->card_lang;
                    $card->cover_type  = $cover_type;
                    $card->cover       = $cover;
                    $card->profile     = $request->logo;
                    $card->card_url    = $card_url;
                    $card->card_type   = 'vcard';
                    $card->title       = $request->title;
                    $card->sub_title   = $request->subtitle;
                    $card->web_url     = $request->filled('web_url') ? $request->web_url : null;
                    $card->google_maps_url = $request->filled('google_maps_url') ? $request->google_maps_url : null;
                    $card->google_maps_resolved_url = GoogleMapsUrlResolver::resolve($request->input('google_maps_url'));
                    $card->description = $request->description;

                    if ($request->type == 'custom') {
                        $card->custom_styles = json_encode([
                            'header_style'            => 'column',
                            'layout'                  => 'row',
                            'profile_image_style'     => 'circle',
                            'font_family'             => 'Poppins',
                            "background_type"         => "single_color",
                            "background_color"        => "#ffffff",
                            "gradient_type"           => "vertical",
                            "gradient_start"          => "#ffffff",
                            "gradient_end"            => "top_to_bottom",
                            "image_url"               => "",
                            "button_background_type"  => "single_color",
                            "button_background_color" => "#000000",
                            "button_gradient_start"   => "#000000",
                            "button_gradient_end"     => "#000000",
                            "button_edge"             => "rounded",
                            'title_color'             => '#000000',
                            'sub_title_color'         => '#000000',
                            'description_color'       => '#000000',
                            "button_text_color"       => "#ffffff",
                            "button_icon_color"       => "#ffffff",
                            "heading_color"           => "#000000",
                            "card_edge"               => "rounded",
                            "bottom_bar_color"        => "#000000",
                        ]);
                    }

                    $card->save();

                    return redirect()->route('user.edit.social.links', $cardId)->with('success', trans('New Business Card Created Successfully!'));
                } catch (\Exception $th) {
                    return redirect()->back()->with('failed', trans('Sorry, the personalized link was already registered.'));
                }
            } else {
                return redirect()->back()->with('failed', trans('Maximum card creation limit is exceeded, Please upgrade your plan to add more card(s).'));
            }
        } else {
            return redirect()->back()->with('failed', trans('Sorry, the personalized link was already registered.'));
        }
    }

    // Check unique card / store link
    public function checkLink(Request $request)
    {
        // Requested link
        $link           = $request->link;
        $is_present     = DB::table('business_cards')->where('card_url', $link)->where('card_status', '!=', 'deleted')->count();
        $resp           = [];
        $resp['status'] = 'failed';

        // Check (a link used by one of the site's own pages can't be taken either)
        if ($is_present == 0 && ! ReservedLinks::contains($link)) {
            $resp['status'] = 'success';
        } else {
            $resp['status'] = 'failed';
        }

        return response()->json($resp);
    }

    // Cropping image
    public function vcardCroppedImage(Request $request)
    {
        // Check if cropped image file is uploaded
        if ($request->hasFile('croppedImage') && $request->file('croppedImage')->isValid()) {
            $croppedImage = $request->file('croppedImage');

            // Upload cropped image using StorageHelper
            $imagePath = StorageHelper::uploadImage($croppedImage, 'profile-images', Str::random(20));

            if ($imagePath) {
                return response()->json([
                    'success'  => true,
                    'imageUrl' => '/' . ltrim($imagePath, '/'), // Result: "/storage/profile-images/random20char.png"
                ]);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid image uploaded.'
        ], 422);
    }
}
