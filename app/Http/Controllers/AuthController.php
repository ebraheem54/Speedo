<?php

namespace App\Http\Controllers;


use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\AuthService;
use App\Services\SMSService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class AuthController extends Controller
{
    protected $authService;
    protected $smsService;

    public function __construct(AuthService $authService, SMSService $smsService)
    {
        $this->authService = $authService;
        $this->smsService = $smsService;

    }

    public function register(RegisterRequest $request)
    {
        try {

            Log::info('Register process started.');

            $validated = $request->validated();



            return response()->json([
                'message' => $this->authService->register($validated)
            ]);

        } catch (Exception $e) {
            return response()->json(['message' => 'Registration failed.', 'error' => $e->getMessage()], 500);
        }


    }

    // OTP verification for registration
    public function verifyOtp(VerifyOtpRequest $request)
    {
        try {
            $this->authService->verifyOtp($request->validated());
            return response()->json(['message' => 'OTP verified successfully.'], 200);
        } catch (Exception $e) {
            return $this->errorResponse($e);
        }
    }


    public function login(LoginRequest $request)
    {

        $ValidatedData = $request->validated();

        try {

            $token = $this->authService->login($ValidatedData);

            return response()->json(['user' => Auth::user(), 'token' => $token], 200);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function logout(Request $request)
    {
        try {

            $logout = $this->authService->logout();
            return response()->json(["message" => "logut Succssfuly"], 200);

        } catch (Exception $e) {
            Log::error('Error during user registration: ' . $e->getMessage());

            throw new Exception('Failed to logout user. Please try again later.');

        }

    }

}
