<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;

class SocialAuthController extends Controller
{
    // redirect to provider (if using web flows)
    public function redirectToProvider($provider)
    {
        return Socialite::driver($provider)->stateless()->redirect();
    }

    // callback
    public function handleProviderCallback($provider)
    {
        $socialUser = Socialite::driver($provider)->stateless()->user();
        // $socialUser->getId(), ->getName(), ->getEmail(), ->getAvatar()

        $email = $socialUser->getEmail();
        $providerId = $socialUser->getId();

        // find or create
        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'first_name' => $socialUser->user['given_name'] ?? explode(' ', $socialUser->getName())[0] ?? null,
                'last_name' => $socialUser->user['family_name'] ?? null,
                'email' => $email,
                'password' => bcrypt(Str::random(24)), // random password
                ($provider === 'google' ? 'google_id' : 'apple_id') => $providerId,
                'role' => 'customer'
            ]);
            // mark email verified for social logins
            $user->markEmailAsVerified();
        } else {
            // update provider id if missing
            if ($provider === 'google' && !$user->google_id) {
                $user->google_id = $providerId;
                $user->save();
            }
            if ($provider === 'apple' && !$user->apple_id) {
                $user->apple_id = $providerId;
                $user->save();
            }
        }

        // create token
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

    // For mobile/native you will receive an ID token from client — verify server side for Apple/Google.
    // For that flow implement endpoints that accept provider token and verify then create user.



    public function googleMobile(Request $request)
    {
        $request->validate([
            'id_token' => 'required|string'
        ]);

        $id_token = $request->id_token;

        // Verify token with Google
        $response = Http::get("https://oauth2.googleapis.com/tokeninfo?id_token={$id_token}");

        if ($response->failed()) {
            return response()->json(['error' => 'Invalid token'], 400);
        }

        $userData = $response->json();

        $email = $userData['email'];
        $googleId = $userData['sub'];

        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'first_name' => $userData['given_name'] ?? explode(' ', $userData['name'])[0],
                'last_name' => $userData['family_name'] ?? null,
                'email' => $email,
                'password' => bcrypt(Str::random(24)),
                'google_id' => $googleId,
                'role' => 'customer'
            ]);
            $user->markEmailAsVerified();
        } else if (!$user->google_id) {
            $user->google_id = $googleId;
            $user->save();
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

}
