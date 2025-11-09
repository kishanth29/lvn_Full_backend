<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // ---------------- REGISTER ----------------
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|regex:/^[A-Za-z\s]+$/|max:100',
            'last_name' => 'required|string|regex:/^[A-Za-z\s]+$/|max:100',
            'email' => 'required|string|email:rfc,dns|max:255|unique:users,email',
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[A-Z]/',     // at least 1 uppercase
                'regex:/[a-z]/',     // at least 1 lowercase
                'regex:/[0-9]/',     // at least 1 number
                'regex:/[@$!%*?&]/', // at least 1 special char
                'confirmed'
            ],
        ], [
            //  Custom messages
            'first_name.required' => 'Please insert first name.',
            'first_name.regex' => 'First name can only contain letters and spaces.',
            'last_name.required' => 'Please insert last name.',
            'last_name.regex' => 'Last name can only contain letters and spaces.',
            'email.required' => 'Please insert email.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered.',
            'password.required' => 'Please insert password.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.regex' => 'Password must include uppercase, lowercase, number, and special character.',
            'password.confirmed' => 'Passwords do not match.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()->all()
            ], 422);
        }

        $data = $validator->validated();

        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $request->role ?? 'customer',

        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'user' => $user,
            'token' => $token
        ], 201);
    }


    // ---------------- LOGIN ----------------
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string|email:rfc,dns|max:255',
            'password' => 'required|string|min:8',
        ], [
            'email.required' => 'Please insert email.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Email cannot exceed 255 characters.',
            'password.required' => 'Please insert password.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid login credentials.'
            ], 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token
        ]);
    }



    // ---------------- LOGOUT ----------------
    public function logout(Request $request)
    {
        // Check if user is authenticated via token
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or missing token.'
            ], 401);
        }

        // Check if the user has a current access token
        $token = $user->currentAccessToken();
        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'No active token found.'
            ], 400);
        }

        // Delete the token
        $token->delete();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out.'
        ]);
    }


    // ---------------- PROFILE ----------------
    public function profile(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    // ---------------- FORGOT PASSWORD (Send OTP) ----------------
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => [
                'required',
                'string',
                'email:rfc,dns', // RFC + DNS check
                'max:255',
                'exists:users,email',
                // Optional: restrict to specific domains
                // function ($attribute, $value, $fail) {
                //     if (!str_ends_with($value, '@example.com')) {
                //         $fail('Only @example.com emails are allowed.');
                //     }
                // }
            ],
        ], [
            'email.required' => 'Please insert email.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Email cannot exceed 255 characters.',
            'email.exists' => 'This email is not registered.',
        ]);

        $otp = rand(100000, 999999);

        DB::table('password_resets')->updateOrInsert(
            ['email' => $request->email],
            ['token' => $otp, 'created_at' => Carbon::now()]
        );

        Mail::raw("Your password reset code is: $otp", function ($message) use ($request) {
            $message->to($request->email)->subject('Password Reset OTP');
        });

        return response()->json(['message' => 'OTP sent to your email']);
    }


    // ---------------- VERIFY OTP ----------------
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email:rfc,dns|max:255|exists:users,email',
            'otp' => 'required|digits:6',
        ], [
            'email.required' => 'Please insert email.',
            'otp.required' => 'Please insert OTP.',
            'otp.digits' => 'OTP must be 6 digits.',
        ]);

        $record = DB::table('password_resets')
            ->where('email', $request->email)
            ->where('token', $request->otp)
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Invalid OTP'], 400);
        }

        if (Carbon::parse($record->created_at)->addMinutes(10)->isPast()) {
            return response()->json(['message' => 'OTP expired'], 400);
        }

        return response()->json(['message' => 'OTP verified successfully']);
    }

    // ---------------- RESET PASSWORD ----------------
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email:rfc,dns|max:255|exists:users,email',
            'otp' => 'required|digits:6',
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*?&]/',
                'confirmed'
            ],
        ], [
            'email.required' => 'Please insert email.',
            'otp.required' => 'Please insert OTP.',
            'password.required' => 'Please insert password.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.regex' => 'Password must include uppercase, lowercase, number, and special character.',
            'password.confirmed' => 'Passwords do not match.',
        ]);

        $record = DB::table('password_resets')
            ->where('email', $request->email)
            ->where('token', $request->otp)
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Invalid OTP'], 400);
        }

        $user = User::where('email', $request->email)->first();
        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_resets')->where('email', $request->email)->delete();

        return response()->json(['message' => 'Password reset successful']);
    }
}
