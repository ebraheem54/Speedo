<?php

namespace App\Services;


use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;


class AuthService
{

    protected $smsService;

    public function __construct(SMSService $smsService)
    {

        $this->smsService = $smsService;
    }


    public function register(array $data)
    {

        // Send OTP to the user's phone number
        return $this->sendOtp(($data['phone_number']));
    }


    public function verifyOtpAndCreateUser(array $data, string $otpCode): User
    {
        $phoneNumber = ($data['phone_number']);
        $cachedOtp = Cache::get("otp_code_{$phoneNumber}");

        if (!$cachedOtp) {
            throw new RuntimeException('OTP has expired or does not exist.');
        }

        if ($cachedOtp != $otpCode) {
            throw new RuntimeException('Invalid OTP.');
        }

        // Clear the cache after verification
        Cache::forget("otp_code_{$phoneNumber}");
        Cache::forget("otp_sent_time_{$phoneNumber}");

        // Create the user
        return $this->createUser($data);
    }


    /**
     * Create a new user in the database.
     */
    private function createUser(array $data): User
    {

        $profilePicturePath = null;


        if (isset($data['phone_number']) && User::where('phone_number', ($data['phone_number']))->exists()) {
            throw new RuntimeException('This phone number is already registered.');
        }


        $user = User::create([

            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone_number' => $data['phone_number'] ? ($data['phone_number']) : null,
            'password' => Hash::make($data['password']),
            'birthdate' => $data['birthdate'],
        ]);


        if (isset($data['profile_photo'])) {
            $profilePicturePath = $this->storeProfilePhoto($data['profile_photo'], $user->id);
            $user->update(['profile_photo' => $profilePicturePath]);
        }

        return $user;
    }

    public function sendOtp($phoneNumber)
    {

        try {


            // Check if an OTP was sent in the last minute
            if (Cache::has("otp_sent_{$phoneNumber}")) {
                return response()->json(['message' => 'OTP already sent. Please wait before trying again.'], 400);
            }


            $otpCode = rand(1000, 9999);
            $otpExpiry = Carbon::now()->addMinutes(2);


            Cache::put("otp_code_{$phoneNumber}", $otpCode, $otpExpiry);

            //Lock sending OTP for 60 seconds to prevent spamming
            Cache::put("otp_sent_{$phoneNumber}", true, 60);

            $message = "Your Cartify Account Verification code is ";
            $response = $this->smsService->sendSMS($phoneNumber, $otpCode, $message);


            Log::info('OTP sent successfully.', ['response' => $response]);

            return response()->json(['message' => 'OTP sent successfully.']);
        } catch (Exception $e) {
            Log::error('Failed to send OTP.', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber,
                'otp_code' => $otpCode
            ]);

            return response()->json(['message' => 'Failed to send OTP.'], 500);
        }
    }


    /**
     * Format the phone number by appending the country code.
     */
    private function formatPhoneNumber(string $phoneNumber): string
    {
        return '+963' . substr($phoneNumber, 1);
    }

    //function for save image
    private function storeProfilePhoto($photo, int $userId): string
    {
        //   folder's name
        $folder = 'profile_photos/user_' . $userId;

        $filename = $userId . '.' . $photo->getClientOriginalExtension();

        $path = $photo->storeAs($folder, $filename, 'public');

        return $path;
    }


    public function login(array $data)
    {
        if (empty($data['phone_number'])) {
            throw ValidationException::withMessages([
                'phone_number' => 'Phone number is required.',
            ]);
        }

        // Format phone number if necessary
        $phoneNumber = $this->formatPhoneNumber($data['phone_number']);

        // Find the user based on phone number
        $user = User::where('phone_number', $phoneNumber)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'phone_number' => 'User not found.',
            ]);
        }

        // Attempt login
        if (!Auth::attempt(['phone_number' => $phoneNumber, 'password' => $data['password']])) {
            throw ValidationException::withMessages([
                'password' => 'Password is incorrect.',
            ]);
        }

        // Generate token
        $user->tokens->each(function ($token) {
            $token->delete();
        });

        return auth()->user()->createToken('auth_token')->plainTextToken;
    }
    public function logout()
    {

        $user = Auth::user();

        if ($user) {
            $user->currentAccessToken()->delete();
        } else {
            throw new Exception('this user already logout');
        }
    }


}
