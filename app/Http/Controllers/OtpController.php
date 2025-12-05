<?php


namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\SMSService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OtpController extends Controller
{

    protected $smsService;

    public function __construct(SMSService $smsService)
    {
        $this->smsService = $smsService;
    }


    public function verifyOtp(Request $request)
    {
        $phoneNumber = $request->input('phone_number');
        $otpCode = $request->input('otp_code');
        $userData = $request->only(['first_name', 'last_name', 'password', 'birthdate', 'profile_photo', 'phone_number']);

        try {

            $authService = new AuthService($this->smsService);
            $user = $authService->verifyOtpAndCreateUser($userData, $otpCode);

            return response()->json(['message' => 'OTP verified successfully and user created.', 'user' => $user, 'token' => $user->createToken('auth_token')->plainTextToken]);
        } catch (Exception $e) {
            Log::error('Failed to verify OTP and create user.', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber,
            ]);

            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
