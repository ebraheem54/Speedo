<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\UserRequest;
use App\Services\UserService;
use Exception;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function show()
    {
        $user = auth()->user();

        return response()->json([
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'birthdate' => $user->birthdate,
            'gender' => $user->gender,
            'phone_number' => $user->phone_number,
            'profile_photo_url' => $user->profile_photo ? asset('storage/' . $user->profile_photo) : null,
        ]);
    }

    public function update(UserRequest $request)
    {
        try {
            $user = auth()->user();

            $updatedUser = $this->userService->updateUser($user, $request->validated());


            return response()->json([
                'message' => 'User updated successfully!',
                'user' => $updatedUser
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);

        } catch (RuntimeException $e) {
            return response()->json([
                'message' => 'Runtime error',
                'error' => $e->getMessage()
            ], 500);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'An unexpected error occurred',
                'error' => $e->getMessage()
            ], 500);

        }

    }


    public function destroy()
    {
        $user = auth()->user();

        try {
            return $this->userService->destroyUser($user);

        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
