<?php

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UserService
{
    public function updateUser($user, array $data)
    {
        try {
            // Validate the current password if updating sensitive information like email or phone
            $this->validateCurrentPassword($user, $data);

            // Extract the fields that can be updated
            $updatedData = $this->extractFields($data, $user);

            // If there's a new password, hash it and add it to the update data
            if (!empty($data['password'])) {
                $updatedData['password'] = Hash::make($data['password']);
            }

            // If there's a new profile photo, process it
            if (!empty($data['profile_photo'])) {
                $updatedData['profile_photo'] = $this->updateProfilePhoto($user, $data['profile_photo']);
            }

            // Update the user data in the database
            if ($user->update($updatedData)) {
                return $user;
            }

            throw new RuntimeException("Failed to update user.");
        } catch (Exception $e) {
            throw new RuntimeException("Error updating user: " . $e->getMessage());
        }
    }

    private function updateProfilePhoto(User $user, $photo)
    {
        // Define folder based on user ID
        $folder = 'profile_photos/user_' . $user->id;

        // Delete the old photo if it exists
        if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        // Store the new photo
        $filename = $user->id . '.' . $photo->getClientOriginalExtension();
        $path = $photo->storeAs($folder, $filename, 'public');

        // Update user profile photo path
        $user->update(['profile_photo' => $path]);

        return $path;
    }

    private function validateCurrentPassword($user, array $data): void
    {
        if ((isset($data['email']) || isset($data['phone_number'])) && !empty($data['current_password'])) {
            if (!Hash::check($data['current_password'], $user->password)) {
                throw new RuntimeException("The current password is incorrect.");
            }
        }
    }

    // Extracts the fields that are allowed to be updated from the input data
    private function extractFields(array $data, $user): array
    {
        $fields = ['first_name', 'last_name', 'birthdate', 'gender', 'phone_number', 'email'];
        return array_filter($data, fn($value, $key) => in_array($key, $fields) && $value !== null, ARRAY_FILTER_USE_BOTH);
    }


    public function destroyUser($user)
    {
        try {
            $this->deleteUserFiles($user);

            $user->delete();

            return response()->json(['message' => 'User account and associated files deleted successfully.']);
        } catch (Exception $e) {
            throw new RuntimeException("Error deleting user account: " . $e->getMessage());
        }
    }

    // Stores the profile photo in the specified folder and generates a unique filename
    private function storeProfilePhoto($photo, string $folder)
    {
        // Generate a unique file name using uniqid
        $filename = uniqid() . '.' . $photo->getClientOriginalExtension();
        return $photo->storeAs($folder, $filename, 'public');
    }

    // Updates the profile photo name if the first name has changed
    private function updateProfilePhotoName($user, $newFirstName): string
    {
        if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
            // Get the extension of the current photo
            $extension = pathinfo($user->profile_photo, PATHINFO_EXTENSION);
            $newFileName = $newFirstName . '.' . $extension;

            // Move the file to the new folder with the new name
            $newPath = 'profile_photos/' . $newFirstName . '/' . $newFileName;

            // Move the file to the new location
            Storage::disk('public')->move($user->profile_photo, $newPath);

            return $newPath;
        }

        // If there is no existing photo, store the new photo in the folder with the new first name
        return $this->storeProfilePhoto($user->profile_photo, 'profile_photos/' . $newFirstName);
    }


    public function deleteUserFiles($user)
    {
        try {

            //delete photo if exist
            if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
                Storage::disk('public')->delete($user->profile_photo);
            }


            //delete folder
            $userFolder = 'profile_photos/user_' . $user->id;
            if (Storage::disk('public')->exists($userFolder)) {
                Storage::disk('public')->deleteDirectory($userFolder);
            }

        } catch (Exception $e) {
            throw new RuntimeException("Error deleting user files: " . $e->getMessage());
        }
    }


}
