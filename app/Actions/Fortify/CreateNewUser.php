<?php

namespace App\Actions\Fortify;

use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * Validate and create a newly registered user.
     *
     * バリデーションのルールとメッセージは RegisterRequest に定義したものを使う。
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $registerRequest = new RegisterRequest;

        Validator::make($input, $registerRequest->rules(), $registerRequest->messages())->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
    }
}
