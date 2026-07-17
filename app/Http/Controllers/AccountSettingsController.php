<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountSettingsController extends Controller
{
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make(
            $request->all(),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => [
                    'required',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
            ],
            [
                'name.required' => 'Please enter your name.',
                'name.string' => 'The name must be valid text.',
                'name.max' => 'The name must not exceed 255 characters.',
                'email.required' => 'Please enter your email address.',
                'email.email' => 'Please enter a valid email address.',
                'email.max' => 'The email address must not exceed 255 characters.',
                'email.unique' => 'This email address is already being used.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ])->saveOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Account information updated successfully.',
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'initial' => strtoupper(substr($user->name, 0, 1)),
            ],
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        /*
         * STEP 1:
         * Validate and verify the current password first.
         */
        $currentPasswordValidator = Validator::make(
            $request->only('current_password'),
            [
                'current_password' => ['required', 'string'],
            ],
            [
                'current_password.required' => 'Please enter your current password.',
                'current_password.string' => 'The current password is invalid.',
            ]
        );

        if ($currentPasswordValidator->fails()) {
            return response()->json([
                'message' => $currentPasswordValidator->errors()->first(),
                'errors' => $currentPasswordValidator->errors(),
            ], 422);
        }

        if (! Hash::check(
            $request->input('current_password'),
            $user->getAuthPassword()
        )) {
            return response()->json([
                'message' => 'The current password is incorrect.',
                'errors' => [
                    'current_password' => [
                        'The current password is incorrect.',
                    ],
                ],
            ], 422);
        }

        /*
         * STEP 2:
         * Only validate the new password after the current password is correct.
         */
        $newPasswordValidator = Validator::make(
            $request->only('password', 'password_confirmation'),
            [
                'password' => [
                    'bail',
                    'required',
                    'confirmed',
                    Password::min(8)
                        ->letters()
                        ->mixedCase()
                        ->numbers(),
                ],
            ],
            [
                'password.required' => 'Please enter a new password.',
                'password.confirmed' => 'The new password confirmation does not match.',
                'password.min' => 'The new password must contain at least 8 characters.',
                'password.letters' => 'The new password must contain at least one letter.',
                'password.mixed' => 'The new password must contain at least one uppercase and one lowercase letter.',
                'password.numbers' => 'The new password must contain at least one number.',
            ]
        );

        if ($newPasswordValidator->fails()) {
            return response()->json([
                'message' => $newPasswordValidator->errors()->first(),
                'errors' => $newPasswordValidator->errors(),
            ], 422);
        }

        $validated = $newPasswordValidator->validated();

        /*
         * STEP 3:
         * The new password must be different from the current password.
         */
        if (Hash::check($validated['password'], $user->getAuthPassword())) {
            return response()->json([
                'message' => 'The new password must be different from your current password.',
                'errors' => [
                    'password' => [
                        'The new password must be different from your current password.',
                    ],
                ],
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => null,
        ])->saveOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ]);
    }
}